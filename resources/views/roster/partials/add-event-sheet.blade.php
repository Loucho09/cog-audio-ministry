{{-- "Add event" sheet on the week board (simple roster, slice C). Four questions: kind, what, when, who serves.
     Alpine data "addEvent" (resources/js/add-event.js) keeps the answers and fills hidden inputs; the form posts normally to
     roster.events.store, and RosterEvents checks every rule again. After a validation error the board reopens this sheet with
     the old answers (marker field add_event) and shows each message under its question.
     Opened by any button that dispatches open-sheet with "add-event" (board header, phone header, the "+ Add event" tile).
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
            'host_ministry' => old('host_ministry'),
            'date' => old('date'),
            'start_time' => old('start_time'),
            'minutes' => old('minutes'),
            'slots' => array_filter((array) old('slots', []), 'is_numeric'),
            'notes' => old('notes'),
        ] : null,
        't' => collect(['need_name', 'need_service', 'need_host', 'need_people', 'person', 'people', 'role_failed'])
            ->mapWithKeys(fn ($key) => [$key => __('roster.sheet.'.$key)])->all(),
    ];
    $durations = [60, 90, 120, 180, 240];
    $kinds = __('roster.sheet.kinds');
    $field = 'mt-1 block min-h-11 w-full rounded-card border border-control bg-surface px-3 text-base text-text focus:border-primary focus:outline-none focus:ring-2 focus:ring-signal';
    $chip = 'inline-flex min-h-11 items-center rounded-full border px-4 text-sm font-semibold transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-signal';
    $chipOn = 'border-primary bg-primary/10 text-primary-dark dark:text-primary';
    $chipOff = 'border-control bg-surface text-text hover:border-primary';
    $link = 'inline-flex min-h-11 items-center text-sm font-semibold text-primary-dark underline-offset-4 hover:underline focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-signal dark:text-primary';
    $error = 'mt-2 text-sm text-accent-text';
@endphp

@php
    // After a validation error: open on load, then put focus on the first answer marked wrong (the dialog is still hidden when sheet.js first focuses).
    $reopenInit = $reopen ? "\$nextTick(() => { show(); setTimeout(() => { if (open && ! panel()?.contains(document.activeElement)) (panel()?.querySelector('[aria-invalid=true]') ?? panel())?.focus() }, 120) })" : null;
