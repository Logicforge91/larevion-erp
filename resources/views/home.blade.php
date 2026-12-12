@extends('website-page', [
    'title' => 'One platform. Every school.',
    'label' => 'Home',
    'summary' => 'Connect admissions, learning, finance and campus operations.',
    'cards' => [
        ['Admissions & academics', 'Manage applications, student records and timetables.', 'website.features'],
        ['Finance & operations', 'Explore the workspaces for campus teams.', 'website.solutions'],
        ['Connected school community', 'Find account support for students and families.', 'website.help-center'],
    ],
])

@section('workspaces')
    <section class="container-fluid px-4 pb-5" id="portals" aria-labelledby="portal-title">
        <h2 id="portal-title">Find your portal</h2>
        <div class="d-flex flex-wrap align-items-center gap-3 mb-3" data-portal-finder>
            <label>Search portals
                <input type="search" class="form-control" data-portal-search>
            </label>
            <div class="btn-group" role="group" aria-label="Filter portals">
                @foreach (['all' => 'Everyone', 'learner' => 'Learners & families', 'team' => 'School team'] as $value => $text)
                    <button class="btn btn-outline-primary" type="button" data-portal-filter="{{ $value }}" aria-pressed="{{ $loop->first ? 'true' : 'false' }}">{{ $text }}</button>
                @endforeach
            </div>
            <span aria-live="polite" data-portal-count>{{ count($managementPortals) + count($learnerPortals) }} portals available</span>
        </div>
        <div class="row g-3">
            @foreach (['learner' => $learnerPortals, 'team' => $managementPortals] as $group => $portals)
                @foreach ($portals as $portal)
                    <div class="col-sm-6 col-lg-4" data-portal-card data-portal-group="{{ $group }}" data-portal-search-text="{{ strtolower($portal['label'].' '.$portal['description']) }}">
                        <article class="card h-100 p-3">
                            <h3 class="h5"><a href="{{ $portal['login_url'] }}">{{ $portal['label'] }}</a></h3>
                            <p>{{ $portal['description'] }}</p>
                        </article>
                    </div>
                @endforeach
            @endforeach
        </div>
        <p hidden data-portal-empty>No matching portal found.</p>
        <nav class="d-flex flex-wrap gap-3 mt-4" aria-label="Additional workspaces">
            <a href="{{ route('platform.owner.home') }}">Platform administration</a>
            <a href="{{ route('school.public') }}">School website</a>
            <a href="{{ $vendorPortal['login_url'] }}">Vendor sign in</a>
            <a href="{{ $vendorPortal['register_url'] }}">Apply as a vendor</a>
        </nav>
    </section>
@endsection
