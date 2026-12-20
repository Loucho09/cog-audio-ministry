{{-- One gear item, opened by its QR sticker or code (accounts Platinum S7): what it is, then what this person can do with it now.
     Phone: one column. Tablet and PC: the two cards side by side, as tall as each other. All rules live in EquipmentLoanService ($state, $reason). --}}
@php
    use App\Enums\ScanState;

    $loan = $item->openLoan;
    $since = fn ($date) => $date?->timezone(config('app.timezone'))->format('D, M j · g:i A');
    $reasonWords = ['name' => $borrowerFirstName ?? __('terms.gear.former_member'), 'when' => $since($loan?->borrowed_at), 'branch' => $item->branch?->name];
    // Live status (status word, who has it) only for states that may see it: never for another branch.
    $showLive = in_array($state, [ScanState::CanBorrow, ScanState::CanReturn], true);
    [$look, $icon] = match ($item->status->tone()) {
        'done' => ['ov-status-yes', 'heroicon-o-check'],
        'waiting' => ['ov-status-need', 'heroicon-o-clock'],
        default => ['ov-status-need', 'heroicon-o-exclamation-circle'],
    };
@endphp

<x-account-page :title="$item->name.' · Equipment'" :heading="$item->name" :kicker="$item->category">
    @if (session('status'))
        <x-account-flash>{{ session('status') }}</x-account-flash>
    @endif
    @if (session('error'))
        <x-account-flash error>{{ session('error') }}</x-account-flash>
    @endif
    @foreach ($errors->all() as $message)
        <x-account-flash error>{{ $message }}</x-account-flash>
    @endforeach

    <section data-enter data-item-card aria-labelledby="item-heading" class="ov-card ov-half">
        <div class="ov-card-head">
            <h2 id="item-heading" class="ov-title">{{ __('terms.gear.about') }}</h2>
            @if ($showLive)
                <span class="ov-status {{ $look }}">{{ svg($icon, '', ['aria-hidden' => 'true']) }}<span class="sr-only">{{ __('terms.gear.status') }}: </span>{{ $item->status->label() }}</span>
            @endif
        </div>

        <dl class="ac-facts">
            <div>
                <dt>{{ __('terms.gear.branch') }}</dt>
                <dd>{{ $item->branch?->name }}</dd>
            </div>
            <div>
                <dt>{{ __('terms.gear.location') }}</dt>
                <dd>{{ $item->location ?: '—' }}</dd>
            </div>
            @if ($state === ScanState::CanReturn)
                <div>
                    <dt>{{ __('terms.gear.who_has_it') }}</dt>
                    <dd>{{ __('terms.gear.borrowed_you', ['when' => $since($loan->borrowed_at)]) }}</dd>
                </div>
                @if ($loan->due_at)
                    <div>
                        <dt>{{ __('terms.gear.due_label') }}</dt>
                        <dd>{{ $since($loan->due_at) }}</dd>
                    </div>
                @endif
            @endif
        </dl>
    </section>

    <section data-enter aria-labelledby="action-heading" class="ov-card ov-half">
        @switch($state)
            @case(ScanState::CanBorrow)
                <h2 id="action-heading" class="ov-title">{{ __('terms.gear.borrow_heading') }}</h2>
                <p class="ov-note ac-hint">{{ __('terms.gear.borrow_hint') }}</p>
                <form method="POST" action="{{ route('equipment.borrow', $item) }}" x-data="{ busy: false }" @submit="busy = true" @pageshow.window="busy = false" class="mh-actions ac-bottom">
                    @csrf
                    <button type="submit" x-bind:disabled="busy" class="ov-btn ov-btn-main ov-btn-arrow">{{ __('terms.things.borrow') }}</button>
                </form>
                @break

            @case(ScanState::CanReturn)
                @include('equipment._return-form')
                @break

            @default
                {{-- Plain reason (UnavailableReason): what is going on, then one next step. --}}
                <div class="ov-row">
                    @include('partials.admin-home.ring', ['name' => $reason->tone() === 'waiting' ? 'heroicon-o-clock' : 'heroicon-o-exclamation-circle'])
                    <div class="ov-row-text">
                        <h2 id="action-heading" class="ov-title">{{ __('terms.unavailable.'.$reason->value.'.title', $reasonWords) }}</h2>
                        <p>{{ __('terms.unavailable.'.$reason->value.'.detail', $reasonWords) }}</p>
                        @if ($state === ScanState::BorrowedByOther && $loan?->due_at)
                            <p>{{ __('terms.unavailable.due', ['when' => $since($loan->due_at)]) }}</p>
                        @endif
                        <p class="ov-row-title">{{ __('terms.unavailable.'.$reason->value.'.next') }}</p>
                    </div>
                </div>
                @if ($state === ScanState::BorrowedByOther && $canReturnForOther)
                    <div class="mh-panel">
                        @include('equipment._return-form', ['heading' => __('terms.gear.return_for_them')])
                    </div>
                @endif
                <div class="mh-actions ac-bottom"><a href="{{ route('equipment.scanner') }}" class="ov-btn">{{ __('terms.things.scan_gear') }}</a></div>
        @endswitch
    </section>

    @if ($canCheck)
        @include('equipment._check-form')
    @endif
</x-account-page>
