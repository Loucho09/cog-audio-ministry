{{--
    V14 toggle row (app pages only, "card controls"): icon, title, description and an on/off switch.
    The switch is a real checkbox with role="switch", so it posts with a normal form (name=value when on).
    The whole row is the tap target (44px+); the focus ring shows on the switch track.

    Props:
        name         form field name (required)
        title        row title (required)
        description  one plain sentence under the title
        icon         x-tabler-icon name (optional)
        checked      on at load
        value        value sent when on (default "1")
        offValue     when set, a hidden field sends this value when the switch is off (e.g. "0")
        id           input id (default: derived from the name)
        disabled     greys the row out and sends nothing (no name, no off value), so a save keeps the stored choice
        describedBy  extra element ids for aria-describedby (e.g. a note that explains why the row is disabled)
--}}
@props([
    'name',
    'title',
    'description' => null,
    'icon' => null,
    'checked' => false,
    'value' => '1',
    'offValue' => null,
    'id' => null,
    'disabled' => false,
    'describedBy' => null,
])

@php
    $id = $id ?: 'toggle-'.trim(preg_replace('/[^a-z0-9]+/', '-', strtolower($name)), '-');
    $describedBy = trim((filled($description) ? $id.'-desc ' : '').($describedBy ?? ''));
@endphp

<label for="{{ $id }}" data-toggle-row {{ $attributes->class([
    'flex min-h-11 items-center gap-4 rounded-inner py-3',
    'cursor-pointer' => ! $disabled,
    'cursor-not-allowed opacity-60' => $disabled,
]) }}>
    @if ($icon)
        <span aria-hidden="true" class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-text/5 text-text">
            <x-tabler-icon :name="$icon" class="h-5 w-5" />
        </span>
    @endif

    <span class="min-w-0 flex-1">
        <span id="{{ $id }}-title" class="block text-base font-semibold text-text">{{ $title }}</span>
        @if (filled($description))
            <span id="{{ $id }}-desc" class="mt-0.5 block text-sm text-body">{{ $description }}</span>
        @endif
    </span>

    @if ($offValue !== null && ! $disabled)
        <input type="hidden" name="{{ $name }}" value="{{ $offValue }}">
    @endif

    <span class="relative inline-flex shrink-0 items-center">
        <input
            type="checkbox"
            role="switch"
            id="{{ $id }}"
            @unless ($disabled) name="{{ $name }}" @endunless
            value="{{ $value }}"
            aria-labelledby="{{ $id }}-title"
            @if ($describedBy !== '') aria-describedby="{{ $describedBy }}" @endif
            @checked($checked)
            @disabled($disabled)
            class="peer sr-only"
        >
        <span aria-hidden="true" class="block h-7 w-12 rounded-full border border-muted bg-text/10 transition-colors duration-fast ease-out-soft peer-checked:border-button peer-checked:bg-button peer-focus-visible:ring-2 peer-focus-visible:ring-primary-dark peer-focus-visible:ring-offset-2 peer-focus-visible:ring-offset-surface motion-reduce:transition-none"></span>
        <span aria-hidden="true" class="absolute left-1 top-1 h-5 w-5 rounded-full border border-muted bg-surface shadow-card transition-transform duration-fast ease-out-soft peer-checked:translate-x-5 peer-checked:border-transparent motion-reduce:transition-none"></span>
    </span>
</label>
