<?php

namespace App\Services;

use App\Models\Setting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use PDO;
use RuntimeException;
use ZipArchive;

class TelegramBackupService
{
    private const PROGRESS_KEY = 'backup_progress';
    private const PROGRESS_TTL = 600; // 10 minutes
    private const MAX_LOCAL_BACKUPS = 5;

    /**
     * Create a database-only backup using pure PHP (no proc_open needed)
     * and send it to Telegram.
     */
    public function runDatabaseBackupAndSend(?int $userId = null): array
    {
        if (! self::isEnabled()) {
            throw new RuntimeException('Backup is disabled.');
        }

        $backupName = config('backup.backup.name', env('BACKUP_NAME', config('app.name')));
        $timestamp = now()->format('Y-m-d-H-i-s');
        $sqlFilename = "database-{$timestamp}.sql";
        $zipFilename = "{$timestamp}.zip";
        $relativePath = "{$backupName}/{$zipFilename}";

        Storage::disk('backups')->makeDirectory($backupName);

        $backupDir = Storage::disk('backups')->path($backupName);
        $sqlPath = $backupDir . DIRECTORY_SEPARATOR . $sqlFilename;
        $zipPath = $backupDir . DIRECTORY_SEPARATOR . $zipFilename;

        try {
            $this->updateProgress(0, 'دەستپێکردنی باکئەپ...');

            // Step 1: Dump database (0% → 70%)
            $this->dumpDatabase($sqlPath);

            // Step 2: Create ZIP (70% → 85%)
            $this->updateProgress(70, 'زیپکردنی فایل...');
            $this->createZip($zipPath, $sqlPath, $sqlFilename);

            // Clean up raw .sql
            if (file_exists($sqlPath)) {
                @unlink($sqlPath);
            }

            Log::info('Pure-PHP database backup created.', [
                'file' => $zipFilename,
                'user_id' => $userId,
            ]);
        } catch (\Throwable $e) {
            if (file_exists($sqlPath)) {
                @unlink($sqlPath);
            }
            if (file_exists($zipPath)) {
                @unlink($zipPath);
            }

            $this->updateProgress(-1, 'هەڵە: ' . $e->getMessage());

            Log::error('Pure-PHP database backup failed.', [
                'message' => $e->getMessage(),
                'user_id' => $userId,
            ]);

            throw new RuntimeException('Database backup failed: ' . $e->getMessage());
        }

        $backup = [
            'path' => $relativePath,
            'name' => $zipFilename,
            'size' => filesize($zipPath) ?: 0,
            'lastModified' => filemtime($zipPath) ?: time(),
        ];

        // Step 3: Upload to Telegram (85% → 100%)
        $this->updateProgress(85, 'ناردن بۆ تێلێگرام...');
        $this->sendDocument($backup, $userId);
        $this->updateProgress(95, 'Deleting old backups...');
        $this->pruneLocalBackups();
        $this->updateProgress(100, 'باکئەپ تەواو بوو!');

        return $backup;
    }

    /**
     * Update progress in cache for frontend polling.
     */
    private function updateProgress(int $percent, string $message): void
    {
        Cache::put(self::PROGRESS_KEY, [
            'percent' => $percent,
            'message' => $message,
            'time' => now()->timestamp,
        ], self::PROGRESS_TTL);
    }

    /**
     * Read current backup progress.
     */
    public static function getProgress(): ?array
    {
        return Cache::get(self::PROGRESS_KEY);
    }

    /**
     * Clear progress after UI has consumed it.
     */
    public static function clearProgress(): void
    {
        Cache::forget(self::PROGRESS_KEY);
    }

    public static function isEnabled(): bool
    {
        return (bool) (Setting::first()?->backup_enabled ?? true);
    }

    /**
     * Dump the MySQL database to a .sql file using PDO (no proc_open).
     */
    private function dumpDatabase(string $outputPath): void
    {
        $pdo = DB::connection()->getPdo();
        $pdo->setAttribute(PDO::ATTR_EMULATE_PREPARES, true);

        $handle = fopen($outputPath, 'w');

        if ($handle === false) {
            throw new RuntimeException("Cannot write to: {$outputPath}");
        }

        $dbName = config('database.connections.mysql.database');

        // Header
        fwrite($handle, "-- PCIR Database Backup\n");
        fwrite($handle, "-- Generated: " . now()->toDateTimeString() . "\n");
        fwrite($handle, "-- Database: {$dbName}\n");
        fwrite($handle, "-- Method: Pure PHP/PDO (no mysqldump)\n\n");
        fwrite($handle, "SET NAMES utf8mb4;\n");
        fwrite($handle, "SET FOREIGN_KEY_CHECKS = 0;\n");
        fwrite($handle, "SET SQL_MODE = 'NO_AUTO_VALUE_ON_ZERO';\n\n");

        // Get all tables
        $tables = $pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
        $totalTables = count($tables);

        foreach ($tables as $index => $table) {
            // Calculate progress: tables span 0% → 70%
            $tablePercent = $totalTables > 0
                ? (int) round(($index / $totalTables) * 70)
                : 0;

            $this->updateProgress($tablePercent, "خشتەی ({$table}) — " . ($index + 1) . " / {$totalTables}");

            fwrite($handle, "-- --------------------------------------------------------\n");
            fwrite($handle, "-- Table: `{$table}`\n");
            fwrite($handle, "-- --------------------------------------------------------\n\n");

            fwrite($handle, "DROP TABLE IF EXISTS `{$table}`;\n");

            $createStmt = $pdo->query("SHOW CREATE TABLE `{$table}`")->fetch(PDO::FETCH_ASSOC);
            fwrite($handle, $createStmt['Create Table'] . ";\n\n");

            // INSERT data in batches
            $countResult = $pdo->query("SELECT COUNT(*) FROM `{$table}`")->fetch(PDO::FETCH_COLUMN);
            $totalRows = (int) $countResult;

            if ($totalRows === 0) {
                fwrite($handle, "-- Table `{$table}` is empty\n\n");
                continue;
            }

            $batchSize = 500;
            $offset = 0;

            $columns = $pdo->query("SHOW COLUMNS FROM `{$table}`")->fetchAll(PDO::FETCH_COLUMN);
            $columnList = implode('`, `', $columns);

            while ($offset < $totalRows) {
                $stmt = $pdo->query("SELECT * FROM `{$table}` LIMIT {$batchSize} OFFSET {$offset}");
                $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

                if (empty($rows)) {
                    break;
                }

                $values = [];
                foreach ($rows as $row) {
                    $escaped = array_map(function ($value) use ($pdo) {
                        if ($value === null) {
                            return 'NULL';
                        }
                        return $pdo->quote($value);
                    }, array_values($row));

                    $values[] = '(' . implode(', ', $escaped) . ')';
                }

                fwrite($handle, "INSERT INTO `{$table}` (`{$columnList}`) VALUES\n");
                fwrite($handle, implode(",\n", $values) . ";\n\n");

                $offset += $batchSize;
                unset($rows, $values, $escaped);
            }
        }

        fwrite($handle, "SET FOREIGN_KEY_CHECKS = 1;\n");
        fclose($handle);
    }

