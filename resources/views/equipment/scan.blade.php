@php
    use App\Enums\ScanState;

    $loan = $item->openLoan;
    $btn = 'inline-flex min-h-12 w-full items-center justify-center gap-2 rounded-full bg-button px-6 text-base font-semibold text-white transition-[filter] hover:brightness-110 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-signal focus-visible:ring-offset-2 focus-visible:ring-offset-background disabled:cursor-not-allowed disabled:opacity-60';
    $card = 'rounded-card border border-border bg-surface p-5 shadow-card sm:p-6';
    $since = fn ($date) => $date?->timezone(config('app.timezone'))->format('D, M j · g:i A');
    $reasonWords = ['name' => $borrowerFirstName ?? __('terms.gear.former_member'), 'when' => $since($loan?->borrowed_at), 'branch' => $item->branch?->name];
    // Live status (status pill, who has it) only for states that may see it: never for another branch.
    $showLive = in_array($state, [ScanState::CanBorrow, ScanState::CanReturn], true);
    // Items have no photo column: a category icon stands in.
    $category = mb_strtolower((string) $item->category);
    $icon = match (true) {
        str_contains($category, 'mic') => 'microphone',
        str_contains($category, 'head') || str_contains($category, 'monitor') => 'headphones',
        str_contains($category, 'cable') || str_contains($category, 'power') => 'plug-connected',
        default => 'adjustments-horizontal',
    };
@endphp

<x-app-layout :title="$item->name.' · Equipment'">
    {{-- V14 (S4d) "Manage" layout: big item card, then the actions. Phone: one column, Borrow sticks above the bottom tabs.
         Tablet and PC: one centred column (the page has one job). --}}
    <div class="mx-auto max-w-2xl space-y-4 sm:space-y-5">
        @if (session('status'))
            <p role="status" class="rounded-card border border-primary/40 bg-primary/5 px-4 py-3 text-sm font-medium text-text">{{ session('status') }}</p>
        @endif

        @if (session('error'))
            <p role="alert" class="rounded-card border border-accent/40 bg-accent/10 px-4 py-3 text-sm font-medium text-accent-text">{{ session('error') }}</p>
        @endif

        @if ($errors->any())
            <div role="alert" class="rounded-card border border-accent/40 bg-accent/10 px-4 py-3 text-sm text-accent-text">
                <ul class="list-inside list-disc">
                    @foreach ($errors->all() as $message)
                        <li>{{ $message }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <article data-enter data-item-card class="{{ $card }}">
            <div class="flex items-start gap-4">
                <span class="flex h-16 w-16 shrink-0 items-center justify-center rounded-inner border border-border bg-background text-primary-dark dark:text-primary sm:h-20 sm:w-20" aria-hidden="true">
                    <x-tabler-icon :name="$icon" class="h-8 w-8 sm:h-10 sm:w-10" />
                </span>
                <div class="min-w-0 flex-1">
                    <p class="t-label text-text/70">EQ &mdash; {{ $item->category }}</p>
                    <h1 class="mt-1 break-words text-2xl font-bold tracking-tight text-text sm:text-3xl">{{ $item->name }}</h1>
                    @if ($showLive)
                        <p class="mt-3"><span class="sr-only">{{ __('terms.gear.status') }}: </span><x-status-pill :tone="$item->status->tone()" :label="$item->status->label()" /></p>
                    @endif
                </div>
            </div>

            <dl class="mt-5 grid grid-cols-2 gap-x-4 gap-y-4 border-t border-border pt-5 text-sm">
                <div class="min-w-0">
                    <dt class="t-label text-text/70">{{ __('terms.gear.branch') }}</dt>
                    <dd class="mt-1 break-words text-text">{{ $item->branch?->name }}</dd>
                </div>
                <div class="min-w-0">
                    <dt class="t-label text-text/70">{{ __('terms.gear.location') }}</dt>
                    <dd class="mt-1 break-words text-text">{{ $item->location ?: '—' }}</dd>
                </div>
                @if ($state === ScanState::CanReturn)
                    <div class="col-span-2 sm:col-span-1">
                        <dt class="t-label text-text/70">{{ __('terms.gear.who_has_it') }}</dt>
                        <dd class="mt-1 text-text">{{ __('terms.gear.borrowed_you', ['when' => $since($loan->borrowed_at)]) }}</dd>
                    </div>
                    @if ($loan->due_at)
                        <div class="col-span-2 sm:col-span-1">
                            <dt class="t-label text-text/70">{{ __('terms.gear.due_label') }}</dt>
                            <dd class="mt-1 font-mono text-text">{{ $since($loan->due_at) }}</dd>
                        </div>
                    @endif
                @endif
            </dl>
        </article>

        @switch($state)
            @case(ScanState::CanBorrow)
                {{-- One action. Phone: a big bar stuck above the bottom tabs (and the safe area); 640+: in the flow. --}}
                <div data-enter class="sticky bottom-[calc(4rem+env(safe-area-inset-bottom))] z-10 -mx-5 bg-background px-5 py-3 sm:static sm:mx-0 sm:bg-transparent sm:p-0">
                    <form method="POST" action="{{ route('equipment.borrow', $item) }}" x-data="{ busy: false }" @submit="busy = true" @pageshow.window="busy = false">
                        @csrf
                        <button type="submit" x-bind:disabled="busy" class="{{ $btn }}">{{ __('terms.things.borrow') }}</button>
                    </form>
                </div>
                @break

            @case(ScanState::CanReturn)
                <section data-enter class="{{ $card }}">
                    @include('equipment._return-form')
                </section>
                @break

            @default
                {{-- Plain reason (UnavailableReason): pill + sentence + one next step. --}}
                <section data-enter class="{{ $card }}">
                    <x-status-pill :tone="$reason->tone()" :label="__('terms.unavailable.'.$reason->value.'.title', $reasonWords)" />
                    <p class="mt-3 text-base text-text">{{ __('terms.unavailable.'.$reason->value.'.detail', $reasonWords) }}</p>
                    <p class="mt-1 text-base font-semibold text-text">{{ __('terms.unavailable.'.$reason->value.'.next') }}</p>
                    @if ($state === ScanState::BorrowedByOther && $loan?->due_at)
                        <p class="mt-1 text-sm text-text">{{ __('terms.unavailable.due', ['when' => $since($loan->due_at)]) }}</p>
                    @endif
                    @if ($state === ScanState::BorrowedByOther && $canReturnForOther)
                        <div class="mt-5 border-t border-border pt-5">
                            @include('equipment._return-form', ['heading' => __('terms.gear.return_for_them')])
                        </div>
                    @endif
                    <a href="{{ route('equipment.scanner') }}" class="mt-5 inline-flex min-h-11 items-center justify-center gap-2 rounded-full border border-control px-5 text-sm font-semibold text-text transition-colors hover:border-primary focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-signal">
                        <x-tabler-icon name="qrcode" class="h-5 w-5 shrink-0" />
                        {{ __('terms.things.scan_gear') }}
                    </a>
                </section>
        @endswitch
    </div>
</x-app-layout>
