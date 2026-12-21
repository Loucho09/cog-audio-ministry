{{-- Admin "Training progress" (App\Filament\Pages\TrainingProgress; numbers from App\Services\TrainingProgressReport). Read-only.
     Summary boxes use the Overview look (.ov-boxes); they follow the branch filter, not the status filter or search. --}}
<x-filament-panels::page>
    @php($summary = $this->summary())
    <div class="ov" data-training-progress>
        <section aria-label="{{ __('admin_training.summary') }}" data-training-summary class="ov-boxes">
            @foreach ([
                ['members', 'heroicon-o-users', $summary['members']],
                ['started', 'heroicon-o-play', $summary['started']],
                ['finished', 'heroicon-o-check', $summary['finished']],
                ['average', 'heroicon-o-chart-bar', $summary['average'].'%'],
            ] as [$key, $icon, $value])
                <div data-summary-box="{{ $key }}" class="ov-box">
                    @include('partials.admin-home.ring', ['name' => $icon])
                    <span class="ov-box-text">
                        <span class="ov-box-number">{{ $value }}</span>
                        <span class="ov-box-label">{{ __('admin_training.boxes.'.$key) }}</span>
                        <span class="ov-box-hint">{{ __('admin_training.boxes.'.$key.'_hint') }}</span>
                    </span>
                </div>
            @endforeach
        </section>
    </div>

    {{ $this->table }}
</x-filament-panels::page>
