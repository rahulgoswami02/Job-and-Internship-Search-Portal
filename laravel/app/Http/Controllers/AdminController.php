<?php

namespace App\Http\Controllers;

use App\Models\Application;
use App\Models\ApplicationNotification;
use App\Models\CompanyReview;
use App\Models\Job;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AdminController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorizeAdmin($request);

        return view('admin.dashboard', [
            'users' => User::with('profile')->latest()->paginate(20, ['*'], 'users'),
            'jobs' => Job::with('company')->latest()->paginate(20, ['*'], 'jobs'),
            'applications' => Application::with(['student', 'job'])->latest()->paginate(20, ['*'], 'applications'),
            'reviews' => CompanyReview::with(['company', 'reviewer'])->latest()->paginate(20, ['*'], 'reviews'),
        ]);
    }

    public function destroyJob(Request $request, Job $job): RedirectResponse
    {
        $this->authorizeAdmin($request);
        $job->delete();

        return redirect()->route('admin.dashboard')->with('success', 'Job listing deleted.');
    }

    public function updateApplication(Request $request, Application $application): RedirectResponse
    {
        $this->authorizeAdmin($request);
        $data = $request->validate(['status' => ['required', 'in:Pending,Shortlisted,Accepted,Rejected']]);
        if ($application->status !== $data['status']) {
            DB::transaction(function () use ($application, $data) {
                $application->update(['status' => $data['status']]);
                ApplicationNotification::create([
                    'recipient_id' => $application->student_id,
                    'application_id' => $application->id,
                    'text' => "Your application for {$application->job->title} is now ".strtolower($data['status']).'.',
                ]);
            });
        }

        return redirect()->route('admin.dashboard')->with('success', 'Application status updated.');
    }

    private function authorizeAdmin(Request $request): void
    {
        abort_unless($request->user()?->is_admin, 403);
    }
}
