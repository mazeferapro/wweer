<template>
    <div class="container">
        <div class="row justify-content-center">
            <div
                v-for="server in servers"
                :key="server.id"
                class="col-auto"
                data-aos="fade-up"
            >
                <BaseCard
                    class="hoverscale"
                    style="width: 18rem"
                    :img-src="server.image_url"
                    :title="server.name"
                >
                    <div class="card-text">
                        <div
                            v-if="
                                (typeof (mMap = server.metadata?.map) ===
                                    'object' &&
                                    (mMap?.name || mMap?.url)) ||
                                    (qMap = queryResults[server.id]?.map)
                            "
                            class="d-flex align-items-center mb-2"
                            :class="{ 'mb-3': !mMap?.image_url }"
                        >
                            <p class="text-nowrap overflow-hidden mb-0">
                                <BaseIcon
                                    v-tooltip.hover.bottom
                                    :icon="['fas', 'fa-map']"
                                    :title="'server_map' | lang"
                                    class="fa-fw me-3"
                                /><BaseAnchor v-if="mMap?.url" :href="mMap.url"><span class="me-1">{{ mMap.name || 'server_map' | lang }}</span></BaseAnchor>
                                <span v-else-if="(typeof mMap === 'object' && mMap?.name)">{{ mMap.name }}</span>
                                <span v-else-if="qMap">{{ qMap }}</span>
                            </p>
                            <BaseButton
                                v-if="mMap?.image_url"
                                v-tooltip.hover.bottom
                                :icon="['fas', 'fa-magnifying-glass-location']"
                                :title="'server_map_modal_open' | lang"
                                @click="openModal(server, $event)"
                                class="ms-auto me-3"
                            />
                        </div>
                        <div
                            v-if="
                                (wipeSpan = getWipeSpan(
                                    (wipe = server.metadata?.game?.wipe)
                                )) !== null
                            "
                            class="d-flex mb-3"
                        >
                            <BaseIcon
                                v-tooltip.hover.bottom
                                :icon="['fas', 'fa-calendar-xmark']"
                                :title="'server_wipe' | lang"
                                class="fa-fw"
                            />
                            <div class="col-11 px-3">
                                <div class="progress position-relative">
                                    <div
                                        class="progress-bar bg-custom progress-bar-striped progress-bar-animated"
                                        role="progressbar"
                                        :style="`width: ${wipeSpan.elapsed / wipeSpan.duration * 100}%`"
                                    />
                                    <span class="d-flex justify-content-center position-absolute w-100 pe-3">{{
                                        wipeSpan.elapsed.toFixed(2) }}/{{ wipeSpan.duration.toFixed(2)
                                    }}</span>
                                </div>
                            </div>
                        </div>
                        <div v-else-if="wipe?.began_at" class="mb-3">
                            <BaseIcon
                                v-tooltip.hover.bottom
                                :icon="['fas', 'fa-calendar-xmark']"
                                :title="'server_wipe' | lang"
                                class="fa-fw me-3"
                            /><TimeAgo
                                v-tooltip.hover.bottom="wipe.began_at"
                                :datetime="wipe.began_at"
                                class="text-nowrap"
                            />
                        </div>
                        <p v-if="queryResults[server.id] == null" class="my-4 text-center">
                            <BaseIcon :icon="['fas', 'fa-sync-alt']" class="fa-spin" />
                        </p>
                        <template v-else>
                            <div v-if="queryResults[server.id].maxplayers" class="d-flex mb-4">
                                <BaseIcon
                                    v-tooltip.hover.bottom
                                    :icon="['fas', 'fa-users']"
                                    :title="'server_players' | lang"
                                    class="fa-fw"
                                />
                                <div class="col-11 px-3">
                                    <div class="progress position-relative">
                                        <div
                                            class="progress-bar bg-custom"
                                            role="progressbar"
                                            :style="`width: ${queryResults[server.id].players / queryResults[server.id].maxplayers * 100}%`"
                                        />
                                        <span class="d-flex justify-content-center position-absolute w-100 pe-3">{{
                                            queryResults[server.id].players }}/{{ queryResults[server.id].maxplayers
                                        }}</span>
                                    </div>
                                </div>
                            </div>
                            <div v-else-if="typeof server.metadata?.map !== 'object'" class="py-4" />
                            <div v-else class="py-2" />
                        </template>
                    </div>
                    <div
                        v-if="
                            server.address !== null &&
                                server.id in queryResults
                        "
                        class="text-center"
                    >
                        <div v-if="!isOffline(server)">
                            <BaseInputGroup
                                v-if="
                                    alwaysDisplayAddress ||
                                        server.query_port === null ||
                                        server.account_source_id !== 'steam'
                                "
                                class-modifiers="border-custom"
                            >
                                <BaseButton
                                    v-if="
                                        server.account_source_id === 'steam' &&
                                            server.query_port !== null
                                    "
                                    :icon="['fab', 'fa-steam', 'fa-fw']"
                                    @click="connectViaSteam(server)"
                                >{{ 'join'|lang }}</BaseButton>
                                <BaseInput
                                    class="text-center"
                                    :value="getAddressAndPort(server)"
                                    readonly
                                    onclick="this.select()"
                                />
                                <BaseButton
                                    v-if="canUseClipboard"
                                    :icon="['fas', 'fa-clipboard']"
                                    @click="copyAddressAndPort(server)"
                                />
                            </BaseInputGroup>
                            <BaseButton v-else :icon="['fab', 'fa-steam', 'fa-fw']" @click="connectViaSteam(server)">{{ 'join'|lang }}</BaseButton>
                        </div>
                        <BaseButton
                            v-else
                            :class-modifiers="['btn-outline-danger']"
                            :icon="['fas', 'fa-exclamation-circle', 'fa-fw']"
                            disabled
                        >{{ 'offline'|lang }}</BaseButton>
                    </div>
                </BaseCard>
            </div>
        </div>
        <BaseModal
            v-if="modal.server"
            :key="`server-modal-${modal.server.id}`"
            v-model="modal.visible"
            centered
            size="lg"
            :header="modal.server.name"
            :header-icon="['fas', 'fa-map']"
        >
            <img
                v-if="modal.server.metadata.map?.image_url"
                :alt="'server_map' | lang"
                :src="`${modal.server.metadata.map?.image_url}`"
                class="card-img"
            />
        </BaseModal>
    </div>
