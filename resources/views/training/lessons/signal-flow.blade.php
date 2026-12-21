{{-- Lesson 5 simulator: tap the parts in order to patch the path from the mic to the speaker. No sound.
     The parts are listed in path order in lang/en/training.php and shown shuffled. TODO review: the order for your own system. --}}
@php
    $flow = trans('training.lessons.signal-flow');
    $order = array_keys($flow['parts']);
    $shuffled = $order;
    shuffle($shuffled);
@endphp
<div data-training-sim="signal-flow" class="mt-4"
    x-data="{
        order: @js($order),
        names: @js($flow['parts']),
        path: [],
        wrong: false,
        get done() { return this.path.length === this.order.length },
        pick(part) {
            if (this.done || this.path.includes(part)) return;
            this.wrong = this.order[this.path.length] !== part;
            if (! this.wrong) this.path.push(part);
        },
    }">
    <p class="t-label text-muted">{{ $flow['path'] }}</p>
    <ol class="mt-2 flex min-h-11 flex-wrap items-center gap-1 rounded-console border border-border bg-background p-2" data-flow-path>
        <li x-show="path.length === 0" class="text-sm text-muted">{{ $flow['empty'] }}</li>
        <template x-for="(part, i) in path" :key="part">
            <li class="flex items-center gap-1">
                <span x-show="i > 0" aria-hidden="true" class="text-muted">→</span>
                <span class="t-label rounded-console border border-primary px-2 py-1 text-text" x-text="names[part]"></span>
            </li>
        </template>
    </ol>

    <div class="mt-4 grid grid-cols-2 gap-2 sm:grid-cols-3">
        @foreach ($shuffled as $part)
            <button type="button" data-part="{{ $part }}" @click="pick(@js($part))" :disabled="path.includes(@js($part))"
                class="min-h-11 rounded-console border border-border bg-surface px-3 py-2 text-left font-medium text-text disabled:opacity-40 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-signal">{{ $flow['parts'][$part] }}</button>
        @endforeach
    </div>

    <p aria-live="polite" class="mt-3 min-h-6 font-medium text-text">
        <span x-show="wrong" x-cloak>{{ $flow['wrong'] }}</span>
        <span x-show="done" x-cloak>{{ $flow['done'] }}</span>
    </p>
    <button type="button" class="ov-btn mt-2" @click="path = []; wrong = false">{{ $flow['clear'] }}</button>
</div>
