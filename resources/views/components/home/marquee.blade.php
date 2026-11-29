{{-- Marquee band between the hero and About: what the team does, in big type. Follows the theme (marquee-* tokens in
     app.css). Decorative only (aria-hidden): every word is already said in the page copy.
     Two rows, each two identical copies, looped with a CSS transform animation (compositor only). The solid row moves
     left, the outline row right. Hover pauses it; effects.js (velocityMarquee) pauses it while off-screen. Reduced
     motion: static. --}}
@php
    $words = ['Sound', 'Stage', 'Livestream', 'Worship', 'Serve'];
    $rows = ['fill', 'outline'];
@endphp

<div x-ignore data-marquee data-fx="marquee" aria-hidden="true" class="marquee-band select-none overflow-hidden py-10 sm:py-12 lg:py-16">
    @foreach ($rows as $style)
        <div data-marquee-row class="marquee-row {{ $style === 'fill' ? 'marquee-left' : 'marquee-right' }} flex w-max {{ $loop->first ? '' : 'mt-2 sm:mt-3' }}">
            @for ($copy = 0; $copy < 2; $copy++)
                <div class="flex shrink-0 items-center">
                    @for ($repeat = 0; $repeat < 2; $repeat++)
                        @foreach ($words as $word)
                            <span class="px-6 text-5xl font-bold uppercase leading-none tracking-[-0.03em] sm:px-10 sm:text-7xl lg:text-[6.5rem] {{ $style === 'fill' ? 'marquee-solid' : 'marquee-outline' }}">{{ $word }}</span>
                            <span class="marquee-dot h-2 w-2 shrink-0 rounded-full"></span>
                        @endforeach
                    @endfor
                </div>
            @endfor
        </div>
    @endforeach
</div>
