@php
    use App\Enums\ScanState;

    $loan = $item->openLoan;
    $mine = $state === ScanState::CanReturn;
    $btn = 'inline-flex min-h-12 w-full items-center justify-center rounded-console bg-primary-dark px-6 text-base font-semibold text-surface transition-opacity hover:opacity-90 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary focus-visible:ring-offset-2 focus-visible:ring-offset-background disabled:cursor-not-allowed disabled:opacity-60';
    $since = fn ($date) => $date?->timezone(config('app.timezone'))->format('D, M j · g:i A');
    $firstName = $loan?->borrower ? (preg_split('/\s+/', trim($loan->borrower->name))[0] ?? '') : null;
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
                    <dd class="mt-1 flex items-center gap-2 font-mono text-text">
                        @if ($item->status === \App\Enums\EquipmentStatus::Available)
                            <span class="h-2 w-2 rounded-full bg-signal" aria-hidden="true"></span>
                        @endif
                        {{ $item->status->label() }}
                    </dd>
                </div>
            </dl>

            <div class="p-5">
                @switch($state)
                    @case(ScanState::CanBorrow)
                        <form method="POST" action="{{ route('equipment.borrow', $item) }}" x-data="{ busy: false }" @submit="busy = true">
                            @csrf
                            <button type="submit" x-bind:disabled="busy" class="{{ $btn }}">Borrow</button>
                        </form>
                        @break

                    @case(ScanState::CanReturn)
                        <p class="text-sm text-text">Borrowed by you since <span class="font-mono">{{ $since($loan->borrowed_at) }}</span>.</p>
                        @if ($loan->due_at)
                            <p class="mt-1 text-sm text-text">Due <span class="font-mono">{{ $since($loan->due_at) }}</span>.</p>
                        @endif

                        <form method="POST" action="{{ route('equipment.return', $item) }}" x-data="{ busy: false }" @submit="busy = true" class="mt-5 space-y-5">
                            @csrf
                            <fieldset>
                                <legend class="t-label text-text/70">Condition</legend>
                                <div class="mt-2 space-y-2">
                                    @foreach ($conditions as $condition)
                                        <label class="flex min-h-11 cursor-pointer items-center gap-3 rounded-console border border-border px-3 text-sm text-text has-[:checked]:border-primary">
                                            <input type="radio" name="condition" value="{{ $condition->value }}" class="text-primary focus:ring-primary" @checked(old('condition', 'ok') === $condition->value)>
                                            {{ $condition->label() }}
                                        </label>
                                    @endforeach
                                </div>
                            </fieldset>

                            <div>
                                <label for="note" class="t-label text-text/70">Note (optional)</label>
                                <textarea id="note" name="note" rows="3" maxlength="500" class="mt-2 block w-full rounded-console border border-border bg-surface text-sm text-text focus:border-primary focus:ring-primary">{{ old('note') }}</textarea>
                            </div>

                            <button type="submit" x-bind:disabled="busy" class="{{ $btn }}">Return</button>
                        </form>
                        @break

                    @case(ScanState::BorrowedByOther)
                        <p class="text-sm text-text">
                            Borrowed by {{ $firstName ?: 'a former member' }}
                            since <span class="font-mono">{{ $loan->borrowed_at->timezone(config('app.timezone'))->diffForHumans() }}</span>.
                        </p>
                        @break

                    @case(ScanState::Unavailable)
                        <p class="text-base font-semibold text-text">Not available</p>
                        <p class="mt-1 text-sm text-text/70">This item is in <span class="font-mono">{{ strtolower($item->status->label()) }}</span> status.</p>
                        @break

                    @case(ScanState::OtherBranch)
                        <p class="text-sm text-text">This item belongs to {{ $item->branch?->name }}. You can borrow items from your own branch only.</p>
                        @break
                @endswitch
            </div>
        </article>
    </div>
</x-app-layout>
