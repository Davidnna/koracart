@extends('layouts.app')
@section('title', 'Notifications')
@section('content')
<section class="section container narrow-content"><span class="eyebrow">Your updates</span><h1>Notifications</h1><div class="notification-list">@forelse($notifications as $notification)<article class="notification-item {{ $notification->read_at ? '' : 'unread' }}"><div><strong>{{ $notification->title }}</strong><p>{{ $notification->message }}</p><small>{{ $notification->created_at->format('d M Y, g:i a') }}</small></div>@unless($notification->read_at)<form method="POST" action="{{ route('notifications.read', $notification) }}">@csrf<button class="text-link">Mark read</button></form>@endunless</article>@empty<div class="empty-state">You are all caught up. No notifications yet.</div>@endforelse</div><div class="pagination-wrap">{{ $notifications->links() }}</div></section>
@endsection
