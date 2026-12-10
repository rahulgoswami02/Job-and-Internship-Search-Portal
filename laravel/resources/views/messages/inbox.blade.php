@extends('layouts.app')
@section('content')
<header class="list-heading"><h1>Messages</h1><p>Conversations about jobs and internships.</p></header>
<div class="inbox-list">
    @forelse($conversations as $conversation)
        @php($other = auth()->id() === $conversation->student_id ? $conversation->company : $conversation->student)
        <a class="inbox-item" href="{{ route('messages.show', $conversation) }}"><span class="inbox-avatar">{{ strtoupper(substr($other->profile?->company_name ?: $other->profile?->full_name ?: $other->name, 0, 1)) }}</span><span class="inbox-copy"><strong>{{ $other->profile?->company_name ?: $other->profile?->full_name ?: $other->name }} · {{ $conversation->job->title }}</strong><span>{{ $conversation->messages->first()?->body ?: 'No messages yet' }}</span><small>{{ $conversation->updated_at->diffForHumans() }}</small></span><span class="inbox-arrow">›</span></a>
    @empty<div class="empty-jobs"><h2>No conversations yet</h2><p>You can message employers from an opportunity detail page.</p><a href="{{ route('jobs.index') }}">Browse opportunities</a></div>@endforelse
</div>
@endsection
