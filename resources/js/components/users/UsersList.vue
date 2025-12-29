<template>
    <div>
        <form class="mb-2" @submit.prevent="getUsers()">
            <div class="d-flex flex-wrap mb-3">
                <fieldset class="col-6 col-md-2 pe-2 mb-2">
                    <BaseInput
                        v-model="query.name"
                        :placeholder="'name_input_placeholder'|lang"
                    />
                </fieldset>
                <fieldset class="col-6 col-md-3">
                    <IconInput v-model="query.steamid" :icon="['fab', 'fa-steam']" placeholder="SteamID" />
                </fieldset>
                <fieldset class="col-4 col-md-2 ms-md-auto pe-2">
                    <IconSelect v-model="query.role" :icon="['fas', 'fa-users']">
                        <option :value="null">{{ 'role_select_any' | lang }}</option>
                        <option v-for="role in roles" :key="role.rid" :value="role.rid">{{ role.name }}</option>
                    </IconSelect>
                </fieldset>
                <fieldset class="col-4 col-md-2 pe-2">
                    <IconSelect v-model="query.orderBy">
                        <SortIcon slot="icon" v-model="query.sortOrder" />
                        <option
                            v-for="(localizedOption, key) in {
                                created: $options.filters.lang('joined'),
                                last_played: $options.filters.lang('last_played'),
                                last_online: $options.filters.lang('last_seen'),
                            }"
                            :key="key"
                            :value="key"
                        >
                            {{ localizedOption }}
                        </option>
                    </IconSelect>
                </fieldset>
                <span>
                    <BaseButton type="submit" primary :icon="['fas', 'fa-search']">{{ 'search_btn'|lang }}</BaseButton>
                </span>
            </div>
        </form>
        <div class="row">
            <template v-if="!isLoading && users != null">
                <div v-for="user in users" :key="user.id" class="col-md-3">
                    <BaseCard class="hoverscale mb-3">
                        <a class="row nounderline nohover" :href="`/users/${user.id}`">
                            <div class="col-3">
                                <div :class="`avatar avatar-48 avatar-${user.status}`">
                                    <img :src="user.avatar_url" onerror="this.onerror=null; this.src='/img/avatar.svg'">
                                </div>
                            </div>
                            <div class="col-9 my-auto text-nowrap overflow-hidden">
                                <h5 class="mb-0">{{ user.name }}</h5>
                                <h6 v-if="user.roles[0]">
                                    <span class="title" :style="`color: ${user.roles[0].color}`">
                                        <BaseIcon
                                            v-if="user.roles[0].icon"
                                            class="me-1"
                                            :icon="user.roles[0].icon"
                                        />{{ user.roles[0].name }}
                                    </span>
                                </h6>
                            </div>
                        </a>
                    </BaseCard>
                </div>
            </template>
            <div v-if="!isLoading && users.length < 1">
                <BaseCard class="text-center">
                    <BaseIcon class="fa-3x my-3 text-muted" :icon="['fas', 'fa-users-slash']" />
                    <p class="fs-5">{{ 'search_no_results_title'|lang }}</p>
                    <p class="mt-4 mb-0 text-muted fw-light"><BaseIcon class="me-1" :icon="['fas', 'fa-lightbulb']" />{{ 'search_tip_wildcards'|lang }}</p>
                </BaseCard>
            </div>
            <template v-if="isLoading">
                <div
                    v-for="n in 20"
                    :key="n"
                    class="col-md-3"
                >
                    <BaseCard class="hoverscale mb-3 skeleton skeleton-animation-pulse">
                        <div class="row">
                            <div class="col-3">
                                <img class="bone bone-type-image bone-style-round">
                            </div>
                            <div class="col-9">
                                <div class="me-3">
                                    <div class="bone bone-type-text" />
                                </div>
                                <div class="me-5">
                                    <div class="bone bone-type-text" />
                                </div>
                            </div>
                        </div>
                    </BaseCard>
                </div>
            </template>
        </div>
        <BasePagination
            v-model="pagination.current"
            :total-rows="pagination.total"
            :per-page="pagination.size"
            @change="getUsers"
        />
    </div>
</template>

<script>
export default {
    props: {
        roles: Array,
    },
    data () {
        return {
            isLoading: false,
            users: {},
            pagination: {
                total: null,
                size: 20,
            },
            query: {
                name: null,
                steamid: null,
                role: null,
                sortOrder: 'DESC',
                orderBy: 'created',
            },
        };
    },
    created () {
        this.getUsers();
    },
    methods: {
        getUsers: function (page = 1) {
            if (this.isLoading)
                return;

            this.isLoading = true;

            this.$http
                .get('/api/users', {
                    params: {
                        ['page[number]']: page,
                        ['page[size]']: this.pagination.size,
                        ['filter[name]']: this.query.name || null,
                        ['filter[external_accounts][steam]']: this.query.steamid || null,
                        ['filter[roles][rid]']: this.query.role || null,
                        [`order[${this.query.orderBy}]`]: this.query.sortOrder,
                    },
                })
                .then(({ data: { data: users, pagination } }) => {
                    this.users = users;
                    this.pagination = pagination;
                })
                .finally(() => (this.isLoading = false));
        },
    },
};
</script>
