@extends('layouts.app')
@section('content')
<header class="list-heading"><h1>Student dashboard</h1><p>Welcome, {{ auth()->user()->profile?->full_name ?: auth()->user()->name }}</p></header>
<p><a class="btn btn-primary" href="{{ route('jobs.index') }}">Browse opportunities</a> <a class="btn btn-outline-primary" href="{{ route('resume') }}">Build my resume</a> <a class="btn btn-outline-primary" href="{{ route('saved-jobs') }}">Saved jobs</a></p>
<h2 class="section-heading">My applications</h2>
<div class="table-responsive"><table class="table bg-white"><thead><tr><th>Opportunity</th><th>Applied on</th><th>Status</th></tr></thead><tbody>
@forelse($applications as $application)<tr><td><a href="{{ route('jobs.show', $application->job) }}">{{ $application->job->title }}</a></td><td>{{ $application->created_at->format('d M Y') }}</td><td>{{ $application->status }}</td></tr>@empty<tr><td colspan="3">No applications yet.</td></tr>@endforelse
</tbody></table></div>
@endsection
