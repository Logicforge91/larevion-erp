@extends('account.layout')

@section('title', 'Notifications')

@section('account-content')
    <h2>Notification center</h2>
    <p>{{ $unreadCount }} unread · In-app, email, SMS and WhatsApp delivery history</p>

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

    <nav aria-label="Notification filters" class="account-list-filters">
        <a class="en-link" href="{{ route('account.notifications', [], false) }}">All</a> ·
        <a class="en-link" href="{{ route('account.notifications', ['status' => 'unread'], false) }}">Unread</a> ·
        <a class="en-link" href="{{ route('account.notifications', ['status' => 'read'], false) }}">Read</a>
    </nav>

    @forelse ($notifications as $notification)
        <article class="account-list-item" @unless ($notification->read_at) aria-label="Unread notification" @endunless>
            <strong>{{ $notification->data['title'] ?? $notification->type }}</strong>
            @unless ($notification->read_at)
                · unread
            @endunless
            <br>
            {{ $notification->data['message'] ?? '' }}
            @if (filled($notification->data['action_url'] ?? null))
                <br><a class="en-link" href="{{ $notification->data['action_url'] }}">{{ $notification->data['action_label'] ?? 'Open' }}</a>
            @endif
            <br>
            <small>{{ $notification->data['category'] ?? 'general' }} · {{ $notification->created_at?->diffForHumans() }}</small>
            <div>
            @if (! $notification->read_at)
                <form method="POST" action="{{ route('account.notifications.read', [$notification->id], false) }}">
                    @csrf
                    <button class="en-submit" type="submit"><span>Mark as read</span></button>
                </form>
            @else
                <form method="POST" action="{{ route('account.notifications.unread', [$notification->id], false) }}">
                    @csrf
                    <button class="en-submit" type="submit"><span>Mark as unread</span></button>
                </form>
            @endif
            </div>
        </article>
    @empty
        <div class="en-alert" role="status">
            <span>No notifications yet.</span>
        </div>
    @endforelse

    {{ $notifications->links() }}

    <h3>Recent delivery logs</h3>
    @forelse ($deliveryLogs as $delivery)
        <article class="account-list-item">
            <strong>{{ ucfirst(str_replace('_', ' ', $delivery->channel)) }}</strong>
            · {{ ucfirst($delivery->status) }}
            <br>{{ $delivery->subject ?: $delivery->message }}
            <br><small>{{ $delivery->recipient ?: 'In-app' }} · {{ $delivery->created_at?->diffForHumans() }}</small>
            @if ($delivery->failure_reason)
                <br><small>{{ $delivery->failure_reason }}</small>
            @endif
        </article>
    @empty
        <p>No delivery logs yet.</p>
    @endforelse

    <p class="en-foot"><a class="en-link" href="{{ route('account.profile', [], false) }}">Back to profile</a></p>
@endsection
