<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Inertia\Inertia;
use Spatie\Activitylog\Models\Activity;

class ActivityLogController extends Controller
{
    public function index()
    {
        // حماية الصفحة

       return Inertia::render('ActivityLog/Index', [
            'activities' => Activity::with('causer')
                ->latest()
                ->paginate(20),
        ]);
    }
}