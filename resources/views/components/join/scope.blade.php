@props([
    // Homepage: the apply form is a modal (bottom sheet below 640px, centred dialog above). /join page: always inline.
    'sheet' => true,
    // Listens for the join:open event, #join?role=... and ?role=... (homepage only).
    'listen' => false,
    // Already-loaded choices (the homepage passes them so no extra query runs). Null: query.
    'branches' => null,
    'services' => null,
])

@php
    // Server state for the Alpine component (resources/js/join-form.js): choices, old input after a no-JS failed post,
    // and the validation errors (first message per field).
    $old = collect(['full_name', 'contact_number', 'email', 'facebook_url', 'branch_id', 'visit_service_id', 'experience', 'message', 'heard_from'])
        ->mapWithKeys(fn ($key) => [$key => (string) old($key, '')])
        ->all();

    // Roles: multi-select. Old input first; otherwise ?role=sound preselects one (links from the console and /join).
    $roleMeta = require resource_path('views/components/join/role-meta.php');
    $roles = array_values(array_filter(array_map('strval', (array) old('roles', [])), fn ($value) => isset($roleMeta[$value])));
    if ($roles === [] && isset($roleMeta[(string) request('role')])) {
        $roles = [(string) request('role')];
    }
    $old['roles'] = $roles;
    $old['special_events'] = (bool) old('special_events');
    $old['consent'] = (bool) old('consent');
    $old['available_services'] = is_array(old('available_services')) ? array_map('strval', old('available_services')) : [];

    $config = [
        'action' => route('join.store'),
        'sheet' => (bool) $sheet,
        'listen' => (bool) $listen,
        'roles' => array_keys($roleMeta),
        'branches' => $branches ?? \App\Support\JoinFormOptions::branches(),
        'services' => $services ?? \App\Support\JoinFormOptions::services(),
        'old' => $old,
        // Invite link code (?ref=...), checked on the server (App\Support\Referral).
        'ref' => \Illuminate\Support\Str::limit((string) old('ref', is_string(request('ref')) ? request('ref') : ''), 32, ''),
        'invitersUrl' => route('join.inviters'),
        'serverErrors' => collect($errors->messages())->map(fn ($messages) => $messages[0])->all(),
    ];
@endphp

<div x-data="joinForm(@js($config))" {{ $attributes }}>
    {{ $slot }}

    @if ($sheet)
        {{-- "Draft saved": after Leave, outside the sheet so it shows once the sheet is closed. Teleported to <body> so no
             transformed section can clip it. Hides after 6s (held while hovered or focused), on Continue, or when the sheet opens. --}}
        <template x-teleport="body">
            <div role="status" aria-live="polite" class="join-sheet join-toast-wrap z-join-overlay">
                <div x-show="toast" x-cloak data-join-toast class="js-toast" @mouseenter="holdToast()" @mouseleave="startToastTimer()" @focusin="holdToast()" @focusout="startToastTimer()">
                    <span class="js-dot" aria-hidden="true"></span>
                    <span class="js-toast-text">
                        <span class="js-toast-title">{{ __('join.draft.saved') }}</span>
                        <span class="js-toast-line" x-text="{{ \Illuminate\Support\Js::from(__('join.draft.saved_line')) }}.replace(':step', () => toastStep)">{{ __('join.draft.saved_line', ['step' => 1]) }}</span>
                    </span>
                    <button type="button" data-join-continue @click="resume()" class="js-text-btn">{{ __('join.draft.continue') }}</button>
                </div>
            </div>
        </template>
    @endif
</div>
