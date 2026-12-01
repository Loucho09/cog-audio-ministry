<x-filament-panels::page>
    @php
        $cell = 'padding: 0.5rem 0.75rem; border-bottom: 1px solid rgba(128,128,128,0.25);';
        $num = $cell.' text-align: right; font-variant-numeric: tabular-nums;';
    @endphp

    <x-filament::section heading="Pick a period">
        <div style="display: flex; flex-wrap: wrap; gap: 1rem; align-items: flex-end;">
            <label style="display: grid; gap: 0.25rem;">
                <span class="fi-section-header-description">Period</span>
                <x-filament::input.wrapper>
                    <x-filament::input.select wire:model.live="period">
                        <option value="this_month">This month</option>
                        <option value="last_month">Last month</option>
                        <option value="last_3_months">Last 3 months</option>
                        <option value="custom">Pick dates</option>
                    </x-filament::input.select>
                </x-filament::input.wrapper>
            </label>

            @if ($period === 'custom')
                <label style="display: grid; gap: 0.25rem;">
                    <span class="fi-section-header-description">From</span>
                    <x-filament::input.wrapper>
                        <x-filament::input type="date" wire:model.live="from" />
                    </x-filament::input.wrapper>
                </label>
                <label style="display: grid; gap: 0.25rem;">
                    <span class="fi-section-header-description">To</span>
                    <x-filament::input.wrapper>
                        <x-filament::input type="date" wire:model.live="to" />
                    </x-filament::input.wrapper>
                </label>
            @endif

            @if ($this->isSuperAdmin())
                <label style="display: grid; gap: 0.25rem;">
                    <span class="fi-section-header-description">Branch</span>
                    <x-filament::input.wrapper>
                        <x-filament::input.select wire:model.live="branchId">
                            <option value="">All branches</option>
                            @foreach ($this->branchOptions() as $id => $name)
                                <option value="{{ $id }}">{{ $name }}</option>
                            @endforeach
                        </x-filament::input.select>
                    </x-filament::input.wrapper>
                </label>
            @endif
        </div>
        @if ($filter)
            <p class="fi-section-header-description" style="margin-top: 0.75rem;">
                Showing duties from {{ $filter->from->format('M j, Y') }} to {{ $filter->to->format('M j, Y') }}.
            </p>
        @else
            <p style="margin-top: 0.75rem; color: rgb(var(--danger-600, 220 38 38));">
                Please pick a start and end date. The end date cannot be before the start, and the period can be at most a year.
            </p>
        @endif
    </x-filament::section>

    @if ($totals)
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(9rem, 1fr)); gap: 1rem;">
            @foreach ([
                ['Total duties', $totals['total']],
                [__('terms.duty.accepted'), $totals['accepted']],
                [__('terms.duty.declined'), $totals['declined']],
                [__('terms.duty.assigned'), $totals['no_reply']],
                [__('terms.duty.swapped'), $totals['covered']],
            ] as [$label, $value])
                <x-filament::section>
                    <div class="fi-section-header-description">{{ $label }}</div>
                    <div style="font-size: 1.75rem; font-weight: 600; font-variant-numeric: tabular-nums;">{{ $value }}</div>
                </x-filament::section>
            @endforeach
        </div>

        <x-filament::section heading="By member">
            <x-slot name="afterHeader">
                <x-filament::button size="sm" color="gray" icon="heroicon-m-arrow-down-tray" wire:click="downloadMembers">Download CSV</x-filament::button>
            </x-slot>
            @if ($members->isEmpty())
                <p class="fi-section-header-description">No duties in this period.</p>
            @else
                <div style="overflow-x: auto;">
                    <table style="width: 100%; border-collapse: collapse; font-size: 0.875rem;">
                        <thead>
                            <tr style="text-align: right;">
                                <th style="{{ $cell }} text-align: left;">Member</th>
                                <th style="{{ $num }}">Duties</th>
                                <th style="{{ $num }}">{{ __('terms.duty.accepted') }}</th>
                                <th style="{{ $num }}">{{ __('terms.duty.declined') }}</th>
                                <th style="{{ $num }}">{{ __('terms.duty.assigned') }}</th>
                                <th style="{{ $num }}">{{ __('terms.duty.swapped') }}</th>
                                <th style="{{ $num }}">Replied</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($members as $row)
                                <tr>
                                    <td style="{{ $cell }}">{{ $row->label }}</td>
                                    <td style="{{ $num }}">{{ $row->total }}</td>
                                    <td style="{{ $num }}">{{ $row->accepted }}</td>
                                    <td style="{{ $num }}">{{ $row->declined }}</td>
                                    <td style="{{ $num }}">{{ $row->noReply }}</td>
                                    <td style="{{ $num }}">{{ $row->covered }}</td>
                                    <td style="{{ $num }}">{{ $row->replyRate() }}%</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </x-filament::section>

        <x-filament::section heading="By duty type">
            <x-slot name="afterHeader">
                <x-filament::button size="sm" color="gray" icon="heroicon-m-arrow-down-tray" wire:click="downloadDutyRoles">Download CSV</x-filament::button>
            </x-slot>
            @if ($dutyRoles->isEmpty())
                <p class="fi-section-header-description">No duties in this period.</p>
            @else
                <div style="overflow-x: auto;">
                    <table style="width: 100%; border-collapse: collapse; font-size: 0.875rem;">
                        <thead>
                            <tr>
                                <th style="{{ $cell }} text-align: left;">Duty type</th>
                                <th style="{{ $num }}">Duties</th>
                                <th style="{{ $num }}">People serving</th>
                                <th style="{{ $num }}">{{ __('terms.duty.accepted') }}</th>
                                <th style="{{ $num }}">{{ __('terms.duty.declined') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($dutyRoles as $row)
                                <tr>
                                    <td style="{{ $cell }}">{{ $row->label }}</td>
                                    <td style="{{ $num }}">{{ $row->total }}</td>
                                    <td style="{{ $num }}">{{ $row->people }}</td>
                                    <td style="{{ $num }}">{{ $row->accepted }}</td>
                                    <td style="{{ $num }}">{{ $row->declined }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </x-filament::section>
    @endif
</x-filament-panels::page>
