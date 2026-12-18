@extends('account.layout')

@section('title', 'Select workspace')

@section('account-content')
    <h2>Select workspace</h2>
    <p>Choose the school workspace you want to work in.</p>

    @if (session('status'))
        <div class="en-alert en-alert--success" role="status">
            <svg class="icon" aria-hidden="true"><use href="#icon-check"/></svg><span>{{ session('status') }}</span>
        </div>
    @endif

    @forelse ($memberships as $membership)
        <form class="account-list-item" method="POST" action="{{ route('dashboard.tenant.switch', [], false) }}">
            @csrf
            <input type="hidden" name="tenant_id" value="{{ $membership->tenant_id }}">
            <p>
                <strong>{{ $membership->tenant?->name ?? 'Workspace '.$membership->tenant_id }}</strong>
                · {{ $membership->role ?? 'member' }}
                @if ($currentTenant && $currentTenant->id === $membership->tenant_id)
                    · current workspace
                @endif
            </p>
            <button class="en-submit" type="submit"><span>Switch to this workspace</span></button>
        </form>
    @empty
        <div class="en-alert" role="status">
            <span>No workspaces are assigned to your account yet. Ask your administrator for an invitation.</span>
        </div>
    @endforelse

    <p class="en-foot"><a class="en-link" href="{{ route('account.profile', [], false) }}">Back to profile</a></p>
@endsection
