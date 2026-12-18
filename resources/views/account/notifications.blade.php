@extends('account.layout')

@section('title', 'Notifications')

@section('account-content')
    <h2>Notifications</h2>
    <p>{{ $unreadCount }} unread</p>

    @if (session('status'))
        <div class="en-alert en-alert--success" role="status">
            <svg class="icon" aria-hidden="true"><use href="#icon-check"/></svg><span>{{ session('status') }}</span>
        </div>
    @endif

    @if ($unreadCount > 0)
        <form method="POST" action="{{ route('account.notifications.read-all', [], false) }}">
            @csrf
            <button class="en-submit" type="submit"><span>Mark all as read</span></button>
        </form>
    @endif

    @forelse ($notifications as $notification)
        <article class="account-list-item">
            <strong>{{ $notification->data['title'] ?? $notification->type }}</strong>
            @unless ($notification->read_at)
                · unread
            @endunless
            <br>
            {{ $notification->data['message'] ?? '' }}
            <br>
            <small>{{ $notification->created_at?->diffForHumans() }}</small>
            @unless ($notification->read_at)
                <form method="POST" action="{{ route('account.notifications.read', [$notification->id], false) }}">
                    @csrf
                    <button class="en-submit" type="submit"><span>Mark as read</span></button>
                </form>
            @endunless
        </article>
    @empty
        <div class="en-alert" role="status">
            <span>No notifications yet.</span>
        </div>
    @endforelse

    {{ $notifications->links() }}

    <p class="en-foot"><a class="en-link" href="{{ route('account.profile', [], false) }}">Back to profile</a></p>
@endsection
