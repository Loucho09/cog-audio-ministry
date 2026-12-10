{{-- Pinned for members: who it is for, title, text, "Seen by X of Y" (always; never "not sent"), then Edit and Unpin as two equal buttons.
     One pin only: the branch pin if there is one, otherwise the all-branches pin (a branch admin cannot edit that one: canManage).
     No pin: the same card with "Pin an announcement", so the row stays balanced. $pins = cards built in App\Services\AdminHome. --}}
@php $pin = $pins->firstWhere('global', false) ?? $pins->first(); @endphp
<section aria-labelledby="pinned-heading" @if ($pin) data-pinned="{{ $pin['id'] }}" @endif data-enter class="ov-card ov-two-thirds">
    <div class="ov-card-head">
        <h2 id="pinned-heading" class="ov-title">{{ __('terms.admin_home.pinned') }}</h2>
    </div>
    @if ($pin)
        <p class="ov-pin-title">{{ $pin['title'] }}</p>
        @if ($pin['excerpt'] !== '')
            <p class="ov-pin-text">{{ $pin['excerpt'] }}</p>
        @endif
        <div class="ov-pin-foot">
            <div class="ov-pin-meta">
                <p class="ov-note">{{ $pin['global'] ? __('terms.admin_home.pinned_global') : __('terms.admin_home.pinned_for', ['where' => $pin['where']]) }}</p>
                <p class="ov-note">{{ __('terms.admin_home.seen_by', ['seen' => $pin['seen']->seen, 'total' => $pin['seen']->total]) }}@if ($pin['date']){{ __('terms.admin_home.pinned_on', ['date' => $pin['date']]) }}@endif</p>
            </div>
            @if ($pin['canManage'])
                <div data-pin-actions class="ov-pair">
                    <a href="{{ $pin['editUrl'] }}" aria-label="{{ __('terms.admin_home.edit') }}: {{ $pin['title'] }}" class="ov-btn">{{ __('terms.admin_home.edit') }}</a>
                    <form method="POST" action="{{ $pin['unpinUrl'] }}" data-submit-guard>
                        @csrf
                        <button type="submit" aria-label="{{ __('terms.admin_home.unpin') }}: {{ $pin['title'] }}" class="group ov-btn"><x-loading-label :loading-text="__('Saving…')">{{ __('terms.admin_home.unpin') }}</x-loading-label></button>
                    </form>
                </div>
            @endif
        </div>
    @else
        <p class="ov-pin-title">{{ __('terms.admin_home.pin_none') }}</p>
        <p class="ov-pin-text">{{ __('terms.admin_home.pin_none_hint') }}</p>
        <div class="ov-pin-foot">
            <a href="{{ $links['announcements'] }}" data-pin-one class="ov-btn ov-btn-wide">{{ __('terms.admin_home.pin_one') }}</a>
        </div>
    @endif
</section>
