{{-- "My training": the newest record per skill (TrainingRecordService::currentSkills). $trainingSkills, $width, $motion. --}}
<section {{ $motion }} id="training" aria-labelledby="training-heading" class="ov-card {{ $width }}">
    <div class="ov-card-head">
        <h2 id="training-heading" class="ov-title">{{ __('My training') }}</h2>
    </div>

    @if ($trainingSkills->isEmpty())
        <p class="ov-empty">{{ __('No training recorded yet. Your branch admin adds it after a session.') }}</p>
    @else
        <ul class="ov-rows ov-rows-lined mh-rows">
            @foreach ($trainingSkills as $row)
                @php
                    [$look, $icon] = match ($row['level']->value) {
                        'solo' => ['ov-status-yes', 'heroicon-o-check'],
                        'assisted' => ['ov-status-need', 'heroicon-o-user'],
                        default => ['', 'heroicon-o-clock'],
                    };
                @endphp
                <li class="ov-row">
                    @include('partials.admin-home.ring', ['name' => 'heroicon-o-academic-cap'])
                    <div class="ov-row-text">
                        <h3 class="ov-row-title">{{ $row['skill']->name }}</h3>
                        <p class="ov-row-hint">{{ __('Last trained') }}: <time datetime="{{ $row['trained_on']->toDateString() }}">{{ $row['trained_on']->format('M j, Y') }}</time></p>
                        <p class="ov-row-hint">{{ __('Trainer') }}: {{ $row['trainer'] ?? __('Not recorded') }}</p>
                    </div>
                    <span class="ov-status {{ $look }}">{{ svg($icon, '', ['aria-hidden' => 'true']) }}<span class="sr-only">{{ __('Level') }}: </span>{{ $row['level']->label() }}</span>
                </li>
            @endforeach
        </ul>
    @endif
</section>
