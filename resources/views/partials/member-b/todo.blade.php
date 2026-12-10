{{-- "What do I need to do?": every other duty that waits for an answer (Yes / I can't in the row), then borrowed gear that was due back.
     The next duty has its own card and cover requests are in "Can you cover?". $otherReplies, $home->overdueGear, $coverPeople, $width, $motion.
     First 3 rows, the rest behind "Show all". --}}
@php
    $limit = 3;
    $count = $otherReplies->count() + $home->overdueGear->count();
@endphp
<section {{ $motion }} aria-labelledby="todo-heading" data-todo-now data-todo="{{ $otherReplies->isNotEmpty() ? 'duty-reply' : 'gear' }}" x-data="{ all: false }" class="ov-card {{ $width }}">
    <div class="ov-card-head">
        <h2 id="todo-heading" class="ov-title">{{ __('terms.todo.heading') }}</h2>
        <span class="ov-note mh-nowrap">{{ __('terms.home.todo_count', ['count' => $count]) }}</span>
    </div>
    @if ($otherReplies->isNotEmpty())
        <p @unless ($nextNeedsReply) id="reply-heading" @endunless class="ov-note ov-card-sub">{{ __('Please let your admin know if you can serve.') }}</p>
    @endif

    <ul class="ov-rows ov-rows-lined mh-rows">
        @foreach ($otherReplies as $duty)
            <li @if ($loop->index >= $limit) x-show="all" x-cloak @endif>
                <x-duty-card :duty="$duty" :cover-people="$coverPeople[$duty->id] ?? collect()" />
            </li>
        @endforeach
        @foreach ($home->overdueGear as $item)
            <li @if ($otherReplies->count() + $loop->index >= $limit) x-show="all" x-cloak @endif class="ov-row">
                @include('partials.admin-home.ring', ['name' => 'heroicon-o-microphone'])
                <div class="ov-row-text">
                    <p class="ov-row-title">{{ $item->title }}</p>
                    <p class="ov-row-hint">{{ $item->status }} · {{ $item->meta }}</p>
                    <p class="ov-row-hint">{{ $item->hint }}</p>
                </div>
                <a href="{{ $item->actionUrl }}" aria-label="{{ $item->actionLabel }}: {{ $item->title }}" class="ov-btn ov-row-btn">{{ $item->actionLabel }}</a>
            </li>
        @endforeach
    </ul>

    @if ($count > $limit)
        @include('partials.admin-home.show-all', ['count' => $count])
    @endif
</section>
