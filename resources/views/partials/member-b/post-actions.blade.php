{{-- "Read more" (long posts) and "Got it" under an announcement, same size. Needs an Alpine parent with `open`. $post, $gotIt = url or null. --}}
@if ($post['truncated'] || $gotIt)
    <div class="mh-actions mh-actions-small">
        @if ($post['truncated'])
            <button type="button" x-on:click="open = !open" x-bind:aria-expanded="open.toString()" aria-expanded="false" class="ov-btn">
                <span x-show="!open">{{ __('terms.home.read_more') }}</span>
                <span x-show="open" x-cloak>{{ __('terms.home.read_less') }}</span>
            </button>
        @endif
        @if ($gotIt)
            <form method="POST" action="{{ $gotIt }}" data-submit-guard>
                @csrf
                <button type="submit" aria-label="{{ __('terms.todo.got_it') }}: {{ $post['title'] }}" class="group ov-btn"><x-loading-label :loading-text="__('Saving…')">{{ __('terms.todo.got_it') }}</x-loading-label></button>
            </form>
        @endif
    </div>
@endif
