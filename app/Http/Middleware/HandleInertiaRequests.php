<?php

namespace App\Http\Middleware;
use App\Settings\GeneralSettings; // <-- 1. إضافة هذا السطر
use Illuminate\Http\Request;
use Inertia\Middleware;
use Spatie\Permission\Models\Permission; // <-- إضافة هذا السطر

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that is loaded on the first page visit.
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determine the current asset version.
     */
    public function version(Request $request): string|null
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        return array_merge(parent::share($request), [
            'auth' => function () use ($request) {
                if (!$request->user()) {
                    return null;
                }

                $can = $request->user()->hasRole('Super Admin')
                    ? Permission::all()->pluck('name') // إذا كان مدير، أعطه كل الصلاحيات
                    : $request->user()->getAllPermissions()->pluck('name'); // وإلا، أعطه صلاحياته فقط

                return [
                    'user' => $request->user(),
                    'can' => $can,
                ];
            },
            'flash' => [
                'success' => fn () => $request->session()->get('success'),
                'error' => fn () => $request->session()->get('error'),
            ],
             // --- 2. الجزء الجديد ---
            'settings' => fn () => app(GeneralSettings::class)->toArray(),
            // --- نهاية الجزء الجديد ---
        ]);
    }
}