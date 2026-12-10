{{-- "Add event" sheet on the week board. Four numbered questions: kind, what (name + preacher + slot), when (date, time, length), who serves.
     Alpine data "addEvent" (resources/js/add-event.js) keeps the answers and fills hidden inputs; the form posts normally to
     roster.events.store, and RosterEvents checks every rule again. After a validation error the board reopens this sheet with
     the old answers (marker field add_event) and shows each message under its question.
     Roster export S6: bare x-sheet with the roster look (kind cards, fields with icons, length pill, role steppers grid, live summary footer).
     Opened by any button that dispatches open-sheet with "add-event" (step 1, the add tile, the empty week).
     Needs: $addEvent (RosterEvents::choices), $week, $weekHidden, $isSuper. --}}
@php
    $tz = config('app.timezone');
    $tomorrow = now($tz)->addDay()->startOfDay();
    $defaultDate = $week->monday->greaterThan($tomorrow) ? $week->monday : $tomorrow;
    $reopen = (bool) old('add_event');
    $config = [
        'services' => $addEvent['services'],
        'roles' => $addEvent['roles'],
        'hosts' => config('ministry.host_ministries', []),
        'slotPresets' => __('roster.sheet.slot_presets'),
        'monday' => $week->monday->toDateString(),
        'today' => now($tz)->toDateString(),
        'defaultDate' => $defaultDate->toDateString(),
        'rolesUrl' => route('roster.roles.store'),
        'csrf' => csrf_token(),
        'board' => $weekHidden,
        'old' => $reopen ? [
            'kind' => old('kind'),
            'service_id' => old('service_id'),
            'name' => old('name'),
            'preacher' => old('preacher'),
            'slot_label' => old('slot_label'),
            'host_ministry' => old('host_ministry'),
            'date' => old('date'),
            'start_time' => old('start_time'),
            'minutes' => old('minutes'),
            'slots' => array_filter((array) old('slots', []), 'is_numeric'),
            'notes' => old('notes'),
        ] : null,
        't' => collect(['need_name', 'need_service', 'need_host', 'need_people', 'person', 'people', 'role_failed'])
            ->mapWithKeys(fn ($key) => [$key => __('roster.sheet.'.$key)])->all() + ['new_event' => __('roster.ui.new_event')],
    ];
    $durations = [60, 90, 120, 180, 240];
    $kinds = __('roster.sheet.kinds');
    $kindIcons = ['regular' => 'calendar', 'special' => 'star', 'ministry' => 'users'];
    // The numbered question titles without the old "1 · " prefix (the number is drawn as a dot).
    $q = fn (string $key) => preg_replace('/^\d+\s*·\s*/u', '', __('roster.sheet.'.$key));
@endphp

@php
    // After a validation error: open on load, then put focus on the first answer marked wrong (the dialog is still hidden when sheet.js first focuses).
    $reopenInit = $reopen ? "\$nextTick(() => { show(); setTimeout(() => { if (open && ! panel()?.contains(document.activeElement)) (panel()?.querySelector('[aria-invalid=true]') ?? panel())?.focus() }, 120) })" : null;
