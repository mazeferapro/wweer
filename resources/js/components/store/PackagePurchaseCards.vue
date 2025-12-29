<template>
    <div>
        <div class="row">
            <div
                v-for="item in data"
                :key="item.id"
                class="col-md-3"
                data-aos="fade-up"
            >
                <BaseCard class="hoverscale text-center">
                    <template #header>
                        <span class="fs-5">{{ item.package_name }}</span>
                        <span v-if="canManagePurchases" class="text-muted">#{{ item.id }}</span>
                    </template>
                    <span v-tooltip.hover.bottom="canManagePurchases ? `${item.action_executions_count} action execution(s)` : null" class="fs-5">
                        <span v-if="isActive(item)">{{ 'active'|lang }}</span>
                        <span v-else>{{ 'expired'|lang }}</span>
                    </span>
                    <hr>
                    <span class="fs-4">
                        <span v-if="item.credits_spent !== null">{{ item.credits_spent }} <small class="text-muted">{{ 'package_listing_credits'|lang }}</small><br></span>
                        <span v-else-if="item.store_payment">{{ item.store_payment.total / 100 }} <small class="text-muted">{{ item.store_payment.currency }}</small></span>
                        <span v-else>{{ 'package_listing_free'|lang }}</span>
                    </span>
                    <template v-if="canManagePurchases && isActive(item)">
                        <hr>
                        <BaseButton :icon="['fas', 'fa-calendar-xmark']" @click="revokePackagePurchase(item)">
                            Revoke
                            <BaseTooltip class="ms-1" text="Sets the package purchase to expire immediately." />
                        </BaseButton>
                    </template>
                    <template #footer>
                        <span class="text-muted">
                            {{ item.purchased_at | moment("MMMM Do YYYY") }}
                            <div v-if="item.expires_at">– {{ item.expires_at | moment("MMMM Do YYYY") }}</div>
                        </span>
                    </template>
                </BaseCard>
            </div>
            <div v-if="!data.length" class="col-12">
                <p>{{ 'no_purchases'|lang }}</p>
            </div>
        </div>
        <div class="row col-12">
            <BasePagination
                v-model="currentPage"
                :total-rows="totalRows"
                :per-page="perPage"
                @change="getData"
            />
        </div>
    </div>
</template>

<script>
import Swal from 'sweetalert2';

export default {
    props: {
        canManagePurchases: Boolean,
        userId: String,
    },
    data () {
        return {
            data: {},
            currentPage: 1,
            perPage: 4,
            totalRows: null,
        };
    },
    beforeMount () {
        this.getData();
    },
    methods: {
        getData: function (targetPage = 1) {
            this.$http
                .get(`/api/users/${this.userId}/packagepurchases`, {
                    params: { targetPage, perPage: this.perPage },
                })
                .then((res) => {
                    this.data = res.data.data;
                    this.currentPage = res.data.current_page;
                    this.totalRows = res.data.total;
                });
        },
        isActive: function (purchase) {
            return (
                purchase.expires_at === null ||
                new Date(purchase.expires_at) > new Date()
            );
        },
        revokePackagePurchase: async function ({ id: purchaseId, package_name }) {
            const { isConfirmed } = await Swal.fire({
                title: 'Confirm revoking package',
                text: `Are you sure you want to revoke the "${package_name}" package purchase?`,
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                confirmButtonText: 'Revoke',
            });

            if (isConfirmed)
                this.$http.post(`/api/users/${this.userId}/packagepurchases/${purchaseId}/revoke`)
                    .then(() => this.getData(this.currentPage));
        },
    },
};
</script>