@endphp
<x-sheet id="add-event" :title="__('roster.sheet.title')" data-add-event-sheet :x-init="$reopenInit">
    <form method="POST" action="{{ route('roster.events.store') }}" data-submit-guard data-add-event-form
        x-data="addEvent(@js($config))" class="-mx-4 -my-4 flex min-h-full flex-col sm:-mx-6">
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

        <div class="flex-1 space-y-6 px-4 py-4 sm:px-6">
            <p class="t-label text-muted">{{ __('roster.sheet.label') }}</p>

            @if ($errors->any() && $reopen)
                <p role="alert" class="rounded-card border border-accent-text/40 bg-accent/10 px-3 py-2 text-sm text-accent-text">{{ __('roster.sheet.check') }}</p>
            @endif

            {{-- 1 · What kind? --}}
            <fieldset>
                <legend class="t-label text-text">{{ __('roster.sheet.q_kind') }}</legend>
                <div class="mt-2 grid gap-2 sm:grid-cols-3">
                    @foreach ($kinds as $value => [$kindLabel, $kindHint])
                        <button type="button" data-kind="{{ $value }}" x-on:click="setKind(@js($value))"
                            x-bind:aria-pressed="(kind === @js($value)).toString()"
                            x-bind:class="kind === @js($value) ? 'border-primary bg-primary/10' : 'border-control bg-surface hover:border-primary'"
                            class="flex min-h-11 flex-col items-start gap-0.5 rounded-card border p-3 text-left transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-signal">
                            <span class="text-sm font-bold text-text">{{ $kindLabel }}</span>
                            <span class="text-xs text-muted">{{ $kindHint }}</span>
                        </button>
                    @endforeach
                </div>
                @error('kind') <p class="{{ $error }}">{{ $message }}</p> @enderror
            </fieldset>

            {{-- 2 · Which service? (regular) --}}
            <fieldset x-show="kind === 'regular'" x-cloak>
                <legend class="t-label text-text">{{ __('roster.sheet.q_service') }}</legend>
                @if ($addEvent['services'] === [])
                    <p class="mt-2 text-sm text-muted">{{ __('roster.sheet.no_services') }}</p>
                @else
                    <div class="mt-2 flex flex-wrap gap-2">
                        <template x-for="service in services" x-bind:key="service.id">
                            <button type="button" x-on:click="pickService(service)" x-text="service.name"
                                x-bind:aria-pressed="(serviceId === service.id).toString()"
                                x-bind:class="serviceId === service.id ? @js($chipOn) : @js($chipOff)"
                                class="{{ $chip }}"></button>
                        </template>
                    </div>
                    <p class="mt-2 text-sm text-muted">{{ __('roster.sheet.service_hint') }}</p>
                @endif
                @error('service_id') <p class="{{ $error }}">{{ $message }}</p> @enderror
            </fieldset>

            {{-- 2 · Name (special, ministry) + Hosted by (ministry) --}}
            <div x-show="kind !== 'regular'" class="space-y-4">
                <div>
                    <label for="add-event-name" class="t-label text-text">{{ __('roster.sheet.q_name') }}</label>
                    <input id="add-event-name" name="name" type="text" maxlength="255" autocomplete="off" x-model="name"
                        x-bind:disabled="kind === 'regular'"
                        x-bind:placeholder="kind === 'ministry' ? @js(__('roster.sheet.name_ministry')) : @js(__('roster.sheet.name_special'))"
                        @error('name') aria-invalid="true" aria-describedby="add-event-name-error" @enderror
                        class="{{ $field }}">
                    @error('name') <p id="add-event-name-error" class="{{ $error }}">{{ $message }}</p> @enderror
                </div>
                <fieldset x-show="kind === 'ministry'" x-cloak>
                    <legend class="t-label text-muted">{{ __('roster.sheet.hosted_by') }}</legend>
                    <div class="mt-2 flex flex-wrap gap-2">
                        <template x-for="ministry in hosts" x-bind:key="ministry">
                            <button type="button" x-on:click="host = ministry" x-text="ministry"
                                x-bind:aria-pressed="(host === ministry).toString()"
                                x-bind:class="host === ministry ? @js($chipOn) : @js($chipOff)"
                                class="{{ $chip }}"></button>
                        </template>
                    </div>
                    @error('host_ministry') <p class="{{ $error }}">{{ $message }}</p> @enderror
                </fieldset>
            </div>

            {{-- 3 · When? --}}
            <fieldset>
                <legend class="t-label text-text">{{ __('roster.sheet.q_when') }}</legend>
                <div class="mt-2 grid grid-cols-2 gap-3">
                    <div>
                        <label for="add-event-date" class="t-label text-muted">{{ __('roster.sheet.date') }}</label>
                        <input id="add-event-date" name="date" type="date" required x-model="date" min="{{ now($tz)->toDateString() }}"
                            @error('date') aria-invalid="true" @enderror class="{{ $field }}">
                    </div>
                    <div>
                        <label for="add-event-time" class="t-label text-muted">{{ __('roster.sheet.starts') }}</label>
                        <input id="add-event-time" name="start_time" type="time" required x-model="time"
                            @error('start_time') aria-invalid="true" @enderror class="{{ $field }}">
                    </div>
                </div>
                @error('date') <p class="{{ $error }}">{{ $message }}</p> @enderror
                @error('start_time') <p class="{{ $error }}">{{ $message }}</p> @enderror
                <p id="add-event-length" class="t-label mt-4 text-muted">{{ __('roster.sheet.how_long') }}</p>
                <div role="group" aria-labelledby="add-event-length" class="mt-2 flex flex-wrap gap-2">
                    @foreach ($durations as $minutes)
                        @php $hours = $minutes / 60; @endphp
                        <button type="button" x-on:click="minutes = {{ $minutes }}"
                            x-bind:aria-pressed="(minutes === {{ $minutes }}).toString()"
                            x-bind:class="minutes === {{ $minutes }} ? @js($chipOn) : @js($chipOff)"
                            class="{{ $chip }} font-mono">{{ $minutes === 60 ? __('roster.sheet.hour', ['count' => 1]) : __('roster.sheet.hours', ['count' => $hours]) }}</button>
                    @endforeach
                </div>
                @error('minutes') <p class="{{ $error }}">{{ $message }}</p> @enderror
            </fieldset>

            {{-- 4 · Who serves? --}}
            <fieldset>
                <legend class="t-label text-text">{{ __('roster.sheet.q_who') }}</legend>
                <p x-show="roles.length === 0" class="mt-2 text-sm text-muted">{{ __('roster.sheet.no_roles') }}</p>
                <ul class="mt-2 divide-y divide-border rounded-card border border-border dark:divide-control dark:border-control" x-show="roles.length > 0">
                    <template x-for="role in roles" x-bind:key="role.id">
                        <li class="flex items-center justify-between gap-3 px-3 py-1.5" x-bind:class="count(role.id) > 0 ? 'bg-primary/5' : ''">
                            <span class="min-w-0 break-words text-sm font-semibold text-text" x-text="role.name"></span>
                            <div class="flex shrink-0 items-center gap-1">
                                <button type="button" x-on:click="bump(role.id, -1)" x-bind:disabled="count(role.id) === 0"
                                    x-bind:aria-label="@js(__('roster.sheet.fewer', ['role' => '__ROLE__'])).replace('__ROLE__', role.name)"
                                    class="inline-flex h-11 w-11 items-center justify-center rounded-full border border-control text-lg text-text hover:border-primary focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-signal disabled:cursor-not-allowed disabled:opacity-40">−</button>
                                <output class="w-8 text-center font-mono text-base text-text" aria-live="polite" x-text="count(role.id)"></output>
                                <button type="button" x-on:click="bump(role.id, 1)" x-bind:disabled="count(role.id) >= 20"
                                    x-bind:aria-label="@js(__('roster.sheet.more', ['role' => '__ROLE__'])).replace('__ROLE__', role.name)"
                                    class="inline-flex h-11 w-11 items-center justify-center rounded-full border border-control text-lg text-text hover:border-primary focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-signal disabled:cursor-not-allowed disabled:opacity-40">+</button>
                            </div>
                        </li>
                    </template>
                </ul>
                @error('slots') <p class="{{ $error }}">{{ $message }}</p> @enderror

                <div class="mt-2">
                    <button type="button" x-show="! newRoleOpen" x-on:click="showNewRole()" class="{{ $link }}">{{ __('roster.sheet.missing_role') }}</button>
                    <div x-show="newRoleOpen" x-cloak>
                        <div class="flex items-end gap-2">
                            <div class="min-w-0 flex-1">
                                <label for="add-event-new-role" class="sr-only">{{ __('roster.sheet.new_role') }}</label>
                                <input id="add-event-new-role" x-ref="newRole" type="text" maxlength="50" autocomplete="off" x-model="newRoleName"
                                    x-on:keydown.enter.prevent="addRole()" placeholder="{{ __('roster.sheet.new_role_placeholder') }}"
                                    x-bind:aria-invalid="roleError !== ''" aria-describedby="add-event-role-msg" class="{{ $field }}">
                            </div>
                            <button type="button" x-on:click="addRole()" x-bind:disabled="roleBusy" class="inline-flex min-h-11 shrink-0 items-center justify-center rounded-full border border-control bg-transparent px-4 text-sm font-semibold text-text transition-colors hover:border-primary focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-signal disabled:cursor-not-allowed disabled:opacity-60">
                                <span x-text="roleBusy ? @js(__('roster.sheet.adding_role')) : @js(__('roster.sheet.add_role'))">{{ __('roster.sheet.add_role') }}</span>
                            </button>
                        </div>
                        <p id="add-event-role-msg" aria-live="polite" class="mt-2 text-sm" x-bind:class="roleError ? 'text-accent-text' : 'text-muted'"
                            x-text="roleError || @js(__('roster.sheet.role_hint'))"></p>
                    </div>
                </div>
            </fieldset>

            {{-- Optional note --}}
            <div>
                <button type="button" x-show="! notesOpen" x-on:click="openNotes()" class="{{ $link }}">{{ __('roster.sheet.add_note') }}</button>
                <div x-show="notesOpen" x-cloak>
                    <label for="add-event-notes" class="t-label text-muted">{{ __('roster.sheet.note') }}</label>
                    <textarea id="add-event-notes" name="notes" rows="2" maxlength="2000" x-ref="notes" x-model="notes"
                        placeholder="{{ __('roster.sheet.note_placeholder') }}"
                        class="mt-1 block w-full rounded-card border border-control bg-surface px-3 py-2 text-base text-text focus:border-primary focus:outline-none focus:ring-2 focus:ring-signal"></textarea>
                </div>
                @error('notes') <p class="{{ $error }}">{{ $message }}</p> @enderror
            </div>
        </div>

        {{-- Sticky footer: live summary + the one main action. --}}
        <div class="sticky bottom-0 flex flex-col gap-2 border-t border-border bg-surface px-4 py-3 sm:flex-row sm:items-center sm:justify-between sm:px-6 dark:border-control">
            <div class="min-w-0" aria-live="polite">
                <p class="font-mono text-xs text-text" data-add-event-summary x-text="summary"></p>
                <p class="text-xs text-muted" x-show="missing !== ''" x-text="missing"></p>
            </div>
            <button type="submit" x-bind:disabled="! valid" data-add-event-submit class="inline-flex min-h-11 w-full items-center justify-center rounded-full border border-primary-dark bg-primary-dark px-5 text-sm font-semibold text-white transition-colors hover:brightness-110 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-signal focus-visible:ring-offset-2 focus-visible:ring-offset-surface disabled:cursor-not-allowed disabled:opacity-50 sm:w-auto">{{ __('roster.sheet.submit') }}</button>
        </div>
    </form>
</x-sheet>
