{{-- "Where you're signed in" (App\Services\SignedInDevices). Look: .ac-devices in resources/css/account-pages.css. --}}
@php
    $currentKey = \App\Services\SignedInDevices::currentKey(request());
    $devices = app(\App\Services\SignedInDevices::class)->listFor(auth()->user(), $currentKey);
@endphp
<div class="ov-card-head">
    <h2 id="devices-heading" class="ov-title">{{ __('terms.devices.heading') }}</h2>
</div>
<p class="ov-note ov-card-sub">{{ __('terms.devices.lead') }}</p>

@php([$shown, $rest] = [$devices->take(5), $devices->slice(5)])
@foreach ([$shown, $rest] as $group)
    @continue($loop->last && $rest->isEmpty())
    @if ($loop->last)
        <details class="mh-more">
            <summary class="ov-link"><span data-closed>{{ __('Show all (:count)', ['count' => $devices->count()]) }}</span><span data-open>{{ __('Show fewer') }}</span></summary>
    @endif
    <ul class="ac-devices" @if ($loop->first) data-devices-list @endif>
    @forelse ($group as $device)
        @php($here = $device->key === $currentKey)
        @php($seen = $device->last_active_at === null || $device->last_active_at->gt(now()->subMinutes(\App\Services\SignedInDevices::TOUCH_MINUTES)) ? __('terms.devices.active_now') : __('terms.devices.active_ago', ['when' => $device->last_active_at->diffForHumans()]))
        <li data-device @if ($here) data-device-current @endif>
            <span class="ac-device-icon" aria-hidden="true"><x-tabler-icon :name="$device->kind === 'computer' ? 'device-desktop' : 'device-mobile'" /></span>
            <span class="ac-device-text">
                <span class="ac-device-name">{{ $device->label() }}@if ($here) <span class="ac-device-here">{{ __('terms.devices.this_device') }}</span>@endif</span>
                <span class="ac-device-meta">{{ collect([$device->countryName(), $seen])->filter()->implode(' · ') }}</span>
            </span>
            @unless ($here)
                <form method="post" action="{{ route('profile.devices.destroy', $device) }}" data-submit-guard>
                    @csrf
                    @method('delete')
                    <button type="submit" class="ov-btn ac-device-out" aria-label="{{ __('terms.devices.sign_out_label', ['device' => $device->label()]) }}">{{ __('terms.devices.sign_out') }}</button>
                </form>
            @endunless
        </li>
    @empty
        <li class="ov-empty">{{ __('terms.devices.none_yet') }}</li>
    @endforelse
    </ul>
    @if ($loop->last)
        </details>
    @endif
@endforeach

<p class="ov-note ac-hint">{{ __('terms.devices.note') }}</p>

<form method="post" action="{{ route('profile.devices.others') }}" class="mh-actions" data-submit-guard data-devices-sign-out-others>
    @csrf
    <button type="submit" class="ov-btn">{{ __('terms.devices.sign_out_others') }}</button>
</form>
