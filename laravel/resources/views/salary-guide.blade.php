@extends('layouts.app')
@section('content')
<header class="list-heading"><h1>Salary guide</h1><p>Explore pay information from active opportunities.</p></header>
<div class="salary-guide-list">
    @forelse($jobs as $job)<article class="salary-guide-card"><div><h2>{{ $job->title }}</h2><p>{{ $job->company->profile?->company_name ?: $job->company->name }} · {{ $job->location }} · {{ $job->job_type }}</p></div><strong>{{ $job->salary }}</strong><a href="{{ route('jobs.show', $job) }}">View opportunity →</a></article>@empty<p>No salary information is available yet.</p>@endforelse
</div>
<p class="salary-guide-note">Salary ranges are provided by employers in their listings.</p>
{{ $jobs->links() }}
@endsection
