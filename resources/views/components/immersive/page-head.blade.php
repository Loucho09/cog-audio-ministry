{{-- Opening of an inner public page, in the homepage chapter style: mono kicker, the page's only h1, then an optional lead
     and verse (['text' => ..., 'reference' => ...]). Optional `aside` slot sits to the right from 900px, below on phones. --}}
@props(['kicker', 'title', 'lead' => null, 'verse' => null])

<header {{ $attributes->class(['imm-head', 'imm-head-split' => isset($aside)]) }}>
    <div>
        <span class="imm-k imm-mono">{{ $kicker }}</span>
        <h1>{{ $title }}</h1>
        @if (filled($lead))
            <p class="imm-head-lead">{{ $lead }}</p>
        @endif
        @if (filled($verse['text'] ?? null))
            <figure class="imm-verse-h">
                <blockquote>&ldquo;{{ $verse['text'] }}&rdquo;</blockquote>
                <figcaption class="imm-mono">{{ $verse['reference'] ?? '' }}</figcaption>
            </figure>
        @endif
    </div>
    @isset($aside)
        <div>{{ $aside }}</div>
    @endisset
</header>
