{{-- "Add event" sheet on the week board. Four numbered questions: kind, what (name + preacher + slot), when (date, time, length), who serves.
     Alpine data "addEvent" (resources/js/add-event.js) keeps the answers and fills hidden inputs; the form posts normally to
     roster.events.store, and RosterEvents checks every rule again. After a validation error the board reopens this sheet with
     the old answers (marker field add_event) and shows each message under its question.
     Roster export S6: bare x-sheet with the roster look (kind cards, fields with icons, length pill, role steppers grid, live summary footer).
     Opened by any button that dispatches open-sheet with "add-event" (step 1, the add tile, the empty week).
     Edit mode (the old Events page "Edit"): an event card's Edit button dispatches edit-event with the event's answers; the same
     form then sends PATCH to roster.events.update, and "Delete event" (two taps) posts to roster.events.remove.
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
        'slotPresets' => $addEvent['slotPresets'] ?? __('roster.sheet.slot_presets'),
        'monday' => $week->monday->toDateString(),
        'today' => now($tz)->toDateString(),
        'defaultDate' => $defaultDate->toDateString(),
        'rolesUrl' => route('roster.roles.store'),
        'csrf' => csrf_token(),
        'storeUrl' => route('roster.events.store'),
        'updateUrl' => route('roster.events.update', ['event' => '__ID__']),
        'removeUrl' => route('roster.events.remove', ['event' => '__ID__']),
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
            'edit_event' => old('edit_event'),
        ] : null,
        't' => collect(['need_name', 'need_service', 'need_host', 'need_people', 'person', 'people', 'role_failed', 'title', 'edit_title', 'submit', 'save'])
            ->mapWithKeys(fn ($key) => [$key => __('roster.sheet.'.$key)])->all() + ['new_event' => __('roster.ui.new_event'), 'add_sub' => __('roster.ui.add_sub'), 'edit_sub' => __('roster.sheet.edit_sub')],
    ];
    // Hours, then whole days for a camp or retreat (RosterEvents allows 30 minutes to 7 days).
    $durations = [60, 90, 120, 180, 240, 360, 480, 720];
    $days = [1440, 2880, 4320];
    $kinds = __('roster.sheet.kinds');
    $kindIcons = ['regular' => 'calendar', 'special' => 'star', 'ministry' => 'users'];
    // The numbered question titles without the old "1 · " prefix (the number is drawn as a dot).
    $q = fn (string $key) => preg_replace('/^\d+\s*·\s*/u', '', __('roster.sheet.'.$key));
@endphp

@php
    // After a validation error: open on load, then put focus on the first answer marked wrong (the dialog is still hidden when sheet.js first focuses).
    // ?add=1 (Overview and the Events page "Add event"): open on load too, with fresh answers.
    $openOnLoad = $reopen || request()->boolean('add');
    $reopenInit = $openOnLoad ? "\$nextTick(() => { show(); setTimeout(() => { if (open && ! panel()?.contains(document.activeElement)) (panel()?.querySelector('[aria-invalid=true]') ?? panel())?.focus() }, 120) })" : null;
