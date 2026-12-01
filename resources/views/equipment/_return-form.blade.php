{{--
    Return form: three big buttons, one tap each (Good / Missing a part / Damaged), with an optional note above.
    Uses from the parent view: $item, $conditions. Pass $heading to change the title.
    Classes are written out in full (brain/Decisions/tailwind-literal-class-names.md).
--}}
@php
    $buttonClasses = [
        'ok' => 'border-primary-dark bg-primary-dark text-white hover:brightness-110',
        'missing_parts' => 'border-control bg-transparent text-text hover:border-primary',
        'damaged' => 'border-accent-text/50 bg-transparent text-accent-text hover:border-accent-text',
    ];
    $buttonIcons = ['ok' => 'circle-check', 'missing_parts' => 'info-circle', 'damaged' => 'alert-circle'];
@endphp

<form method="POST" action="{{ route('equipment.return', $item) }}" x-data="{ busy: false, condition: '' }" @submit="setTimeout(() => busy = true, 0)" @pageshow.window="busy = false" class="mt-5 space-y-4">
    @csrf
    {{-- Disabled buttons are not sent, so the chosen condition travels in a hidden input set on click. --}}
    <input type="hidden" name="condition" x-bind:value="condition">
    <div>
        <p class="text-base font-semibold text-text">{{ $heading ?? __('terms.gear.how_is_it') }}</p>
        <p class="mt-1 text-sm text-text/70">{{ __('terms.gear.tap_one') }}</p>
    </div>

    <div>
        <label for="note" class="t-label text-text/70">{{ __('terms.gear.note_label') }}</label>
        <textarea id="note" name="note" rows="2" maxlength="500" placeholder="{{ __('terms.gear.note_hint') }}" class="mt-2 block w-full rounded-console border border-border bg-surface text-sm text-text placeholder:text-text/40 focus:border-primary focus:ring-primary">{{ old('note') }}</textarea>
    </div>

    <div class="grid gap-3">
        @foreach (collect($conditions)->sortBy(fn ($c) => array_search($c->value, ['ok', 'missing_parts', 'damaged']))->values() as $condition)
            <button type="submit" name="condition" value="{{ $condition->value }}" @click="condition = '{{ $condition->value }}'" x-bind:disabled="busy" class="inline-flex min-h-12 w-full items-center justify-center gap-2 rounded-console border px-6 text-base font-semibold transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-signal focus-visible:ring-offset-2 focus-visible:ring-offset-background disabled:cursor-not-allowed disabled:opacity-60 {{ $buttonClasses[$condition->value] ?? $buttonClasses['missing_parts'] }}">
                <x-tabler-icon :name="$buttonIcons[$condition->value]" class="h-5 w-5 shrink-0" />
                {{ $condition->label() }}
            </button>
        @endforeach
    </div>
    <p x-show="busy" x-cloak role="status" class="text-sm text-text/70">{{ __('terms.gear.saving') }}</p>
</form>
