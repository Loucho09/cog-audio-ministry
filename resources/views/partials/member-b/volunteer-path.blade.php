{{-- New volunteer path (App\Support\VolunteerPath): welcome talk, shadow a service, first duty. Shown to members approved
     from a join application until all three steps are done. $volunteerPath: step => done date (or null), or null when hidden. --}}
@if ($volunteerPath ?? null)
    <section aria-labelledby="path-heading" data-volunteer-path data-enter class="ov-card">
        <div class="ov-card-head">
            <div>
                <h2 id="path-heading" class="ov-title">{{ __('roster.path.title') }}</h2>
                <p class="ov-note">{{ __('roster.path.note') }}</p>
            </div>
            <span class="ov-note mh-nowrap">{{ __('roster.path.count', ['done' => count(array_filter($volunteerPath))]) }}</span>
        </div>
        <ol class="ov-rows ov-rows-lined">
            @foreach ($volunteerPath as $step => $doneAt)
                <li class="ov-row" data-path-step="{{ $step }}" data-done="{{ $doneAt ? 'true' : 'false' }}">
                    <span aria-hidden="true">{{ $doneAt ? '✓' : '○' }}</span>
                    <span>
                        <strong>{{ __('roster.path.steps.'.$step.'.label') }}</strong>
                        <span class="ov-note block">{{ $doneAt ? __('roster.path.done_on', ['date' => $doneAt->timezone(config('app.timezone'))->format('M j')]) : __('roster.path.steps.'.$step.'.hint') }}</span>
                    </span>
                </li>
            @endforeach
        </ol>
    </section>
@endif
