<?php

namespace App\Providers;

use Illuminate\Support\Facades\Gate; // <-- 1. إضافة هذا السطر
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
        // --- الجزء الجديد والحاسم ---
        // هذا الكود يتم تنفيذه قبل أي تحقق من الصلاحيات
        // إذا كان المستخدم يمتلك دور 'Super Admin'، فإنه يعيد true (مسموح له)
        // ويتوقف عن التحقق من أي صلاحيات أخرى.
        Gate::before(function ($user, $ability) {
            return $user->hasRole('Super Admin') ? true : null;
        });
        // --- نهاية الجزء الجديد ---
    }
}