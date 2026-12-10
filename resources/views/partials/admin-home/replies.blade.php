{{-- Duty replies to chase (AdminTodo::replies): "No answer yet" and "Can't" in the next 2 weeks, soonest first. One row per duty:
     outline status word (icon + word), member + duty, date + service + time, then Email (mailto) and Send message (prefilled private message),
     same size. Phone: buttons side by side under the text. Hidden when there is nothing to chase.
     $replies = Collection<TodoItem>. First 6 rows, the rest behind an Alpine toggle. --}}
@php $limit = 6; @endphp
@if ($replies->isNotEmpty())
    <section aria-labelledby="replies-heading" data-replies x-data="{ all: false }" data-enter class="ov-card">
        <div class="ov-card-head">
            <h2 id="replies-heading" class="ov-title">{{ __('terms.admin_home.replies') }}</h2>
            <span class="ov-note">{{ __('terms.admin_home.replies_count', ['count' => $replies->count()]) }}</span>
        </div>
        <p class="ov-note ov-card-sub">{{ __('terms.admin_home.replies_hint') }}</p>

        <ul class="ov-rows ov-rows-lined">
            @foreach ($replies as $item)
                @php $declined = $item->kind === 'duty-declined'; @endphp
                <li data-reply="{{ $item->kind }}" @if ($loop->index >= $limit) x-show="all" x-cloak @endif class="ov-row ov-reply">
                    <span class="ov-status {{ $declined ? 'ov-status-no' : '' }}">{{ svg($declined ? 'heroicon-o-x-mark' : 'heroicon-o-clock', '', ['aria-hidden' => 'true']) }}{{ __('terms.admin_home.kind.'.$item->kind) }}</span>
                    <div class="ov-row-text">
                        <p class="md:hidden ov-row-title">{{ $item->text('phone', 'title') }}</p>
                        <p class="hidden md:block ov-row-title">{{ $item->title }}</p>
                        <p class="md:hidden ov-row-hint">{{ $item->text('phone', 'hint') }}</p>
                        <p class="hidden md:block ov-row-hint">{{ $item->hint }}</p>
                        @if ($item->contact)
                            <p class="hidden xl:block ov-row-hint">{{ $item->contact }}</p>
                        @endif
                    </div>
                    <div data-reply-actions class="ov-pair">
                        @if ($item->contact)
                            <a href="mailto:{{ $item->contact }}" aria-label="{{ __('terms.admin_home.email_aria', ['name' => $item->title]) }}" class="ov-btn">{{ __('terms.admin_home.email') }}</a>
                        @endif
                        <a href="{{ $item->messageUrl }}" aria-label="{{ __('terms.admin_home.send_message_aria', ['name' => $item->title]) }}" class="ov-btn">{{ $item->actionLabel }}</a>
                    </div>
                </li>
            @endforeach
        </ul>

        @if ($replies->count() > $limit)
            @include('partials.admin-home.show-all', ['count' => $replies->count()])
        @endif
    </section>
@endif
