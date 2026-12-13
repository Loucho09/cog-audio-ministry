{{-- "Next duty": the soonest duty that is not declined. Not answered yet: the dark "Your next duty" card with Can't make it | Accept.
     Accepted automatically: only I can't, and the link to the full list. Answered or looking for cover: the status and a link to the full list.
     Waiting for an answer: the dark card (.mh-next-dark in resources/css/member-home.css). $nextDuty, $nextNeedsReply, $coverPeople, $width, $motion. --}}
<section {{ $motion }} aria-labelledby="next-duty-heading" data-next-duty @class(['ov-card', $width, 'mh-next-dark' => $nextDuty && $nextNeedsReply])>
    <div class="ov-card-head">
        <h2 id="next-duty-heading" class="ov-title">{{ __($nextDuty && $nextNeedsReply ? 'terms.home.your_next_duty' : 'terms.home.next_duty') }}</h2>
        @if ($nextDuty && $nextNeedsReply)
            <span class="mh-tag mh-tag-warn" data-duty-status="{{ $nextDuty->status->value }}">{{ __('terms.home.reply_needed') }}</span>
        @elseif ($nextDuty)
            <x-duty-status-pill :status="$nextDuty->status" />
        @endif
    </div>

    @if ($nextDuty && $nextNeedsReply)
        {{-- Links from notifications and older pages point here. --}}
        @php
            $event = $nextDuty->event;
            $start = $event->starts_at->copy()->timezone(config('app.timezone'));
            $arrive = $start->copy()->subMinutes((int) config('ministry.duty_arrive_minutes_before', 30));
        @endphp
        {{-- Service, when and role, the call time (config ministry.duty_arrive_minutes_before), then Can't make it | Accept: the same forms as
             x-duty-card, so all rules stay in DutyRosterService. Links from notifications and older pages point to #reply-heading. --}}
        <article id="reply-heading" data-duty-card="{{ $nextDuty->id }}" class="mh-fill mh-next" x-data="{
            step: 'ask', reason: '', who: 'everyone',
            go(step, focus) { this.step = step; this.$nextTick(() => this.$refs[focus].focus()) },
        }">
            <p class="mh-next-title">{{ $event->name }} <x-event-kind-badge :event="$event" /></p>
            <p class="mh-next-when"><time datetime="{{ $event->starts_at->toIso8601String() }}">{{ $start->format('D, M j · g:i A') }}</time> · {{ $nextDuty->dutyRole->name }}</p>
            <p class="mh-next-note">{{ __('terms.home.call_time', ['time' => $arrive->format('g:i A')]) }} · {{ $event->branch->name }}</p>
            <div x-show="step === 'ask'" class="mh-next-acts">
                <button type="button" x-ref="cant" x-on:click="go('cant', 'sorry')" x-bind:aria-expanded="(step !== 'ask').toString()" aria-expanded="false" aria-label="{{ __('terms.duty_card.cant_make_it') }}: {{ $event->name }}" class="ov-btn">{{ __('terms.duty_card.cant_make_it') }}</button>
                <form method="POST" action="{{ route('duties.accept', $nextDuty) }}" data-submit-guard>
                    @csrf
                    <button type="submit" aria-label="{{ __('terms.duty_card.accept') }}: {{ $event->name }}" class="group ov-btn ov-btn-main"><x-loading-label :loading-text="__('Saving…')">{{ __('terms.duty_card.accept') }}</x-loading-label></button>
                </form>
            </div>
            <x-duty-cant :duty="$nextDuty" :cover-people="$coverPeople[$nextDuty->id] ?? collect()" />
        </article>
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
