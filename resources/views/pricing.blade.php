@extends('website-page')

@section('explore')
    <span class="edunexa-home-kicker"><i aria-hidden="true"></i>Pricing</span>
    <h2>Compare plans</h2>
    <div class="site-cards">
        @forelse ($plans as $plan)
            @php($annualSaving = $plan->monthly_price > 0 ? (int) round((1 - ($plan->annual_price / 100) / (($plan->monthly_price / 100) * 12)) * 100) : 0)
            <article class="site-card pricing-card" data-reveal>
                <h3>{{ $plan->name }}</h3>
                @if ($plan->description)
                    <p>{{ $plan->description }}</p>
                @endif
                <p class="pricing-card__price-row">
                    <strong class="pricing-card__price">{{ $plan->currency }} {{ number_format($plan->monthly_price / 100, 2) }}</strong>
                    <span class="pricing-card__period">/ month</span>
                </p>
                <p class="pricing-card__annual">
                    <span>{{ $plan->currency }} {{ number_format($plan->annual_price / 100, 2) }} / year</span>
                    @if ($annualSaving > 0)
                        <span class="pricing-card__save">Save {{ $annualSaving }}% vs monthly</span>
                    @endif
                </p>
                @if ($plan->trial_days > 0)
                    <p><span class="pricing-card__trial">{{ $plan->trial_days }}-day trial</span></p>
                @endif
                @if ($plan->features->contains('enabled', true))
                    <ul class="pricing-card__features" aria-label="Included modules">
                        @foreach ($plan->features->where('enabled', true) as $feature)
                            <li><svg class="icon icon-sm" aria-hidden="true"><use href="#icon-check" /></svg><span>{{ str($feature->feature)->headline() }}</span></li>
                        @endforeach
                    </ul>
                @endif
                <p><a class="btn btn-primary pricing-card__cta" href="{{ route('website.demo', ['plan' => $plan->name]) }}" aria-label="Book a demo for the {{ $plan->name }} plan">Book a demo for {{ $plan->name }}</a></p>
            </article>
        @empty
            <article class="site-card pricing-card" data-reveal>
                <h3>Plans are being finalized</h3>
                <p>No subscription plans are available at the moment. Book a demo and we’ll walk you through what’s included for your school.</p>
                <p><a class="btn btn-primary pricing-card__cta" href="{{ route('website.demo') }}">Book a demo</a></p>
            </article>
        @endforelse
    </div>
    <p class="pricing-note">Not sure which plan fits? <a href="{{ route('website.features') }}">Compare included features</a> or <a href="{{ route('website.contact') }}">talk to our team</a>.</p>
@endsection
