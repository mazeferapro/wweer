<template>
    <div>
        <IconInput name="package_purchases_table_payment_id" type="number" :min="1" v-model="payment_id" :icon="['fas', 'fa-receipt']" placeholder="Payment ID" @change="getData()" />
        <BaseTable
            :columns="['Purchase ID', 'Buyer', 'Package ID', 'Payment ID', 'Package name', 'Purchased at', 'Expires at', 'Status', 'Executions']"
            :data="data"
            :is-loading="isLoading"
        >
            <tr slot="data" v-for="item in data" :key="item.id">
                <td>{{ item.id }}</td>
                <td>
                    <UserInfo v-if="item.user" :id="item.user.id" :name="item.user.name" :avatar="item.user.avatar" :color="item.user.role ? item.user.role.color : ''" />
                </td>
                <td>{{ item.package_id }}</td>
                <td>{{ item.payment_id }}</td>
                <td>{{ item.package_name }}</td>
                <td v-tooltip.hover.bottom="item.purchased_at">{{ item.purchased_at | moment("MMMM Do YYYY") }}</td>
                <td><span v-if="item.expires_at" v-tooltip.hover.bottom="item.expires_at">{{ item.expires_at | moment("MMMM Do YYYY") }}</span></td>
                <td>{{ isActive(item) ? 'Active' : 'Expired' }}</td>
                <td>{{ item.action_executions_count }}</td>
            </tr>
        </BaseTable>
        <BasePagination :total-rows="totalRows" v-model="currentPage" :per-page="perPage" @change="getData" />
    </div>
</template>

<script>
export default {
    data() {
        return {
            data: {},
            payment_id: null,
            currentPage: 1,
            perPage: 10,
            totalRows: null,
            isLoading: true,
        }
    },
    methods: {
        getData: function (targetPage = 1) {
            this.isLoading = true;
            this.$http.get('/api/store/packagepurchases', { params: { targetPage, perPage: this.perPage, payment_id: this.payment_id } }).then(res => {
                this.data = res.data.data,
                this.currentPage = res.data.current_page,
                this.totalRows = res.data.total,
                this.isLoading = false;
            });
        },
        isActive: function (purchase) {
            return (
                purchase.expires_at === null ||
                new Date(purchase.expires_at) > new Date()
            );
        },
    },
    created() {
        this.getData();
    }
}
</script>
