<?php

use App\Enums\BackupStatus;
use App\Services\BackupService;
use App\Services\StockAdjustmentService;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('stock:mark-expired', function (StockAdjustmentService $stockAdjustmentService) {
    $this->info($stockAdjustmentService->markExpired().' batches marked as expired.');
})->purpose('Mark batches that reached their expiry date as expired');

// Every hour, so a computer that was off at midnight catches up.
Schedule::command('stock:mark-expired')->hourly();

Artisan::command('backup:auto', function (BackupService $backupService) {
    $backup = $backupService->runScheduled();
    $this->info($backup === null ? 'No backup is due.' : "Backup {$backup->status->value}: {$backup->file_name}");

    return $backup?->status === BackupStatus::Failed ? 1 : 0;
})->purpose('Create the daily backup when the time in the shop settings has come');

Schedule::command('backup:auto')->everyMinute()->withoutOverlapping(60);
