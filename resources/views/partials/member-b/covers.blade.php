{{-- "Can you cover?": the member's own offers that wait for the admin, then teammates who need a cover (DutySwapService::coverableBy).
     $openSwaps, $claimedSwaps, $width, $motion. --}}
@php $tz = config('app.timezone'); @endphp
<section {{ $motion }} id="covers" aria-labelledby="swaps-heading" class="ov-card {{ $width }}">
    <div class="ov-card-head">
        <h2 id="swaps-heading" class="ov-title">{{ __('Can you cover?') }}</h2>
    </div>
    <p class="ov-note ov-card-sub">{{ __('A teammate cannot serve and needs someone to cover their duty.') }}</p>

    @if ($claimedSwaps->isEmpty() && $openSwaps->isEmpty())
        <p class="ov-empty">{{ __('No one needs a cover right now.') }}</p>
    @else
        <ul class="ov-rows ov-rows-lined mh-rows">
            @foreach ($claimedSwaps as $claimedSwap)
                <li data-cover-claimed class="ov-row">
                    @include('partials.admin-home.ring', ['name' => 'heroicon-o-clock'])
                    <p class="mh-claimed">{{ __('You offered to cover :role at :event, :when. Waiting for your admin.', [
                        'role' => $claimedSwap->assignment->dutyRole->name,
                        'event' => $claimedSwap->assignment->event->name,
                        'when' => $claimedSwap->assignment->event->starts_at->timezone($tz)->format('D, M j · g:i A'),
                    ]) }}</p>
                </li>
            @endforeach
            @foreach ($openSwaps as $openSwap)
                @php $swapEvent = $openSwap->assignment->event; @endphp
                <li data-cover-open class="mh-cover">
                    <div class="ov-row-text">
                        <p class="ov-row-title">{{ $swapEvent->name }}</p>
                        <p class="ov-row-hint"><time datetime="{{ $swapEvent->starts_at->toIso8601String() }}">{{ $swapEvent->starts_at->timezone($tz)->format('D, M j · g:i A') }}</time></p>
                        <p class="ov-row-hint">{{ $openSwap->assignment->dutyRole->name }} · {{ __('asked by :name', ['name' => $openSwap->offeredBy->name]) }}</p>
                    </div>
                    <form method="POST" action="{{ route('swaps.claim', $openSwap) }}" data-submit-guard>
                        @csrf
                        <button type="submit" aria-label="{{ __('I can cover: :event', ['event' => $swapEvent->name]) }}" class="group ov-btn ov-btn-main"><x-loading-label :loading-text="__('Saving…')">{{ __('I can cover') }}</x-loading-label></button>
                    </form>
                </li>
            @endforeach
        </ul>
    @endif
</section>
