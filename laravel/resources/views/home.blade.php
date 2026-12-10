@extends('layouts.app')
@section('title', 'Job and Internship | Find your next job')
@section('content')
<section class="search-shell">
    <form class="search-bar" method="get" action="{{ route('jobs.index') }}">
        <div class="search-field"><span class="search-icon">⌕</span><input name="q" type="search" list="job-suggestions" placeholder="Job title, keywords, or company" aria-label="Job title, keywords, or company"><datalist id="job-suggestions">@foreach($suggestions as $suggestion)<option value="{{ $suggestion }}">@endforeach</datalist></div>
        <div class="search-divider"></div>
        <div class="search-field"><span class="search-icon">⌖</span><input name="location" type="text" placeholder="City, state, zip code, or remote" aria-label="Location"></div>
        <button class="btn-find" type="submit">Find jobs</button>
    </form>
</section>
<section class="welcome-row">
    <div class="welcome-copy">
        <h1>@auth Welcome, {{ auth()->user()->profile?->full_name ?: auth()->user()->name }} @else Welcome @endauth</h1>
        @auth<a class="quick-link" href="{{ route('dashboard') }}">▣ &nbsp;My dashboard</a>@else<a class="quick-link" href="{{ route('register') }}">＋ &nbsp;Create your profile</a>@endauth
        <h2 class="section-heading">Jobs for you</h2>
        <div class="job-list">
            @forelse($jobs as $job)
                @include('jobs._card', ['job' => $job, 'selected' => $loop->first])
            @empty
                <div class="empty-jobs"><h3>No jobs posted yet</h3><p>New jobs and internships will appear here when companies post them.</p><a href="{{ route('jobs.index') }}">Browse opportunities</a></div>
            @endforelse
        </div>
    </div>
    <aside class="job-preview">
        @if($jobs->isNotEmpty())
            @php($featured = $jobs->first())
            <div class="preview-top">
                <h2>{{ $featured->title }}</h2>
                <a class="company-link" href="{{ route('reviews') }}">{{ $featured->company->profile?->company_name ?: $featured->company->name }} ↗</a>
                <p>{{ $featured->location }}</p><p>{{ $featured->salary ? $featured->salary.' · ' : '' }}{{ $featured->job_type }}</p>
                <div class="preview-actions">
                    <div class="job-apply-actions">
                        @auth<a class="apply-button" href="{{ route('jobs.apply', $featured) }}">Apply now</a>@else<a class="apply-button" href="{{ route('login') }}">Apply now</a>@endauth
                        <a class="secondary-action" href="{{ route('jobs.skills', $featured) }}">Check skills</a>
                    </div>
                    @auth
                        <form method="post" action="{{ route('jobs.save', $featured) }}">@csrf<input type="hidden" name="next" value="{{ request()->fullUrl() }}"><button class="icon-button {{ in_array($featured->id, $savedIds) ? 'is-saved' : '' }}" type="submit" aria-label="Save job">{{ in_array($featured->id, $savedIds) ? '★' : '☆' }}</button></form>
                        <form method="post" action="{{ route('jobs.hide', $featured) }}">@csrf<input type="hidden" name="next" value="{{ request()->fullUrl() }}"><button class="icon-button" type="submit" aria-label="Not interested">⊖</button></form>
                    @endauth
                    <button class="icon-button" type="button" aria-label="Share job" data-share-url="{{ route('jobs.show', $featured) }}" data-share-title="{{ $featured->title }}">↗</button>
                </div>
            </div>
            <div class="preview-section"><h3>Full job description</h3><p>{{ \Illuminate\Support\Str::limit($featured->description, 350) }}</p><a href="{{ route('jobs.show', $featured) }}">View full job details</a></div>
        @else
            <div class="preview-empty"><h2>Find your next opportunity</h2><p>Search jobs and internships by title, skills, company or location.</p><a class="apply-button" href="{{ route('jobs.index') }}">Explore jobs</a></div>
        @endif
    </aside>
</section>
@endsection
