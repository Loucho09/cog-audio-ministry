{{-- /admin/reports (App\Filament\Pages\Reports; data from App\Services\DutyReport). V14 (S6e): app look like the Overview (S6b):
     16px cards with the soft shadow, pill fields and Download pills, the totals as stat tiles (big mono number, real value for
     screen readers, counts up once), a thin reply-rate meter per member (decorative; the % stays as text). Wording, data, filters and the
     CSV downloads are unchanged. Phone: fields stack full width (16px text, no iOS zoom), tables become one card row per line.
     The entrance plays on the first load only (not after a filter change). Utilities: scoped Tailwind build under .cog-admin-home. --}}
<x-filament-panels::page>
    @php
        $enter = \Livewire\Livewire::isLivewireRequest() ? '' : 'data-enter';
        $card = 'min-w-0 rounded-card border border-border bg-surface shadow-card dark:border-control';
        $label = 'font-mono text-[0.6875rem] font-medium uppercase tracking-[0.08em] text-muted';
        $th = 'px-5 py-3 font-mono text-[0.6875rem] font-medium uppercase tracking-[0.08em] text-muted xl:px-6';
        $td = 'px-5 py-3.5 xl:px-6';
        $num = 'text-right font-mono text-[0.8125rem] tabular-nums text-text';
        $box = 'flex flex-col gap-1 rounded-card border border-border bg-surface p-4 text-text shadow-card sm:p-5 xl:gap-1.5 xl:p-6 dark:border-control';
        $boxNum = 'mt-1 font-mono text-[2rem] font-semibold leading-none tracking-tight tabular-nums md:text-4xl xl:text-5xl';
        $hint = 'mt-1 text-xs text-body xl:text-[0.8125rem]';
        $field = 'min-h-11 w-full rounded-full border border-control bg-surface px-4 text-base text-text focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-dark sm:w-auto sm:min-w-[11rem] sm:text-sm';
        $btn = 'inline-flex min-h-11 shrink-0 items-center justify-center whitespace-nowrap rounded-full border border-primary bg-surface px-4 text-sm font-semibold text-primary-dark transition-colors duration-fast hover:bg-primary/5 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-dark disabled:cursor-wait disabled:opacity-70 md:px-5 dark:text-primary';
        $head = 'flex items-center justify-between gap-3 border-b border-border px-5 py-4 xl:px-6 dark:border-control';
        $tr = 'transition-colors duration-fast hover:bg-text/[0.03]';
        $meter = 'block h-1.5 overflow-hidden rounded-full bg-border dark:bg-control';
        $figure = fn ($n) => '<span class="sr-only">'.(int) $n.'</span><span aria-hidden="true" data-count-up="'.(int) $n.'">'.(int) $n.'</span>';
    @endphp

    <div class="cog-admin-home" data-reports>
    <div class="flex flex-col gap-4 md:gap-5 xl:gap-6">
        {{-- Period picker: one card, mono labels, pill fields. Phone: one column, full-width fields. --}}
        <section aria-labelledby="report-period" data-report-filters {!! $enter !!} class="{{ $card }} p-4 sm:p-5 xl:p-6">
            <div class="grid gap-3 sm:flex sm:flex-wrap sm:items-end sm:gap-4">
                <label class="grid gap-1.5">
                    <span id="report-period" class="{{ $label }}">{{ __('terms.reports.period') }}</span>
                    <select wire:model.live="period" class="{{ $field }}">
                            <option value="this_month">This month</option>
                            <option value="last_month">Last month</option>
                            <option value="last_3_months">Last 3 months</option>
                            <option value="custom">Pick dates</option>
                        </select>
                </label>

                @if ($period === 'custom')
                    <label class="grid gap-1.5">
                        <span class="{{ $label }}">From</span>
                        <input type="date" wire:model.live="from" class="{{ $field }} font-mono">
                    </label>
                    <label class="grid gap-1.5">
                        <span class="{{ $label }}">To</span>
                        <input type="date" wire:model.live="to" class="{{ $field }} font-mono">
                    </label>
                @endif

                @if ($this->isSuperAdmin())
                    <label class="grid gap-1.5">
                        <span class="{{ $label }}">Branch</span>
                        <select wire:model.live="branchId" class="{{ $field }}">
                                <option value="">All branches</option>
                                @foreach ($this->branchOptions() as $id => $name)
                                    <option value="{{ $id }}">{{ $name }}</option>
                                @endforeach
                            </select>
                    </label>
                @endif
            </div>
            <div aria-live="polite">
                @if ($filter)
                    <p class="mt-4 text-sm text-body">
                        Showing duties from <span class="font-mono text-[0.8125rem] text-text">{{ $filter->from->format('M j, Y') }}</span>
                        to <span class="font-mono text-[0.8125rem] text-text">{{ $filter->to->format('M j, Y') }}</span>.
                    </p>
                @else
                    <p class="mt-4 text-sm font-semibold text-live" role="alert">
                        Please pick a start and end date. The end date cannot be before the start, and the period can be at most a year.
                    </p>
                @endif
            </div>
        </section>

        @if ($totals)
            {{-- CH 01–05 as stat tiles: 2 per row on phone (the last one full width), 5 in a row from tablet. Short labels on tablet. --}}
            <section aria-label="{{ __('terms.reports.channels') }}" data-report-boxes class="grid grid-cols-2 gap-3 md:grid-cols-5 md:gap-4 xl:gap-6">
                @foreach ([
                    ['ch1', $totals['total'], ''],
                    ['ch2', $totals['accepted'], ''],
                    ['ch3', $totals['declined'], ''],
                    ['ch4', $totals['no_reply'], $totals['no_reply'] > 0 ? 'text-warn' : ''],
                    ['ch5', $totals['covered'], ''],
                ] as [$key, $value, $tone])
                    <div {!! $enter !!} class="{{ $box }} {{ $loop->last ? 'col-span-2 md:col-span-1' : '' }}">
                        <span class="{{ $label }} hidden md:block xl:hidden">{{ __('terms.reports.'.$key.'_short') }}</span>
                        <span class="{{ $label }} md:hidden xl:block">{{ __('terms.reports.'.$key) }}</span>
                        <span class="{{ $boxNum }} {{ $tone }}">{!! $figure($value) !!}</span>
                        <span class="{{ $hint }}">{{ __('terms.reports.'.$key.'_hint') }}</span>
                    </div>
                @endforeach
            </section>

            {{-- By member --}}
            <section aria-labelledby="report-members" data-report-card="members" {!! $enter !!} class="{{ $card }} overflow-hidden">
                <div class="{{ $head }}">
                    <div class="flex min-w-0 flex-col gap-0.5">
                        <h2 id="report-members" class="text-lg font-bold text-text">{{ __('terms.reports.by_member') }}</h2>
                        <span class="{{ $label }}">{{ trans_choice('terms.reports.members_count', $members->count(), ['count' => $members->count()]) }}</span>
                    </div>
                    <button type="button" wire:click="downloadMembers" wire:loading.attr="disabled" wire:target="downloadMembers" class="{{ $btn }}">{{ __('terms.reports.download') }}</button>
                </div>
                @if ($members->isEmpty())
                    <p class="px-5 py-5 text-[0.9375rem] text-body xl:px-6">{{ __('terms.reports.empty') }}</p>
                @else
                    <ul class="divide-y divide-text/5 md:hidden">
                        @foreach ($members as $row)
                            <li class="flex flex-col gap-1.5 px-5 py-3.5">
                                <span class="flex items-center justify-between gap-3">
                                    <span class="min-w-0 text-[0.9375rem] font-semibold text-text">{{ $row->label }}</span>
                                    <span class="shrink-0 font-mono text-[0.8125rem] text-text">{{ $row->replyRate() }}% {{ __('terms.reports.replied') }}</span>
                                </span>
                                <span aria-hidden="true" data-reply-meter class="{{ $meter }}"><span class="block h-full rounded-full bg-primary" style="width: {{ $row->replyRate() }}%"></span></span>
                                <span class="font-mono text-xs text-body">{{ trans_choice('terms.reports.duties_count', $row->total, ['count' => $row->total]) }} · {{ $row->accepted }} {{ __('terms.reports.yes') }} · {{ $row->declined }} {{ __('terms.reports.no') }} · <span class="{{ $row->noReply > 0 ? 'text-warn' : '' }}">{{ $row->noReply }} {{ __('terms.reports.no_reply') }}</span> · {{ $row->covered }} {{ __('terms.reports.covered') }}</span>
                            </li>
                        @endforeach
                    </ul>
                    <div class="hidden overflow-x-auto md:block">
                        <table class="w-full border-collapse text-sm">
                            <thead>
                                <tr class="border-b border-border dark:border-control">
                                    <th scope="col" class="{{ $th }} text-left">Member</th>
                                    <th scope="col" class="{{ $th }} text-right">Duties</th>
                                    <th scope="col" class="{{ $th }} text-right">{{ __('terms.duty.accepted') }}</th>
                                    <th scope="col" class="{{ $th }} text-right">{{ __('terms.duty.declined') }}</th>
                                    <th scope="col" class="{{ $th }} text-right">{{ __('terms.duty.assigned') }}</th>
                                    <th scope="col" class="{{ $th }} text-right">{{ __('terms.duty.swapped') }}</th>
                                    <th scope="col" class="{{ $th }} text-right">Replied</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-text/5">
                                @foreach ($members as $row)
                                    <tr class="{{ $tr }}">
                                        <th scope="row" class="{{ $td }} text-left font-medium text-text">{{ $row->label }}</th>
                                        <td class="{{ $td }} {{ $num }}">{{ $row->total }}</td>
                                        <td class="{{ $td }} {{ $num }}">{{ $row->accepted }}</td>
                                        <td class="{{ $td }} {{ $num }}">{{ $row->declined }}</td>
                                        <td class="{{ $td }} {{ $num }} {{ $row->noReply > 0 ? '!text-warn' : '' }}">{{ $row->noReply }}</td>
                                        <td class="{{ $td }} {{ $num }}">{{ $row->covered }}</td>
                                        <td class="{{ $td }} {{ $num }}">
                                            <span class="inline-flex items-center justify-end gap-2.5">
                                                <span aria-hidden="true" data-reply-meter class="{{ $meter }} hidden w-16 lg:block"><span class="block h-full rounded-full bg-primary" style="width: {{ $row->replyRate() }}%"></span></span>
                                                <span class="min-w-[2.75rem]">{{ $row->replyRate() }}%</span>
                                            </span>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </section>

            {{-- By duty type --}}
            <section aria-labelledby="report-types" data-report-card="types" {!! $enter !!} class="{{ $card }} overflow-hidden">
                <div class="{{ $head }}">
                    <div class="flex min-w-0 flex-col gap-0.5">
                        <h2 id="report-types" class="text-lg font-bold text-text">{{ __('terms.reports.by_duty_type') }}</h2>
                        <span class="{{ $label }}">{{ trans_choice('terms.reports.types_count', $dutyRoles->count(), ['count' => $dutyRoles->count()]) }}</span>
                    </div>
                    <button type="button" wire:click="downloadDutyRoles" wire:loading.attr="disabled" wire:target="downloadDutyRoles" class="{{ $btn }}">{{ __('terms.reports.download') }}</button>
                </div>
                @if ($dutyRoles->isEmpty())
                    <p class="px-5 py-5 text-[0.9375rem] text-body xl:px-6">{{ __('terms.reports.empty') }}</p>
                @else
                    <ul class="divide-y divide-text/5 md:hidden">
                        @foreach ($dutyRoles as $row)
                            <li class="flex flex-col gap-1 px-5 py-3.5">
                                <span class="text-[0.9375rem] font-semibold text-text">{{ $row->label }}</span>
                                <span class="font-mono text-xs text-body">{{ trans_choice('terms.reports.duties_count', $row->total, ['count' => $row->total]) }} · {{ trans_choice('terms.reports.people_count', $row->people, ['count' => $row->people]) }} · {{ $row->accepted }} {{ __('terms.reports.yes') }} · {{ $row->declined }} {{ __('terms.reports.no') }}</span>
                            </li>
                        @endforeach
                    </ul>
                    <div class="hidden overflow-x-auto md:block">
                        <table class="w-full border-collapse text-sm">
                            <thead>
                                <tr class="border-b border-border dark:border-control">
                                    <th scope="col" class="{{ $th }} text-left">Duty type</th>
                                    <th scope="col" class="{{ $th }} text-right">Duties</th>
                                    <th scope="col" class="{{ $th }} text-right">People serving</th>
                                    <th scope="col" class="{{ $th }} text-right">{{ __('terms.duty.accepted') }}</th>
                                    <th scope="col" class="{{ $th }} text-right">{{ __('terms.duty.declined') }}</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-text/5">
                                @foreach ($dutyRoles as $row)
                                    <tr class="{{ $tr }}">
                                        <th scope="row" class="{{ $td }} text-left font-medium text-text">{{ $row->label }}</th>
                                        <td class="{{ $td }} {{ $num }}">{{ $row->total }}</td>
                                        <td class="{{ $td }} {{ $num }}">{{ $row->people }}</td>
                                        <td class="{{ $td }} {{ $num }}">{{ $row->accepted }}</td>
                                        <td class="{{ $td }} {{ $num }}">{{ $row->declined }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </section>
        @endif
    </div>
    </div>
</x-filament-panels::page>
