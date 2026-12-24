<?php

namespace App\Http\Controllers\Admin;

use App\Enums\BackupStatus;
use App\Enums\BackupType;
use App\Http\Controllers\Controller;
use App\Models\BackupLog;
use App\Services\AuditService;
use App\Services\BackupService;
use App\Services\ShopSettingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class BackupController extends Controller
{
    public function __construct(private readonly BackupService $backupService) {}

    public function index(ShopSettingService $shopSettingService): View
    {
        return view('admin.backups', [
            'backups' => BackupLog::with('creator')->latest('id')->paginate(30),
            'settings' => $shopSettingService->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $backup = $this->backupService->create(BackupType::Manual, $request->user());

        return $backup->status === BackupStatus::Success
            ? back()->with('status', "{$backup->file_name} has been created.")
            : back()->withErrors(['backup' => 'The backup failed. See the list below for the reason.']);
    }

    /**
     * A backup contains all customer data, so every download is recorded.
     */
    public function download(Request $request, BackupLog $backup, AuditService $auditService): StreamedResponse
    {
        abort_unless($backup->status === BackupStatus::Success && $this->backupService->disk()->exists($backup->storage_path), 404);
        $auditService->logAudit($request->user()->id, 'BACKUP_DOWNLOADED', 'backup_logs', $backup->id, null, ['file_name' => $backup->file_name], $request->ip());

        return $this->backupService->disk()->download($backup->storage_path, $backup->file_name);
    }

    public function restore(Request $request, BackupLog $backup): RedirectResponse
    {
        abort_unless($request->user()->isAdmin(), 403);

        $request->validate([
            'confirmation' => ['required', Rule::in(['RESTORE'])],
            'current_password' => ['required', 'current_password'],
        ], ['confirmation.in' => 'Type RESTORE to confirm.']);

        $this->backupService->restore($backup, $request->user(), $request->ip());

        return redirect()->route('backups.index')->with('status', "{$backup->file_name} has been restored.");
    }
}
