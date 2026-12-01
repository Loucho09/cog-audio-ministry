{{--
    Step tracker: where the person is in a short list of 2 to 5 steps.
    Props: steps (array of 2-5 strings), current (1-based int: steps before it are done, it is the current step,
    steps after it are next; a current above the step count means all done), label (aria-label, default "Progress").
    Each state differs by marker shape (check icon, thick ring with number, grey number) and a screen-reader word,
    so state is never shown by colour alone. Vertical on phones, horizontal row from sm.
    Invalid steps or current throw InvalidArgumentException (fails loudly).
--}}
@props(['steps' => [], 'current' => 1, 'label' => null])

@php
    if (! is_array($steps) || count($steps) < 2 || count($steps) > 5 || count(array_filter($steps, 'is_string')) !== count($steps)) {
        throw new \InvalidArgumentException('Step tracker needs 2 to 5 string steps.');
    }

    $current = filter_var($current, FILTER_VALIDATE_INT);
    if ($current === false || $current < 1) {
        throw new \InvalidArgumentException('Step tracker current must be a whole number of 1 or more.');
    }

    $label = filled($label) ? (string) $label : __('terms.step.label');
@endphp

<ol {{ $attributes->merge(['class' => 'flex flex-col sm:flex-row']) }} aria-label="{{ $label }}">
    @foreach ($steps as $index => $step)
        @php
            $number = $index + 1;
            $state = $number < $current ? 'done' : ($number === $current ? 'current' : 'next');

            $markerClass = match ($state) {
                'done' => 'border-primary/40 bg-primary/10 text-primary-dark dark:text-primary',
                'current' => 'border-2 border-primary bg-surface font-semibold text-primary-dark dark:text-primary',
                default => 'border-muted bg-surface text-muted',
            };
            $textClass = $state === 'next' ? 'text-muted' : 'text-text';
            $textWeight = $state === 'current' ? 'font-semibold' : '';
        @endphp

        <li
            class="relative flex gap-3 pb-6 last:pb-0 sm:flex-1 sm:flex-col sm:items-center sm:gap-2 sm:pb-0 sm:text-center"
            @if ($state === 'current') aria-current="step" @endif
        >
            @if (! $loop->last)
                {{-- 1px connector: down the left edge on phones, across to the next marker from sm. --}}
                <span
                    aria-hidden="true"
                    class="absolute left-4 top-8 bottom-0 w-px bg-border sm:left-[calc(50%_+_1rem)] sm:right-[calc(-50%_+_1rem)] sm:top-4 sm:bottom-auto sm:h-px sm:w-auto"
                ></span>
            @endif

            <span class="relative z-10 flex h-8 w-8 shrink-0 items-center justify-center rounded-full border font-mono text-sm {{ $markerClass }}">
                @if ($state === 'done')
                    <x-tabler-icon name="circle-check" class="h-5 w-5" />
                @else
                    {{ $number }}
                @endif
            </span>

            <span class="pt-1.5 text-sm leading-snug sm:pt-0 {{ $textClass }} {{ $textWeight }}">
                {{ $step }}
                <span class="sr-only">, {{ __('terms.step.'.$state) }}</span>
            </span>
        </li>
    @endforeach
</ol>
