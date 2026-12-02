<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;

class BackupController extends Controller
{
    private function dir(): string
    {
        return config('backup.backup.name');
    }

    public function index()
    {
        Gate::authorize('backups.manage');

        $disk = Storage::disk('local');
        $files = collect($disk->files($this->dir()))
            ->filter(fn ($f) => str_ends_with($f, '.zip'))
            ->map(fn ($f) => ['name' => basename($f), 'size' => round($disk->size($f) / 1048576, 2), 'date' => date('Y-m-d H:i', $disk->lastModified($f))])
            ->sortByDesc('date')->values();

        return view('admin.backups.index', compact('files'));
    }

    public function run()
    {
        Gate::authorize('backups.manage');
        Artisan::call('backup:run', ['--only-db' => true]);
        activity('backup')->causedBy(auth()->user())->log('Database backup created');

        return back()->with('status', 'Backup created.');
    }

    public function download(string $file)
    {
        Gate::authorize('backups.manage');
        $path = $this->dir() . '/' . basename($file); // basename() blocks path traversal
        abort_unless(Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->download($path);
    }
}