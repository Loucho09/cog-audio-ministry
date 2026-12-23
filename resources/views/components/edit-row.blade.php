{{-- One line on an account page: label, value, and a button that opens the form under it. Native <details>, so it works without JavaScript.
     open = show the form at once (after an error). An id opens it from a link such as /profile#photo. value slot = what is saved now.
     Look: .ac-edit in resources/css/account-pages.css. --}}
@props(['label', 'open' => false, 'action' => __('Edit')])
<details {{ $attributes->class('ac-edit') }} @if ($open) open @endif @if ($attributes->has('id')) x-data x-init="if (location.hash === '#{{ $attributes->get('id') }}') $el.open = true" @endif>
    <summary>
        <span class="ac-edit-label">{{ $label }}</span>
        <span class="ac-edit-value">{{ $value ?? '' }}</span>
        <span class="ov-btn ac-edit-btn"><span class="ac-when-shut">{{ $action }}</span><span class="ac-when-open">{{ __('Close') }}</span></span>
    </summary>
    <div class="ac-edit-form">{{ $slot }}</div>
</details>
