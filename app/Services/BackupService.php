<?php

namespace App\Services;

use App\Enums\BackupStatus;
use App\Enums\BackupType;
use App\Exceptions\BusinessRuleException;
use App\Models\BackupLog;
use App\Models\User;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Http\File;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use PDO;
use RuntimeException;
use Throwable;

/**
 * Compressed MySQL dumps, written with PHP so no extra program is needed.
 *
 * Every statement is on its own line (values are escaped, so they contain no
 * line breaks). The last line marks a complete file.
 */
class BackupService
{
    private const HEADER = '-- pharmacy-backup';

    private const FOOTER = '-- backup complete';

    /** Temporary data that has no place in a backup. */
    private const SKIPPED_TABLES = ['cache', 'cache_locks', 'sessions', 'jobs', 'job_batches', 'failed_jobs'];

    /** Kept as it is during a restore, so the backup list stays complete. */
    private const HISTORY_TABLE = 'backup_logs';

    private const ROWS_PER_INSERT = 200;

    public function __construct(
        private readonly ShopSettingService $shopSettingService,
        private readonly AuditService $auditService,
    ) {}

    /**
     * A failure is logged and returned, not thrown, so the backup page can show it.
     */
    public function create(BackupType $type, ?User $actor): BackupLog
    {
        $name = 'backup-'.now()->format('Y-m-d-His').'-'.Str::lower(Str::random(4)).'.sql.gz';
        $path = config('pharmacy.backup.folder').'/'.$name;
        $file = null;
        $error = null;
        $size = 0;

        try {
            $file = $this->dump();
            $size = (int) filesize($file);

            if ($this->disk()->putFileAs(config('pharmacy.backup.folder'), new File($file), $name) === false) {
                throw new RuntimeException('The backup file could not be saved.');
            }
        } catch (Throwable $exception) {
            report($exception);
            $error = Str::limit($exception->getMessage(), 1000);
        } finally {
            if ($file !== null) {
                @unlink($file);
            }
        }

        return BackupLog::create([
            'file_name' => $name,
            'storage_path' => $path,
            'size_bytes' => $error === null ? $size : 0,
            'backup_type' => $type,
            'status' => $error === null ? BackupStatus::Success : BackupStatus::Failed,
            'error_message' => $error,
            'created_by' => $actor?->id,
        ]);
    }

    /**
     * The daily backup: once a day, at or after the time in the shop settings.
     */
    public function runScheduled(): ?BackupLog
    {
        $settings = $this->shopSettingService->get();
        $alreadyRan = BackupLog::where('backup_type', BackupType::Auto)->where('created_at', '>=', today())->exists();

        if (! $settings->auto_backup_enabled || $alreadyRan || now()->format('H:i') < ($settings->auto_backup_time ?? '02:00')) {
            return null;
        }

        return $this->create(BackupType::Auto, null);
    }

    public function disk(): Filesystem
    {
        return Storage::disk(config('pharmacy.backup.disk'));
    }

    /**
     * Replace the current data with a backup. The current data is backed up first.
     */
    public function restore(BackupLog $backup, User $actor, ?string $ipAddress): void
    {
        $lock = Cache::lock('backup-restore', 3600);

        if (! $lock->get()) {
            throw BusinessRuleException::because('Another restore is running.', 'restore');
        }

        $file = null;

        try {
            $file = $this->fetch($backup);
            $this->verify($file);

            $safety = $this->create(BackupType::Manual, $actor);

            if ($safety->status !== BackupStatus::Success) {
                throw BusinessRuleException::because('The current data could not be backed up first, so nothing was restored.', 'restore');
            }

            set_time_limit(0);
            app()->maintenanceMode()->activate(['status' => 503, 'retry' => 60]);

            try {
                $this->execute($file);
            } catch (Throwable $exception) {
                report($exception);

                throw BusinessRuleException::because("The restore stopped halfway. Restore {$safety->file_name} to get the previous data back.", 'restore');
            } finally {
                app()->maintenanceMode()->deactivate();
            }
        } finally {
            $lock->release();

            if ($file !== null) {
                @unlink($file);
            }
        }

        // The restored data may not know this user or the users in the backup list.
        BackupLog::whereNotNull('created_by')->whereNotIn('created_by', User::withTrashed()->select('id'))->update(['created_by' => null]);

        if (User::whereKey($actor->id)->exists()) {
            $this->auditService->logAudit($actor->id, 'BACKUP_RESTORED', 'backup_logs', $backup->id, null, ['file_name' => $backup->file_name, 'safety_backup' => $safety->file_name], $ipAddress);
        }
    }