    /**
     * Create a ZIP archive containing the SQL dump file.
     */
    private function createZip(string $zipPath, string $sqlPath, string $sqlFilename): void
    {
        $zip = new ZipArchive();
        $result = $zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE);

        if ($result !== true) {
            throw new RuntimeException("Failed to create ZIP archive (error code: {$result})");
        }

        $zip->addFile($sqlPath, $sqlFilename);
        $zip->close();

        if (!file_exists($zipPath) || filesize($zipPath) === 0) {
            throw new RuntimeException('ZIP archive was not created successfully.');
        }
    }

    public function latestBackup(): ?array
    {
        $backups = $this->allBackups();

        return $backups[0] ?? null;
    }

    public function allBackups(): array
    {
        $backupName = config('backup.backup.name', env('BACKUP_NAME', config('app.name')));

        return collect(Storage::disk('backups')->allFiles($backupName))
            ->filter(fn (string $path): bool => str_ends_with($path, '.zip'))
            ->sortByDesc(fn (string $path): int => Storage::disk('backups')->lastModified($path))
            ->values()
            ->map(fn (string $path) => [
                'path' => $path,
                'name' => basename($path),
                'size' => Storage::disk('backups')->size($path),
                'lastModified' => Storage::disk('backups')->lastModified($path),
            ])
            ->all();
    }

    public function pruneLocalBackups(int $keep = self::MAX_LOCAL_BACKUPS): int
    {
        $backupName = config('backup.backup.name', env('BACKUP_NAME', config('app.name')));
        $disk = Storage::disk('backups');

        $files = collect($disk->allFiles($backupName))
            ->filter(fn (string $path): bool => str_ends_with($path, '.zip'))
            ->sortByDesc(fn (string $path): int => $disk->lastModified($path))
            ->values();

        $deleted = 0;

        foreach ($files->slice($keep) as $file) {
            $disk->delete($file);
            $deleted++;
        }

        return $deleted;
    }

    private function sendDocument(array|string|null $backup, ?int $userId = null): void
    {
        if (is_array($backup)) {
            $path = $backup['path'];
        } elseif (is_string($backup)) {
            $path = $backup;
        } else {
            throw new RuntimeException('No backup file was found to upload.');
        }

        $token = config('services.telegram.bot_token');
        $chatId = config('services.telegram.chat_id');

        if (blank($token) || blank($chatId)) {
            throw new RuntimeException('Telegram backup credentials are not configured.');
        }

        $absolutePath = Storage::disk('backups')->path($path);
        $filename = basename($path);
        $size = filesize($absolutePath) ?: 0;
        $maxBytes = (int) config('services.telegram.max_document_mb', 49) * 1024 * 1024;

        if ($size > $maxBytes) {
            throw new RuntimeException('Backup file is too large for Telegram upload.');
        }

        $fileContents = file_get_contents($absolutePath);

        if ($fileContents === false) {
            throw new RuntimeException('Backup file could not be read.');
        }

        $response = Http::withoutVerifying()
            ->timeout((int) config('services.telegram.timeout', 120))
            ->retry(2, 1500)
            ->attach('document', $fileContents, $filename)
            ->post("https://api.telegram.org/bot{$token}/sendDocument", [
                'chat_id' => $chatId,
                'caption' => $this->caption($filename, $size),
                'disable_notification' => false,
            ]);

        if (! $response->successful() || $response->json('ok') !== true) {
            Log::warning('Telegram backup upload failed.', [
                'status' => $response->status(),
                'body' => $response->json('description') ?? $response->body(),
                'user_id' => $userId,
            ]);

            throw new RuntimeException('Telegram upload failed.');
        }

        Log::info('Backup uploaded to Telegram.', [
            'file' => $filename,
            'size' => $size,
            'user_id' => $userId,
        ]);
    }

    private function caption(string $filename, int $size): string
    {
        $sizeMb = number_format($size / 1024 / 1024, 2);

        return sprintf(
            "%s\n%s\n%s MB\n%s",
            config('backup.backup.name', config('app.name')),
            $filename,
            $sizeMb,
            now()->toDateTimeString()
        );
    }
}
