<header class="management-topbar">
    <button class="mobile-menu" id="superAdminOpen" type="button" aria-controls="superAdminSidebar" aria-expanded="false" aria-label="Open navigation">
        <svg class="ui-icon" aria-hidden="true"><use href="#icon-menu"/></svg>
    </button>
    <a class="management-brand" href="{{ route('dashboard') }}" aria-label="Back to {{ config('app.name', 'Larevion') }} dashboard">
        <span class="management-brand__mark"><svg class="ui-icon" aria-hidden="true"><use href="#icon-school"/></svg></span>
        <span><strong>{{ config('app.name', 'Larevion') }}</strong><small>School OS workspace</small></span>
    </a>
    <div class="management-topbar__actions">
        <span class="management-context">Super Admin portal</span>
        <button class="ui-button ui-button--icon" type="button" data-theme-toggle aria-label="Toggle dark mode">
            <span data-theme-icon>☾</span>
        </button>
        <a class="management-back-link" href="{{ route('dashboard') }}">
            <span>Dashboard</span><svg class="ui-icon" aria-hidden="true"><use href="#icon-arrow"/></svg>
        </a>
    </div>
</header>
