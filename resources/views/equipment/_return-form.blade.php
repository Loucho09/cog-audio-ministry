{{-- Return form. Uses from the parent view: $item, $conditions, $btn; pass $submitLabel. --}}
<form method="POST" action="{{ route('equipment.return', $item) }}" x-data="{ busy: false }" @submit="busy = true" @pageshow.window="busy = false" class="mt-5 space-y-5">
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

    <button type="submit" x-bind:disabled="busy" class="{{ $btn }}">{{ $submitLabel }}</button>
</form>
