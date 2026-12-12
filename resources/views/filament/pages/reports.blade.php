{{-- /admin/reports (App\Filament\Pages\Reports; data from App\Services\DutyReport). Accounts Platinum S5: filter pills, the number boxes and
     line cards of the Overview (.ov, admin-overview.css), then one card per table with a bar for the number that is already in its row.
     Look: resources/css/filament/admin-reports.css. Phone: every table line becomes a small block. The bars are decorative; the numbers are
     always text. The entrance plays on the first load only (not after a filter change). The Download menu is in the page header. --}}
<x-filament-panels::page>
    @php
        $enter = \Livewire\Livewire::isLivewireRequest() ? '' : 'data-enter';
        $figure = fn ($n) => '<span class="sr-only">'.(int) $n.'</span><span aria-hidden="true" data-count-up="'.(int) $n.'">'.(int) $n.'</span>';
        $mostDuties = max(1, (int) $dutyRoles->max('total'));
        $boxes = $totals ? [
            ['total', 'heroicon-o-calendar', $totals['total']],
            ['accepted', 'heroicon-o-check', $totals['accepted']],
            ['declined', 'heroicon-o-x-mark', $totals['declined']],
            ['no_reply', 'heroicon-o-clock', $totals['no_reply']],
            ['covered', 'heroicon-o-arrows-right-left', $totals['covered']],
        ] : [];
    @endphp

    <div class="ov rp" data-reports>
        {{-- Period picker: pills in one row, like the tool bar of the lists. --}}
        <section aria-label="{{ __('terms.reports.filters') }}" data-report-filters {!! $enter !!}>
            <div class="rp-bar">
                <label class="rp-field">
                    <span class="rp-label">{{ __('terms.reports.period') }}</span>
                    <span class="rp-select"><select wire:model.live="period" class="rp-pill">
                        <option value="this_month">{{ __('terms.reports.periods.this_month') }}</option>
                        <option value="last_month">{{ __('terms.reports.periods.last_month') }}</option>
                        <option value="last_3_months">{{ __('terms.reports.periods.last_3_months') }}</option>
                        <option value="custom">{{ __('terms.reports.periods.custom') }}</option>
                    </select></span>
                </label>

                @if ($period === 'custom')
                    <label class="rp-field">
                        <span class="rp-label">{{ __('terms.reports.from') }}</span>
                        <input type="date" wire:model.live="from" class="rp-pill">
                    </label>
                    <label class="rp-field">
                        <span class="rp-label">{{ __('terms.reports.to') }}</span>
                        <input type="date" wire:model.live="to" class="rp-pill">
                    </label>
                @endif

                @if ($this->isSuperAdmin())
                    <label class="rp-field">
                        <span class="rp-label">{{ __('terms.reports.branch') }}</span>
                        <span class="rp-select"><select wire:model.live="branchId" class="rp-pill">
                            <option value="">{{ __('terms.inbox.all_branches') }}</option>
                            @foreach ($this->branchOptions() as $id => $name)
                                <option value="{{ $id }}">{{ $name }}</option>
                            @endforeach
                        </select></span>
                    </label>
                @endif
            </div>
            <div aria-live="polite" class="rp-range">
                @if ($filter)
                    <p>{{ __('terms.reports.range', ['from' => $filter->from->format('M j, Y'), 'to' => $filter->to->format('M j, Y')]) }}</p>
                @else
                    <p role="alert" class="rp-error">{{ __('terms.reports.bad_range') }}</p>
                @endif
            </div>
        </section>

        @if ($totals)
            <section aria-label="{{ __('terms.reports.totals') }}" data-report-boxes class="ov-boxes rp-boxes">
                @foreach ($boxes as [$key, $icon, $value])
                    <div {!! $enter !!} data-report-box="{{ $key }}" class="ov-box">
                        @include('partials.admin-home.ring', ['name' => $icon])
                        <span class="ov-box-text">
                            <span class="ov-box-number">{!! $figure($value) !!}</span>
                            <span class="ov-box-label">{{ __('terms.reports.boxes.'.$key) }}</span>
                            <span class="ov-box-hint">{{ __('terms.reports.boxes.'.$key.'_hint') }}</span>
                        </span>
                    </div>
                @endforeach
            </section>

            {{-- By duty type: the bar is the number of duties, next to the type with the most. --}}
            <section aria-labelledby="report-types" data-report-card="types" {!! $enter !!} class="ov-card">
                <div class="ov-card-head">
                    <div>
                        <h2 id="report-types" class="ov-title">{{ __('terms.reports.by_duty_type') }}</h2>
                        <p class="ov-note">{{ trans_choice('terms.reports.types_count', $dutyRoles->count(), ['count' => $dutyRoles->count()]) }}</p>
                    </div>
                    <button type="button" wire:click="downloadDutyRoles" wire:loading.attr="disabled" wire:target="downloadDutyRoles" class="ov-btn rp-download">{{ __('terms.reports.download') }}</button>
                </div>
                @if ($dutyRoles->isEmpty())
                    <p class="ov-empty">{{ __('terms.reports.empty') }}</p>
                @else
                    <ul class="rp-list">
                        @foreach ($dutyRoles as $row)
                            <li>
                                <span class="rp-name">{{ $row->label }}</span>
                                <span class="rp-line">
                                    <span aria-hidden="true" data-duty-bar class="rp-bar-track" style="--fill: {{ round($row->total / $mostDuties * 100) }}%"></span>
                                    <span class="rp-num">{{ $row->total }}<span class="sr-only"> {{ __('terms.reports.duties') }}</span></span>
                                </span>
                                <span class="rp-sub">{{ trans_choice('terms.reports.people_count', $row->people, ['count' => $row->people]) }} · {{ $row->accepted }} {{ __('terms.reports.yes') }} · {{ $row->declined }} {{ __('terms.reports.no') }}</span>
                            </li>
                        @endforeach
                    </ul>
                    <table class="rp-table">
                        <thead>
                            <tr>
                                <th scope="col">{{ __('terms.reports.cols.duty_type') }}</th>
                                <th scope="col" class="rp-wide"><span class="sr-only">{{ __('terms.reports.cols.share') }}</span></th>
                                <th scope="col" class="rp-right">{{ __('terms.reports.cols.duties') }}</th>
                                <th scope="col" class="rp-right">{{ __('terms.reports.cols.people') }}</th>
                                <th scope="col" class="rp-right">{{ __('terms.reports.boxes.accepted') }}</th>
                                <th scope="col" class="rp-right">{{ __('terms.reports.boxes.declined') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($dutyRoles as $row)
                                <tr>
                                    <th scope="row"><span class="rp-name">{{ $row->label }}</span></th>
                                    <td><span aria-hidden="true" data-duty-bar class="rp-bar-track" style="--fill: {{ round($row->total / $mostDuties * 100) }}%"></span></td>
                                    <td class="rp-right rp-num">{{ $row->total }}</td>
                                    <td class="rp-right rp-num">{{ $row->people }}</td>
                                    <td class="rp-right rp-num">{{ $row->accepted }}</td>
                                    <td class="rp-right rp-num">{{ $row->declined }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @endif
            </section>

            {{-- By member: the bar is the reply rate. --}}
            <section aria-labelledby="report-members" data-report-card="members" {!! $enter !!} class="ov-card">
                <div class="ov-card-head">
                    <div>
                        <h2 id="report-members" class="ov-title">{{ __('terms.reports.by_member') }}</h2>
                        <p class="ov-note">{{ trans_choice('terms.reports.members_count', $members->count(), ['count' => $members->count()]) }}</p>
                    </div>
                    <button type="button" wire:click="downloadMembers" wire:loading.attr="disabled" wire:target="downloadMembers" class="ov-btn rp-download">{{ __('terms.reports.download') }}</button>
                </div>
                @if ($members->isEmpty())
                    <p class="ov-empty">{{ __('terms.reports.empty') }}</p>
                @else
                    <ul class="rp-list">
                        @foreach ($members as $row)
                            <li>
                                <span class="rp-name">{{ $row->label }}</span>
                                <span class="rp-line">
                                    <span aria-hidden="true" data-reply-meter class="rp-bar-track" style="--fill: {{ $row->replyRate() }}%"></span>
                                    <span class="rp-num">{{ $row->replyRate() }}% {{ __('terms.reports.replied') }}</span>
                                </span>
                                <span class="rp-sub">{{ trans_choice('terms.reports.duties_count', $row->total, ['count' => $row->total]) }} · {{ $row->accepted }} {{ __('terms.reports.yes') }} · {{ $row->declined }} {{ __('terms.reports.no') }} · <span @class(['rp-strong' => $row->noReply > 0])>{{ $row->noReply }} {{ __('terms.reports.no_reply') }}</span> · {{ $row->covered }} {{ __('terms.reports.covered') }}</span>
                            </li>
                        @endforeach
                    </ul>
                    <table class="rp-table">
                        <thead>
                            <tr>
                                <th scope="col">{{ __('terms.reports.cols.member') }}</th>
                                <th scope="col" class="rp-right">{{ __('terms.reports.cols.duties') }}</th>
                                <th scope="col" class="rp-right">{{ __('terms.reports.boxes.accepted') }}</th>
                                <th scope="col" class="rp-right">{{ __('terms.reports.boxes.declined') }}</th>
                                <th scope="col" class="rp-right">{{ __('terms.reports.boxes.no_reply') }}</th>
                                <th scope="col" class="rp-right">{{ __('terms.reports.boxes.covered') }}</th>
                                <th scope="col" class="rp-right">{{ __('terms.reports.cols.replied') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($members as $row)
                                <tr>
                                    <th scope="row">
                                        <span class="rp-who">
                                            <span class="cog-ring cog-ring-text" aria-hidden="true">{{ \App\Support\Initials::of(\Illuminate\Support\Str::after($row->label, 'Guest: ')) }}</span>
                                            <span class="rp-name">{{ $row->label }}</span>
                                        </span>
                                    </th>
                                    <td class="rp-right rp-num">{{ $row->total }}</td>
                                    <td class="rp-right rp-num">{{ $row->accepted }}</td>
                                    <td class="rp-right rp-num">{{ $row->declined }}</td>
                                    <td @class(['rp-right rp-num', 'rp-strong' => $row->noReply > 0])>{{ $row->noReply }}</td>
                                    <td class="rp-right rp-num">{{ $row->covered }}</td>
                                    <td class="rp-right rp-num">
                                        <span class="rp-rate">
                                            <span aria-hidden="true" data-reply-meter class="rp-bar-track" style="--fill: {{ $row->replyRate() }}%"></span>
                                            <span>{{ $row->replyRate() }}%</span>
                                        </span>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @endif
            </section>
            {{-- Recruiting: join applications in the period (App\Services\RecruitingReport). --}}
            <section aria-labelledby="report-recruiting" data-report-card="recruiting" {!! $enter !!} class="ov-card">
                <div class="ov-card-head">
                    <div>
                        <h2 id="report-recruiting" class="ov-title">{{ __('roster.recruiting.title') }}</h2>
                        <p class="ov-note">{{ __('roster.recruiting.note') }}</p>
                    </div>
                </div>
                @if (! $recruiting || $recruiting['total'] === 0)
                    <p class="ov-empty">{{ __('roster.recruiting.empty') }}</p>
                @else
                    <p class="rp-name" data-recruiting-summary>{{ __('roster.recruiting.summary', ['total' => $recruiting['total'], 'approved' => $recruiting['approved'], 'rejected' => $recruiting['rejected'], 'pending' => $recruiting['pending']]) }}</p>
                    @if ($recruiting['rate'] !== null)
                        <p class="rp-sub" data-recruiting-rate>{{ __('roster.recruiting.rate', ['rate' => $recruiting['rate']]) }}</p>
                    @endif

                    <h3 class="ov-note rp-subhead">{{ __('roster.recruiting.by_month') }}</h3>
                    <ul class="rp-list rp-list-always">
                        @foreach ($recruiting['months'] as $row)
                            <li><span class="rp-name">{{ $row['label'] }}</span><span class="rp-sub">{{ $row['count'] }}</span></li>
                        @endforeach
                    </ul>

                    <h3 class="ov-note rp-subhead">{{ __('roster.recruiting.heard') }}</h3>
                    <ul class="rp-list rp-list-always">
                        @foreach ($recruiting['heard'] as $row)
                            <li><span class="rp-name">{{ $row['label'] }}</span><span class="rp-sub">{{ $row['count'] }}</span></li>
                        @endforeach
                    </ul>

                    <h3 class="ov-note rp-subhead">{{ __('roster.recruiting.inviters') }}</h3>
                    @if ($recruiting['inviters']->isEmpty())
                        <p class="ov-empty">{{ __('roster.recruiting.no_inviters') }}</p>
                    @else
                        <ul class="rp-list rp-list-always">
                            @foreach ($recruiting['inviters'] as $row)
                                <li data-recruiting-inviter><span class="rp-name">{{ $row['name'] }}</span><span class="rp-sub">{{ __('roster.recruiting.inviter_row', ['count' => $row['count'], 'approved' => $row['approved']]) }}</span></li>
                            @endforeach
                        </ul>
                    @endif
                @endif
            </section>

            {{-- Setup checklist: past services with people on duty, and the items nobody ticked (App\Support\SetupChecklist). --}}
            <section aria-labelledby="report-setup" data-report-card="setup" {!! $enter !!} class="ov-card">
                <div class="ov-card-head">
                    <div>
                        <h2 id="report-setup" class="ov-title">{{ __('roster.setup.report_title') }}</h2>
                        <p class="ov-note">{{ __('roster.setup.report_note') }}</p>
                    </div>
                </div>
                @if ($setupReport->isEmpty())
                    <p class="ov-empty">{{ __('roster.setup.report_empty') }}</p>
                @else
                    <ul class="rp-list rp-list-always">
                        @foreach ($setupReport as $row)
                            <li data-setup-row="{{ $row['event']->id }}">
                                <span class="rp-name">{{ $row['event']->name }}</span>
                                <span class="rp-sub">{{ $row['event']->starts_at->timezone(config('app.timezone'))->format('M j, Y') }}@if ($this->isSuperAdmin() && $row['event']->branch) · {{ $row['event']->branch->name }}@endif</span>
                                <span @class(['rp-sub', 'rp-strong' => $row['missed'] !== []])>{{ $row['missed'] === [] ? __('roster.setup.report_all_done') : __('roster.setup.report_missed', ['items' => implode(', ', $row['missed'])]) }}</span>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>
        @endif
        {{-- Members with no duty and no sign-in for 60 days, with a friendly message to send (App\Services\QuietMembers). Not tied to the period. --}}
        <section aria-labelledby="report-quiet" data-report-card="quiet" {!! $enter !!} class="ov-card">
            <div class="ov-card-head">
                <div>
                    <h2 id="report-quiet" class="ov-title">{{ __('roster.quiet.report_title') }}</h2>
                    <p class="ov-note">{{ __('roster.quiet.report_note') }}</p>
                </div>
            </div>
            @if ($quietMembers->isEmpty())
                <p class="ov-empty">{{ __('roster.quiet.report_empty') }}</p>
            @else
                <ul class="rp-list rp-list-always">
                    @foreach ($quietMembers as $member)
                        @php $message = \App\Services\QuietMembers::message($member); @endphp
                        <li data-quiet-member="{{ $member->id }}" x-data="{ copied: false }">
                            <span class="rp-name">{{ $member->name }}</span>
                            <span class="rp-sub">{{ $member->branch?->name }} · {{ $member->last_seen_at ? __('roster.quiet.last_seen', ['date' => $member->last_seen_at->timezone(config('app.timezone'))->format('M j, Y')]) : __('roster.quiet.never_seen') }}</span>
                            <span class="rp-sub">{{ $message }}</span>
                            <button type="button" class="ov-btn rp-download" x-on:click="navigator.clipboard?.writeText(@js($message)); copied = true" x-text="copied ? '✓' : @js(__('roster.quiet.copy'))">{{ __('roster.quiet.copy') }}</button>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>
    </div>
</x-filament-panels::page>
