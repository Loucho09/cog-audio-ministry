{{-- One of my problem reports (ProblemReportController@show): status, how it was fixed, admin replies and the activity, newest last.
     The activity part reloads itself every 20 seconds while the page is open, so a change by an admin shows without a refresh. --}}
@php
    $tz = config('app.timezone');
    $when = fn ($time) => $time?->copy()->timezone($tz)->format('M j, Y g:i A');
@endphp

<x-account-page :title="__('terms.tickets.your_message').' '.$report->number()" :sub="__('terms.tickets.sent', ['time' => $when($report->created_at)])">
    <x-slot:actions>
        <a href="{{ route('problem-report.index') }}" class="cog-head-btn">{{ __('terms.tickets.back') }}</a>
    </x-slot:actions>

    @if (session('status') === 'report-reopened')
        <x-account-flash data-report-reopened>{{ __('terms.tickets.reopened_flash') }}</x-account-flash>
    @endif

    <div id="ticket-live" data-ticket-live
        x-data="{ async refresh() { if (document.hidden) return; try { const r = await fetch(window.location.href, { headers: { 'X-Requested-With': 'XMLHttpRequest' } }); if (! r.ok) return; const d = new DOMParser().parseFromString(await r.text(), 'text/html').getElementById('ticket-live'); if (d) { $el.querySelector('[data-ticket-parts]').innerHTML = d.querySelector('[data-ticket-parts]').innerHTML; } } catch (e) {} } }"
        x-init="setInterval(() => refresh(), 20000)">
        <div data-ticket-parts class="ac-stack">
            <section data-enter aria-labelledby="ticket-heading" class="ov-card">
                <div class="ac-ticket-head">
                    <h2 id="ticket-heading" class="ov-title">{{ __('terms.tickets.your_message') }}</h2>
                    <x-ticket-status :status="$report->status" data-ticket-status />
                </div>
                <p class="ac-value ac-ticket-message">{{ $report->message }}</p>
                @if (filled($report->page_url))
                    <dl class="ac-facts"><div><dt>{{ __('terms.tickets.page') }}</dt><dd>{{ $report->page_url }}</dd></div></dl>
                @endif
            </section>

            @if (filled($report->resolution))
                <section data-enter aria-labelledby="resolution-heading" class="ov-card" data-resolution>
                    <h2 id="resolution-heading" class="ov-title">{{ __('terms.tickets.resolution') }}</h2>
                    <p class="ac-value ac-ticket-message">{{ $report->resolution }}</p>
                </section>
            @endif

            <section data-enter aria-labelledby="timeline-heading" class="ov-card">
                <h2 id="timeline-heading" class="ov-title">{{ __('terms.tickets.timeline') }}</h2>
                <p class="ov-note ac-hint">{{ __('terms.tickets.live') }}</p>
                <ol class="ac-timeline" data-timeline>
                    <li data-event="created">
                        <p class="ac-timeline-what">{{ __('terms.tickets.event_created') }}</p>
                        <p class="ac-timeline-when">{{ $when($report->created_at) }}</p>
                    </li>
                    @foreach ($report->events as $event)
                        @php
                            $mine = $event->user_id === $report->user_id;
                            $name = $mine ? auth()->user()->name : __('terms.tickets.admin');
                        @endphp
                        <li data-event="{{ $event->type }}" @class(['ac-timeline-reply' => $event->type === 'reply'])>
                            <p class="ac-timeline-what">
                                @switch($event->type)
                                    @case('reply') {{ __('terms.tickets.event_reply', ['name' => $name]) }} @break
                                    @case('reopened') {{ __('terms.tickets.event_reopened', ['name' => $name]) }} @break
                                    @default {{ __('terms.tickets.event_status', ['status' => \App\Models\ProblemReport::label($event->to_status)]) }}
                                @endswitch
                            </p>
                            @if (filled($event->body))
                                <p class="ac-timeline-body">{{ $event->body }}</p>
                            @endif
                            <p class="ac-timeline-when">{{ $when($event->created_at) }}</p>
                        </li>
                    @endforeach
                </ol>
            </section>

            @if ($report->canBeReopenedByMember())
                <section data-enter aria-labelledby="reopen-heading" class="ov-card ov-half" data-reopen>
                    <h2 id="reopen-heading" class="ov-title">{{ __('terms.tickets.reopen_title') }}</h2>
                    <p class="ov-note ac-hint">{{ __('terms.tickets.reopen_hint') }}</p>
                    <form method="POST" action="{{ route('problem-report.reopen', $report) }}" class="ac-form" data-submit-guard>
                        @csrf
                        <div class="ac-field">
                            <label for="reopen-note" class="mh-label">{{ __('terms.tickets.reopen_note') }}</label>
                            <textarea id="reopen-note" name="note" rows="3" maxlength="2000" class="mh-field">{{ old('note') }}</textarea>
                        </div>
                        <div class="mh-actions"><x-account-save saving="Sending…">{{ __('terms.tickets.reopen_button') }}</x-account-save></div>
                    </form>
                </section>
            @endif
        </div>
    </div>
</x-account-page>
