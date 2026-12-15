@once
    @foreach (['status' => 'success', 'success' => 'success', 'error' => 'error', 'warning' => 'warning', 'info' => 'info'] as $key => $type)
        @php($message = session($key))
        @if (is_string($message) && filled($message))
            <span hidden data-flash-toast="{{ $type }}">{{ $message }}</span>
        @endif
    @endforeach
    @if (isset($errors) && $errors->any())
        <span hidden data-flash-toast="error">{{ $errors->first() }}{{ $errors->count() > 1 ? ' (+'.($errors->count() - 1).' more — review the highlighted fields)' : '' }}</span>
    @endif
@endonce
