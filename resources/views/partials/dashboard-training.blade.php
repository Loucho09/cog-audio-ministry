<section data-reveal id="training" aria-labelledby="training-heading" class="{{ $card }} scroll-mt-20">
    <h2 id="training-heading" class="text-lg font-semibold text-text">{{ __('My training') }}</h2>

    @if ($trainingSkills->isEmpty())
        <p class="mt-3 text-sm text-text/70">{{ __('No training recorded yet. Your branch admin adds it after a session.') }}</p>
    @else
        <ul class="mt-4 divide-y divide-text/10">
            @foreach ($trainingSkills as $row)
                @php
                    $levelClass = match ($row['level']->value) {
                        'solo' => 'border-signal bg-signal/10 text-text',
                        'assisted' => 'border-text/40 text-text',
                        default => 'border-text/20 text-text/70',
                    };
                @endphp
                <li class="py-4 first:pt-0 last:pb-0">
                    <div class="flex flex-wrap items-start justify-between gap-x-4 gap-y-2">
                        <h3 class="min-w-0 break-words font-medium text-text">{{ $row['skill']->name }}</h3>
                        <p class="font-mono">
                            <span class="sr-only">{{ __('Level') }}:</span>
                            <span class="inline-block rounded-console border px-2.5 py-0.5 text-xs uppercase tracking-wide {{ $levelClass }}">{{ $row['level']->label() }}</span>
                        </p>
                    </div>
                    <dl class="mt-2 grid grid-cols-2 gap-x-4 gap-y-2 text-sm">
                        <div class="min-w-0">
                            <dt class="font-mono text-xs text-text/70">{{ __('Last trained') }}</dt>
                            <dd class="mt-0.5 font-mono text-xs text-text">
                                <time datetime="{{ $row['trained_on']->toDateString() }}">{{ $row['trained_on']->format('M j, Y') }}</time>
                            </dd>
                        </div>
                        <div class="min-w-0">
                            <dt class="font-mono text-xs text-text/70">{{ __('Trainer') }}</dt>
                            <dd class="mt-0.5 break-words text-sm text-text">{{ $row['trainer'] ?? __('Not recorded') }}</dd>
                        </div>
                    </dl>
                </li>
            @endforeach
        </ul>
    @endif
</section>
