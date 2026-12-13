<aside class="marketplace-sidebar" id="marketplaceSidebar">
    <div class="marketplace-brand">
        <span class="marketplace-brand-mark"><svg class="icon"><use href="#icon-store"/></svg></span>
        <span><strong>Larevion</strong><small>School marketplace</small></span>
        <button class="marketplace-sidebar-close" id="marketplaceClose" type="button" aria-label="Close marketplace navigation"><svg class="icon icon-sm"><use href="#icon-close"/></svg></button>
    </div>
    <div class="marketplace-school-card"><span class="marketplace-school-card__logo">{{ strtoupper(substr($school->name ?: 'S', 0, 1)) }}</span><span><small>Purchasing for</small><strong>{{ $school->name ?: 'School workspace' }}</strong></span><svg class="icon icon-sm"><use href="#icon-chevron"/></svg></div>
    <nav class="marketplace-nav" aria-label="Marketplace navigation">
        @foreach($navigationGroups as $group)
            <div class="marketplace-nav-group">
                <span class="marketplace-nav-label">{{ $group['label'] }}</span>
                @foreach($group['items'] as $item)
                    @php($isActive = $item['screen'] === $screen)
                    <a class="marketplace-nav-link {{ $isActive ? 'is-active' : '' }}" href="{{ $item['href'] }}" @if($isActive) aria-current="page" @endif><svg class="icon icon-sm"><use href="#icon-{{ $item['icon'] }}"/></svg><span>{{ $item['label'] }}</span>@if($item['screen'] === 'cart' && count($cartItems))<b>{{ count($cartItems) }}</b>@endif</a>
                @endforeach
            </div>
        @endforeach
    </nav>
    @if ($support = collect($navigationGroups)->pluck('items')->collapse()->firstWhere('screen', 'support'))
    <div class="marketplace-sidebar-footer"><div><span class="marketplace-help-icon"><svg class="icon icon-sm"><use href="#icon-question"/></svg></span><span><strong>Need help?</strong><small>Marketplace support is online</small></span></div><a href="{{ $support['href'] }}">Contact support <svg class="icon icon-sm"><use href="#icon-arrow"/></svg></a></div>
    @endif
</aside>
<div class="marketplace-overlay" id="marketplaceOverlay"></div>
