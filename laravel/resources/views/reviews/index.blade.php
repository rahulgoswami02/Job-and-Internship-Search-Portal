@extends('layouts.app')
@section('title', 'Company reviews | Job and Internship')
@section('content')
<section class="company-directory">
  <header class="company-search-head">
    <div><span class="auth-kicker">COMPANY REVIEWS</span><h1>Find a company you will love</h1></div>
    <form class="company-search" method="get">
      <input type="search" name="q" value="{{ $companyQuery }}" placeholder="Company name or location" aria-label="Company name or location">
      <button type="submit">Search</button>
    </form>
  </header>
  <div class="company-directory-layout">
    <aside class="company-list">
      <div class="company-list-head"><strong>Companies</strong><span>{{ $companies->total() }} results</span></div>
      @foreach($companies as $company)
        @php($companyName = $company->profile?->company_name ?: $company->name)
        <a class="company-list-item {{ $selectedCompany && $selectedCompany->id === $company->id ? 'active' : '' }}" href="{{ route('reviews', ['q' => $companyQuery, 'company' => $company->id]) }}">
          @if($company->profile?->company_logo_path)
            <img class="company-avatar company-avatar-image" src="{{ Storage::disk('public')->url($company->profile->company_logo_path) }}" alt="{{ $companyName }} logo">
          @else
            <span class="company-avatar">{{ mb_strtoupper(mb_substr($companyName, 0, 1)) }}</span>
          @endif
          <span class="company-list-copy"><strong>{{ $companyName }}</strong><span>{{ $company->company_reviews_avg_rating ? '★ '.number_format($company->company_reviews_avg_rating, 1).' ' : 'No ratings yet · ' }}{{ $company->company_reviews_count }} review{{ $company->company_reviews_count === 1 ? '' : 's' }}</span></span>
          <span class="company-arrow">›</span>
        </a>
      @endforeach
      @if($companies->isEmpty())<div class="company-empty">No companies match your search.</div>@endif
      @if($companies->hasPages())<nav class="company-pagination">{{ $companies->withQueryString()->links() }}</nav>@endif
    </aside>

    @if($selectedCompany)
      @php($companyName = $selectedCompany->profile?->company_name ?: $selectedCompany->name)
      <article class="company-profile">
        <div class="company-profile-head">
          @if($selectedCompany->profile?->company_logo_path)
            <img class="company-profile-logo company-profile-logo-image" src="{{ Storage::disk('public')->url($selectedCompany->profile->company_logo_path) }}" alt="{{ $companyName }} logo">
          @else
            <span class="company-profile-logo">{{ mb_strtoupper(mb_substr($companyName, 0, 1)) }}</span>
          @endif
          <div class="company-profile-title">
            <h2>{{ $companyName }}</h2>
            <p>
              @if($selectedCompany->company_reviews_count)
                <strong>{{ number_format($selectedCompany->company_reviews_avg_rating, 1) }}</strong> ★
                <span>{{ number_format($selectedCompany->company_reviews_count) }} employee review{{ $selectedCompany->company_reviews_count === 1 ? '' : 's' }}</span>
              @else
                <strong>New</strong><span>No employee reviews yet</span>
              @endif
            </p>
          </div>
          @if(auth()->check() && auth()->id() !== $selectedCompany->id)
            <a class="company-review-button" href="#write-review">Write a review</a>
          @endif
        </div>
        <nav class="company-tabs" aria-label="Company sections">
          <a href="#about">Snapshot</a>
          <a href="#jobs">Jobs <small>{{ $selectedCompany->open_job_count }}</small></a>
          <a href="#reviews">Reviews <small>{{ $selectedCompany->company_reviews_count }}</small></a>
          <a href="#questions">Questions <small>{{ $selectedQuestions->total() }}</small></a>
        </nav>

        <section class="company-about" id="about">
          <h3>Company snapshot</h3>
          <div class="company-facts">
            <div class="company-fact-ceo">
              <span>CEO</span><strong>{{ $selectedCompany->profile?->ceo_name ?: 'Not provided' }}</strong>
              <small>CEO approval rating</small>
              <b>{{ $selectedCompany->profile?->ceo_approval_rating !== null ? $selectedCompany->profile->ceo_approval_rating.'%' : 'Not provided' }}</b>
            </div>
            <div><span>Founded</span><strong>{{ $selectedCompany->profile?->founded_year ?: 'Not provided' }}</strong></div>
            <div><span>Company size</span><strong>{{ $selectedCompany->profile?->company_size ?: 'Not provided' }}</strong></div>
            <div><span>Annual revenue</span><strong>{{ $selectedCompany->profile?->annual_revenue ?: 'Not provided' }}</strong></div>
            <div><span>Industry</span><strong>{{ $selectedCompany->profile?->industry ?: 'Not provided' }}</strong></div>
            <div><span>Headquarters</span><strong>{{ $selectedCompany->profile?->location ?: 'Not provided' }}</strong></div>
            <div><span>Open jobs</span><strong>{{ $selectedCompany->open_job_count }}</strong></div>
            <div><span>Official website</span>
              @if($selectedCompany->profile?->website)<strong><a href="{{ $selectedCompany->profile->website }}" target="_blank" rel="noopener noreferrer">{{ parse_url($selectedCompany->profile->website, PHP_URL_HOST) ?: 'Visit website' }} ↗</a></strong>
              @else<strong>Not provided</strong>@endif
            </div>
          </div>
          @if($selectedCompany->profile?->summary)<p class="company-summary">{{ $selectedCompany->profile->summary }}</p>@endif
        </section>

        <section class="company-section" id="jobs">
          <div class="company-section-head"><h3>Company jobs</h3><span>{{ $selectedJobs->total() }} open job{{ $selectedJobs->total() === 1 ? '' : 's' }}</span></div>
          <form class="company-job-search" method="get" action="{{ route('reviews') }}#jobs">
            <input type="hidden" name="company" value="{{ $selectedCompany->id }}">
            <label>Job title<input type="search" name="job_title" value="{{ $jobTitle }}" placeholder="Search job title"></label>
            <label>Location<input type="search" name="job_location" value="{{ $jobLocation }}" placeholder="City or location"></label>
            <button type="submit">Find jobs</button>
          </form>
          <div class="company-open-jobs">
            @forelse($selectedJobs as $job)
              <article class="company-open-job">
                <div class="company-open-job-heading">
                  <div><span class="company-job-type">{{ $job->job_type }}</span><h4>{{ $job->title }}</h4><p>{{ $companyName }} · {{ $job->location }}</p></div>
                  @if($job->external_apply_url || $selectedCompany->profile?->website)
                    <a class="apply-button" href="{{ $job->external_apply_url ?: $selectedCompany->profile->website }}" target="_blank" rel="noopener noreferrer">{{ $job->external_apply_url ? 'Apply on company site' : 'Visit company website' }} ↗</a>
                  @else
                    <a class="apply-button" href="{{ route('jobs.show', $job) }}">View job</a>
                  @endif
                </div>
                <div class="company-job-details">
                  @if($job->business_unit)<p><strong>Business unit</strong>{{ $job->business_unit }}</p>@endif
                  @if($job->job_role)<p><strong>Job role</strong>{{ $job->job_role }}</p>@endif
                  @if($job->salary)<p><strong>Salary</strong>{{ $job->salary }}</p>@endif
                  <details><summary>Full job description</summary><div>{{ $job->description }}</div>@if($job->requirements)<p><strong>Requirements:</strong> {{ $job->requirements }}</p>@endif</details>
                </div>
              </article>
            @empty
              <p class="company-muted">No open jobs match these filters.</p>
            @endforelse
          </div>
          @if($selectedJobs->hasPages())<nav class="company-pagination">{{ $selectedJobs->fragment('jobs')->links() }}</nav>@endif
        </section>

        <section class="company-section" id="salaries">
          <h3>Salary information</h3>
          <div class="company-salary-grid">
            @forelse($selectedSalaries as $salary)<div><span>Employer-listed pay</span><strong>{{ $salary }}</strong></div>@empty<p class="company-muted">Salary information will appear as roles are added.</p>@endforelse
          </div>
        </section>

        <section class="company-section" id="reviews">
          <div class="company-section-head"><h3>Employee reviews</h3><span>{{ number_format($selectedCompany->company_reviews_count) }} total</span></div>
          <div class="company-review-layout">
            <aside class="company-rating-summary">
              <div class="company-rating-overall">{{ $selectedCompany->company_reviews_count ? number_format($selectedCompany->company_reviews_avg_rating, 1) : '—' }} <span>★</span></div>
              <p>Overall rating from {{ $selectedCompany->company_reviews_count }} review{{ $selectedCompany->company_reviews_count === 1 ? '' : 's' }}</p>
              <div class="company-rating-bars">
                @for($rating = 5; $rating >= 1; $rating--)
                  @php($ratingCount = (int) ($ratingDistribution[$rating] ?? 0))
                  <div><span>{{ $rating }} ★</span><i><b style="width: {{ $selectedCompany->company_reviews_count ? round($ratingCount * 100 / $selectedCompany->company_reviews_count) : 0 }}%"></b></i><small>{{ $ratingCount }}</small></div>
                @endfor
              </div>
              <h4>Detailed ratings</h4>
              @foreach(['work_life_balance' => 'Work-life balance', 'pay_benefits' => 'Pay and benefits', 'job_security_advancement' => 'Job security and career advancement', 'management' => 'Management', 'culture' => 'Company culture'] as $ratingField => $ratingLabel)
                <div class="company-detail-rating"><span>{{ $ratingLabel }}</span><strong>{{ $detailedRatingAverages?->$ratingField ? number_format($detailedRatingAverages->$ratingField, 1).' ★' : '—' }}</strong></div>
              @endforeach
            </aside>
            <div class="company-review-results">
              <div class="company-review-sort"><strong>{{ number_format($selectedCompany->company_reviews_count) }} reviews</strong>
                <form method="get" action="{{ route('reviews') }}#reviews">
                  <input type="hidden" name="company" value="{{ $selectedCompany->id }}">
                  <label for="review_sort">Sort</label>
                  <select id="review_sort" name="review_sort" onchange="this.form.submit()">
                    <option value="newest" @selected($reviewSort === 'newest')>Newest</option>
                    <option value="oldest" @selected($reviewSort === 'oldest')>Oldest</option>
                    <option value="highest" @selected($reviewSort === 'highest')>Highest rated</option>
                    <option value="lowest" @selected($reviewSort === 'lowest')>Lowest rated</option>
                  </select>
                </form>
              </div>
              @forelse($selectedReviews as $review)
                <article class="company-review">
                  <div class="company-review-title"><strong>{{ str_repeat('★', $review->rating) }}{{ str_repeat('☆', 5 - $review->rating) }}</strong><small>{{ $review->created_at->format('F j, Y') }}</small></div>
                  <h4>{{ $review->title }}</h4>
                  <p class="company-review-author">{{ $review->reviewer->profile?->full_name ?: $review->reviewer->name }}</p>
                  <p>{{ $review->body }}</p>
                  <div class="company-review-votes">
                    @auth
                        @if($review->reviewer_id !== auth()->id())
                        <form method="post" action="{{ route('reviews.vote', $review) }}">@csrf<input type="hidden" name="vote" value="1"><button type="submit" class="{{ $review->votes->first()?->vote === 1 ? 'active' : '' }}" aria-label="Like review">👍 <span>{{ $review->likes_count }}</span></button></form>
                        <form method="post" action="{{ route('reviews.vote', $review) }}">@csrf<input type="hidden" name="vote" value="-1"><button type="submit" class="{{ $review->votes->first()?->vote === -1 ? 'active' : '' }}" aria-label="Dislike review">👎 <span>{{ $review->dislikes_count }}</span></button></form>
                      @else
                        <span>👍 {{ $review->likes_count }}</span><span>👎 {{ $review->dislikes_count }}</span>
                      @endif
                    @else
                      <span>👍 {{ $review->likes_count }}</span><span>👎 {{ $review->dislikes_count }}</span><a href="{{ route('login') }}">Log in to react</a>
                    @endauth
                  </div>
                </article>
              @empty
                <p class="company-muted">No employee reviews yet. Be the first to share your experience.</p>
              @endforelse
              @if($selectedReviews->hasPages())<nav class="company-pagination">{{ $selectedReviews->fragment('reviews')->links() }}</nav>@endif
            </div>
          </div>
        </section>

        <section class="company-section" id="questions">
          <div class="company-section-head"><h3>Employee questions and answers</h3><span>{{ $selectedQuestions->total() }} question{{ $selectedQuestions->total() === 1 ? '' : 's' }}</span></div>
          <form class="company-question-search" method="get" action="{{ route('reviews') }}#questions">
            <input type="hidden" name="company" value="{{ $selectedCompany->id }}">
            <input type="search" name="question_q" value="{{ $questionSearch }}" placeholder="Search questions by keyword" aria-label="Search questions by keyword">
            <button type="submit">Search</button>
          </form>
          @auth
            <form class="company-question-form auth-form" method="post" action="{{ route('reviews.questions.store', $selectedCompany) }}">@csrf
              <h4>Ask a question about {{ $companyName }}</h4>
              <label for="question_title">Question</label><input id="question_title" name="title" maxlength="160" value="{{ old('title') }}" required>
              <label for="question_body">Add details</label><textarea id="question_body" name="body" rows="3" maxlength="4000" required>{{ old('body') }}</textarea>
              <button class="auth-submit" type="submit">Ask question</button>
            </form>
          @else<p><a href="{{ route('login') }}">Log in</a> to ask or answer a question.</p>@endauth
          <div class="company-questions">
            @forelse($selectedQuestions as $question)
              <article class="company-question">
                <h4>{{ $question->title }}</h4>
                <p>{{ $question->body }}</p>
                <small>Asked by {{ $question->asker->profile?->full_name ?: $question->asker->name }} · {{ $question->created_at->format('M j, Y') }} · {{ $question->answers_count }} answer{{ $question->answers_count === 1 ? '' : 's' }}</small>
                <div class="company-answers">
                  @foreach($question->answers as $answer)
                    <article><p>{{ $answer->body }}</p><small>{{ $answer->answerer->profile?->full_name ?: $answer->answerer->name }} · {{ $answer->created_at->format('M j, Y') }}</small></article>
                  @endforeach
                </div>
                @auth
                  <form class="company-answer-form" method="post" action="{{ route('reviews.answers.store', $question) }}">@csrf
                    <label class="sr-only" for="answer-{{ $question->id }}">Your answer</label>
                    <textarea id="answer-{{ $question->id }}" name="body" rows="2" maxlength="4000" placeholder="Share an answer" required></textarea>
                    <button type="submit">Answer</button>
                  </form>
                @endauth
              </article>
            @empty<p class="company-muted">No questions yet. Ask the first question about this company.</p>@endforelse
          </div>
          @if($selectedQuestions->hasPages())<nav class="company-pagination">{{ $selectedQuestions->fragment('questions')->links() }}</nav>@endif
        </section>
      </article>
    @else
      <div class="company-profile company-empty-profile"><h2>No companies found</h2><p>Try searching for a different company name.</p></div>
    @endif
  </div>
