@extends('layouts.app')
@section('title', 'Skill check · '.$job->title.' | Job and Internship')
@section('content')
<article class="skill-check-page">
    <a class="back-link" href="{{ route('jobs.show', $job) }}">← Back to {{ $job->title }}</a>
    <header class="skill-check-heading">
        <span class="auth-kicker">JOB SKILL CHECK</span>
        <h1>{{ $job->title }}</h1>
        <p>{{ $job->company->profile?->company_name ?: $job->company->name }} · {{ $job->job_type }}</p>
    </header>

    @if($matchPercentage !== null)
        <section class="skill-match-summary">
            <div class="skill-match-score">{{ $matchPercentage }}%</div>
            <div>
                <h2>Your profile matches {{ count($matchedSkills) }} of {{ count($requiredSkills) }} listed skills</h2>
                <p>Comparison is based on the skills saved in your profile.</p>
            </div>
        </section>

        <div class="skill-check-columns">
            <section class="skill-check-card">
                <h2>Skills you have</h2>
                @if($matchedSkills)
                    <ul class="skill-list skill-list-matched">
                        @foreach($matchedSkills as $skill)<li>{{ $skill }}</li>@endforeach
                    </ul>
                @else
                    <p class="skill-check-empty">No listed skills matched your profile yet.</p>
                @endif
            </section>
            <section class="skill-check-card">
                <h2>Skills to learn</h2>
                @if($missingSkills)
                    <ul class="skill-list skill-list-missing">
                        @foreach($missingSkills as $skill)
                            <li>
                                <strong>{{ $skill }}</strong>
                                <span>
                                    <a href="https://www.google.com/search?q={{ urlencode($skill.' online course') }}" target="_blank" rel="noopener noreferrer">Find courses</a>
                                    <a href="https://www.google.com/search?q={{ urlencode($skill.' certificate') }}" target="_blank" rel="noopener noreferrer">Find certificates</a>
                                </span>
                            </li>
                        @endforeach
                    </ul>
                @else
                    <p class="skill-check-empty">Great job — you have all the skills listed for this role.</p>
                @endif
            </section>
        </div>
    @else
        <section class="skill-check-card skill-check-no-requirements">
            <h2>No required skills listed</h2>
            <p>This employer has not added specific skills for this opportunity yet.</p>
        </section>
    @endif

    <p class="skill-check-note">Course and certificate suggestions open Google Search. Review each provider and course before enrolling.</p>
    <a class="profile-edit-link" href="{{ route('profile.edit') }}">Update your profile skills →</a>
</article>
@endsection
