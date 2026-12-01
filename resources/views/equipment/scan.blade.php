@php
    use App\Enums\ScanState;

    $loan = $item->openLoan;
    $mine = $state === ScanState::CanReturn;
    $btn = 'inline-flex min-h-12 w-full items-center justify-center rounded-console bg-primary-dark px-6 text-base font-semibold text-surface transition-opacity hover:opacity-90 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary focus-visible:ring-offset-2 focus-visible:ring-offset-background disabled:cursor-not-allowed disabled:opacity-60';
    $since = fn ($date) => $date?->timezone(config('app.timezone'))->format('D, M j · g:i A');
    // Tone per item status. Brand-only tones: no green or amber.
    $statusTone = ['available' => 'done', 'borrowed' => 'waiting', 'maintenance' => 'needs-you', 'retired' => 'needs-you'][$item->status->value];
    $reasonWords = ['name' => $borrowerFirstName ?? 'a former member', 'when' => $since($loan?->borrowed_at), 'branch' => $item->branch?->name];
@endphp

<x-app-layout :title="$item->name.' · Equipment'">
    <div class="mx-auto max-w-lg">
        @if (session('status'))
            <p role="status" class="mb-4 rounded-console border border-primary/40 bg-primary/5 px-4 py-3 text-sm font-medium text-text">{{ session('status') }}</p>
        @endif

        @if (session('error'))
            <p role="alert" class="mb-4 rounded-console border border-accent/40 bg-accent/10 px-4 py-3 text-sm font-medium text-accent-text">{{ session('error') }}</p>
        @endif

        @if ($errors->any())
            <div role="alert" class="mb-4 rounded-console border border-accent/40 bg-accent/10 px-4 py-3 text-sm text-accent-text">
                <ul class="list-inside list-disc">
                    @foreach ($errors->all() as $message)
                        <li>{{ $message }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <article class="rounded-console border border-border bg-surface">
            <header class="border-b border-border p-5">
                <p class="t-label text-text/70">EQ &mdash; {{ $item->category }}</p>
                <h1 class="mt-2 text-2xl font-bold tracking-tight text-text">{{ $item->name }}</h1>
            </header>

            <dl class="grid grid-cols-2 gap-x-4 gap-y-4 border-b border-border p-5 text-sm">
                <div>
                    <dt class="t-label text-text/70">Branch</dt>
                    <dd class="mt-1 text-text">{{ $item->branch?->name }}</dd>
                </div>
                <div>
                    <dt class="t-label text-text/70">Location</dt>
                    <dd class="mt-1 text-text">{{ $item->location ?: '—' }}</dd>
                </div>
                <div class="col-span-2">
                    <dt class="t-label text-text/70">Status</dt>
                    <dd class="mt-1">
                        <x-status-pill :tone="$statusTone" :label="$item->status->label()" />
                    </dd>
                </div>
            </dl>

            <div class="p-5">
                @switch($state)
                    @case(ScanState::CanBorrow)
                        <form method="POST" action="{{ route('equipment.borrow', $item) }}" x-data="{ busy: false }" @submit="busy = true" @pageshow.window="busy = false">
                            @csrf
                            <button type="submit" x-bind:disabled="busy" class="{{ $btn }}">{{ __('terms.things.borrow') }}</button>
                        </form>
                        @break

                    @case(ScanState::CanReturn)
                        <p class="text-sm text-text">{{ __('terms.gear.borrowed_you', ['when' => $since($loan->borrowed_at)]) }}</p>
                        @if ($loan->due_at)
                            <p class="mt-1 text-sm text-text">{{ __('terms.unavailable.due', ['when' => $since($loan->due_at)]) }}</p>
                        @endif

                        @include('equipment._return-form')
                        @break

                    @default
                        {{-- Plain reason (UnavailableReason): pill + sentence + one next step. --}}
                        <x-status-pill :tone="$reason->tone()" :label="__('terms.unavailable.'.$reason->value.'.title', $reasonWords)" />
                        <p class="mt-3 text-sm text-text">{{ __('terms.unavailable.'.$reason->value.'.detail', $reasonWords) }}</p>
                        <p class="mt-1 text-sm font-semibold text-text">{{ __('terms.unavailable.'.$reason->value.'.next') }}</p>
                        @if ($state === ScanState::BorrowedByOther && $loan?->due_at)
                            <p class="mt-1 text-sm text-text">{{ __('terms.unavailable.due', ['when' => $since($loan->due_at)]) }}</p>
                        @endif
                        @if ($state === ScanState::BorrowedByOther && $canReturnForOther)
                            @include('equipment._return-form', ['heading' => __('terms.gear.return_for_them')])
                        @endif
                        <a href="{{ route('equipment.scanner') }}" class="mt-4 inline-flex min-h-11 items-center text-sm font-medium text-primary-dark underline underline-offset-2 hover:no-underline dark:text-primary">{{ __('terms.things.scan_gear') }}</a>
                @endswitch
            </div>
        </article>
    </div>
</x-app-layout>
