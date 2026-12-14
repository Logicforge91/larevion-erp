@extends('layouts.auth')

@section('title', 'Subscription & billing')

@section('content')
    <h2>Subscription &amp; billing</h2>

    @if (session('status'))
        <div class="en-alert en-alert--success" role="status">
            <svg class="icon" aria-hidden="true"><use href="#icon-check"/></svg><span>{{ session('status') }}</span>
        </div>
    @endif
    @if ($errors->any())
        <div class="en-alert" role="alert">
            <svg class="icon" aria-hidden="true"><use href="#icon-warning"/></svg><span>{{ $errors->first() }}</span>
        </div>
    @endif

    @if ($current)
        <h3>Current subscription</h3>
        <p>{{ $current->plan?->name ?? 'Subscription' }} · {{ $current->status }} · {{ $current->billing_interval }}
            @if ($current->current_period_end) · renews {{ $current->current_period_end->format('d M Y') }} @endif
        </p>
    @else
        <p>No subscription yet. Choose a plan below to start checkout.</p>
    @endif

    @if ($invoices->isNotEmpty())
        <h3>Invoices</h3>
        <ul>
            @foreach ($invoices as $invoice)
                <li>{{ $invoice->number ?? '#'.$invoice->id }} — {{ $invoice->status }}</li>
            @endforeach
        </ul>
    @endif

    <h3>Plans</h3>
    @forelse ($plans as $plan)
        <div>
            <strong>{{ $plan->name }}</strong>
            <p>{{ $plan->description }}</p>
            <p>{{ $plan->currency }} {{ number_format($plan->monthly_price / 100, 2) }}/month · {{ $plan->currency }} {{ number_format($plan->annual_price / 100, 2) }}/year</p>
            @if ($plan->trial_days > 0)
                <p>{{ $plan->trial_days }}-day trial included.</p>
            @endif
            @if ($canManage && ! $current)
                <form method="POST" action="{{ route('account.subscription.store', [], false) }}" data-en-form>
                    @csrf
                    <input type="hidden" name="plan_id" value="{{ $plan->id }}">
                    <div class="en-field">
                        <label class="en-field__label" for="interval-{{ $plan->id }}">Billing interval</label>
                        <select id="interval-{{ $plan->id }}" class="en-input" name="interval" style="padding-left:14px">
                            <option value="monthly">Monthly</option>
                            <option value="annual">Annual</option>
                        </select>
                    </div>
                    <div class="en-field">
                        <label class="en-field__label" for="coupon-{{ $plan->id }}">Coupon code (optional)</label>
                        <input id="coupon-{{ $plan->id }}" class="en-input" type="text" name="coupon" maxlength="60" style="padding-left:14px">
                    </div>
                    <button class="en-submit" type="submit"><span data-en-submit-label>Checkout with {{ $plan->name }}</span></button>
                </form>
            @endif
        </div>
    @empty
        <div class="en-alert" role="status"><span>No plans are available right now.</span></div>
    @endforelse

    <p class="en-foot"><a class="en-link" href="{{ route('account.profile', [], false) }}">Back to profile</a></p>
@endsection
