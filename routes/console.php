<?php

use App\Services\StockAdjustmentService;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('stock:mark-expired', function (StockAdjustmentService $stockAdjustmentService) {
    $this->info($stockAdjustmentService->markExpired().' batches marked as expired.');
})->purpose('Mark batches that reached their expiry date as expired');

// Every hour, so a computer that was off at midnight catches up.
Schedule::command('stock:mark-expired')->hourly();
