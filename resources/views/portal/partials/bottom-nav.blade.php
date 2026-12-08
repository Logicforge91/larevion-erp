<nav class="portal-bottom-nav" aria-label="Mobile navigation">
    @foreach ($portal['nav'] as $item)
        @php($itemUrl = $item['href'] ?? ($item['screen'] === 'dashboard' ? ($portal['homeRoute'] ?? ($role === 'parent' ? route('parent.portal') : ($role === 'student' ? route('student.portal') : route('teacher.portal')))) : ($role === 'parent' ? route('parent.screen', ['screen' => $item['screen']]) : ($role === 'student' ? route('student.screen', ['screen' => $item['screen']]) : route('teacher.screen', ['screen' => $item['screen']]))) ))
        <a class="{{ $screen === $item['screen'] || ($screen === 'dashboard' && $loop->first) ? 'is-active' : '' }}" href="{{ $itemUrl }}"><svg class="icon icon-sm"><use href="#icon-{{ $item['icon'] }}"/></svg><span>{{ $item['label'] }}</span></a>
    @endforeach
</nav>
