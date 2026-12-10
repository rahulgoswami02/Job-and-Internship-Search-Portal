@extends('layouts.app')
@section('title', 'Resume tools | Job and Internship')
@section('content')
<header class="resume-heading"><span class="auth-kicker">YOUR CAREER TOOLKIT</span><h1>Resume tools</h1><p>Build a clean resume from your profile, check what is missing, and save it as a PDF.</p></header>
<div class="resume-layout">
    <section class="resume-editor"><div class="resume-section-title"><div><h2>Resume builder</h2><p>Fill in your details and save to update the preview.</p></div><span class="resume-progress">{{ $completion }}% complete</span></div><p><a class="btn btn-primary" href="{{ route('profile.edit') }}">Edit resume details</a></p>
        @if($profile->resume_path)<p class="uploaded-resume">Existing file: <a href="{{ Storage::disk('public')->url($profile->resume_path) }}" target="_blank" rel="noopener">View uploaded resume</a></p>@endif
    </section>
    <aside class="resume-checker" id="resume-checker"><span class="auth-kicker">RESUME CHECKER</span><h2>Profile completeness</h2><div class="completion-track"><span style="width:{{ $completion }}%"></span></div><strong>{{ $completion }}% complete</strong><ul>@foreach($sections as $label => $done)<li class="{{ $done ? 'check-done' : '' }}"><span>{{ $done ? '✓' : '○' }}</span>{{ $label }}</li>@endforeach</ul><p>Add missing sections to make your resume more useful to employers.</p><button class="resume-print-button" type="button" onclick="window.print()">Download as PDF</button></aside>
</div>
<section class="resume-preview-section"><div class="resume-section-title"><div><span class="auth-kicker">LIVE PREVIEW</span><h2>Your resume</h2></div><button class="secondary-action" type="button" onclick="window.print()">Print / Save PDF</button></div>
    <article class="resume-paper" id="resume-preview"><header class="resume-paper-header"><h1>{{ $profile->full_name ?: auth()->user()->name }}</h1>@if($profile->headline)<h2>{{ $profile->headline }}</h2>@endif<p>{{ auth()->user()->email }}@if($profile->phone) · {{ $profile->phone }}@endif @if($profile->location) · {{ $profile->location }}@endif</p></header>
        @foreach(['Professional Summary' => 'summary', 'Experience' => 'experience', 'Education' => 'education', 'Projects' => 'projects', 'Skills' => 'skills'] as $label => $field)
            @if($profile->$field)<section><h3>{{ $label }}</h3><p>{!! nl2br(e($profile->$field)) !!}</p></section>@endif
        @endforeach
        @if(!$profile->summary && !$profile->experience && !$profile->education && !$profile->projects && !$profile->skills)<p class="resume-empty">Fill in your profile to create your resume preview.</p>@endif
    </article>
</section>
@endsection
