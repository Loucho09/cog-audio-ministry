{{-- "Spots" sheet on the empty week board (docs/design/roster-spots/demo.html): how many people a regular service needs every week,
     and the same spots for other services that have none. One sheet for the whole list: its buttons dispatch open-spots with the service id.
     Alpine data "serviceSpots" (resources/js/service-spots.js) keeps the answers; the form posts to roster.service-spots.store and
     ServiceSpots checks every rule. After a mistake the board reopens it ($spotsReopen) with the old answers, each message at its question.
     Needs: $regular, $addEvent (RosterEvents::choices), $weekHidden, $spotsReopen. --}}
@php
    $slotsError = $spotsReopen ? ($errors->first('service_id') ?: $errors->first('slots') ?: $errors->first('slots.*')) : null;
    $alsoError = $spotsReopen ? ($errors->first('also_for') ?: $errors->first('also_for.*')) : null;
    $config = [
        'services' => $regular->map(fn (array $service) => [
            'id' => $service['id'],
            'name' => $service['name'],
            'day' => $service['at']->format('D'),
            'num' => $service['at']->format('j'),
            'month' => $service['at']->format('M'),
            'time' => $service['at']->format('g:i A'),
            'slots' => (object) $service['slots'],
        ])->all(),
        'roles' => $addEvent['roles'],
        'rolesUrl' => route('roster.roles.store'),
        'csrf' => csrf_token(),
        'board' => $weekHidden,
        // Only roles still in use: one switched off since has no − button to take it away with.
        'old' => $spotsReopen ? [
            'service_id' => (int) old('service_id'),
            'slots' => (object) array_map('intval', array_intersect_key(array_filter((array) old('slots', []), 'is_numeric'), array_column($addEvent['roles'], 'name', 'id'))),
            'also_for' => array_values(array_map('intval', array_filter((array) old('also_for', []), 'is_numeric'))),
        ] : null,
        't' => collect(['role_needed', 'spot', 'spots', 'sum_none', 'sum_one', 'sum_removes', 'sum_start'])
            ->mapWithKeys(fn ($key) => [$key => __('roster.spots.'.$key)])->all()
            + ['sum_many' => __('roster.spots.sum_many', ['count' => '__N__']), 'role_failed' => __('roster.sheet.role_failed')],
    ];
@endphp

<x-sheet id="service-spots" bare size="l" :title="__('roster.spots.label')" data-spots-sheet :x-init="$spotsReopen ? '$nextTick(() => show())' : null">
    <form method="POST" action="{{ route('roster.service-spots.store') }}" data-submit-guard data-spots-form
        x-data="serviceSpots(@js($config))" x-on:open-spots.window="load($event.detail)" class="rx-spots flex min-h-0 flex-1 flex-col">
        @csrf
        <input type="hidden" name="service_spots" value="1">
        @foreach ($weekHidden as $name => $value) <input type="hidden" name="{{ $name }}" value="{{ $value }}"> @endforeach
        <input type="hidden" name="service_id" x-bind:value="serviceId ?? ''">
        <template x-for="[roleId, quantity] in Object.entries(slots)" x-bind:key="roleId">
            <input type="hidden" x-bind:name="`slots[${roleId}]`" x-bind:value="quantity">
        </template>
        <template x-for="id in (people > 0 ? ticked : [])" x-bind:key="id">
            <input type="hidden" name="also_for[]" x-bind:value="id">
        </template>

        <span class="rx-grab" aria-hidden="true"></span>
        <header class="rx-mh">
            <div class="rx-mh-l">
                <span class="rx-dtile is-sm" aria-hidden="true"><small x-text="service.day"></small><b x-text="service.num"></b><small x-text="service.month"></small></span>
                <div class="min-w-0">
                    <p class="rx-kick">{{ __('roster.spots.label') }}</p>
                    <h2 id="service-spots-title" x-text="service.name"></h2>
                    <p class="rx-mh-sub" x-text="@js(__('roster.spots.every_week', ['when' => '__WHEN__'])).replace('__WHEN__', `${service.day}, ${service.time}`)"></p>
                </div>
            </div>
            <button type="button" class="rx-x" x-on:click="hide()" aria-label="{{ __('terms.sheet.close') }}"><x-tabler-icon name="x" class="h-[18px] w-[18px]" /></button>
        </header>

        <div class="rx-mb" x-ref="body">
            @if ($spotsReopen)
                <p role="alert" x-show="showErrors" class="rx-flash is-error !mb-0">{{ __('roster.sheet.check') }}</p>
            @endif

            <section class="rx-qs" aria-labelledby="spots-who" data-spots-q="who">
                <h3 class="rx-qn" id="spots-who"><span aria-hidden="true">1</span>{{ __('roster.spots.q_who') }}</h3>
                @include('roster.partials.role-steppers', [
                    'prefix' => 'spots',
                    'noRoles' => __('roster.spots.no_roles'),
                    'missing' => __('roster.spots.missing_role'),
                    'error' => $slotsError,
                    'errorShow' => 'showErrors',
                ])
            </section>

            <section class="rx-qs" aria-labelledby="spots-others" data-spots-q="others" x-show="others.length > 0{{ $alsoError ? ' || showErrors' : '' }}">
                <div class="rx-also-head">
                    <h3 class="rx-qn" id="spots-others"><span aria-hidden="true">2</span>{{ __('roster.spots.q_others') }}</h3>
                    <button type="button" class="rx-btn" x-show="others.length > 0" x-on:click="toggleAll()"
                        x-text="allTicked ? @js(__('roster.spots.clear_all')) : @js(__('roster.spots.select_all'))">{{ __('roster.spots.select_all') }}</button>
                </div>
                @if ($alsoError)
                    <p id="spots-also-error" class="rx-error" x-show="showErrors">{{ $alsoError }}</p>
                @endif
                <p class="rx-hint" x-show="others.length > 0">{{ __('roster.spots.others_hint') }}</p>
                <div class="rx-also">
                    <template x-for="other in others" x-bind:key="other.id">
                        <label>
                            <input type="checkbox" x-bind:checked="also.includes(other.id)" x-on:change="toggle(other.id)">
                            <span><b x-text="other.name"></b><small x-text="`${other.day} ${other.time}`"></small></span>
                        </label>
                    </template>
                </div>
            </section>

            <p class="rx-hint">{{ __('roster.spots.note') }}</p>
        </div>

        <footer class="rx-mf">
            <div class="rx-sumcard" aria-live="polite">
                <span class="min-w-0"><b x-text="summary"></b><small x-text="summaryNote"></small></span>
            </div>
            <button type="submit" x-bind:disabled="people === 0 && ! hadSpots" data-spots-submit class="rx-btn rx-btn-primary rx-btn-lg shrink-0">{{ __('roster.spots.submit') }}</button>
        </footer>
    </form>
</x-sheet>
