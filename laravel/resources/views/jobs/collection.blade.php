@extends('layouts.app')
@section('content')
<header class="list-heading"><h1>{{ $heading }}</h1><p>Opportunities saved to your account.</p></header>
<div class="job-list">@forelse($jobs as $job)@include('jobs._card', ['job' => $job])@empty<div class="empty-jobs"><h3>No opportunities here yet</h3><a href="{{ route('jobs.index') }}">Browse jobs</a></div>@endforelse</div>
<div class="mt-3">{{ $jobs->links() }}</div>
@endsection
