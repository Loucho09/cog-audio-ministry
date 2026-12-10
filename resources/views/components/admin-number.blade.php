@props(['value', 'label' => null])
{{-- The big number left of an admin page title (pick 3.6; look: resources/css/admin-head.css). At least two digits, longer numbers get a
     smaller size (data-digits), above 9999 it shows "9999+". The digits are hidden from screen readers; $label is what they hear instead
     (and hear again when a tab, filter or search changes it). No $label = the page already says the number in words. --}}
@php
    $value = max(0, (int) $value);
    $digits = $value > 9999 ? '9999+' : str_pad((string) $value, 2, '0', STR_PAD_LEFT);
@endphp
<p class="cog-head-number" data-head-number="{{ $value }}" data-digits="{{ strlen($digits) }}">
    <span aria-hidden="true">{{ $digits }}</span>
    @if ($label)
        <span class="cog-head-number-label" role="status">{{ $label }}</span>
    @endif
</p>
