{{-- "Thanks wall" on My branch: the branch's notes, newest first, 10 a page (App\Services\ThankYouNotes::wall). $thanksWall.
     The recipient can hide a note; the sender can delete their own. --}}
<section data-reveal id="thanks" aria-labelledby="thanks-heading" class="ov-card">
    <div class="ov-card-head">
        <h2 id="thanks-heading" class="ov-title">{{ __('thanks.wall_title') }}</h2>
    </div>
    <p class="ov-note ov-card-sub">{{ __('thanks.wall_lead') }}</p>

    @if ($thanksWall->isEmpty())
        <p class="ov-empty">{{ __('thanks.wall_empty') }}</p>
    @else
        <ul class="ov-rows ov-rows-lined mh-rows" data-thanks-wall>
            @foreach ($thanksWall as $note)
                <li class="ov-row">
                    @include('partials.admin-home.ring', ['name' => 'heroicon-o-heart'])
                    <div class="ov-row-text">
                        <p class="ov-row-title">{{ __('thanks.from_to', ['sender' => $note->sender->name, 'recipient' => $note->recipient->name]) }}</p>
                        <p class="ov-row-hint">{{ $note->body }}</p>
                        <p class="ov-note">
                            <time datetime="{{ $note->created_at->toIso8601String() }}">{{ $note->created_at->timezone(config('app.timezone'))->format('M j') }}</time>
                            @if ($note->event)
                                · {{ __('thanks.at_event', ['event' => $note->event->name]) }}
                            @endif
                        </p>
                    </div>
                    @can('delete', $note)
                        <form method="POST" action="{{ route('thanks.destroy', $note) }}" data-submit-guard onsubmit="return confirm(@js(__('thanks.delete_confirm')))">
                            @csrf
                            @method('DELETE')
                            <button type="submit" aria-label="{{ __('thanks.delete_label', ['name' => $note->recipient->name]) }}" class="ov-btn ov-row-btn">{{ __('thanks.delete') }}</button>
                        </form>
                    @elsecan('hide', $note)
                        <form method="POST" action="{{ route('thanks.hide', $note) }}" data-submit-guard onsubmit="return confirm(@js(__('thanks.hide_confirm')))">
                            @csrf
                            <button type="submit" aria-label="{{ __('thanks.hide_label', ['name' => $note->sender->name]) }}" class="ov-btn ov-row-btn">{{ __('thanks.hide') }}</button>
                        </form>
                    @endcan
                </li>
            @endforeach
        </ul>
        {{ $thanksWall->fragment('thanks-heading')->links('components.pager') }}
    @endif
</section>
