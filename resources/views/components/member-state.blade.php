{{-- A centred card for an empty list or a page part that could not load: round icon, title, one line, then its buttons (slot).
     tone: empty (blue icon) | error (red icon). Look: .mh-state in resources/css/member-home.css. Only inside .ov.mh. --}}
@props(['icon' => 'bell', 'title', 'hint' => null, 'tone' => 'empty'])

<section {{ $attributes->class(['ov-card mh-state', 'mh-state-error' => $tone === 'error']) }}>
    <span class="mh-state-icon" aria-hidden="true"><x-tabler-icon :name="$icon" /></span>
    <p class="mh-state-title">{{ $title }}</p>
    @if ($hint)
        <p class="mh-state-hint">{{ $hint }}</p>
    @endif
    @if ($slot->isNotEmpty())
        <div class="mh-state-acts">{{ $slot }}</div>
    @endif
</section>
