<template>
    <div>
        <div class="d-flex flex-wrap justify-content-around text-nowrap">
            <div class="overflow-auto mb-2 pb-2" v-if="categories.length > 0">
                <div class="btn-group btn-group-lg">
                    <BaseButton :class="{'active': activeCategory === null}" @click="activeCategory = null">{{ 'package_category_all'|lang }}</BaseButton>
                    <template v-for="(category, key) in categories">
                        <BaseButton :class="{'active': activeCategory === category.id}" @click="activeCategory = category.id" :key="key">{{ category.name }}</BaseButton>
                    </template>
                </div>
            </div>
            <div class="mb-4" v-if="(store.credits && Object.keys(paymentProcessors).length > 0) || (!store.credits && Object.keys(paymentProcessors).length > 1)">
                <div class="btn-group btn-group-lg">
                    <BaseButton :class="{'active': activeProcessor == 'credits'}" @click="activeProcessor = 'credits'" :icon="['fas', 'fa-coins']" v-if="store.credits"></BaseButton>
                    <template v-for="(processor, key) in paymentProcessors">
                        <BaseButton :class="{'active': activeProcessor == key}" @click="activeProcessor = key" :icon="processor.icon" v-if="processor.enabled" :key="key"><span v-if="processor.icon.length == 0">{{ processor.name }}</span></BaseButton>
                    </template>
                </div>
            </div>
        </div>
        <div class="row justify-content-center">
            <div class="col-md-3" data-aos="fade-up" v-for="pkg in filteredPackages" :key="pkg.id">
                <BaseCard class="hoverscale text-center" :header="pkg.name">
                    <template>
                        <StorePackagesCost class="fs-4" :active-processor="activeProcessor" :pkg="pkg" :store="store" />
                        <p class="fs-5" v-if="pkg.valid_for">
                            <small class="text-muted">{{ 'package_duration_for'|lang }}</small> {{ pkg.valid_for }} <small class="text-muted">{{ 'package_duration_days'|lang }}</small>
                        </p>
                        <p class="fs-5" v-else>
                            <small>{{ (pkg.purchase_limit == 1 ? 'package_listing_permanent' : 'package_listing_single_use')|lang }}</small>
                        </p>
                        <span v-if="pkg.image || pkg.short_description">
                            <hr>
                            <img :src="pkg.image" class="w-100">
                            <p v-html="pkg.short_description" />
                        </span>
                    </template>
                    <template #footer>
                        <BaseButton v-if="pkg.description" class="btn-lg btn-block" @click="packageModal(pkg)">{{ 'package_details'|lang }}</BaseButton>
                        <PurchaseButton v-else :pkg="pkg" @click="confirmPurchase(pkg)" />
                    </template>
                </BaseCard>
            </div>
            <BaseModal centered size="lg" :header="modalPackage.name" v-model="modalVisible" v-if="modalPackage">
                <div class="d-flex flex-column text-center align-items-center">
                    <p class="mb-0" v-html="modalPackage.description"></p>
                </div>
                <template #footer>
                    <div class="d-flex flex-row text-center align-items-center justify-content-around w-100">
                        <StorePackagesCost class="fs-4 w-25" :active-processor="activeProcessor" :pkg="modalPackage" :store="store" />
                        <PurchaseButton :pkg="modalPackage" @click="confirmPurchase(modalPackage)" />
                        <span class="fs-4 w-25">
                            <span v-if="modalPackage.valid_for">
                                <small class="text-muted">{{ 'package_duration_for'|lang }}</small> {{ modalPackage.valid_for }} <small class="text-muted">{{ 'package_duration_days'|lang }}</small>
                            </span>
                            <span v-else>
                                <small>{{ (modalPackage.purchase_limit == 1 ? 'package_listing_permanent' : 'package_listing_single_use')|lang }}</small>
                            </span>
                        </span>
                    </div>
                </template>
            </BaseModal>
        </div>
    </div>
</template>

<script>
export default {
    props: {
        categories: Array,
        packages: Array,
        signedIn: Boolean
    },
    data: function() {
        return {
            modalVisible: false,
            modalPackage: null,
            store: globalThis.store,
            paymentProcessors: globalThis.store.paymentProcessors,
            activeProcessor: globalThis.store.credits ? 'credits' : Object.keys(globalThis.store.paymentProcessors).find(key => globalThis.store.paymentProcessors[key].enabled),
            activeCategory: null
        }
    },
    computed: {
        filteredPackages: function () {
            return this.packages.filter(
                (pkg) =>
                    this.activeCategory === null ||
                    pkg.category_id == this.activeCategory
            );
        }
    },
    methods: {
        packageModal: function(pkg) {
            this.modalPackage = pkg;
            this.modalVisible = true;
        },
        redirectToAuth: function () {
            location.href = `/auth?redirect=${encodeURIComponent(
                location.pathname
            )}`;
        },
        confirmPurchase: function(pkg) {
            this.modalVisible = false;

            if (!this.signedIn)
                return this.redirectToAuth();

            if (this.activeProcessor != 'credits' && (pkg.cost_currency_discounted ?? pkg.cost_currency) > 0)
                return this.purchasePackage(pkg);

            var creditsCost = (pkg.cost_credits_discounted ?? pkg.cost_credits);
            var confirmText = creditsCost > 0 ? 'confirm_purchase_description' : 'confirm_purchase_description_free';
            Swal.fire({
                title: this.$options.filters.lang('confirm_purchase_title'),
                text: this.$options.filters.lang(confirmText, pkg.name, creditsCost),
                icon: 'question',
                showCancelButton: true,
                confirmButtonText: this.$options.filters.lang('confirm_purchase'),
                cancelButtonText: this.$options.filters.lang('cancel_purchase')
            }).then((result) => {
                if (result.value)
                    this.purchasePackage(pkg);
            })
        },
        purchasePackage: function(pkg) {
            if (this.activeProcessor != 'credits' && (pkg.cost_currency_discounted ?? pkg.cost_currency) > 0) {
                Swal.fire({
                    title: this.$options.filters.lang('purchase_redirecting_title'),
                    text: this.$options.filters.lang('purchase_redirecting_description'),
                    didOpen: () => Swal.showLoading()
                });
                return this.paymentProcessors[this.activeProcessor].process({
                    'type': 'package',
                    'package': pkg
                });
            }

            this.$http.post(`/store/packages/purchase/${pkg.id}`)
                .then(() => 
                    Swal.fire({
                        icon: 'success',
                        title: this.$options.filters.lang('purchase_success_title'),
                        html: this.$options.filters.lang('purchase_success_description'),
                        confirmButtonText: this.$options.filters.lang('purchase_acknowledge_btn')
                    }).then(() => location.reload())
                );
        }
    }
}
</script>
