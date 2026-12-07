<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use App\Services\TelegramBackupService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class BackupController extends Controller
{
    public function __construct(private readonly TelegramBackupService $telegramBackupService)
    {
    }

    public function index(): Response
    {
        return Inertia::render('Backups/Index', [
            'backupDisk' => 'backups',
            'backupName' => config('backup.backup.name', env('BACKUP_NAME', config('app.name'))),
            'backups' => $this->allBackups(),
            'destination' => 'Telegram Bot',
            'backupEnabled' => TelegramBackupService::isEnabled(),
        ]);
    }

    public function blade()
    {
        return view('admin.backups.index', [
            'backupDisk' => 'backups',
            'backupName' => config('backup.backup.name', env('BACKUP_NAME', config('app.name'))),
            'lastBackup' => $this->lastBackup(),
            'destination' => 'Telegram Bot',
            'backupEnabled' => TelegramBackupService::isEnabled(),
        ]);
    }

    /**
     * Run backup via AJAX — returns JSON so the frontend can poll progress.
     */
    public function runTelegramBackup(): JsonResponse|RedirectResponse
    {
        if (! TelegramBackupService::isEnabled()) {
            if (request()->expectsJson()) {
                return response()->json([
                    'ok' => false,
                    'message' => 'Backup is disabled.',
                ], 423);
            }

            return back()->with('error', 'Backup is disabled.');
        }

        $lock = Cache::lock('manual-telegram-backup', 600);

        if (! $lock->get()) {
            if (request()->expectsJson()) {
                return response()->json([
                    'ok' => false,
                    'message' => 'باکئەپێک ئێستا لە کاردایە. تکایە چەند خولەکێک چاوەڕێ بکە.',
                ], 409);
            }
            return back()->with('error', 'باکئەپێک ئێستا لە کاردایە. تکایە چەند خولەکێک چاوەڕێ بکە.');
        }

        try {
            TelegramBackupService::clearProgress();

            $backup = $this->telegramBackupService->runDatabaseBackupAndSend(auth()->id());

            Log::info('Manual Telegram backup completed.', [
                'user_id' => auth()->id(),
                'file' => $backup['name'],
            ]);

            if (request()->expectsJson()) {
                return response()->json([
                    'ok' => true,
                    'message' => 'باکئەپی داتابەیس بە سەرکەوتوویی دروستکرا و نێردرا بۆ تێلێگرام.',
                    'backup' => $backup,
                ]);
            }

            return back()->with('success', 'باکئەپی داتابەیس بە سەرکەوتوویی دروستکرا و نێردرا بۆ تێلێگرام.');
        } catch (Throwable $exception) {
            Log::error('Manual Telegram backup exception.', [
                'user_id' => auth()->id(),
                'message' => $exception->getMessage(),
            ]);

            if (request()->expectsJson()) {
                return response()->json([
                    'ok' => false,
                    'message' => 'دروستکردنی باکئەپ سەرکەوتوو نەبوو: ' . $exception->getMessage(),
                ], 500);
            }

            return back()->with('error', 'دروستکردنی باکئەپ سەرکەوتوو نەبوو. تکایە لاگی Laravel بپشکنە.');
        } finally {
            optional($lock)->release();
        }
    }

    public function toggle(Request $request): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'enabled' => ['required', 'boolean'],
        ]);

        $settings = Setting::firstOrCreate([]);
        $settings->update([
            'backup_enabled' => $validated['enabled'],
        ]);

        $message = $settings->backup_enabled ? 'Backup enabled.' : 'Backup disabled.';

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'enabled' => (bool) $settings->backup_enabled,
                'message' => $message,
            ]);
        }

        return back()->with('success', $message);
    }

    /**
     * JSON endpoint for polling backup progress.
     */
    public function progress(): JsonResponse
    {
        $progress = TelegramBackupService::getProgress();

        if ($progress === null) {
            return response()->json([
                'percent' => 0,
                'message' => '',
                'active' => false,
            ]);
        }

        $active = $progress['percent'] >= 0 && $progress['percent'] < 100;

        // Auto-clear after completion (give frontend a chance to see 100%)
        if ($progress['percent'] === 100 || $progress['percent'] === -1) {
            $active = false;
        }

        return response()->json([
            'percent' => max(0, $progress['percent']),
            'message' => $progress['message'] ?? '',
            'active' => $active,
            'failed' => $progress['percent'] === -1,
        ]);
    }

    public function download(Request $request): StreamedResponse
    {
        $path = $request->query('path');

        if (blank($path) || ! str_ends_with($path, '.zip') || ! Storage::disk('backups')->exists($path)) {
            abort(404, 'Backup file not found.');
        }

        return Storage::disk('backups')->download($path, basename($path));
    }

    public function destroy(Request $request): RedirectResponse
    {
        $path = $request->input('path');

        if (blank($path) || ! str_ends_with($path, '.zip') || ! Storage::disk('backups')->exists($path)) {
            return back()->with('error', 'فایلی باکئەپ نەدۆزرایەوە.');
        }

        try {
            Storage::disk('backups')->delete($path);

            Log::info('Backup deleted.', [
                'user_id' => auth()->id(),
                'file' => basename($path),
            ]);

            return back()->with('success', 'باکئەپ بە سەرکەوتوویی سڕایەوە.');
        } catch (Throwable $exception) {
            Log::error('Backup deletion failed.', [
                'user_id' => auth()->id(),
                'message' => $exception->getMessage(),
            ]);

            return back()->with('error', 'سڕینەوەی باکئەپ سەرکەوتوو نەبوو.');
        }
    }

    private function lastBackup(): ?array
    {
        try {
            return $this->telegramBackupService->latestBackup();
        } catch (Throwable $exception) {
            Log::notice('Unable to read latest backup status.', [
                'disk' => 'backups',
                'message' => $exception->getMessage(),
            ]);

            return null;
        }
    }

    private function allBackups(): array
    {
        try {
            return $this->telegramBackupService->allBackups();
        } catch (Throwable $exception) {
            Log::notice('Unable to read backup list.', [
                'disk' => 'backups',
                'message' => $exception->getMessage(),
            ]);

            return [];
        }
    }
}
