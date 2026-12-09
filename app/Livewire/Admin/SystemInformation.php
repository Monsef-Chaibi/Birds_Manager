<?php

namespace App\Livewire\Admin;

use App\Services\AdminDashboardMetrics;
use FilesystemIterator;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Number;
use Livewire\Attributes\Layout;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

#[Layout('layouts.admin')]
class SystemInformation extends AdminComponent
{
    public function render(AdminDashboardMetrics $metrics): View
    {
        $databaseSize = $this->databaseSize();
        $storageBytes = Cache::remember(
            'admin.system.storage_bytes',
            now()->addMinutes(10),
            fn (): int => $this->storageBytes(),
        );

        return view('livewire.admin.system-information', [
            'information' => [
                __('Laravel version') => app()->version(),
                __('PHP version') => PHP_VERSION,
                __('Database driver') => DB::connection()->getDriverName(),
                __('Database size') => $databaseSize === null ? __('Not available') : Number::fileSize($databaseSize),
                __('Storage usage') => Number::fileSize($storageBytes),
                __('Application environment') => app()->environment(),
                __('Last successful backup') => __('No in-app backup system is configured.'),
            ],
            'totals' => $metrics->totals(),
            'activeUsers' => DB::table('users')->where('is_active', true)->count(),
        ]);
    }

    private function databaseSize(): ?int
    {
        if (DB::connection()->getDriverName() !== 'sqlite') {
            return null;
        }

        $configuredPath = (string) config('database.connections.sqlite.database');

        if ($configuredPath === ':memory:') {
            return null;
        }

        $path = str_starts_with($configuredPath, DIRECTORY_SEPARATOR)
            ? $configuredPath
            : database_path($configuredPath);

        return is_file($path) ? filesize($path) ?: null : null;
    }

    private function storageBytes(): int
    {
        $directory = storage_path('app');

        if (! is_dir($directory)) {
            return 0;
        }

        $size = 0;
        $files = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($directory, FilesystemIterator::SKIP_DOTS),
        );

        foreach ($files as $file) {
            if ($file->isFile() && ! $file->isLink()) {
                $size += $file->getSize();
            }
        }

        return $size;
    }
}