@endphp
<x-sheet id="add-event" bare size="l" :title="__('roster.sheet.title')" data-add-event-sheet :x-init="$reopenInit">
    <form method="POST" action="{{ route('roster.events.store') }}" data-submit-guard data-add-event-form
        x-data="addEvent(@js($config))" class="flex min-h-0 flex-1 flex-col">
        @csrf
        <input type="hidden" name="add_event" value="1">
        @foreach ($weekHidden as $name => $value) <input type="hidden" name="{{ $name }}" value="{{ $value }}"> @endforeach
        <input type="hidden" name="kind" x-bind:value="kind" value="{{ old('kind', 'special') }}">
        <input type="hidden" name="service_id" x-bind:value="serviceId ?? ''" x-bind:disabled="kind !== 'regular'">
        <input type="hidden" name="host_ministry" x-bind:value="host ?? ''" x-bind:disabled="kind !== 'ministry'">
        <input type="hidden" name="minutes" x-bind:value="minutes">
        <template x-for="[roleId, qty] in filledSlots" x-bind:key="roleId">
            <input type="hidden" x-bind:name="`slots[${roleId}]`" x-bind:value="qty">
        </template>

        <span class="rx-grab" aria-hidden="true"></span>
        <header class="rx-mh">
            <div class="rx-mh-l">
                <span class="rx-mh-icon" aria-hidden="true"><x-tabler-icon name="calendar" class="h-5 w-5" /></span>
                <div class="min-w-0">
                    <p class="rx-kick">{{ __('roster.sheet.label') }}</p>
                    <h2 id="add-event-title">{{ __('roster.sheet.title') }}</h2>
                    <p class="rx-mh-sub">{{ __('roster.ui.add_sub') }}</p>
                </div>
            </div>
            <button type="button" class="rx-x" x-on:click="hide()" aria-label="{{ __('terms.sheet.close') }}"><x-tabler-icon name="x" class="h-[18px] w-[18px]" /></button>
        </header>

        <div class="rx-mb" data-sheet-body>
            @if ($errors->any() && $reopen)
                <p role="alert" class="rx-flash is-error !mb-0">{{ __('roster.sheet.check') }}</p>
            @endif

            {{-- 1 · What kind? --}}
            <fieldset class="rx-qs">
                <legend class="rx-qn"><span aria-hidden="true">1</span>{{ $q('q_kind') }}</legend>
                <div class="rx-kinds" role="radiogroup" aria-label="{{ $q('q_kind') }}">
                    @foreach ($kinds as $value => [$kindLabel, $kindHint])
                        <button type="button" role="radio" data-kind="{{ $value }}" x-on:click="setKind(@js($value))"
                            x-bind:aria-checked="(kind === @js($value)).toString()" aria-checked="{{ old('kind', 'special') === $value ? 'true' : 'false' }}"
                            class="rx-kind">
                            <span class="rx-ki" aria-hidden="true"><x-tabler-icon :name="$kindIcons[$value] ?? 'calendar'" class="h-5 w-5" /></span>
                            <b>{{ $kindLabel }}</b>
                            <small>{{ $kindHint }}</small>
                            <i class="rx-tick" aria-hidden="true"><x-tabler-icon name="check" class="h-3 w-3" /></i>
                        </button>
                    @endforeach
                </div>
                @error('kind') <p class="rx-error">{{ $message }}</p> @enderror
            </fieldset>

            {{-- 2 · Which service? (regular) --}}
            <fieldset class="rx-qs" x-show="kind === 'regular'" x-cloak>
                <legend class="rx-qn"><span aria-hidden="true">2</span>{{ $q('q_service') }}</legend>
                @if ($addEvent['services'] === [])
                    <p class="rx-hint">{{ __('roster.sheet.no_services') }}</p>
                @else
                    <div class="rx-chips">
                        <template x-for="service in services" x-bind:key="service.id">
                            <button type="button" class="rx-chip" x-on:click="pickService(service)" x-text="service.name"
                                x-bind:aria-pressed="(serviceId === service.id).toString()"></button>
                        </template>
                    </div>
                    <p class="rx-hint">{{ __('roster.sheet.service_hint') }}</p>
                @endif
                @error('service_id') <p class="rx-error">{{ $message }}</p> @enderror
            </fieldset>

            {{-- 2 · Name (special, ministry) + Hosted by (ministry) + Preacher (any kind; shown on the exported schedule) --}}
            <div class="rx-qs">
                <div class="rx-qn" x-show="kind !== 'regular'"><span aria-hidden="true">2</span><label for="add-event-name">{{ $q('q_name') }}</label></div>
                <div class="rx-field" x-show="kind !== 'regular'">
                    <x-tabler-icon name="star" class="h-5 w-5" />
                    <input id="add-event-name" name="name" type="text" maxlength="255" autocomplete="off" x-model="name"
                        x-bind:disabled="kind === 'regular'"
                        x-bind:placeholder="kind === 'ministry' ? @js(__('roster.sheet.name_ministry')) : @js(__('roster.sheet.name_special'))"
                        @error('name') aria-invalid="true" aria-describedby="add-event-name-error" @enderror
                        class="rx-input">
                </div>
                @error('name') <p id="add-event-name-error" class="rx-error">{{ $message }}</p> @enderror

                <fieldset x-show="kind === 'ministry'" x-cloak class="rx-qs">
                    <legend class="rx-hint">{{ __('roster.sheet.hosted_by') }}</legend>
                    <div class="rx-chips">
                        <template x-for="ministry in hosts" x-bind:key="ministry">
                            <button type="button" class="rx-chip" x-on:click="host = ministry" x-text="ministry"
                                x-bind:aria-pressed="(host === ministry).toString()"></button>
                        </template>
                    </div>
                    @error('host_ministry') <p class="rx-error">{{ $message }}</p> @enderror
                </fieldset>

                <label for="add-event-preacher" class="sr-only">{{ __('roster.sheet.preacher') }}</label>
                <div class="rx-field">
                    <x-tabler-icon name="microphone" class="h-[18px] w-[18px]" />
                    <input id="add-event-preacher" name="preacher" type="text" maxlength="60" autocomplete="off"
                        value="{{ old('preacher') }}" placeholder="{{ __('roster.sheet.preacher') }}"
                        @error('preacher') aria-invalid="true" aria-describedby="add-event-preacher-error" @enderror
                        class="rx-input">
                </div>
                @error('preacher') <p id="add-event-preacher-error" class="rx-error">{{ $message }}</p> @enderror

                {{-- Slot (optional): its column name on the downloaded schedule. None keeps the automatic MAIN/MID or start time. --}}
                <input type="hidden" name="slot_label" x-bind:value="slotLabel" value="{{ old('slot_label') }}">
                <fieldset class="rx-qs">
                    <legend id="add-event-slot" class="rx-hint">{{ __('roster.sheet.slot') }}</legend>
                    <div class="rx-chips" role="radiogroup" aria-labelledby="add-event-slot" aria-describedby="add-event-slot-hint" data-slot-pills>
                        <button type="button" role="radio" class="rx-chip" x-on:click="pickSlot('')"
                            x-bind:aria-checked="(slotChoice === '').toString()" aria-checked="{{ blank(old('slot_label')) ? 'true' : 'false' }}">{{ __('roster.sheet.slot_none') }}</button>
                        @foreach (__('roster.sheet.slot_presets') as $preset)
                            <button type="button" role="radio" class="rx-chip" x-on:click="pickSlot(@js($preset))"
                                x-bind:aria-checked="(slotChoice === @js($preset)).toString()" aria-checked="false">{{ $preset }}</button>
                        @endforeach
                        <button type="button" role="radio" class="rx-chip" x-on:click="pickSlot('other')"
                            x-bind:aria-checked="(slotChoice === 'other').toString()" aria-checked="false">{{ __('roster.sheet.slot_other') }}</button>
                    </div>
                    <div class="rx-field" x-show="slotChoice === 'other'" x-cloak>
                        <x-tabler-icon name="layout-columns" class="h-[18px] w-[18px]" />
                        <label for="add-event-slot-custom" class="sr-only">{{ __('roster.sheet.slot_custom') }}</label>
                        <input id="add-event-slot-custom" x-ref="slotCustom" type="text" maxlength="30" autocomplete="off" x-model="slotCustom"
                            placeholder="{{ __('roster.sheet.slot_custom_placeholder') }}"
                            @error('slot_label') aria-invalid="true" aria-describedby="add-event-slot-error" @enderror
                            class="rx-input">
                    </div>
                    <p id="add-event-slot-hint" class="rx-hint">{{ __('roster.sheet.slot_hint') }}</p>
                    @error('slot_label') <p id="add-event-slot-error" class="rx-error">{{ $message }}</p> @enderror
                </fieldset>
            </div>

            {{-- 3 · When? --}}
            <fieldset class="rx-qs">
                <legend class="rx-qn"><span aria-hidden="true">3</span>{{ $q('q_when') }}</legend>
                <div class="rx-two">
                    <div class="rx-field">
                        <x-tabler-icon name="calendar" class="h-[18px] w-[18px]" />
                        <label for="add-event-date" class="sr-only">{{ __('roster.sheet.date') }}</label>
                        <input id="add-event-date" name="date" type="date" required x-model="date" min="{{ now($tz)->toDateString() }}"
                            @error('date') aria-invalid="true" @enderror class="rx-input">
                    </div>
                    <div class="rx-field">
                        <x-tabler-icon name="clock" class="h-[18px] w-[18px]" />
                        <label for="add-event-time" class="sr-only">{{ __('roster.sheet.starts') }}</label>
                        <input id="add-event-time" name="start_time" type="time" required x-model="time"
                            @error('start_time') aria-invalid="true" @enderror class="rx-input">
                    </div>
                </div>
                @error('date') <p class="rx-error">{{ $message }}</p> @enderror
                @error('start_time') <p class="rx-error">{{ $message }}</p> @enderror
                <div class="rx-lenrow">
                    <span id="add-event-length" class="rx-hint">{{ __('roster.sheet.how_long') }}</span>
                    <div class="rx-seg2" role="radiogroup" aria-labelledby="add-event-length">
                        @foreach ($durations as $minutes)
                            @php $hours = $minutes / 60; @endphp
                            <button type="button" role="radio" x-on:click="minutes = {{ $minutes }}"
                                x-bind:aria-checked="(minutes === {{ $minutes }}).toString()"
                                aria-label="{{ $minutes === 60 ? __('roster.sheet.hour', ['count' => 1]) : __('roster.sheet.hours', ['count' => $hours]) }}">{{ rtrim(rtrim(number_format($hours, 1), '0'), '.') }}h</button>
                        @endforeach
                    </div>
                </div>
                @error('minutes') <p class="rx-error">{{ $message }}</p> @enderror
            </fieldset>

            {{-- 4 · Who serves? --}}
            <fieldset class="rx-qs">
                <legend class="rx-qn w-full"><span aria-hidden="true">4</span>{{ $q('q_who') }}<em class="rx-hint" x-text="people + ' ' + (people === 1 ? t.person : t.people)"></em></legend>
                <p x-show="roles.length === 0" class="rx-hint">{{ __('roster.sheet.no_roles') }}</p>
                <ul class="rx-roles" x-show="roles.length > 0">
                    <template x-for="role in roles" x-bind:key="role.id">
                        <li class="rx-role" x-bind:class="count(role.id) > 0 && 'is-on'">
                            <span class="rx-rn" x-text="role.name"></span>
                            <span class="rx-ctl">
                                <button type="button" x-on:click="bump(role.id, -1)" x-bind:disabled="count(role.id) === 0"
                                    x-bind:aria-label="@js(__('roster.sheet.fewer', ['role' => '__ROLE__'])).replace('__ROLE__', role.name)">−</button>
                                <output aria-live="polite" x-text="count(role.id)"></output>
                                <button type="button" x-on:click="bump(role.id, 1)" x-bind:disabled="count(role.id) >= 20"
                                    x-bind:aria-label="@js(__('roster.sheet.more', ['role' => '__ROLE__'])).replace('__ROLE__', role.name)">+</button>
                            </span>
                        </li>
                    </template>
                </ul>
                @error('slots') <p class="rx-error">{{ $message }}</p> @enderror

                <div>
                    <button type="button" x-show="! newRoleOpen" x-on:click="showNewRole()" class="rx-link !text-[var(--rx-accent-text)]">{{ __('roster.sheet.missing_role') }}</button>
                    <div x-show="newRoleOpen" x-cloak class="space-y-2">
                        <div class="flex items-center gap-2">
                            <label for="add-event-new-role" class="sr-only">{{ __('roster.sheet.new_role') }}</label>
                            <input id="add-event-new-role" x-ref="newRole" type="text" maxlength="50" autocomplete="off" x-model="newRoleName"
                                x-on:keydown.enter.prevent="addRole()" placeholder="{{ __('roster.sheet.new_role_placeholder') }}"
                                x-bind:aria-invalid="roleError !== ''" aria-describedby="add-event-role-msg" class="rx-input">
                            <button type="button" x-on:click="addRole()" x-bind:disabled="roleBusy" class="rx-btn shrink-0">
                                <span x-text="roleBusy ? @js(__('roster.sheet.adding_role')) : @js(__('roster.sheet.add_role'))">{{ __('roster.sheet.add_role') }}</span>
                            </button>
                        </div>
                        <p id="add-event-role-msg" aria-live="polite" x-bind:class="roleError ? 'rx-error' : 'rx-hint'"
                            x-text="roleError || @js(__('roster.sheet.role_hint'))"></p>
                    </div>
                </div>
            </fieldset>

            {{-- Optional note --}}
            <div>
                <button type="button" x-show="! notesOpen" x-on:click="openNotes()" class="rx-link !text-[var(--rx-accent-text)]">{{ __('roster.sheet.add_note') }}</button>
                <div x-show="notesOpen" x-cloak>
                    <label for="add-event-notes" class="rx-hint">{{ __('roster.sheet.note') }}</label>
                    <textarea id="add-event-notes" name="notes" rows="2" maxlength="2000" x-ref="notes" x-model="notes"
                        placeholder="{{ __('roster.sheet.note_placeholder') }}"
                        class="rx-input mt-1 !rounded-2xl"></textarea>
                </div>
                @error('notes') <p class="rx-error">{{ $message }}</p> @enderror
            </div>
        </div>

        {{-- Footer: live summary + the one main action. --}}
        <footer class="rx-mf">
            <div class="rx-sumcard" aria-live="polite">
                <span class="rx-dtile is-sm" aria-hidden="true" x-show="tile.num !== ''"><small x-text="tile.day"></small><b x-text="tile.num"></b><small x-text="tile.month"></small></span>
                <span class="min-w-0">
                    <b x-text="title"></b>
                    <small data-add-event-summary x-text="summary"></small>
                    <small x-show="missing !== ''" x-text="missing" class="!text-[var(--rx-accent-text)]"></small>
                </span>
            </div>
            <button type="submit" x-bind:disabled="! valid" data-add-event-submit class="rx-btn rx-btn-primary rx-btn-lg shrink-0">
                <x-tabler-icon name="plus" class="h-4 w-4" />{{ __('roster.sheet.submit') }}
            </button>
        </footer>
    </form>
</x-sheet>
