<?php

namespace App\Providers;

use App\Services\ArchiveBackup;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class LaravelBackupPanelServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Gate::define('viewLaravelBackupPanel', function ($user) {
            return $user->active === 1 && (ArchiveBackup::direct($user) || in_array((string) $user->getKey(), array_merge(
                config('archive_backup.operators'), config('archive_backup.approvers')
            ), true)) && $user->allUniversities() && ! $user->universities()->exists();
        });
    }
}
