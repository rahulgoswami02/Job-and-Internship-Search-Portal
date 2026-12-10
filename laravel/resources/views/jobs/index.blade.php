@extends('layouts.app')
@section('title', 'Find jobs | Job and Internship')
@section('content')
<header class="list-heading"><h1>Find jobs and internships</h1><p>Search open opportunities by title, skills, company, location, and type.</p></header>
<form class="job-search-form" method="get" action="{{ route('jobs.index') }}">
    <input name="q" value="{{ $q }}" type="search" placeholder="Job title, keywords, or company" aria-label="Search">
    <input name="location" value="{{ $location }}" type="text" placeholder="City or location" aria-label="Location">
    <select name="type" aria-label="Opportunity type"><option value="">All types</option><option value="Job" @selected($kind === 'Job')>Job</option><option value="Internship" @selected($kind === 'Internship')>Internship</option></select>
    <button class="btn-find" type="submit">Find jobs</button>
</form>
<div class="job-results-grid">
    <section>
        <h2 class="section-heading">{{ number_format($matchCount) }} matching opportunities</h2>
        <div class="job-list">
            @forelse($jobs as $job)
                @include('jobs._card', ['job' => $job])
            @empty
                <div class="empty-jobs"><h3>No exact matches</h3><p>Try changing your search terms, location, or opportunity type.</p></div>
            @endforelse
        </div>
        <div class="mt-3">{{ $jobs->links() }}</div>
        @if($recommendedJobs->isNotEmpty())
            <h2 class="section-heading mt-4">{{ $matchCount === 0 ? 'Related opportunities' : 'More opportunities' }}</h2>
            <div class="job-list">@foreach($recommendedJobs as $job)@include('jobs._card', ['job' => $job])@endforeach</div>
        @endif
        @if(!$hasActiveJobs && auth()->check() && auth()->user()->role === 'company')
            <div class="empty-jobs mt-4"><h3>Post your first opportunity</h3><p>Help candidates discover your open roles.</p><a href="{{ route('company.jobs.create') }}">Create a job listing</a></div>
        @elseif(!$hasActiveJobs && !auth()->check())
            <div class="empty-jobs mt-4"><h3>Be the first to post</h3><a href="{{ route('register', ['role' => 'company']) }}">Create an employer account</a></div>
        @endif
    </section>
    <aside class="results-aside"><h2>Looking for the right fit?</h2><p>Keep your profile and skills up to date to make your applications stand out.</p>@auth<a href="{{ route('profile.edit') }}">Update your profile</a>@else<a href="{{ route('register') }}">Create your profile</a>@endauth</aside>
</div>
@endsection
