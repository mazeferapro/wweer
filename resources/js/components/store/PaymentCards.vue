<template>
    <div>
        <div class="row">
            <div class="col-md-3" data-aos="fade-up" v-for="item in data" :key="item.id">
                <BaseCard class="hoverscale text-center">
                    <template #header>
                        <span class="fs-5" v-tooltip.hover.top :title="item.processor_id">
                            <span v-if="paymentProcessors[item.processor]">
                                <BaseIcon
                                    class="me-1" :icon="paymentProcessors[item.processor].icon" v-if="paymentProcessors[item.processor].icon"
                                />{{ paymentProcessors[item.processor].name }}
                            </span>
                            <span v-else>{{ item.processor }}</span>
                        </span>
                    </template>
                    <span class="fs-4">{{ item.total / 100 }} <small class="text-muted">{{ item.currency }}</small></span>
                    <template #footer>
                        <span class="text-muted">{{ item.timestamp | moment("MMMM Do YYYY") }}</span>
                    </template>
                </BaseCard>
            </div>
            <div class="col-12" v-if="!data.length">
                <p>{{ 'no_payments'|lang }}</p>
            </div>
        </div>
        <div class="row col-12">
            <BasePagination :total-rows="totalRows" v-model="currentPage" :per-page="perPage" @change="getData" />
        </div>
    </div>
</template>

<script>
    export default {
        props: {
            userId: String
        },
        data() {
            return {
                data: {},
                currentPage: 1,
                perPage: 4,
                totalRows: null,
                paymentProcessors: globalThis.store.paymentProcessors
            }
        },
        methods: {
            getData: function (targetPage = 1) {
                this.$http.get(`/api/users/${this.userId}/payments`, {
                        params: { targetPage, perPage: this.perPage }
                    })
                    .then((res) => {
                        this.data = res.data.data,
                        this.currentPage = res.data.current_page,
                        this.totalRows = res.data.total
                    })
            }
        },
        beforeMount() {
            this.getData();
        }
    }
</script>
