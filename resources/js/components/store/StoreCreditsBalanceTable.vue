<template>
    <div>
        <BaseTable
            :columns="[
                'credits_table_balance',
                'credits_table_change',
                'credits_table_actor',
                'credits_table_description',
                'credits_table_timestamp',
            ]"
            :data="data"
            :is-loading="isLoading"
        >
            <tr v-for="item in data" slot="data" :key="item.id">
                <td>{{ item.balance }}</td>
                <td>{{ item?.metadata?.amount }}</td>
                <td>
                    <UserInfo
                        v-if="item.actor"
                        :id="item.actor.id"
                        :name="item.actor.name"
                        :avatar="item.actor.avatar"
                        :color="item.actor.role ? item.actor.role.color : ''"
                    />
                </td>
                <td>
                    {{ item?.metadata?.reason || item?.metadata?.event | lang }}
                </td>
                <td v-tooltip.hover.bottom="item.created_at">
                    {{ item.created_at | moment('MMMM Do YYYY') }}
                </td>
            </tr>
        </BaseTable>

        <BasePagination
            v-model="pagination.current"
            :total-rows="pagination.total"
            :per-page="pagination.perPage"
            @change="getData"
        />
    </div>
</template>

<script>
export default {
    props: {
        userId: String,
    },
    data () {
        return {
            data: {},
            pagination: {
                current: 1,
                total: null,
                perPage: 5,
            },
            isLoading: true,
        };
    },
    created () {
        this.getData();
    },
    methods: {
        getData: function (targetPage = 1) {
            this.isLoading = true;

            this.$http
                .get(`/api/users/${this.userId}/credits`, {
                    params: {
                        targetPage,
                        perPage: this.pagination.perPage,
                    },
                })
                .then(({ data: { data, current_page: current, total } }) => {
                    this.data = data;
                    this.pagination = { ...this.pagination, current, total };
                })
                .finally(() => (this.isLoading = false));
        },
    },
};
</script>
