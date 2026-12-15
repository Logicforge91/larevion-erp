@props([
    'heading' => 'Please correct the following',
])

{{-- Error summary: lists every validation error (linking to the field
     where the conventional id matches) instead of surfacing only the
     first message. Focusable so the auth-form error handler and
     keyboard users can land on it directly. --}}
@if (isset($errors) && $errors->any())
    <div {{ $attributes->merge(['class' => 'ui-error-summary', 'role' => 'alert', 'tabindex' => '-1']) }}>
        <strong>{{ $heading }}:</strong>
        <ul>
            @foreach ($errors->messages() as $field => $messages)
                @foreach ($messages as $message)
                    @php($anchor = preg_match('/^[a-zA-Z0-9_]+$/', $field) ? '#'.str_replace('_', '-', $field) : null)
                    <li>@if ($anchor)<a href="{{ $anchor }}">{{ $message }}</a>@else{{ $message }}@endif</li>
                @endforeach
            @endforeach
        </ul>
    </div>
@endif