    /**
     * @return string Path of a temporary file.
     */
    private function dump(): string
    {
        if (DB::getDriverName() !== 'mysql') {
            throw new RuntimeException('Backups need a MySQL database.');
        }

        // A separate connection: the dump needs its own snapshot of the data.
        config(['database.connections.backup' => config('database.connections.'.config('database.default'))]);
        DB::purge('backup');
        $pdo = DB::connection('backup')->getPdo();
        $pdo->exec('SET SESSION TRANSACTION ISOLATION LEVEL REPEATABLE READ');
        $pdo->exec('START TRANSACTION WITH CONSISTENT SNAPSHOT');

        $path = $this->temporaryFile();
        $file = gzopen($path, 'wb6');

        try {
            $this->write($file, self::HEADER.' schema='.$this->schemaVersion());
            $tables = $pdo->query("SHOW FULL TABLES WHERE Table_type = 'BASE TABLE'")->fetchAll(PDO::FETCH_COLUMN);

            foreach (array_diff($tables, self::SKIPPED_TABLES) as $table) {
                $this->dumpTable($pdo, $file, $table);
            }

            $this->write($file, self::FOOTER);
        } catch (Throwable $exception) {
            @unlink($path);

            throw $exception;
        } finally {
            gzclose($file);
            DB::purge('backup');
        }

        return $path;
    }

    /**
     * @param  resource  $file
     */
    private function dumpTable(PDO $pdo, $file, string $table): void
    {
        $create = $pdo->query("SHOW CREATE TABLE `{$table}`")->fetch(PDO::FETCH_NUM)[1];
        $this->write($file, "DROP TABLE IF EXISTS `{$table}`;");
        $this->write($file, str_replace("\n", ' ', $create).';');

        // Read row by row, so a large table does not have to fit in memory.
        $pdo->setAttribute(PDO::MYSQL_ATTR_USE_BUFFERED_QUERY, false);
        $statement = $pdo->query("SELECT * FROM `{$table}`");
        $rows = [];

        while (($row = $statement->fetch(PDO::FETCH_NUM)) !== false) {
            $rows[] = '('.implode(',', array_map(fn (mixed $value): string => $value === null ? 'NULL' : $pdo->quote((string) $value), $row)).')';

            if (count($rows) === self::ROWS_PER_INSERT) {
                $this->write($file, "INSERT INTO `{$table}` VALUES ".implode(',', $rows).';');
                $rows = [];
            }
        }

        $statement->closeCursor();
        $pdo->setAttribute(PDO::MYSQL_ATTR_USE_BUFFERED_QUERY, true);

        if ($rows !== []) {
            $this->write($file, "INSERT INTO `{$table}` VALUES ".implode(',', $rows).';');
        }
    }

    private function fetch(BackupLog $backup): string
    {
        if ($backup->status !== BackupStatus::Success || ! $this->disk()->exists($backup->storage_path)) {
            throw BusinessRuleException::because('The backup file does not exist any more.', 'restore');
        }

        $path = $this->temporaryFile();
        $source = $this->disk()->readStream($backup->storage_path);
        $target = fopen($path, 'wb');
        stream_copy_to_stream($source, $target);
        fclose($target);
        fclose($source);

        return $path;
    }

    /**
     * Check the whole file before any data is touched.
     */
    private function verify(string $path): void
    {
        $first = null;
        $last = null;

        foreach ($this->lines($path) as $line) {
            $first ??= $line;
            $last = $line;
        }

        if ($first === null || ! str_starts_with($first, self::HEADER) || $last !== self::FOOTER) {
            throw BusinessRuleException::because('The backup file is damaged or incomplete.', 'restore');
        }

        if ($first !== self::HEADER.' schema='.$this->schemaVersion()) {
            throw BusinessRuleException::because('This backup was made by another version of the application and cannot be restored here.', 'restore');
        }
    }

    private function execute(string $path): void
    {
        $pdo = DB::connection()->getPdo();
        $pdo->exec('SET FOREIGN_KEY_CHECKS = 0');

        try {
            foreach ($this->lines($path) as $line) {
                if ($line === '' || str_starts_with($line, '-- ') || preg_match('/^(DROP TABLE IF EXISTS|CREATE TABLE|INSERT INTO) `'.self::HISTORY_TABLE.'`/', $line) === 1) {
                    continue;
                }

                $pdo->exec($line);
            }
        } finally {
            $pdo->exec('SET FOREIGN_KEY_CHECKS = 1');
        }
    }

    /**
     * @return \Generator<int, string>
     */
    private function lines(string $path): \Generator
    {
        $file = gzopen($path, 'rb');

        try {
            while (($line = gzgets($file)) !== false) {
                yield rtrim($line, "\n");
            }
        } finally {
            gzclose($file);
        }
    }

    /**
     * @param  resource  $file
     */
    private function write($file, string $line): void
    {
        if (gzwrite($file, $line."\n") === false) {
            throw new RuntimeException('The backup file could not be written.');
        }
    }

    private function temporaryFile(): string
    {
        return tempnam(sys_get_temp_dir(), 'backup') ?: throw new RuntimeException('No temporary file could be created.');
    }

    /**
     * Changes whenever a migration is added.
     */
    private function schemaVersion(): string
    {
        return md5(DB::table('migrations')->orderBy('migration')->pluck('migration')->implode(','));
    }
}
