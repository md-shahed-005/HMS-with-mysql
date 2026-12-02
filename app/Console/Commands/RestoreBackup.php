<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Process;
use ZipArchive;

class RestoreBackup extends Command
{
    protected $signature = 'backup:restore {file : zip name inside storage/app/<APP_NAME>/} {--force}';
    protected $description = 'Restore the database from a spatie/laravel-backup zip (MySQL/MariaDB)';

    public function handle(): int
    {
        $zipPath = storage_path('app/private/' . config('backup.backup.name') . '/' . basename($this->argument('file')));
        if (! is_file($zipPath)) {
            $zipPath = storage_path('app/' . config('backup.backup.name') . '/' . basename($this->argument('file')));
        }
        if (! is_file($zipPath)) {
            $this->error("Backup not found: {$zipPath}");
            return self::FAILURE;
        }

        if (! $this->option('force') && ! $this->confirm('This OVERWRITES the current database. Continue?')) {
            return self::FAILURE;
        }

        $tmp = storage_path('app/restore-tmp');
        @mkdir($tmp, 0775, true);

        $zip = new ZipArchive();
        $zip->open($zipPath);
        $zip->extractTo($tmp);
        $zip->close();

        $sql = collect(new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($tmp, \FilesystemIterator::SKIP_DOTS)))
            ->first(fn ($f) => str_ends_with($f->getFilename(), '.sql'));

        if (! $sql) {
            $this->error('No .sql dump found in the archive.');
            return self::FAILURE;
        }

        $c = config('database.connections.' . config('database.default'));
        // DEPLOY NOTE (Laragon): put mysql.exe on PATH or replace 'mysql' with the full path.
        $result = Process::timeout(900)->run([
            'mysql', "-h{$c['host']}", "-P{$c['port']}", "-u{$c['username']}", "-p{$c['password']}",
            $c['database'], '-e', 'source ' . $sql->getPathname(),
        ]);

        \Illuminate\Support\Facades\File::deleteDirectory($tmp);

        $result->successful() ? $this->info('Database restored.') : $this->error($result->errorOutput());

        return $result->successful() ? self::SUCCESS : self::FAILURE;
    }
}