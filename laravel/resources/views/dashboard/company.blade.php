@extends('layouts.app')
@section('content')
<div class="d-flex justify-content-between align-items-center mb-4"><h1>Company dashboard</h1><a class="btn btn-primary" href="{{ route('company.jobs.create') }}">+ Post opportunity</a></div>
<h2 class="section-heading">Your postings</h2>
<div class="row g-3 mb-5">
    @forelse($jobs as $job)<div class="col-md-6"><div class="card"><div class="card-body"><h5>{{ $job->title }}</h5><p>{{ $job->location }} · {{ $job->applications_count }} application(s) · {{ $job->is_active ? 'Published' : 'Draft' }}</p><a href="{{ route('company.jobs.edit', $job) }}" class="btn btn-sm btn-outline-primary">Edit</a><form method="post" action="{{ route('company.jobs.destroy', $job) }}" class="d-inline" onsubmit="return confirm('Delete this posting?')">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger">Delete</button></form></div></div></div>@empty<p>No postings yet.</p>@endforelse
</div>
<h2 class="section-heading">Applications received</h2>
<div class="table-responsive"><table class="table bg-white"><thead><tr><th>Student</th><th>Opportunity</th><th>Resume</th><th>Status</th><th>Update</th></tr></thead><tbody>
@forelse($applications as $application)<tr><td>{{ $application->student->profile?->full_name ?: $application->student->name }}</td><td>{{ $application->job->title }}</td><td>@if($application->student->profile?->resume_path)<a href="{{ Storage::disk('public')->url($application->student->profile->resume_path) }}" target="_blank" rel="noopener">View resume</a>@else Not uploaded @endif</td><td>{{ $application->status }}</td><td><form method="post" action="{{ route('company.applications.status', $application) }}" class="d-flex gap-2">@csrf<select name="status" aria-label="Application status"><option @selected($application->status === 'Pending')>Pending</option><option @selected($application->status === 'Shortlisted')>Shortlisted</option><option @selected($application->status === 'Accepted')>Accepted</option><option @selected($application->status === 'Rejected')>Rejected</option></select><button class="btn btn-sm btn-outline-primary">Save</button></form></td></tr>@empty<tr><td colspan="5">No applications received.</td></tr>@endforelse
</tbody></table></div>
@endsection
