@props([
    // Phone bottom sheet (homepage) or always-inline (/join page).
    'sheet' => true,
    // Listens for the join:open event, #join?role=... and ?role=... (homepage only).
    'listen' => false,
    // Already-loaded choices (the homepage passes them so no extra query runs). Null: query.
    'branches' => null,
    'services' => null,
])

@php
    // Server state handed to the Alpine component (resources/js/join-form.js): choices, old input after a no-JS
    // failed submit, and the validation errors (first message per field).
    $oldKeys = ['full_name', 'contact_number', 'email', 'role', 'branch_id', 'experience', 'message'];
    $old = collect($oldKeys)->mapWithKeys(fn ($key) => [$key => (string) old($key, '')])->filter(fn ($v) => $v !== '')->all();

    // ?role=sound preselects a role (links from the console cards and the /join page).
    if (! isset($old['role']) && \App\Enums\JoinRole::tryFrom((string) request('role'))) {
        $old['role'] = request('role');
    }
    if (old('consent')) {
        $old['consent'] = true;
    }
    if (is_array(old('available_services'))) {
        $old['available_services'] = array_map('strval', old('available_services'));
    }

    $config = [
        'action' => route('join.store'),
        'sheet' => (bool) $sheet,
        'listen' => (bool) $listen,
        'roles' => collect(\App\Enums\JoinRole::options())->map(fn ($label, $value) => ['value' => $value, 'label' => $label])->values()->all(),
        'branches' => $branches ?? \App\Support\JoinFormOptions::branches(),
        'services' => $services ?? \App\Support\JoinFormOptions::services(),
        'old' => $old,
        'serverErrors' => collect($errors->messages())->map(fn ($messages) => $messages[0])->all(),
    ];
@endphp

<div x-data="joinForm(@js($config))" @keydown.escape.window="if (isSheet && open) close()" {{ $attributes }}>
    {{ $slot }}
</div>
