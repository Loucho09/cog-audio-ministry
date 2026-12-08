{{-- Velocity marquee between the hero and the Church of God chapter. Decorative: the roles are listed in "What we do".
     resources/js/immersive/index.js moves it with scroll speed (never with reduced motion). --}}
@php
    $words = ['Front of House', 'Monitors', 'Livestream', 'Recording', 'Stage & Patching'];
@endphp

<div class="imm-mq" aria-hidden="true">
    <div class="imm-mq-track" data-imm-marquee>
        @foreach (range(1, 3) as $round)
            @foreach ($words as $word)
                <span>{{ $word }}</span><i></i>
            @endforeach
        @endforeach
    </div>
</div>
