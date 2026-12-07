<?php

use App\Services\TelegramBackupService;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('backup:telegram', function (TelegramBackupService $telegramBackupService) {
    if (! TelegramBackupService::isEnabled()) {
        $this->info('Backup is disabled.');

        return 0;
    }

    try {
        $backup = $telegramBackupService->runDatabaseBackupAndSend();
        $this->info('Backup sent to Telegram: '.$backup['name']);
    } catch (\Throwable $exception) {
        Log::error('Scheduled Telegram backup failed.', [
            'message' => $exception->getMessage(),
        ]);

        $this->error('Telegram backup failed. Check Laravel logs.');

        return 1;
    }

    return 0;
})->purpose('Create a database backup and send it to Telegram');

// Clean old backups (keep last 5 ZIP files)
Artisan::command('backup:cleanup', function (TelegramBackupService $telegramBackupService) {
    $keep = 5;
    $deleted = $telegramBackupService->pruneLocalBackups($keep);
    $this->info("Cleanup done. Kept {$keep}, deleted {$deleted} old backups.");
})->purpose('Delete old backup ZIP files, keeping the most recent ones');

Schedule::command('backup:telegram')
    ->dailyAt('02:00')
    ->withoutOverlapping();

Schedule::command('backup:cleanup')
    ->dailyAt('02:30')
    ->withoutOverlapping();
