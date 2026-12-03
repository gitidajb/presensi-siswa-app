<?php

namespace App\Providers;

use App\Support\Rbac;
use Carbon\Carbon;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Carbon::setLocale('id');

        // Disk "google": Flysystem Google Drive memakai token OAuth yang sudah tersimpan (GoogleDriveService).
        // Dipakai dengan MEDIA_DISK=google; disk dibuat lazy, jadi Drive baru dihubungi saat benar-benar dipakai.
        Storage::extend('google', function ($app, array $config) {
            $adapter    = new \Masbug\Flysystem\GoogleDriveAdapter(
                $app->make(\App\Services\GoogleDriveService::class)->drive(),
                $config['root'] ?? 'root'
            );
            $filesystem = new \League\Flysystem\Filesystem($adapter, Arr::only($config, ['visibility', 'directory_visibility']));

            return new \Illuminate\Filesystem\FilesystemAdapter($filesystem, $adapter, $config);
        });

        // RBAC: Administrator / role utama lolos semua pengecekan permission
        Gate::before(fn ($user) => Rbac::isSuper($user) ? true : null);

        // @canDo('create') ... @endcanDo  -> cek permission modul pada route yang sedang dibuka
        // @canDo('edit', 'sys.users')     -> cek permission modul tertentu
        Blade::if('canDo', fn (string $action, ?string $module = null) => Rbac::can($action, $module));
    }
}