</template>

<script>
import { Toast } from '../../scripts/sweetalert2';

export default {
    props: {
        alwaysDisplayAddress: Boolean,
        servers: Array,
        queryIndividually: Boolean,
    },
    data: function () {
        return {
            modal: {
                visible: false,
                server: null,
            },
            queryResults: {},
        };
    },
    computed: {
        canUseClipboard: function () {
            return typeof navigator.clipboard !== 'undefined';
        },
    },
    mounted () {
        this.getServers();
    },
    methods: {
        getServers: function () {
            if (this.queryIndividually)
                return this.servers.forEach((server) =>
                    this.$http
                        .get(`/api/servers?query&filter[id:eq]=${server.id}`)
                        .then(({ data: { data } }) =>
                            this.setQueryResults(data[0])
                        )
                );

            const serverIds = this.servers.map((server) => server.id);

            this.$http
                .get(`/api/servers?query&filter[id:in]=${serverIds.join(',')}`)
                .then(({ data: { data } }) =>
                    data.forEach((server) => this.setQueryResults(server))
                );
        },
        setQueryResults: function ({ id, map, maxplayers, players }) {
            this.$set(
                this.queryResults,
                id,
                typeof maxplayers === 'undefined'
                    ? {}
                    : { id, map, maxplayers, players }
            );
        },
        isOffline: function (server) {
            return server.address !== null &&
                server.query_port !== null &&
                typeof this.queryResults[server.id].maxplayers === 'undefined';
        },
        getAddressAndPort: function (server, gamePort = true) {
            const portKey = gamePort ? 'port' : 'query_port';

            return `${server.address}${
                server[portKey] !== null ? ':' + server[portKey] : ''
            }`;
        },
        connectViaSteam: function (server) {
            globalThis.location = `steam://connect/${this.getAddressAndPort(server, false)}`;
        },
        copyAddressAndPort: async function (server) {
            await navigator.clipboard.writeText(
                this.getAddressAndPort(server)
            );

            Toast.fire({
                icon: 'success',
                title: server.name,
                text: this.$options.filters.lang('server_address_port_copied_description'),
            });
        },
        getWipeSpan: function (wipe) {
            if (!(wipe?.began_at && wipe?.ends_at))
                return null;

            const now = new Date(),
                wiped_at = new Date(wipe.began_at),
                wipe_at = new Date(wipe.ends_at);

            const msToDays = (ms) => ms / (1000 * 3600 * 24);

            const duration = msToDays(wipe_at - wiped_at),
                elapsed = msToDays(now - wiped_at);

            return {
                duration,
                elapsed,
            };
        },
        openModal: function (server, event) {
            event?.currentTarget?.tooltip?.hide();
            this.modal.server = server;
            this.modal.visible = true;
        },
    },
};
</script>
