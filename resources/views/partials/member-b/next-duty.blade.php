{{-- "Next duty": the soonest duty that is not declined, in the navy panel that leads the page. Still to answer, or accepted automatically:
     x-duty-card with its buttons. Answered or looking for cover: the status, the cover steps and a link to the full list.
     $nextDuty, $nextNeedsReply, $coverPeople, $motion. Look: .mh-navy, .mh-hero in resources/css/member-home.css. --}}
<section {{ $motion }} aria-labelledby="next-duty-heading" data-next-duty class="ov-card mh-navy mh-hero">
    <div class="ov-card-head">
        <h2 id="next-duty-heading" class="ov-title">{{ __($nextDuty && $nextNeedsReply ? 'terms.home.your_next_duty' : 'terms.home.next_duty') }}</h2>
        @if ($nextDuty && $nextNeedsReply)
            <span class="mh-tag mh-tag-warn" data-duty-status="{{ $nextDuty->status->value }}">{{ __('terms.home.reply_needed') }}</span>
        @elseif ($nextDuty)
            <x-duty-status-pill :status="$nextDuty->status" />
        @endif
    </div>

    @if ($nextDuty && $nextNeedsReply)
        {{-- Links from notifications and older pages point to #reply-heading. --}}
        <div id="reply-heading">
            <x-duty-card :duty="$nextDuty" :cover-people="$coverPeople[$nextDuty->id] ?? collect()" :lead="true" />
        </div>
    @elseif ($nextDuty?->isAutoAccepted() && ! $nextDuty->event->hasStarted())
        <x-duty-card :duty="$nextDuty" :cover-people="$coverPeople[$nextDuty->id] ?? collect()" :lead="true">
            <a href="{{ route('member.page', 'duties').'#duties-heading' }}" class="ov-btn">{{ __('terms.home.next_duty_all') }}</a>
        </x-duty-card>
    @elseif ($nextDuty)
        <div class="mh-duty">
            <x-duty-when :duty="$nextDuty" />
            @if ($nextDuty->status === \App\Enums\DutyStatus::SwapRequested)
                @if ($swap = $nextDuty->swaps->sortByDesc('id')->first())
                    <x-cover-tracker :swap="$swap" compact />
                @else
                    <p class="ov-note">{{ __("No one could cover in time. You're still on this duty.") }}</p>
                @endif
            @endif
            <div class="mh-actions"><a href="{{ route('member.page', 'duties').'#duties-heading' }}" class="ov-btn ov-btn-main">{{ __('terms.home.next_duty_all') }}</a></div>
        </div>
    @else
        <p class="ov-empty">{{ __('terms.home.next_duty_empty') }}</p>
    @endif
</section>
