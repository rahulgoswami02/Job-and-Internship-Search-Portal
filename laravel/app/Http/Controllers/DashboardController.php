<?php

namespace App\Http\Controllers;

use App\Models\Application;
use App\Models\Job;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function show(Request $request): View
    {
        $user = $request->user();
        if ($user->role === 'company') {
            return view('dashboard.company', [
                'jobs' => Job::where('company_id', $user->id)->withCount('applications')->latest()->get(),
                'applications' => Application::whereHas('job', fn ($query) => $query->where('company_id', $user->id))
                    ->with(['job', 'student.profile'])->latest()->get(),
            ]);
        }

        return view('dashboard.student', [
            'applications' => $user->applications()->with('job')->latest()->get(),
        ]);
    }
}
