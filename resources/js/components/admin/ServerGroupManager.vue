<template>
    <BaseManager
        title="Server groups"
        model="servergroup"
        primary-key="id"
        :items.sync="items"
        :active-item.sync="activeItem"
        :add-item-default-properties="{ servers: {} }"
        @update:items="$emit('update:server-groups', items)"
    >
        <div v-if="activeItem">
            <div class="row g-2">
                <h5 class="title">Details</h5>
                <FormInput
                    id="server-group-name"
                    v-model="activeItem.name"
                    label="Name"
                    :icon="['fas', 'fa-pen']"
                    :max="50"
                    @change="$emit('updateItem')"
                />
            </div>
            <h5 class="title">Servers</h5>
            <div class="row g-2 mb-2">
                <div class="d-flex flex-wrap justify-content-center">
                    <div
                        v-for="server in servers"
                        :key="server.id"
                        class="mb-2 mx-2"
                    >
                        <div class="d-flex">
                            <BaseLabel
                                :id="`group_servers_${server.id}`"
                                class="title text-center me-2"
                                :label="server.name"
                            />
                            <BaseCheckbox
                                :name="`group_servers_${server.id}`"
                                :value="activeItem.servers[server.id] != null"
                                @input="toggleGroupServer(activeItem, server.id)"
                            />
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </BaseManager>
</template>

<script>
export default {
    props: {
        servers: Array,
    },
    data () {
        return {
            items: null,
            activeItem: null,
        };
    },
    methods: {
        toggleGroupServer: function (group, serverId) {
            if (Array.isArray(group.servers))
                group.servers = {};

            if (serverId in group.servers) {
                this.$delete(group.servers, serverId);
                this.$http.delete(
                    `/api/servergroups/${group.id}/servers/${serverId}`
                );
            } else {
                this.$set(group.servers, serverId, true);
                this.$http.post(
                    `/api/servergroups/${group.id}/servers/${serverId}`
                );
            }
        },
    },
};
</script>
