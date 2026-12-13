{{-- Grey stand-in for My schedule while it loads: three number boxes, the tabs, and duty cards with a date block and two buttons.
     Uses the shared shimmer (x-skeleton, .skeleton in resources/css/app.css); aria-hidden, the page says "Loading" in words. --}}
@props(['cards' => 3])

<div {{ $attributes->class(['mh-skel']) }} aria-hidden="true" data-skeleton="duties">
    <div class="mh-skel-boxes">
        @foreach (range(1, 3) as $i)
            <div class="mh-skel-box"><x-skeleton variant="block" width="1.75rem" height="1.25rem" /><x-skeleton width="80%" /></div>
        @endforeach
    </div>
    <x-skeleton variant="block" height="2.5rem" class="mh-skel-tabs" />
    @foreach (range(1, $cards) as $i)
        <div class="mh-skel-card">
            <x-skeleton variant="block" width="3rem" height="3.5rem" />
            <div class="mh-skel-lines"><x-skeleton width="85%" /><x-skeleton width="55%" /><x-skeleton variant="block" width="5rem" height="1.25rem" /></div>
            <div class="mh-skel-btns"><x-skeleton variant="block" height="2.5rem" /><x-skeleton variant="block" height="2.5rem" /></div>
        </div>
    @endforeach
</div>
