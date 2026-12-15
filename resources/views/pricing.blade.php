@extends('website-page', [
    'label' => 'Pricing',
    'title' => 'Plans that grow with you',
    'summary' => 'Compare subscription prices and included modules for your school.',
    'cards' => [],
])

@section('explore')
    <h2>Compare plans</h2>
    <div class="row g-3">
        @forelse ($plans as $plan)
            <div class="col-sm-6 col-lg-4">
                <article class="card h-100 p-4">
                    <h3 class="h5">{{ $plan->name }}</h3>
                    @if ($plan->description)
                        <p>{{ $plan->description }}</p>
                    @endif
                    <p>
                        <strong>{{ $plan->currency }} {{ number_format($plan->monthly_price / 100, 2) }}</strong> / month<br>
                        {{ $plan->currency }} {{ number_format($plan->annual_price / 100, 2) }} / year
                    </p>
                    @if ($plan->trial_days > 0)
                        <p>{{ $plan->trial_days }}-day trial</p>
                    @endif
                    @if ($plan->features->contains('enabled', true))
                        <ul aria-label="Included modules">
                            @foreach ($plan->features->where('enabled', true) as $feature)
                                <li>{{ str($feature->feature)->headline() }}</li>
                            @endforeach
                        </ul>
                    @endif
                    <p class="mt-auto pt-2"><a class="btn btn-primary" href="{{ route('website.demo') }}" aria-label="Book a demo for the {{ $plan->name }} plan">Book a demo</a></p>
                </article>
            </div>
        @empty
            <p>No subscription plans are available at the moment.</p>
        @endforelse
    </div>
@endsection
