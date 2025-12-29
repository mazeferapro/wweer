<template>
    <div>
        <BaseManager
            title="Servers"
            model="server"
            primary-key="id"
            :items.sync="items"
            :active-item.sync="activeItem"
            :add-item-post-payload="{
                game: 'gmod',
                ban_scope: 'server',
                role_sync: 'true',
                role_sync_create: 1,
            }"
            @update:items="$emit('update:servers', items)"
        >
            <div v-if="activeItem">
                <h5 class="title">Details</h5>
                <div class="row g-2">
                    <FormInput
                        id="name"
                        v-model="activeItem.name"
                        class="col-md-4"
                        label="Name"
                        :icon="['fas', 'fa-pen']"
                        :max="30"
                        @change="$emit('updateItem')"
                    />
                    <FormInput
                        id="image"
                        v-model="activeItem.image"
                        class="col-md-4"
                        label="Cover image URL"
                        placeholder="/img/example.jpg"
                        :icon="['fas', 'fa-image']"
                        :max="350"
                        @change="$emit('updateItem')"
                    />
                    <FormCheckbox
                        v-model="activeItem.visible"
                        label="Visible"
                        name="visible"
                        tooltip="Show the server on non-administrative pages."
                        :icon="['fas', 'fa-eye']"
                        @input="$emit('updateItem')"
                    />
                    <FormCheckbox
                        id="featured"
                        v-model="activeItem.featured"
                        class="col-md-3 col-xl-2"
                        tooltip="Show the server in the server section on the landing page."
                        label="Featured"
                        :disabled="!activeItem.visible"
                        :icon="['fas', 'fa-star']"
                        @input="$emit('updateItem')"
                    />
                    <FormSelect
                        id="game"
                        v-model="activeItem.game"
                        class="col-md-4"
                        label="Game"
                        required
                        :icon="['fas', 'fa-gamepad']"
                        @input="$emit('updateItem')"
                    >
                        <option
                            v-for="game, key in games"
                            :key="key"
                            :value="key"
                        >
                            {{ game.name }}
                        </option>
                    </FormSelect>
                    <FormInput
                        id="address"
                        v-model="activeItem.address"
                        class="col-md-4"
                        label="IP address / FQDN"
                        placeholder="node.example.com"
                        :icon="['fas', 'fa-wifi']"
                        :maxlength="255"
                        @change="$emit('updateItem')"
                    />
                    <FormInput
                        id="port"
                        v-model="activeItem.port"
                        class="col-6 col-md-2"
                        label="Game port"
                        placeholder="27015"
                        type="number"
                        :icon="['fas', 'fa-wifi']"
                        :min="0"
                        :max="65535"
                        @change="$emit('updateItem')"
                    />
                    <FormInput
                        v-if="querySupported"
                        id="query_port"
                        v-model="activeItem.query_port"
                        class="col-6 col-md-2"
                        label="Query port"
                        placeholder="27015"
                        type="number"
                        :icon="['fas', 'fa-wifi']"
                        :min="0"
                        :max="65535"
                        @change="$emit('updateItem')"
                    />
                </div>
                <h5 v-if="integrationSupported" class="title mt-2">Integration</h5>
                <div v-if="integrationSupported" class="row g-2">
                    <p
                        v-if="activeItem.metadata?.integration_version"
                        class="text-muted"
                    >
                        Installed version
                        <code>{{
                            activeItem.metadata.integration_version
                        }}</code>.
                    </p>
                    <div class="col-md-6">
                        <BaseLabel
                            id="token"
                            label="Token"
                            :icon="['fas', 'fa-key']"
                        />
                        <PasswordInputGroup
                            id="token"
                            v-model="activeItem.token"
                            :maxlength="50"
                            @change="$emit('updateItem')"
                        >
                            <BaseButton
                                :icon="['fas', 'fa-sync-alt']"
                                @click="generateToken(activeItem)"
                            />
                        </PasswordInputGroup>
                        <p class="text-muted mt-0">
                            Token last used
                            <TimeAgo
                                v-if="activeItem.token_last_used_at"
                                :datetime="activeItem.token_last_used_at"
                            /><span v-else>never</span>.
                        </p>
                    </div>
                    <FormCheckbox
                        id="token_restrict_address"
                        v-model="activeItem.token_restrict_address"
                        label="IP restriction"
                        tooltip="Restrict usage of the token to requests originating from the IP address / FQDN above."
                        icon="fas fa-fingerprint"
                        @input="$emit('updateItem')"
                    />
                    <FormInput
                        id="poll_interval"
                        v-model="activeItem.poll_interval"
                        class="col-8 col-md-3"
                        label="Polling interval (seconds)"
                        tooltip="The interval at which new purchases, role changes & bans are checked for."
                        placeholder="20"
                        type="number"
                        :icon="['fas', 'fa-stopwatch']"
                        :min="5"
                        :max="32767"
                        @change="$emit('updateItem')"
                    />
                    <FormSelect
                        id="ban_scope"
                        v-model="activeItem.ban_scope"
                        class="col-md-4"
                        label="Ban scope"
                        tooltip="The scope of the bans to enforce on this server."
                        required
                        :icon="['fas', 'fa-ban']"
                        @input="$emit('updateItem')"
                    >
                        <option value="any">Any server or group, web & global</option>
                        <option value="server">This server, associated groups & global</option>
                        <option value="none">None</option>
                    </FormSelect>
                    <FormSelect
                        id="default_ban_server_group_id"
                        v-model="activeItem.default_ban_server_group_id"
                        class="col-md-4"
                        label="Ban server group"
                        tooltip="The server group to associate non-global bans originating from this server with."
                        required
                        :icon="['fas', 'fa-layer-group']"
                        :key="activeServerGroups.length"
                        @input="$emit('updateItem')"
                    >
                        <option value="">None (server scope)</option>
                        <option
                            v-for="group in activeServerGroups"
                            :key="group.id"
                            :value="group.id"
                        >
                            {{ group.name }}
                        </option>
                    </FormSelect>
                    <FormSelect
                        id="role_sync"
                        v-model="activeItem.role_sync"
                        class="col-md-3"
                        label="Role sync"
                        required
                        :icon="['fas', 'fa-sync']"
                        @input="$emit('updateItem')"
                    >
                        <option value="false">Disabled</option>
                        <option value="true">Enabled</option>
                        <option value="receive">Receive from web</option>
                        <option value="send">Send to web</option>
                    </FormSelect>
                    <FormCheckbox
                        id="ban_log"
                        v-model="activeItem.ban_log"
                        label="Ban log"
                        tooltip="Log externally created bans to Ember's ban list."
                        icon="fas fa-clipboard-list"
                        @input="$emit('updateItem')"
                    />
                    <FormCheckbox
                        v-if="activeItem.game != 'gmod'"
                        id="role_sync_create"
                        v-model="activeItem.role_sync_create"
                        label="Role creation"
                        tooltip="Create roles automatically if equivalent roles cannot be found when syncing."
                        icon="fas fa-users-cog"
                        @input="$emit('updateItem')"
                    />
                </div>
                <h5 v-if="rconSupported" class="title mt-2">
                    Remote console
                    <BaseTooltip
                        :key="activeItem.game"
                        class="ms-1"
                        :text="
                            `Utilized for command-based store package actions. ${
                                integrationSupported
                                    ? 'Redundant if the integration is installed.'
                                    : ''
                            }`
                        "
                    />
                </h5>
                <div v-if="rconSupported" class="row g-2">
                    <FormInput
                        id="rcon_password"
                        v-model="activeItem.rcon_password"
                        class="col-md-4"
                        label="RCON password"
                        placeholder="optional"
                        type="password"
                        :icon="['fas', 'fa-terminal']"
                        :max="50"
                        @change="$emit('updateItem')"
                    />
                    <FormInput
                        id="rcon_port"
                        v-model="activeItem.rcon_port"
                        class="col-6 col-md-2"
                        label="RCON port"
                        placeholder="optional"
                        type="number"
                        :icon="['fas', 'fa-wifi']"
                        :min="0"
                        :max="65535"
                        @change="$emit('updateItem')"
                    />
                </div>
                <template v-if="activeItem.metadata">
                    <h5 class="title">
                        Metadata
                        <CollapseToggle
                            class="ms-1"
                            target="#server-metadata"
                        />
                    </h5>
                    <div id="server-metadata" class="collapse row g-2">
                        <pre
                            style="max-height: 20em"
                        ><code class="text-break" style="text-wrap: wrap">{{ activeItem.metadata }}</code></pre>
                    </div>
                </template>
            </div>
        </BaseManager>
        <div v-if="activeItem && rconSupported && rconConfigured">
            <ServerTerminal
                :key="activeItem.id"
                :server="activeItem"
            />
        </div>
    </div>
</template>

<script>
export default {
    props: {
        games: Object,
        serverGroups: Array,
    },
    data () {
        return {
            items: null,
            activeItem: null,
        };
    },
    computed: {
        activeServerGroups: function () {
            return this.serverGroups.filter(
                ({ servers }) =>
                    typeof servers[this.activeItem.id] !== 'undefined'
            );
        },
        integrationSupported: function () {
            return this.games[this.activeItem.game]?.integration;
        },
        querySupported: function () {
            return this.games[this.activeItem.game]?.query;
        },
        rconSupported: function () {
            return this.games[this.activeItem.game]?.rcon;
        },
        rconConfigured: function () {
            const { address, rcon_port, rcon_password } = this.activeItem;
            return address && rcon_port && rcon_password;
        },
    },
    methods: {
        generateToken: function (server) {
            const chars = 'ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789-_';

            let token = '';
            for (let i = 0; i < 25; i++)
                token += chars.charAt(Math.floor(Math.random() * chars.length));

            this.$set(server, 'token', token);
            this.$emit('updateItem');
        },
    },
};
</script>
