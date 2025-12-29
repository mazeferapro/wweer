<template>
    <div>
        <IconInput v-model="filterUserName" :icon="['fas', 'fa-user']" placeholder="Name" @change="getBans()" v-if="!offenderUserId" />
        <BaseTable
            :columns="['date', 'scope', 'server_or_server_group', 'offender', 'admin', 'length', 'reason', ...(canBan ? ['unban'] : [])]"
            :data="bans"
            :is-loading="isLoading"
            :fallbackText="offenderUserId ? 'no_bans_on_record' : 'no_records_found'"
        >
            <tr slot="data" v-for="ban in bans" :key="ban.id">
                <td v-tooltip.hover.bottom="ban.created">{{ ban.created | moment("MMMM Do YYYY") }}</td>
                <td class="text-center">
                    <i class="fas fa-globe-americas" v-tooltip.hover.right :title="'global'|lang" v-if="ban.scope == 'global'"></i>
                    <i class="fas fa-desktop" v-tooltip.hover.right :title="'web'|lang" v-if="ban.scope == 'web'"></i>
                    <i class="fas fa-server" v-tooltip.hover.right :title="'server'|lang" v-if="ban.scope == 'server'"></i>
                    <BaseIcon
                        v-if="ban.scope == 'server_group'"
                        v-tooltip.hover.right
                        :icon="['fas', 'fa-layer-group']"
                        :title="'server_group'|lang"
                    />
                </td>
                <td v-if="ban.server_group">{{ ban.server_group.name }}</td>
                <td v-else-if="ban.server">{{ ban.server.name }}</td>
                <td v-else />
                <td v-if="ban.offender">
                    <UserInfo :id="ban.offender.id" :name="ban.offender.name" :avatar="ban.offender.avatar" :color="ban.offender.role ? ban.offender.role.color : ''" />
                </td>
                <td v-else>
                    <i class="fas fa-user-secret mx-2"></i>{{ 'unknown'|lang }}
                </td>
                <td v-if="ban.admin">
                    <UserInfo :id="ban.admin.id" :name="ban.admin.name" :avatar="ban.admin.avatar" :color="ban.admin.role ? ban.admin.role.color : ''" />
                </td>
                <td v-else>
                    <i class="fas fa-terminal me-2 ms-1"></i>{{ 'console'|lang }}
                </td>
                <td v-if="ban.expires" v-tooltip.hover.bottom="ban.expires">{{ ban.expires | moment("from", ban.created, true) }}</td>
                <td v-else>{{ 'permanent'|lang }}</td>
                <td>{{ban.reason}}</td>
                <td v-if="canBan">
                    <div class='text-center' v-if="!ban.expired">
                        <button @click="unban(ban.id)" class='btn btn-outline-custom'><i class='far fa-handshake'></i></button>
                    </div>
                    <div class='text-center' v-if="ban.expired">
                        <button @click="removeBan(ban.id)" class='btn btn-outline-custom'><i class='fas fa-trash'></i></button>
                    </div>
                </td>
            </tr>
            <tr slot="placeholder" class="skeleton skeleton-animation-pulse" v-for="n in !offenderUserId ? 10 : 1" :key="n">
                <td class="text-center" v-for="n in canBan ? 8 : 7" :key="n">
                    <div class="d-flex justify-content-center align-items-center" v-if="n == 4 || n === 5">
                        <img class="bone bone-type-image bone-style-round" style="height: 32px; width: 32px">
                        <div class="bone bone-type-text ms-2"></div>
                    </div>
                    <div class="bone bone-type-text" :class="{ 'col-12': n == 1 }" v-else></div>
                </td>
            </tr>
        </BaseTable>
        <BasePagination :total-rows="totalRows" v-model="currentPage" :per-page="perPage" @change="getBans" />
    </div>
</template>

<script>
export default {
    props: {
        canBan: Boolean,
        offenderUserId: String,
    },
    data() {
        return {
            bans: {},
            filterUserName: null,
            currentPage: 1,
            perPage: 10,
            totalRows: null,
            isLoading: true,
        };
    },
    methods: {
        getBans: function (targetPage = 1) {
            this.isLoading = true;
            this.$http
                .get('/api/bans', {
                    params: {
                        offender_user_id: this.offenderUserId,
                        targetPage,
                        perPage: this.perPage,
                        filter_user_name: this.filterUserName,
                    },
                })
                .then((res) => {
                    this.bans = res.data.data;
                    this.currentPage = res.data.current_page;
                    this.totalRows = res.data.total;
                    this.isLoading = false;
                });
        },
        unban: function (banid = null) {
            Swal.fire({
                title: this.$options.filters.lang('confirm_unban_title'),
                text: this.$options.filters.lang('confirm_unban_description'),
                icon: 'question',
                showCancelButton: true,
                confirmButtonText: this.$options.filters.lang('unban'),
            }).then((result) => {
                if (result.value) {
                    this.$http.post(`/api/bans/${banid}/unban`).then(() => {
                        Swal.fire({
                            icon: 'success',
                            title: this.$options.filters.lang('user_unbanned'),
                        }).then(() => this.getBans(this.currentPage));
                    });
                }
            });
        },
        removeBan: function (banid = null) {
            Swal.fire({
                title: this.$options.filters.lang('confirm_remove_ban_title'),
                text: this.$options.filters.lang('confirm_remove_ban_description'),
                icon: 'question',
                showCancelButton: true,
                confirmButtonText: this.$options.filters.lang('remove'),
            }).then((result) => {
                if (result.value) {
                    this.$http.delete(`/api/bans/${banid}`).then(() => {
                        Swal.fire({
                            icon: 'success',
                            title: this.$options.filters.lang('ban_record_removed'),
                        }).then(() => this.getBans(this.currentPage));
                    });
                }
            });
        },
    },
    beforeMount() {
        this.getBans();
    },
    mounted() {
        this.$root.$on('getBans', () => {
            this.getBans(this.currentPage);
        });
    },
};
</script>
