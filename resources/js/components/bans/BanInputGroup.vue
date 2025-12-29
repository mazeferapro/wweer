<template>
    <BaseInputGroup size="lg">
        <BaseButton :disabled="userId == null || length == ''" :icon="['fas', 'fa-gavel']" @click="createBan">{{ 'ban' | lang }}</BaseButton>
        <BaseSelect v-model="scope">
            <option value="global">{{ 'global' | lang }}</option>
            <option v-if="servers" value="server">{{ 'server' | lang }}</option>
            <option v-if="serverGroups" value="server_group">{{ 'server_group' | lang }}</option>
            <option value="web">{{ 'web' | lang }}</option>
        </BaseSelect>
        <ServerSelect
            v-if="servers && scope == 'server'"
            v-model="serverId"
            :servers="servers"
            required
        />
        <ServerSelect
            v-if="serverGroups && scope == 'server_group'"
            key="server_group"
            v-model="serverGroupId"
            :servers="serverGroups"
            required
        />
        <BaseInput v-model="inputUserId" :maxlength="50" type="number" name="user_id" placeholder="User ID" v-if="!offenderUserId" />
        <BaseInput v-model="length" :maxlength="50" type="number" class="col-1" name="length" :placeholder="'ban_length_placeholder' | lang" v-tooltip.bottom.hover :title="'ban_length_tooltip' | lang" />
        <BaseInput class="w-25" v-model="reason" :maxlength="500" type="text" name="reason" :placeholder="'reason_lowercase' | lang" />
    </BaseInputGroup>
</template>

<script>
import Swal from 'sweetalert2';

export default {
    props: {
        offenderUserId: Number,
        servers: Array,
        serverGroups: Array,
    },
    data() {
        return {
            inputUserId: '',
            scope: 'global',
            serverId: null,
            serverGroupId: null,
            length: '',
            reason: '',
        };
    },
    computed: {
        userId: function () {
            return this.inputUserId || this.offenderUserId;
        },
    },
    watch: {
        scope: function (scope) {
            if (scope === 'server') {
                if (!this.serverId) this.serverId = this.servers[0]?.id;
            } else if (scope === 'server_group') {
                if (!this.serverGroupId)
                    this.serverGroupId = this.serverGroups[0]?.id;
            }
        },
    },
    methods: {
        createBan: function () {
            Swal.fire({
                title: this.$options.filters.lang('confirm_ban_title'),
                text: this.$options.filters.lang('confirm_ban_description'),
                icon: 'question',
                showCancelButton: true,
                confirmButtonText: this.$options.filters.lang('ban'),
            }).then((result) => {
                if (result.value) {
                    this.$http
                        .post('/api/bans', {
                            offender_user_id: this.userId,
                            scope: this.scope,
                            server_id:
                                this.scope === 'server' ? this.serverId : null,
                            server_group_id:
                                this.scope === 'server_group'
                                    ? this.serverGroupId
                                    : null,
                            length: this.length,
                            reason: this.reason,
                        })
                        .then(() => {
                            Swal.fire({
                                icon: 'success',
                                title: this.$options.filters.lang('user_banned'),
                            }).then(() => this.$root.$emit('getBans'));
                        });
                }
            });
        },
    },
};
</script>
