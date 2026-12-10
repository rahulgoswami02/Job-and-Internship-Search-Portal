<?php

namespace App\Http\Controllers;

use App\Models\CompanyQuestion;
use App\Models\CompanyReview;
use App\Models\CompanyReviewVote;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ReviewController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q'));
        $companyQuery = User::where('role', 'company')
            ->with('profile')
            ->withCount(['jobs as open_job_count' => fn ($jobs) => $jobs->open()])
            ->withCount('companyReviews')
            ->withAvg('companyReviews', 'rating')
            ->orderBy('name');

        if ($search !== '') {
            $companyQuery->where(function ($builder) use ($search) {
                $builder->where('name', 'like', '%'.$search.'%')
                    ->orWhereHas('profile', fn ($profile) => $profile
                        ->where('company_name', 'like', '%'.$search.'%')
                        ->orWhere('location', 'like', '%'.$search.'%'));
            });
        }

        $companies = $companyQuery->paginate(20)->withQueryString();
        $selectedCompany = null;
        if ($request->query('company')) {
            $selectedCompany = User::where('role', 'company')->with('profile')
                ->withCount(['jobs as open_job_count' => fn ($jobs) => $jobs->open()])
                ->withCount('companyReviews')->withAvg('companyReviews', 'rating')
                ->find($request->query('company'));
        }
        $selectedCompany ??= $companies->first();

        $jobTitle = trim((string) $request->query('job_title'));
        $jobLocation = trim((string) $request->query('job_location'));
        $selectedJobs = $selectedCompany ? $selectedCompany->jobs()->open()
            ->when($jobTitle !== '', fn ($jobs) => $jobs->where('title', 'like', '%'.$jobTitle.'%'))
            ->when($jobLocation !== '', fn ($jobs) => $jobs->where('location', 'like', '%'.$jobLocation.'%'))
            ->latest()->paginate(10, ['*'], 'jobs_page')->withQueryString() : collect();
        $selectedSalaries = $selectedCompany
            ? $selectedCompany->jobs()->open()->whereNotNull('salary')->where('salary', '!=', '')->distinct()->limit(3)->pluck('salary')
            : collect();
        $reviewSort = $request->query('review_sort', 'newest');
        if (! in_array($reviewSort, ['newest', 'oldest', 'highest', 'lowest'], true)) {
            $reviewSort = 'newest';
        }
        $selectedReviews = $selectedCompany ? CompanyReview::with(['reviewer.profile', 'votes' => fn ($votes) => $votes
            ->when($request->user(), fn ($query) => $query->where('user_id', $request->user()->id), fn ($query) => $query->whereRaw('1 = 0'))])
            ->withCount([
                'votes as likes_count' => fn ($votes) => $votes->where('vote', 1),
                'votes as dislikes_count' => fn ($votes) => $votes->where('vote', -1),
            ])
            ->where('company_id', $selectedCompany->id)
            ->when($reviewSort === 'oldest', fn ($query) => $query->oldest())
            ->when($reviewSort === 'highest', fn ($query) => $query->orderByDesc('rating')->latest())
            ->when($reviewSort === 'lowest', fn ($query) => $query->orderBy('rating')->latest())
            ->when($reviewSort === 'newest', fn ($query) => $query->latest())
            ->paginate(10, ['*'], 'reviews_page')
            ->withQueryString() : collect();
        $detailedRatingAverages = $selectedCompany
            ? CompanyReview::where('company_id', $selectedCompany->id)->selectRaw(
                'AVG(work_life_balance) as work_life_balance, AVG(pay_benefits) as pay_benefits, AVG(job_security_advancement) as job_security_advancement, AVG(management) as management, AVG(culture) as culture'
            )->first()
            : null;
        $ratingDistribution = $selectedCompany
            ? CompanyReview::where('company_id', $selectedCompany->id)->selectRaw('rating, COUNT(*) as total')->groupBy('rating')->pluck('total', 'rating')
            : collect();
        $questionSearch = trim((string) $request->query('question_q'));
        $selectedQuestions = $selectedCompany
            ? CompanyQuestion::with(['asker.profile', 'answers.answerer.profile'])
                ->withCount('answers')
                ->where('company_id', $selectedCompany->id)
                ->when($questionSearch !== '', fn ($questions) => $questions->where(fn ($query) => $query
                    ->where('title', 'like', '%'.$questionSearch.'%')
                    ->orWhere('body', 'like', '%'.$questionSearch.'%')))
                ->latest()
                ->paginate(10, ['*'], 'questions_page')
                ->withQueryString()
            : collect();

        return view('reviews.index', [
            'companies' => $companies,
            'companyQuery' => $search,
            'selectedCompany' => $selectedCompany,
            'selectedJobs' => $selectedJobs,
            'selectedSalaries' => $selectedSalaries,
            'selectedReviews' => $selectedReviews,
            'reviewSort' => $reviewSort,
            'detailedRatingAverages' => $detailedRatingAverages,
            'ratingDistribution' => $ratingDistribution,
            'jobTitle' => $jobTitle,
            'jobLocation' => $jobLocation,
            'questionSearch' => $questionSearch,
            'selectedQuestions' => $selectedQuestions,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'rating' => ['required', 'integer', 'between:1,5'],
            'title' => ['required', 'string', 'max:120'],
            'body' => ['required', 'string', 'max:2000'],
            'work_life_balance' => ['required', 'integer', 'between:1,5'],
            'pay_benefits' => ['required', 'integer', 'between:1,5'],
            'job_security_advancement' => ['required', 'integer', 'between:1,5'],
            'management' => ['required', 'integer', 'between:1,5'],
            'culture' => ['required', 'integer', 'between:1,5'],
            'company_id' => [
                'required',
                Rule::exists('users', 'id')->where('role', 'company'),
                Rule::notIn([$request->user()->id]),
                Rule::unique('company_reviews', 'company_id')->where(fn ($query) => $query->where('reviewer_id', $request->user()->id)),
            ],
        ]);
        CompanyReview::create([...$data, 'reviewer_id' => $request->user()->id]);

        return redirect()->route('reviews', ['company' => $data['company_id'], 'tab' => 'reviews'])
            ->with('success', 'Your company review has been posted.');
    }

    public function vote(Request $request, CompanyReview $review): RedirectResponse
    {
        abort_if($review->reviewer_id === $request->user()->id, 403);
        $data = $request->validate(['vote' => ['required', 'integer', Rule::in([-1, 1])]]);
        $existingVote = CompanyReviewVote::where('company_review_id', $review->id)
            ->where('user_id', $request->user()->id)
            ->first();

        if ($existingVote && $existingVote->vote === (int) $data['vote']) {
            $existingVote->delete();
        } else {
            CompanyReviewVote::updateOrCreate(
                ['company_review_id' => $review->id, 'user_id' => $request->user()->id],
                ['vote' => $data['vote']],
            );
        }

        return redirect()->route('reviews', ['company' => $review->company_id, 'tab' => 'reviews']);
    }

    public function askQuestion(Request $request, User $company): RedirectResponse
    {
        abort_unless($company->role === 'company', 404);
        $data = $request->validate([
            'title' => ['required', 'string', 'max:160'],
            'body' => ['required', 'string', 'max:4000'],
        ]);
        $company->companyQuestions()->create([...$data, 'asker_id' => $request->user()->id]);

        return redirect()->route('reviews', ['company' => $company->id, 'tab' => 'questions']);
    }

    public function answerQuestion(Request $request, CompanyQuestion $question): RedirectResponse
    {
        $data = $request->validate(['body' => ['required', 'string', 'max:4000']]);
        $question->answers()->create([...$data, 'answerer_id' => $request->user()->id]);

        return redirect()->route('reviews', ['company' => $question->company_id, 'tab' => 'questions']);
    }
}
