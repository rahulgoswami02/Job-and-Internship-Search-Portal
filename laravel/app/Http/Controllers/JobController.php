<?php

namespace App\Http\Controllers;

use App\Models\Application;
use App\Models\ApplicationNotification;
use App\Models\Job;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class JobController extends Controller
{
    public function home(Request $request): View
    {
        $jobs = Job::open()->visibleTo($request->user())->with('company.profile')->latest()->limit(6)->get();
        $savedIds = $request->user()?->savedJobs()->pluck('portal_jobs.id')->all() ?? [];

        return view('home', [
            'jobs' => $jobs,
            'savedIds' => $savedIds,
            'suggestions' => $this->suggestions(),
        ]);
    }

    public function index(Request $request): View
    {
        $data = $request->validate([
            'q' => ['nullable', 'string', 'max:160'],
            'location' => ['nullable', 'string', 'max:120'],
            'type' => ['nullable', 'in:Job,Internship'],
        ]);
        $query = Job::open()->visibleTo($request->user())->with('company.profile');

        if (! empty($data['type'])) {
            $query->where('job_type', $data['type']);
        }
        $query = $this->applyLocationFilters($query, $data['location'] ?? '');
        $searchTerms = preg_split('/[\s,;]+/', trim($data['q'] ?? ''), -1, PREG_SPLIT_NO_EMPTY);
        foreach ($searchTerms as $term) {
            $query->where(function (Builder $builder) use ($term) {
                $builder->where('title', 'like', '%'.$term.'%')
                    ->orWhere('description', 'like', '%'.$term.'%')
                    ->orWhere('requirements', 'like', '%'.$term.'%')
                    ->orWhere('skills_required', 'like', '%'.$term.'%')
                    ->orWhere('salary', 'like', '%'.$term.'%')
                    ->orWhereHas('company', fn (Builder $company) => $company
                        ->where('name', 'like', '%'.$term.'%')
                        ->orWhereHas('profile', fn (Builder $profile) => $profile->where('company_name', 'like', '%'.$term.'%')));
            });
        }

        if (! empty($data['q'])) {
            $query->orderByRaw('CASE WHEN lower(title) = lower(?) THEN 0 WHEN lower(title) LIKE lower(?) THEN 1 ELSE 2 END', [$data['q'], '%'.$data['q'].'%']);
        }
        $query->latest('created_at')->latest('id');
        $matches = (clone $query)->count();
        $jobs = $query->paginate(10)->withQueryString();
        $recommended = collect();

        if ($matches === 0 || $jobs->count() < 10) {
            $base = Job::open()->visibleTo($request->user())->with('company.profile');
            if (! empty($data['type'])) {
                $base->where('job_type', $data['type']);
            }
            $locationMatches = $this->applyLocationFilters(clone $base, $data['location'] ?? '');
            $pools = [$locationMatches];
            if ($matches === 0 && ! empty($data['q'])) {
                $closestTitle = $this->closestTitle($locationMatches, $data['q']);
                if ($closestTitle) {
                    $pools[] = (clone $locationMatches)->where('title', $closestTitle);
                }
            }
            $pools[] = $base;
            $locationOnly = $this->applyLocationFilters(
                Job::open()->visibleTo($request->user())->with('company.profile'),
                $data['location'] ?? '',
            );
            $pools[] = $locationOnly;
            $pools[] = Job::open()->visibleTo($request->user())->with('company.profile');
            $seen = $jobs->getCollection()->pluck('id')->all();
            foreach ($pools as $pool) {
                if ($recommended->count() >= 10 - $jobs->count()) {
                    break;
                }
                $remaining = 10 - $jobs->count() - $recommended->count();
                $items = $pool->whereNotIn('portal_jobs.id', array_merge($seen, $recommended->pluck('id')->all()))
                    ->latest('created_at')->latest('id')->limit($remaining)->get();
                $recommended = $recommended->concat($items);
            }
        }

        return view('jobs.index', [
            'jobs' => $jobs,
            'recommendedJobs' => $recommended,
            'matchCount' => $matches,
            'q' => $data['q'] ?? '',
            'kind' => $data['type'] ?? '',
            'location' => $data['location'] ?? '',
            'savedIds' => $request->user()?->savedJobs()->pluck('portal_jobs.id')->all() ?? [],
            'suggestions' => $this->suggestions(),
            'hasActiveJobs' => Job::open()->exists(),
        ]);
    }

    public function show(Job $job): View
    {
        abort_unless($job->is_active && (! $job->last_date || $job->last_date->isToday() || $job->last_date->isFuture()), 404);
        $job->load('company.profile');

        return view('jobs.show', [
            'job' => $job,
            'applied' => auth()->check() && $job->applications()->where('student_id', auth()->id())->exists(),
        ]);
    }

    public function skillCheck(Request $request, Job $job): View
    {
        $this->requireRole('student');
        abort_unless($job->is_active && (! $job->last_date || $job->last_date->isToday() || $job->last_date->isFuture()), 404);

        $requiredSkills = $this->parseSkills($job->skills_required ?? '');
        $profileSkills = $this->parseSkills($request->user()->profile?->skills ?? '');
        $normalizedProfileSkills = array_map(fn (string $skill) => mb_strtolower($skill), $profileSkills);
        $matchedSkills = array_values(array_filter(
            $requiredSkills,
            fn (string $skill) => in_array(mb_strtolower($skill), $normalizedProfileSkills, true),
        ));
        $missingSkills = array_values(array_filter(
            $requiredSkills,
            fn (string $skill) => ! in_array(mb_strtolower($skill), $normalizedProfileSkills, true),
        ));

        return view('jobs.skills', [
            'job' => $job->load('company.profile'),
            'requiredSkills' => $requiredSkills,
            'matchedSkills' => $matchedSkills,
            'missingSkills' => $missingSkills,
            'matchPercentage' => $requiredSkills
                ? (int) round(count($matchedSkills) / count($requiredSkills) * 100)
                : null,
        ]);
    }

    public function create(): View
    {
        $this->requireRole('company');

        return view('jobs.form', ['job' => new Job]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->requireRole('company');
        $request->user()->jobs()->create($this->validateJob($request));

        return redirect()->route('dashboard')->with('success', 'Opportunity posted.');
    }

    public function edit(Job $job): View
    {
        $this->authorizeCompanyJob($job);

        return view('jobs.form', compact('job'));
    }

    public function update(Request $request, Job $job): RedirectResponse
    {
        $this->authorizeCompanyJob($job);
        $job->update($this->validateJob($request));

        return redirect()->route('dashboard')->with('success', 'Opportunity updated.');
    }

    public function destroy(Job $job): RedirectResponse
    {
        $this->authorizeCompanyJob($job);
        $job->delete();

        return redirect()->route('dashboard')->with('success', 'Opportunity deleted.');
    }

    public function apply(Request $request, Job $job): RedirectResponse|View
    {
        $this->requireRole('student');
        abort_unless($job->is_active && (! $job->last_date || $job->last_date->isToday() || $job->last_date->isFuture()), 404);
        $existing = $job->applications()->where('student_id', $request->user()->id)->exists();
        if ($existing) {
            return redirect()->route('dashboard')->with('info', 'You have already applied for this opportunity.');
        }
        if ($request->isMethod('post')) {
            $data = $request->validate(['cover_letter' => ['nullable', 'string', 'max:10000']]);
            DB::transaction(fn () => Application::create([
                'job_id' => $job->id,
                'student_id' => $request->user()->id,
                'cover_letter' => $data['cover_letter'] ?? '',
            ]));

            return redirect()->route('dashboard')->with('success', $job->is_demo
                ? 'Demo application saved; it was not sent to a real employer.'
                : 'Application submitted.');
        }

        return view('jobs.apply', compact('job'));
    }

    public function updateApplication(Request $request, Application $application): RedirectResponse
    {
        $this->requireRole('company');
        abort_unless($application->job->company_id === $request->user()->id, 404);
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

        return redirect()->route('dashboard')->with('success', 'Application status updated.');
    }

    public function toggleSaved(Request $request, Job $job): RedirectResponse
    {
        $request->user()->savedJobs()->toggle($job->id);

        return $this->safeBack($request, 'saved-jobs')->with('success', 'Saved jobs updated.');
    }

    public function toggleHidden(Request $request, Job $job): RedirectResponse
    {
        $request->user()->hiddenJobs()->toggle($job->id);

        return $this->safeBack($request, 'home')->with('success', 'Job recommendations updated.');
    }

    public function saved(Request $request): View
    {
        $jobs = $request->user()->savedJobs()->with('company.profile')->where('is_active', true)->latest('saved_jobs.created_at')->paginate(10);

        return view('jobs.collection', ['jobs' => $jobs, 'heading' => 'Saved jobs', 'savedIds' => $jobs->getCollection()->pluck('id')->all()]);
    }

    public function hidden(Request $request): View
    {
        $jobs = $request->user()->hiddenJobs()->with('company.profile')->latest('hidden_jobs.created_at')->paginate(10);

        return view('jobs.collection', [
            'jobs' => $jobs,
            'heading' => 'Hidden jobs',
            'savedIds' => [],
            'hiddenIds' => $jobs->getCollection()->pluck('id')->all(),
        ]);
    }

    public function salaryGuide(): View
    {
        $jobs = Job::open()->whereNotNull('salary')->where('salary', '!=', '')->with('company.profile')->latest()->paginate(20);

        return view('salary-guide', compact('jobs'));
    }

    private function validateJob(Request $request): array
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:160'],
            'job_type' => ['required', 'in:Job,Internship'],
            'description' => ['required', 'string'],
            'requirements' => ['nullable', 'string'],
            'skills_required' => ['nullable', 'string', 'max:250'],
            'location' => ['required', 'string', 'max:120'],
            'salary' => ['nullable', 'string', 'max:80'],
            'business_unit' => ['nullable', 'string', 'max:160'],
            'job_role' => ['nullable', 'string', 'max:160'],
            'external_apply_url' => ['nullable', 'url', 'max:255'],
            'last_date' => ['nullable', 'date', 'after_or_equal:today'],
        ]);
        $data['is_active'] = $request->boolean('is_active');

        return $data;
    }

    private function parseSkills(string $skills): array
    {
        $uniqueSkills = [];
        foreach (preg_split('/[,;\n\r|]+/', $skills, -1, PREG_SPLIT_NO_EMPTY) as $skill) {
            $skill = trim($skill);
            $key = mb_strtolower($skill);
            if ($skill !== '' && ! isset($uniqueSkills[$key])) {
                $uniqueSkills[$key] = $skill;
            }
        }

        return array_values($uniqueSkills);
    }

    private function requireRole(string $role): void
    {
        abort_unless(auth()->check() && auth()->user()->role === $role, 403);
    }

    private function authorizeCompanyJob(Job $job): void
    {
        abort_unless(auth()->check() && auth()->user()->role === 'company' && $job->company_id === auth()->id(), 404);
    }

    private function safeBack(Request $request, string $fallback): RedirectResponse
    {
        $back = $request->input('next', $request->headers->get('referer'));
        $host = $back ? parse_url($back, PHP_URL_HOST) : null;
        if ($back && (! $host || $host === $request->getHost())) {
            return redirect()->to($back);
        }

        return redirect()->route($fallback);
    }

    private function suggestions(): array
    {
        return Job::open()->select('title')->distinct()->limit(10)->pluck('title')
            ->merge(Job::open()->whereHas('company.profile', fn (Builder $query) => $query->whereNotNull('company_name')->where('company_name', '!=', ''))
                ->with('company.profile')->get()->pluck('company.profile.company_name')->unique()->take(8))
            ->filter()->unique()->values()->all();
    }

    private function applyLocationFilters(Builder $query, string $location): Builder
    {
        foreach (preg_split('/[\s,;]+/', trim($location), -1, PREG_SPLIT_NO_EMPTY) as $term) {
            $query->where(fn (Builder $builder) => $builder
                ->where('location', 'like', '%'.$term.'%')
                ->orWhereHas('company.profile', fn (Builder $profile) => $profile->where('location', 'like', '%'.$term.'%')));
        }

        return $query;
    }

    private function closestTitle(Builder $jobs, string $query): ?string
    {
        $normalized = preg_replace('/[^a-z0-9]/', '', mb_strtolower($query));
        if (mb_strlen($normalized) < 4) {
            return null;
        }
        $best = null;
        $bestScore = 0.0;
        foreach ((clone $jobs)->select('title')->distinct()->limit(2000)->pluck('title') as $title) {
            similar_text($normalized, preg_replace('/[^a-z0-9]/', '', mb_strtolower($title)), $score);
            if ($score > $bestScore) {
                $best = $title;
                $bestScore = $score;
            }
        }

        return $bestScore >= 72 ? $best : null;
    }
}
