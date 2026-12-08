<header class="topbar marketplace-topbar">
    <button class="mobile-menu" id="marketplaceOpen" type="button" aria-controls="marketplaceSidebar" aria-expanded="false" aria-label="Open marketplace navigation"><svg class="icon"><use href="#icon-menu"/></svg></button>
    <div class="marketplace-context">
        <div class="header-school-logo marketplace-school-logo">{{ strtoupper(substr($school->name ?: 'S', 0, 1)) }}</div>
        <div class="marketplace-switcher"><small>{{ $screen === 'home' ? 'School Store' : 'School marketplace' }}</small><strong>{{ $school->name ?: 'School workspace' }}</strong></div>
        <button class="marketplace-context-switcher" type="button" data-marketplace-toast="Branch switcher opened"><span>All branches</span><svg class="icon icon-sm"><use href="#icon-chevron"/></svg></button>
        <button class="marketplace-context-switcher marketplace-year-switcher" type="button" data-marketplace-toast="Academic year selector opened"><span>Current academic year</span><svg class="icon icon-sm"><use href="#icon-chevron"/></svg></button>
    </div>
    <div class="marketplace-topbar-actions">
        <label class="marketplace-search"><svg class="icon icon-sm"><use href="#icon-search"/></svg><input type="search" placeholder="{{ $screen === 'home' ? 'Search school essentials' : 'Search products, vendors and categories' }}" aria-label="Search the marketplace" data-marketplace-search><kbd>/</kbd></label>
        <button class="marketplace-header-icon" type="button" aria-label="Notifications" data-marketplace-toast="Notifications opened"><svg class="icon icon-sm"><use href="#icon-bell"/></svg><i></i></button>
        <a class="marketplace-cart-link" href="{{ route('marketplace.screen', ['screen' => 'cart']) }}" aria-label="Shopping cart"><svg class="icon icon-sm"><use href="#icon-calculator"/></svg><b>{{ count($cartItems) }}</b></a>
        <button class="theme-toggle" id="marketplaceTheme" type="button" aria-label="Toggle dark mode"><svg class="icon theme-icon-sun"><use href="#icon-sun"/></svg><svg class="icon theme-icon-moon"><use href="#icon-moon"/></svg></button>
        <button class="marketplace-user" type="button" data-marketplace-toast="Profile menu opened"><span class="marketplace-user-avatar">{{ strtoupper(substr(auth()->user()?->name ?: 'U', 0, 1)) }}</span><span><strong>{{ auth()->user()?->name ?: 'Workspace user' }}</strong><small>{{ auth()->user()?->role ? ucfirst(auth()->user()->role) : 'Marketplace user' }}</small></span><svg class="icon icon-sm"><use href="#icon-chevron"/></svg></button>
    </div>
</header>
