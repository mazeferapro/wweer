<template>
    <BaseManager
        title="Roles"
        model="role"
        primary-key="rid"
        :items.sync="items"
        :active-item.sync="activeItem"
        :pseudo-item-count="pseudoRoleCount"
        :add-item-default-properties="{
            permissions: {},
            excluded_server_groups: {},
        }"
        :add-item-post-payload="{ color: '#007BFF' }"
        :can-reorder-items="canReorderRoles"
        :disabled="!canManageActiveRole()"
    >
        <div v-if="activeItem">
            <span v-if="activeItem.rid > 0">
                <h5 class="title">Details</h5>
                <div class="row g-2 mb-4">
                    <FormInput
                        id="name"
                        v-model="activeItem.name"
                        class="col-md-3"
                        label="Name"
                        required
                        :icon="['fas', 'fa-pen']"
                        :maxlength="50"
                        @change="$emit('updateItem')"
                    />
                    <FormInput
                        id="ingame_equivalent"
                        v-model="activeItem.ingame_equivalent"
                        class="col-md-3"
                        label="In-game equivalent"
                        tooltip="The name of the corresponding role in-game."
                        required
                        :icon="['fas', 'fa-users-cog']"
                        :maxlength="50"
                        @change="$emit('updateItem')"
                    />
                    <FormIconClassInput
                        v-model="activeItem.icon"
                        class="col-md-3"
                        @change="$emit('updateItem')"
                    />
                    <div class="mb-3 col-md-3">
                        <BaseLabel id="color" label="Color" :icon="['fas', 'fa-palette']" />
                        <ColorPicker
                            id="color"
                            :key="activeItem.rid"
                            v-model="activeItem.color"
                            @hide-picker="$emit('updateItem')"
                        />
                    </div>
                </div>
                <h5 class="title">
                    Server groups
                    <BaseTooltip class="ms-1" text="The role applies on servers which are not assigned to any of the groups disabled in this section." />
                </h5>
                <div v-if="Object.keys(serverGroups).length" class="d-flex flex-wrap justify-content-center">
                    <div
                        v-for="serverGroup in serverGroups"
                        :key="serverGroup.id"
                        class="mb-4 mx-2"
                    >
                        <div class="d-flex flex-row">
                            <BaseLabel
                                :id="`excluded_server_groups_${serverGroup.id}`"
                                class="title text-center me-2"
                                :label="serverGroup.name"
                            />
                            <BaseCheckbox
                                :name="`excluded_server_groups_${serverGroup.id}`"
                                :value="activeItem.excluded_server_groups[serverGroup.id] == null"
                                @input="toggleExcludedServerGroup(activeItem, serverGroup.id)"
                            />
                        </div>
                    </div>
                </div>
                <p v-else class="text-center text-muted">No server groups found.</p>
            </span>
            <h5 class="title">Permissions</h5>
            <div v-for="category in permissions" :key="category.title" class="mb-4">
                <h5 class="title text-center">{{ category.title }}</h5>
                <div v-for="(permission, key) in category.permissions" :key="permission.title">
                    <hr>
                    <div class="d-flex">
                        <div>
                            <h5 class="title" style="font-size: 100%">{{ permission.title }}</h5>
                            <p v-if="permission.description" class="text-muted mb-0">{{ permission.description }}</p>
                        </div>
                        <BaseCheckbox
                            class="ms-auto"
                            :class="permission.description ? 'mt-3' : ''"
                            :disabled="!canTogglePermission(key)"
                            :value="
                                activeItem.permissions[key] &&
                                    activeItem.permissions[key].type ==
                                    'allow'
                            "
                            @input="togglePermission(activeItem, key)"
                        />
                    </div>
                </div>
            </div>
        </div>
    </BaseManager>
</template>

<script>
import FormIconClassInput from '../admin/FormIconClassInput.vue';

export default {
    components: {
        FormIconClassInput,
    },
    props: {
        auth: Object,
        serverGroups: Object,
        permissions: Object,
        pseudoRoleCount: Number,
    },
    data () {
        return {
            items: null,
            activeItem: null,
        };
    },
    watch: {
        'activeItem.ingame_equivalent': function (value) {
            if (!value) value = this.activeItem.name;
            this.activeItem.ingame_equivalent = value
                .toLowerCase()
                .replace(/\s+/g, '_')
                .replace(/[^a-z0-9_-]/g, '');
        },
    },
    methods: {
        canManageActiveRole () {
            const role = this.activeItem;

            return (
                this.auth.isSuperAdmin ||
                (role && (role.rid <= 0 || role.order > this.auth.role.order))
            );
        },
        canReorderRoles: function ({ draggedContext, relatedContext }) {
            return (
                Math.max(draggedContext.index, relatedContext.index) <
                    this.items.length - this.pseudoRoleCount &&
                (this.auth.isSuperAdmin ||
                    this.auth.role.order - 1 <
                        Math.min(draggedContext.index, relatedContext.index))
            );
        },
        canTogglePermission (permission) {
            return this.auth.isSuperAdmin || Object.values(this.auth.permissions).includes(permission);
        },
        togglePermission: function (role, key) {
            let data = { name: key, subject: 'role', rid: role.rid };

            if (role.rid <= 0) {
                data = {
                    name: key,
                    subject: role.rid === 0 ? 'everyone' : 'banned',
                };
            }

            if (
                role.permissions[key] &&
                role.permissions[key].type === 'allow'
            ) {
                this.$delete(role.permissions, key);
                this.$http.delete('/api/rolepermissions', { data });
            } else {
                data.type = 'allow';
                this.$set(role.permissions, key, { type: 'allow' });
                this.$http.post('/api/rolepermissions', data);
            }
        },
        toggleExcludedServerGroup: function (role, serverGroupId) {
            if (Array.isArray(role.excluded_server_groups))
                role.excluded_server_groups = {};

            if (serverGroupId in role.excluded_server_groups) {
                this.$delete(role.excluded_server_groups, serverGroupId);
                this.$http.delete(
                    `/api/roles/${role.rid}/excludedservergroups/${serverGroupId}`
                );
            } else {
                this.$set(role.excluded_server_groups, serverGroupId, true);
                this.$http.post(
                    `/api/roles/${role.rid}/excludedservergroups/${serverGroupId}`
                );
            }
        },
    },
};
</script>
