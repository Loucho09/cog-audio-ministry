{{-- "Next duty": the soonest duty that is not declined, with a big date. Not answered yet: Yes / I can't right here (x-duty-card).
     Accepted automatically: only I can't, and the link to the full list. Answered or looking for cover: the status and a link to the full list. $nextDuty, $nextNeedsReply, $coverPeople, $width, $motion. --}}
<section {{ $motion }} aria-labelledby="next-duty-heading" data-next-duty class="ov-card {{ $width }}">
    <div class="ov-card-head">
        <h2 id="next-duty-heading" class="ov-title">{{ __('terms.home.next_duty') }}</h2>
        @if ($nextDuty)
            <x-duty-status-pill :status="$nextDuty->status" :needs-reply="$nextNeedsReply" />
        @endif
    </div>

    @if ($nextDuty && $nextNeedsReply)
        {{-- Links from notifications and older pages point here. --}}
        <div id="reply-heading" class="mh-fill">
            <x-duty-card :duty="$nextDuty" :cover-people="$coverPeople[$nextDuty->id] ?? collect()" :lead="true" />
        </div>
    @elseif ($nextDuty?->isAutoAccepted() && ! $nextDuty->event->hasStarted())
        <div class="mh-fill">
            <x-duty-card :duty="$nextDuty" :cover-people="$coverPeople[$nextDuty->id] ?? collect()" :lead="true">
                <a href="{{ route('member.page', 'duties').'#duties-heading' }}" class="ov-btn">{{ __('terms.home.next_duty_all') }}</a>
            </x-duty-card>
        </div>
    @elseif ($nextDuty)
        <div class="mh-duty mh-fill">
            <x-duty-when :duty="$nextDuty" />
            @if ($nextDuty->status === \App\Enums\DutyStatus::SwapRequested)
                <p class="ov-note">{{ $nextDuty->swaps->isEmpty() ? __("No one could cover in time. You're still on this duty.") : __('terms.duty_card.still_on_duty') }}</p>
            @endif
            <div class="mh-actions"><a href="{{ route('member.page', 'duties').'#duties-heading' }}" class="ov-btn">{{ __('terms.home.next_duty_all') }}</a></div>
        </div>
    @else
        <p class="ov-empty">{{ __('terms.home.next_duty_empty') }}</p>
    @endif
</section>
