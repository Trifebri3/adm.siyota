<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Hanya Admin aktif yang dapat mengelola user & mengirim undangan
        Gate::define('manage-users', function (User $user) {
            return $user->isAdmin() && $user->isActive();
        });

        // Semua user aktif (Admin, Direktur, Kepala Bidang, Project Officer, dll)
        // dapat membuat surat & TTD di ruang kerja masing-masing yang terisolasi
        Gate::define('access-signature', function (User $user) {
            return $user->isActive();
        });
    }
}
