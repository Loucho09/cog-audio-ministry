{{-- − / + per duty role and "Missing a role?". Used by the Add event and Spots sheets, inside Alpine data that spreads resources/js/role-steppers.js.
     $prefix = id prefix, $noRoles and $missing = wording, $error = message for the spots or null, $errorShow = optional Alpine condition for it. Also needs $addEvent. --}}
@if ($addEvent['roles'] === [])
    <p x-show="roles.length === 0" class="rx-hint">{{ $noRoles }}</p>
@endif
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
@if ($error)
    <p id="{{ $prefix }}-slots-error" class="rx-error" @isset($errorShow) x-show="{{ $errorShow }}" @endisset>{{ $error }}</p>
@endif

<div>
    <button type="button" x-show="! newRoleOpen" x-on:click="showNewRole()" class="rx-link !text-[var(--rx-accent-text)]">{{ $missing }}</button>
    <div x-show="newRoleOpen" x-cloak class="space-y-2">
        <div class="flex items-center gap-2">
            <label for="{{ $prefix }}-new-role" class="sr-only">{{ __('roster.sheet.new_role') }}</label>
            <input id="{{ $prefix }}-new-role" x-ref="newRole" type="text" maxlength="50" autocomplete="off" x-model="newRoleName"
                x-on:keydown.enter.prevent="addRole()" placeholder="{{ __('roster.sheet.new_role_placeholder') }}"
                x-bind:aria-invalid="roleError !== ''" aria-describedby="{{ $prefix }}-role-msg" class="rx-input">
            <button type="button" x-on:click="addRole()" x-bind:disabled="roleBusy" class="rx-btn shrink-0">
                <span x-text="roleBusy ? @js(__('roster.sheet.adding_role')) : @js(__('roster.sheet.add_role'))">{{ __('roster.sheet.add_role') }}</span>
            </button>
        </div>
        <p id="{{ $prefix }}-role-msg" aria-live="polite" x-bind:class="roleError ? 'rx-error' : 'rx-hint'"
            x-text="roleError || @js(__('roster.sheet.role_hint'))"></p>
    </div>
</div>
