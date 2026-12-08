<header class="topbar marketplace-topbar">
    <button class="mobile-menu" id="marketplaceOpen" type="button" aria-controls="marketplaceSidebar" aria-expanded="false" aria-label="Open marketplace navigation"><svg class="icon"><use href="#icon-menu"/></svg></button>
    <div class="marketplace-context">
        <div class="header-school-logo marketplace-school-logo">NA</div>
        <div class="marketplace-switcher"><small>{{ $screen === 'home' ? 'School Store' : 'School marketplace' }}</small><strong>Northbridge Academy</strong></div>
        <button class="marketplace-context-switcher" type="button" data-marketplace-toast="Branch switcher opened"><span>North campus</span><svg class="icon icon-sm"><use href="#icon-chevron"/></svg></button>
        <button class="marketplace-context-switcher marketplace-year-switcher" type="button" data-marketplace-toast="Academic year selector opened"><span>2026–27</span><svg class="icon icon-sm"><use href="#icon-chevron"/></svg></button>
    </div>
    <div class="marketplace-topbar-actions">
        <label class="marketplace-search"><svg class="icon icon-sm"><use href="#icon-search"/></svg><input type="search" placeholder="{{ $screen === 'home' ? 'Search school essentials' : 'Search products, vendors and categories' }}" aria-label="Search the marketplace" data-marketplace-search><kbd>/</kbd></label>
        <button class="marketplace-header-icon" type="button" aria-label="Notifications" data-marketplace-toast="Notifications opened"><svg class="icon icon-sm"><use href="#icon-bell"/></svg><i></i></button>
        <a class="marketplace-cart-link" href="{{ route('marketplace.screen', ['screen' => 'cart']) }}" aria-label="Shopping cart"><svg class="icon icon-sm"><use href="#icon-calculator"/></svg><b>2</b></a>
        <button class="theme-toggle" id="marketplaceTheme" type="button" aria-label="Toggle dark mode"><svg class="icon theme-icon-sun"><use href="#icon-sun"/></svg><svg class="icon theme-icon-moon"><use href="#icon-moon"/></svg></button>
        <button class="marketplace-user" type="button" data-marketplace-toast="Profile menu opened"><span class="marketplace-user-avatar">AM</span><span><strong>Arjun Menon</strong><small>School administrator</small></span><svg class="icon icon-sm"><use href="#icon-chevron"/></svg></button>
    </div>
</header>
