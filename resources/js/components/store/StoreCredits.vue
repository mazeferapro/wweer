<template>
    <div class="col-s-12 col-md-6 offset-md-3 text-center">
        <div class="input-group input-group-lg">
            <input
                class="form-control border-custom" style="border-bottom-left-radius: 0"
                required maxlength="50" min="0" type="number" :placeholder="'credits_input_placeholder'|lang" v-model="creditsQuantity"
            >
            <span class="input-group-text border-custom"><i class="fas fa-coins" /></span>
        </div>
        <div class="input-group input-group-lg">
            <input class="form-control border-custom" style="border-top-left-radius: 0" :value="creditsValue" readonly>
            <span class="input-group-text border-custom">{{ currency }}</span>
            <template v-for="(processor, key) in paymentProcessors">
                <BaseButton @click="purchaseCredits(key)" :icon="processor.icon" :key="key" v-if="processor.enabled"><span v-if="processor.icon.length == 0">{{ processor.name }}</span></BaseButton>
            </template>
        </div>
    </div>
</template>

<script>
export default {
    props: {
        currency: String,
        minimumPurchase: Number
    },
    data: function() {
        return {
            creditsQuantity: null,
            paymentProcessors: globalThis.store.paymentProcessors
        }
    },
    computed: {
        creditsValue: function() {
            return Math.round(this.creditsQuantity*10)/1000;
        }
    },
    methods: {
        purchaseCredits(processor) {
            if (this.creditsQuantity >= this.minimumPurchase) {
                Swal.fire({
                    title: this.$options.filters.lang('purchase_redirecting_title'),
                    text: this.$options.filters.lang('purchase_redirecting_description'),
                    didOpen: () => Swal.showLoading()
                });
                return this.paymentProcessors[processor].process({
                    'type': 'credits',
                    'quantity': this.creditsQuantity
                });
            } else {
                Swal.fire({
                    icon: 'error',
                    title: this.$options.filters.lang('purchase_amount_too_low_title'),
                    text: this.$options.filters.lang('purchase_amount_too_low_description', this.minimumPurchase),
                    confirmButtonText: this.$options.filters.lang('purchase_acknowledge_btn')
                });
            }
        }
    }
}
</script>

<style scoped>
span.input-group-text {
    border-bottom-right-radius: 0 !important;
}
.input-group .btn:last-child {
    border-top-right-radius: 0;
}
</style>
