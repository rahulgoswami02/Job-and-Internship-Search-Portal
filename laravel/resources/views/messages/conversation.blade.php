@extends('layouts.app')
@section('content')
<section class="conversation-page">
    <a class="back-link" href="{{ route('messages.index') }}">← Inbox</a>
    <header class="conversation-heading"><h1>{{ $job->title }}</h1><p>{{ $job->company->profile?->company_name ?: $job->company->name }} · {{ $job->location }}</p></header>
    <div class="conversation-messages">
        @if($conversation)
            @forelse($conversation->messages as $message)<article class="message-bubble {{ $message->sender_id === auth()->id() ? 'message-mine' : '' }}"><p>{{ $message->body }}</p><small>{{ $message->sender->profile?->full_name ?: $message->sender->name }} · {{ $message->created_at->format('M j, g:i a') }}</small></article>@empty<div class="empty-conversation">Start the conversation with a message.</div>@endforelse
        @else<div class="empty-conversation">Start the conversation with a message.</div>@endif
    </div>
    <form method="post" action="{{ $newConversation ? route('messages.start.store', $job) : route('messages.send', $conversation) }}" class="message-compose">@csrf
        <label class="visually-hidden" for="body">Message</label><textarea id="body" name="body" rows="3" maxlength="4000" required placeholder="Write a message to the employer...">{{ old('body') }}</textarea><button class="apply-button" type="submit">Send message</button>
    </form>
</section>
@endsection
