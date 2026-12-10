/**
 * Shared by the "Add event" and "Spots" sheets on the week board (roster/partials/role-steppers.blade.php):
 * − / + per duty role, and "Missing a role?", which posts with fetch to roster.roles.store and adds the role with one person.
 * The server checks every rule again.
 *
 * config: { roles, rolesUrl, csrf, board: {week, branch}, t: { role_failed, role_needed? } }
 */
const MAX_PER_ROLE = 20;

export default function roleSteppers(config) {
    return {
        roles: [...config.roles],
        slots: {},
        newRoleOpen: false,
        newRoleName: '',
        roleError: '',
        roleBusy: false,

        count(roleId) {
            return this.slots[roleId] ?? 0;
        },

        bump(roleId, delta) {
            const next = Math.max(0, Math.min(MAX_PER_ROLE, this.count(roleId) + delta));
            if (next === 0) {
                const { [roleId]: _gone, ...rest } = this.slots;
                this.slots = rest;
            } else {
                this.slots = { ...this.slots, [roleId]: next };
            }
        },

        showNewRole() {
            this.newRoleOpen = true;
            this.roleError = '';
            this.$nextTick(() => this.$refs.newRole?.focus());
        },

        async addRole() {
            const name = this.newRoleName.trim();
            if (!name || this.roleBusy) {
                if (!name) this.roleError = this.t.role_needed ?? '';
                this.$refs.newRole?.focus();
                return;
            }
            this.roleBusy = true;
            this.roleError = '';
            try {
                const response = await fetch(config.rolesUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        Accept: 'application/json',
                        'X-CSRF-TOKEN': config.csrf,
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    body: JSON.stringify({ name, ...config.board }),
                });
                const data = await response.json().catch(() => ({}));
                if (!response.ok) {
                    this.roleError = data?.errors?.name?.[0] ?? this.t.role_failed;
                    return;
                }
                if (!this.roles.some((role) => role.id === data.id)) this.roles.push({ id: data.id, name: data.name });
                this.slots = { ...this.slots, [data.id]: Math.max(1, this.count(data.id)) };
                this.newRoleName = '';
                this.newRoleOpen = false;
                // The name box is gone: continue at the + of that role.
                const row = this.roles.findIndex((role) => role.id === data.id);
                this.$nextTick(() => this.$root.querySelectorAll('.rx-role')[row]?.querySelector('button:last-child')?.focus());
            } catch {
                this.roleError = this.t.role_failed;
            } finally {
                this.roleBusy = false;
            }
        },
    };
}