</section>

@if($selectedCompany)
<section class="company-review-form" id="write-review">
  <h2>Write an employee review</h2>
  @auth
    @if(auth()->id() !== $selectedCompany->id)
      <form method="post" action="{{ route('reviews.store') }}" class="auth-form">@csrf
        <input type="hidden" name="company_id" value="{{ $selectedCompany->id }}">
        <p><label for="rating">Overall rating</label><select id="rating" name="rating" required><option value="">Choose 1–5 stars</option>@for($rating=5;$rating>=1;$rating--)<option value="{{ $rating }}" @selected(old('rating') == $rating)>{{ $rating }} / 5 · {{ str_repeat('★', $rating) }}</option>@endfor</select></p>
        @foreach(['work_life_balance' => 'Work-life balance', 'pay_benefits' => 'Pay and benefits', 'job_security_advancement' => 'Job security and career advancement', 'management' => 'Management', 'culture' => 'Company culture'] as $field => $label)
          <p><label for="{{ $field }}">{{ $label }}</label><select id="{{ $field }}" name="{{ $field }}" required><option value="">Choose 1–5 stars</option>@for($rating=5;$rating>=1;$rating--)<option value="{{ $rating }}" @selected(old($field) == $rating)>{{ $rating }} / 5 · {{ str_repeat('★', $rating) }}</option>@endfor</select></p>
        @endforeach
        <p><label for="title">Review title</label><input id="title" name="title" maxlength="120" value="{{ old('title') }}" required></p>
        <p><label for="body">Detailed review</label><textarea id="body" name="body" rows="5" maxlength="2000" required>{{ old('body') }}</textarea></p>
        <button class="auth-submit" type="submit">Post review</button>
      </form>
    @else<p>Use another account to submit an employee review for your own company.</p>@endif
  @else<p><a href="{{ route('login') }}">Log in</a> to review this company.</p>@endauth
</section>
@endif
@endsection
