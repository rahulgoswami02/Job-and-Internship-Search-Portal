@extends('layouts.app')
@section('title', $job->title.' | Job and Internship')
@section('content')
<article class="detail-page">
    <a class="back-link" href="{{ url()->previous() }}">← Back to opportunities</a>
    <div class="detail-card">
        @if($job->is_demo)<span class="demo-label">Sample listing · applications are simulated</span>@endif
        <h1 class="detail-title">{{ $job->title }}</h1>
        <p class="detail-company">{{ $job->company->profile?->company_name ?: $job->company->name }} · {{ $job->location }}</p>
        <div class="detail-actions">
            @auth
                    @if(auth()->user()->role === 'student')
                        <div class="job-apply-actions">
                            @if(!$applied)<a class="apply-button" href="{{ route('jobs.apply', $job) }}">Apply now</a>@else<span class="application-status-note">You have applied</span>@endif
                            <a class="secondary-action" href="{{ route('jobs.skills', $job) }}">Check skills</a>
                        </div>
                    @endif
                @if(auth()->user()->role === 'student')<a class="secondary-action" href="{{ route('messages.start', $job) }}">Message employer</a>@endif
                <form method="post" action="{{ route('jobs.save', $job) }}">@csrf<button class="secondary-action" type="submit">Save job</button></form>
                <form method="post" action="{{ route('jobs.hide', $job) }}">@csrf<button class="secondary-action" type="submit">Not interested</button></form>
                @else
                    <div class="job-apply-actions">
                        <a class="apply-button" href="{{ route('login') }}">Log in to apply</a>
                        <a class="secondary-action" href="{{ route('jobs.skills', $job) }}">Check skills</a>
                    </div>
                @endauth
            <button class="secondary-action" type="button" data-share-url="{{ route('jobs.show', $job) }}" data-share-title="{{ $job->title }}">Share</button>
        </div>
        <section class="detail-facts"><p><strong>Job type</strong><span>{{ $job->job_type }}</span></p><p><strong>Location</strong><span>{{ $job->location }}</span></p><p><strong>Salary</strong><span>{{ $job->salary ?: 'Not specified' }}</span></p><p><strong>Apply by</strong><span>{{ $job->last_date?->format('d M Y') ?: 'Open until filled' }}</span></p></section>
        <section><h2>Full job description</h2><p>{!! nl2br(e($job->description)) !!}</p></section>
        @if($job->requirements)<section><h2>Requirements</h2><p>{!! nl2br(e($job->requirements)) !!}</p></section>@endif
        @if($job->skills_required)<section><h2>Skills</h2><p>{{ $job->skills_required }}</p></section>@endif
    </div>
</article>
@endsection
