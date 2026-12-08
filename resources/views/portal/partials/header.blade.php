<header class="portal-header">
    <div class="portal-header-context">
        <button class="portal-menu-button" id="portalOpen" type="button" aria-controls="portalSidebar" aria-expanded="false" aria-label="Open navigation"><svg class="icon"><use href="#icon-menu"/></svg></button>
        <span class="portal-header-school">NA</span>
        <span><small>{{ $portal['school'] }}</small><strong>{{ $portal['portalLabel'] }}</strong></span>
    </div>
    <div class="portal-header-actions">
        <button class="portal-icon-button" type="button" aria-label="Notifications" data-portal-toast="Notifications opened"><svg class="icon icon-sm"><use href="#icon-bell"/></svg><i></i></button>
        <button class="theme-toggle" id="portalTheme" type="button" aria-label="Toggle dark mode"><svg class="icon theme-icon-sun"><use href="#icon-sun"/></svg><svg class="icon theme-icon-moon"><use href="#icon-moon"/></svg></button>
        <button class="portal-user-button" type="button" data-portal-toast="Profile menu opened"><span class="portal-avatar portal-avatar--{{ $portal['accent'] }}">{{ $portal['initials'] }}</span><span><strong>{{ $portal['name'] }}</strong><small>{{ $portal['portalLabel'] }}</small></span><svg class="icon icon-sm"><use href="#icon-chevron"/></svg></button>
    </div>
</header>
