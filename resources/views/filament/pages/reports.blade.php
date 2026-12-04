{{-- /admin/reports (App\Filament\Pages\Reports; data from App\Services\DutyReport). Admin restyle v2 S3: flat cards, the totals as
     CH boxes like the admin home (partials/admin-home/boxes), mono numbers. Phone: tables become one card per row with a mono line.
     Utilities: the scoped Tailwind build under .cog-admin-home (tailwind.admin-home.config.js). --}}
<x-filament-panels::page>
    @php
        $card = 'min-w-0 rounded-console border border-border bg-surface dark:border-control';
        $label = 'font-mono text-[0.6875rem] uppercase tracking-[0.06em] text-body';
        $th = 'px-4 py-2.5 font-mono text-[0.6875rem] font-medium uppercase tracking-[0.06em] text-body xl:px-[1.125rem]';
        $td = 'px-4 py-3 xl:px-[1.125rem]';
        $num = 'text-right font-mono text-[0.8125rem] tabular-nums text-text';
        $box = 'flex flex-col gap-0.5 rounded-console border border-border bg-surface p-3 text-text md:gap-1 md:p-3.5 xl:gap-1.5 xl:p-4 dark:border-control';
        $boxNum = 'font-mono text-2xl font-semibold leading-tight md:text-[1.625rem] xl:text-3xl';
        $hint = 'text-xs text-body xl:text-[0.8125rem]';
        $field = 'min-h-11 min-w-[10rem] rounded-console border border-control bg-surface px-3 text-sm text-text focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-dark';
        $btn = 'inline-flex min-h-11 shrink-0 items-center justify-center whitespace-nowrap rounded-console border border-primary bg-surface px-3.5 text-sm font-semibold text-primary-dark hover:bg-primary/5 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-dark disabled:cursor-wait disabled:opacity-70 md:px-4 dark:text-primary';
    @endphp

    <div class="cog-admin-home" data-reports>
    <div class="flex flex-col gap-4 md:gap-5">
        {{-- Period picker: one flat card, mono labels. --}}
        <section aria-labelledby="report-period" class="{{ $card }} px-4 py-3.5 xl:px-[1.125rem] xl:py-4">
            <div class="flex flex-wrap items-end gap-3 md:gap-4">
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
                        <input type="date" wire:model.live="from" class="{{ $field }}">
                    </label>
                    <label class="grid gap-1.5">
                        <span class="{{ $label }}">To</span>
                        <input type="date" wire:model.live="to" class="{{ $field }}">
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
                    <p class="mt-3 text-sm text-body">
                        Showing duties from <span class="font-mono text-[0.8125rem] text-text">{{ $filter->from->format('M j, Y') }}</span>
                        to <span class="font-mono text-[0.8125rem] text-text">{{ $filter->to->format('M j, Y') }}</span>.
                    </p>
                @else
                    <p class="mt-3 text-sm font-semibold text-live" role="alert">
                        Please pick a start and end date. The end date cannot be before the start, and the period can be at most a year.
                    </p>
                @endif
            </div>
        </section>

        @if ($totals)
            {{-- CH 01–05: 2 per row on phone (the last one full width), 5 in a row from tablet. Short labels on tablet, like the admin home. --}}
            <section aria-label="{{ __('terms.reports.channels') }}" data-report-boxes class="grid grid-cols-2 gap-2.5 md:grid-cols-5 xl:gap-3">
                @foreach ([
                    ['ch1', $totals['total'], ''],
                    ['ch2', $totals['accepted'], ''],
                    ['ch3', $totals['declined'], ''],
                    ['ch4', $totals['no_reply'], $totals['no_reply'] > 0 ? 'text-warn' : ''],
                    ['ch5', $totals['covered'], ''],
                ] as [$key, $value, $tone])
                    <div class="{{ $box }} {{ $loop->last ? 'col-span-2 md:col-span-1' : '' }}">
                        <span class="{{ $label }} hidden md:block xl:hidden">{{ __('terms.reports.'.$key.'_short') }}</span>
                        <span class="{{ $label }} md:hidden xl:block">{{ __('terms.reports.'.$key) }}</span>
                        <span class="{{ $boxNum }} {{ $tone }}">{{ $value }}</span>
                        <span class="{{ $hint }}">{{ __('terms.reports.'.$key.'_hint') }}</span>
                    </div>
                @endforeach
            </section>

            {{-- By member --}}
            <section aria-labelledby="report-members" class="{{ $card }}">
                <div class="flex items-center justify-between gap-3 border-b border-border px-4 py-3 xl:px-[1.125rem] dark:border-control">
                    <div class="flex min-w-0 flex-col gap-0.5">
                        <h2 id="report-members" class="text-[1.0625rem] font-bold text-text">{{ __('terms.reports.by_member') }}</h2>
                        <span class="{{ $label }}">{{ trans_choice('terms.reports.members_count', $members->count(), ['count' => $members->count()]) }}</span>
                    </div>
                    <button type="button" wire:click="downloadMembers" wire:loading.attr="disabled" wire:target="downloadMembers" class="{{ $btn }}">{{ __('terms.reports.download') }}</button>
                </div>
                @if ($members->isEmpty())
                    <p class="px-4 py-4 text-[0.9375rem] text-body xl:px-[1.125rem]">{{ __('terms.reports.empty') }}</p>
                @else
                    <ul class="divide-y divide-text/5 md:hidden">
                        @foreach ($members as $row)
                            <li class="flex flex-col gap-1 px-4 py-3">
                                <span class="flex items-center justify-between gap-3">
                                    <span class="text-[0.9375rem] font-semibold text-text">{{ $row->label }}</span>
                                    <span class="font-mono text-[0.8125rem] text-text">{{ $row->replyRate() }}% {{ __('terms.reports.replied') }}</span>
                                </span>
                                <span class="font-mono text-xs text-body">{{ trans_choice('terms.reports.duties_count', $row->total, ['count' => $row->total]) }} · {{ $row->accepted }} {{ __('terms.reports.yes') }} · {{ $row->declined }} {{ __('terms.reports.no') }} · {{ $row->noReply }} {{ __('terms.reports.no_reply') }} · {{ $row->covered }} {{ __('terms.reports.covered') }}</span>
                            </li>
                        @endforeach
                    </ul>
                    <div class="hidden overflow-x-auto md:block">
                        <table class="w-full border-collapse text-sm">
                            <thead class="bg-background">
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
                                    <tr>
                                        <th scope="row" class="{{ $td }} text-left font-medium text-text">{{ $row->label }}</th>
                                        <td class="{{ $td }} {{ $num }}">{{ $row->total }}</td>
                                        <td class="{{ $td }} {{ $num }}">{{ $row->accepted }}</td>
                                        <td class="{{ $td }} {{ $num }}">{{ $row->declined }}</td>
                                        <td class="{{ $td }} {{ $num }} {{ $row->noReply > 0 ? '!text-warn' : '' }}">{{ $row->noReply }}</td>
                                        <td class="{{ $td }} {{ $num }}">{{ $row->covered }}</td>
                                        <td class="{{ $td }} {{ $num }}">{{ $row->replyRate() }}%</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </section>

            {{-- By duty type --}}
            <section aria-labelledby="report-types" class="{{ $card }}">
                <div class="flex items-center justify-between gap-3 border-b border-border px-4 py-3 xl:px-[1.125rem] dark:border-control">
                    <div class="flex min-w-0 flex-col gap-0.5">
                        <h2 id="report-types" class="text-[1.0625rem] font-bold text-text">{{ __('terms.reports.by_duty_type') }}</h2>
                        <span class="{{ $label }}">{{ trans_choice('terms.reports.types_count', $dutyRoles->count(), ['count' => $dutyRoles->count()]) }}</span>
                    </div>
                    <button type="button" wire:click="downloadDutyRoles" wire:loading.attr="disabled" wire:target="downloadDutyRoles" class="{{ $btn }}">{{ __('terms.reports.download') }}</button>
                </div>
                @if ($dutyRoles->isEmpty())
                    <p class="px-4 py-4 text-[0.9375rem] text-body xl:px-[1.125rem]">{{ __('terms.reports.empty') }}</p>
                @else
                    <ul class="divide-y divide-text/5 md:hidden">
                        @foreach ($dutyRoles as $row)
                            <li class="flex flex-col gap-1 px-4 py-3">
                                <span class="text-[0.9375rem] font-semibold text-text">{{ $row->label }}</span>
                                <span class="font-mono text-xs text-body">{{ trans_choice('terms.reports.duties_count', $row->total, ['count' => $row->total]) }} · {{ trans_choice('terms.reports.people_count', $row->people, ['count' => $row->people]) }} · {{ $row->accepted }} {{ __('terms.reports.yes') }} · {{ $row->declined }} {{ __('terms.reports.no') }}</span>
                            </li>
                        @endforeach
                    </ul>
                    <div class="hidden overflow-x-auto md:block">
                        <table class="w-full border-collapse text-sm">
                            <thead class="bg-background">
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
                                    <tr>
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
