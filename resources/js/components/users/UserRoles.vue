<template>
    <div class="d-flex flex-wrap">
        <BadgeButton
            v-for="role in displayRoles"
            :key="role.rid"
            :active="userRoles[role.rid] != null"
            :color="role.color"
            :disabled="!editMode || !canToggleRole(role)"
            :icon="role.icon"
            :name="role.name"
            class="me-2 mb-2"
            @click="editMode && toggleRole(role)"
        />
        <BadgeButton
            v-if="canManageRoles()"
            :active="editMode"
            :icon="['fas', editMode ? 'fa-xmark' : 'fa-cog']"
            @click="editMode = !editMode"
        />
    </div>
</template>

<script>
export default {
    props: {
        auth: Object,
        roles: Array,
        user: Object,
    },
    data () {
        return {
            userRoles: {},
            editMode: false,
        };
    },
    computed: {
        displayRoles: function () {
            return !this.editMode
                ? Object.values(this.userRoles).sort(
                    (a, b) => a.order - b.order
                )
                : this.roles;
        },
    },
    beforeMount: function () {
        for (let i = 0; i < this.user.roles.length; i++) {
            const role = this.user.roles[i];
            this.userRoles[role.rid] = role;
        }
    },
    methods: {
        canManageRoles () {
            return (
                this.auth &&
                (this.auth.isSuperAdmin ||
                    this.auth.permissions.includes('roles_manage_user'))
            );
        },
        canToggleRole (role) {
            return (
                this.auth &&
                (this.auth.isSuperAdmin ||
                    (this.auth.permissions.includes('roles_manage_user') &&
                        role &&
                        role.order > this.auth.role.order))
            );
        },
        toggleRole: function (role) {
            if (typeof this.userRoles[role.rid] === 'undefined') {
                this.$http
                    .post(`/api/users/${this.user.id}/roles`, { rid: role.rid })
                    .then(() => this.$set(this.userRoles, role.rid, role));
            } else {
                this.$http
                    .delete(`/api/users/${this.user.id}/roles/${role.rid}`)
                    .then(() => this.$delete(this.userRoles, role.rid));
            }
        },
    },
};
</script>
