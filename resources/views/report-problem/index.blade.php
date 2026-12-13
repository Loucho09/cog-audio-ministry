{{-- My reports: the signed-in person's problem reports, newest first, each with its status (ProblemReportController@index). --}}
<x-account-page :title="__('terms.tickets.my_title')" :sub="__('terms.tickets.my_sub')">
    <x-slot:actions>
        <a href="{{ route('problem-report.create') }}" class="cog-head-btn" data-new-report>{{ __('terms.tickets.new_report') }}</a>
    </x-slot:actions>

    @if ($reports->isEmpty())
        <x-member-state data-enter data-empty="reports" icon="alert-circle" :title="__('terms.tickets.my_empty')">
            <a href="{{ route('problem-report.create') }}" class="ov-btn ov-btn-main">{{ __('terms.tickets.new_report') }}</a>
        </x-member-state>
    @else
        <section data-enter aria-label="{{ __('terms.tickets.my_title') }}" class="ov-card">
            <ul class="ac-tickets" data-my-reports>
                @foreach ($reports as $report)
                    <li>
                        <a href="{{ route('problem-report.show', $report) }}" class="ac-ticket an-focus" data-report="{{ $report->id }}">
                            <span class="ac-ticket-main">
                                <span class="ac-ticket-title">{{ \Illuminate\Support\Str::limit($report->message, 90) }}</span>
                                <span class="ac-ticket-meta">{{ $report->number() }} · {{ __('terms.tickets.updated', ['time' => $report->updated_at->diffForHumans()]) }}</span>
                            </span>
                            <x-ticket-status :status="$report->status" />
                        </a>
                    </li>
                @endforeach
            </ul>
        </section>
        {{ $reports->links('components.pager') }}
    @endif
</x-account-page>
