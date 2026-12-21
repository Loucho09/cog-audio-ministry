{{-- One member's training, in the "View" modal of Training progress. Scores and dates only, never quiz questions or answers.
     The outer .cog-admin-home lets the scoped admin Tailwind build style the inside (tailwind.admin-home.config.js). --}}
@php($o = $detail['orientation'])
<div class="cog-admin-home">
<div class="space-y-4 text-sm text-text" data-training-detail>
    <p data-detail-orientation>
        <span class="font-medium">{{ __('admin_training.columns.orientation') }}:</span>
        @if ($o['passed'])
            {{ __('admin_training.orientation.passed_on', ['date' => $o['completed_at']?->translatedFormat('M j, Y'), 'score' => $o['best_score'] ?? 0]) }}
        @elseif ($o['read'] > 0)
            {{ __('admin_training.orientation.reading', ['read' => $o['read'], 'total' => $o['total']]) }}
        @else
            {{ __('admin_training.orientation.not_started') }}
        @endif
    </p>

    @if ($detail['lessons']->isEmpty())
        <p>{{ __('admin_training.detail.no_lessons') }}</p>
    @else
        <div class="overflow-x-auto">
            <table class="w-full text-left">
                <thead>
                    <tr class="border-b border-border">
                        <th scope="col" class="py-2 pe-3 font-medium">{{ __('admin_training.detail.lesson') }}</th>
                        <th scope="col" class="py-2 pe-3 font-medium">{{ __('admin_training.detail.practice') }}</th>
                        <th scope="col" class="py-2 pe-3 font-medium">{{ __('admin_training.detail.quiz') }}</th>
                        <th scope="col" class="py-2 font-medium">{{ __('admin_training.detail.done') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($detail['lessons'] as $key => $row)
                        <tr data-detail-lesson="{{ $key }}" class="border-b border-border">
                            <th scope="row" class="py-2 pe-3 font-normal">{{ $row['lesson']->number }}. {{ $row['lesson']->title }}</th>
                            <td class="cog-mono py-2 pe-3">{{ $row['best_score'] !== null ? $row['best_score'].'%' : __('admin_training.detail.none') }}</td>
                            <td class="cog-mono py-2 pe-3">{{ $row['quiz_score'] !== null ? $row['quiz_score'].'%' : __('admin_training.detail.none') }}</td>
                            <td class="cog-mono py-2">{{ $row['completed_at']?->translatedFormat('M j, Y') ?? __('admin_training.detail.none') }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <p class="text-muted">{{ __('admin_training.detail.note') }}</p>
    @endif
</div>
</div>
