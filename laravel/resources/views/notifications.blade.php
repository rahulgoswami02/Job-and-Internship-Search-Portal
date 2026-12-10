@extends('layouts.app')
@section('content')
<header class="list-heading"><h1>Notifications</h1><p>Updates about your applications.</p></header>
<div class="notification-list">
    @forelse($notifications as $notification)
        <article class="notification-item {{ !$notification->is_read ? 'notification-unread' : '' }}"><span class="notification-dot"></span><div><p>{{ $notification->text }}</p><small>{{ $notification->created_at->diffForHumans() }}</small></div>
            @if($notification->application)<a href="{{ route('jobs.show', $notification->application->job) }}">View job</a>@endif
            @if(!$notification->is_read)<form method="post" action="{{ route('notifications.read', $notification) }}">@csrf<button type="submit">Mark as read</button></form>@endif
        </article>
    @empty<div class="empty-jobs"><h2>No notifications</h2><p>Application updates will appear here.</p></div>@endforelse
</div>
<div class="mt-3">{{ $notifications->links() }}</div>
@endsection