@endphp
<x-sheet id="add-event" bare size="l" :title="__('roster.sheet.title')" data-add-event-sheet :x-init="$reopenInit">
    <form method="POST" action="{{ route('roster.events.store') }}" data-submit-guard data-add-event-form
        x-data="addEvent(@js($config))" x-bind:action="formAction"
        x-on:edit-event.window="startEdit($event.detail)" x-on:open-sheet.window="$event.detail === 'add-event' && opened()"
        class="flex min-h-0 flex-1 flex-col">
        @csrf
        <input type="hidden" name="_method" value="PATCH" x-bind:disabled="! editId" disabled>
        <input type="hidden" name="edit_event" x-bind:value="editId ?? ''" x-bind:disabled="! editId" disabled>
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
                    <h2 id="add-event-title" x-text="editId ? t.edit_title : t.title">{{ __('roster.sheet.title') }}</h2>
                    <p class="rx-mh-sub" x-text="editId ? t.edit_sub : t.add_sub">{{ __('roster.ui.add_sub') }}</p>
                </div>
            </div>
            <button type="button" class="rx-x" x-on:click="hide()" aria-label="{{ __('terms.sheet.close') }}"><x-tabler-icon name="x" class="h-[18px] w-[18px]" /></button>
        </header>

        <div class="rx-mb" data-sheet-body>
            @if ($errors->any() && $reopen)
                <p role="alert" class="rx-flash is-error !mb-0">{{ $errors->first('event') ?: __('roster.sheet.check') }}</p>
            @endif

            {{-- 1 · What kind? --}}
            <fieldset class="rx-qs" data-q="kind">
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
            <fieldset class="rx-qs" data-q="service" x-show="kind === 'regular'" x-cloak>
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
                {{-- $reopen: the Spots sheet on the same page has a service_id too. --}}
                @if ($reopen && $errors->has('service_id')) <p class="rx-error">{{ $errors->first('service_id') }}</p> @endif
            </fieldset>

            {{-- 2 · Name (special, ministry) + Hosted by (ministry) + Preacher (any kind; shown on the exported schedule) --}}
            <div class="rx-qs">
                {{-- Editing a regular service: its name can be changed too, as on the old Events page. --}}
                <div class="rx-qn" x-show="kind !== 'regular' || editId"><span aria-hidden="true">2</span><label for="add-event-name">{{ $q('q_name') }}</label></div>
                <div class="rx-field" data-q="name" x-show="kind !== 'regular' || editId">
                    <x-tabler-icon name="star" class="h-5 w-5" />
                    <input id="add-event-name" name="name" type="text" maxlength="255" autocomplete="off" x-model="name"
                        x-bind:disabled="kind === 'regular' && ! editId"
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
                        x-model="preacher" placeholder="{{ __('roster.sheet.preacher') }}"
                        @error('preacher') aria-invalid="true" aria-describedby="add-event-preacher-error" @enderror
                        class="rx-input">
                </div>
                @error('preacher') <p id="add-event-preacher-error" class="rx-error">{{ $message }}</p> @enderror

                {{-- Slot (optional): its column name on the downloaded schedule. None keeps the automatic MAIN/MID or start time. --}}
                <input type="hidden" name="slot_label" x-bind:value="slotLabel" value="{{ old('slot_label') }}">
                <fieldset class="rx-qs" data-q="slot">
                    <legend id="add-event-slot" class="rx-hint">{{ __('roster.sheet.slot') }}</legend>
                    <div class="rx-chips" role="radiogroup" aria-labelledby="add-event-slot" aria-describedby="add-event-slot-hint" data-slot-pills>
                        <button type="button" role="radio" class="rx-chip" x-on:click="pickSlot('')"
                            x-bind:aria-checked="(slotChoice === '').toString()" aria-checked="{{ blank(old('slot_label')) ? 'true' : 'false' }}">{{ __('roster.sheet.slot_none') }}</button>
                        @foreach ($addEvent['slotPresets'] ?? __('roster.sheet.slot_presets') as $preset)
                            <button type="button" role="radio" class="rx-chip" data-slot-pick="{{ $preset }}" x-on:click="pickSlot(@js($preset))"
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
            <fieldset class="rx-qs" data-q="when">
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
                <div class="rx-lenrow" role="radiogroup" aria-labelledby="add-event-length">
                    <span id="add-event-length" class="rx-hint">{{ __('roster.sheet.how_long') }}</span>
                    <div class="rx-seg2">
                        @foreach ($durations as $minutes)
                            @php $hours = $minutes / 60; @endphp
                            <button type="button" role="radio" x-on:click="minutes = {{ $minutes }}"
                                x-bind:aria-checked="(minutes === {{ $minutes }}).toString()"
                                aria-label="{{ $minutes === 60 ? __('roster.sheet.hour', ['count' => 1]) : __('roster.sheet.hours', ['count' => $hours]) }}">{{ rtrim(rtrim(number_format($hours, 1), '0'), '.') }}h</button>
                        @endforeach
                    </div>
                    <div class="rx-seg2 is-days" data-length-days>
                        @foreach ($days as $minutes)
                            @php $count = $minutes / 1440; @endphp
                            <button type="button" role="radio" x-on:click="minutes = {{ $minutes }}"
                                x-bind:aria-checked="(minutes === {{ $minutes }}).toString()">{{ trans_choice('roster.sheet.'.($count === 1 ? 'day' : 'days'), $count, ['count' => $count]) }}</button>
                        @endforeach
                    </div>
                </div>
                @error('minutes') <p class="rx-error">{{ $message }}</p> @enderror
            </fieldset>

            {{-- 4 · Who serves? --}}
            <fieldset class="rx-qs" data-q="who">
                <legend class="rx-qn w-full"><span aria-hidden="true">4</span>{{ $q('q_who') }}<em class="rx-hint" x-text="people + ' ' + (people === 1 ? t.person : t.people)"></em></legend>
                @include('roster.partials.role-steppers', [
                    'prefix' => 'add-event',
                    'noRoles' => __('roster.sheet.no_roles'),
                    'missing' => __('roster.sheet.missing_role'),
                    'error' => $reopen ? $errors->first('slots') : null,
                ])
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

            {{-- Edit only: delete, two taps (the old Events page asked the same before deleting). --}}
            <div x-show="editId" x-cloak class="rx-del" data-delete-event>
                <button type="button" x-show="! confirmDelete" x-on:click="confirmDelete = true" class="rx-link !text-[var(--rx-accent-text)]">
                    <x-tabler-icon name="trash" class="h-4 w-4" />{{ __('roster.sheet.delete') }}
                </button>
                <div x-show="confirmDelete" x-cloak role="alert" class="rx-flash is-error !mb-0 flex-wrap">
                    <span class="w-full">{{ __('roster.sheet.delete_warn') }}</span>
                    <button type="submit" form="delete-event-form" x-bind:formaction="deleteAction" formnovalidate class="rx-btn rx-btn-sm rx-btn-primary" data-delete-event-yes>{{ __('roster.sheet.delete_yes') }}</button>
                    <button type="button" x-on:click="confirmDelete = false" class="rx-btn rx-btn-sm">{{ __('roster.sheet.keep') }}</button>
                </div>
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
                <x-tabler-icon name="plus" class="h-4 w-4" x-show="! editId" /><x-tabler-icon name="check" class="h-4 w-4" x-show="editId" x-cloak /><span x-text="editId ? t.save : t.submit">{{ __('roster.sheet.submit') }}</span>
            </button>
        </footer>
    </form>
    {{-- "Delete event": its own form (forms can't nest); the button above sends it to roster.events.remove for the event being edited. --}}
    <form id="delete-event-form" method="POST" action="{{ route('roster.events.store') }}" data-submit-guard class="hidden">
        @csrf
        @method('DELETE')
        @foreach ($weekHidden as $name => $value) <input type="hidden" name="{{ $name }}" value="{{ $value }}"> @endforeach
    </form>
</x-sheet>
