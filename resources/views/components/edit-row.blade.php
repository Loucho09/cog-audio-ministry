{{-- One line on an account page: label, value, and a button that opens the form under it. Native <details>, so it works without JavaScript.
     open = show the form at once (after an error). hash = the part after # that opens it, from another page or a link on this one;
     saved = just saved, so stay shut. value slot = what is saved now.
     Look: .ac-edit in resources/css/account-pages.css. --}}
@props(['label', 'open' => false, 'hash' => null, 'saved' => false, 'action' => __('Edit')])
<details {{ $attributes->class('ac-edit') }} @if ($open) open @endif @if ($hash) x-data
    @unless ($saved) x-init="if (location.hash === '#{{ $hash }}') $el.open = true" @endunless
    x-on:click.window="if ($event.target.closest('a[href$=\'#{{ $hash }}\']')) $el.open = true" @endif>
    <summary>
        <span class="ac-edit-label">{{ $label }}</span>
        <span class="ac-edit-value">{{ $value ?? '' }}</span>
        <span class="ov-btn ac-edit-btn"><span class="ac-when-shut">{{ $action }}</span><span class="ac-when-open">{{ __('Close') }}</span></span>
    </summary>
    <div class="ac-edit-form">{{ $slot }}</div>
</details>
