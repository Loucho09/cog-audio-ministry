{{-- A flat level meter for the simulators. JS sets the fill width and data-state (clip = red). $label; optional $zone = [from %, to %]. --}}
<div class="mt-4">
    <div class="flex items-center justify-between">
        <span class="t-label text-muted">{{ $label }}</span>
        @isset($zone)
            <span class="t-label text-muted"><span aria-hidden="true" class="mr-1 inline-block h-2 w-3 border border-primary align-middle"></span>{{ __('training.lessons.gain.zone') }}</span>
        @endisset
    </div>
    <div class="relative mt-1 h-4 overflow-hidden rounded-console border border-border bg-background" aria-hidden="true">
        @isset($zone)
            <span class="absolute inset-y-0 border-x border-primary" style="left: {{ $zone[0] }}%; width: {{ $zone[1] - $zone[0] }}%"></span>
        @endisset
        <span data-sim-meter class="absolute inset-y-0 left-0 w-0 bg-primary data-[state=clip]:bg-accent motion-safe:transition-[width] motion-safe:duration-150"></span>
    </div>
</div>
