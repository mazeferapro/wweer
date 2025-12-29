<template>
    <div>
        <span
            v-if="
                pkg.purchase_limit != null &&
                    pkg.purchase_limit <= pkg.purchase_count
            "
            class="text-muted"
        >
            {{ 'purchase_limit_reached' | lang }}
        </span>
        <BaseButton
            v-else
            class="btn-lg btn-block"
            :icon="['fas', 'fa-shopping-cart']"
            @click="$emit('click')"
        >
            <span v-if="isTimed && ownsTimedVariant">{{
                'extend' | lang
            }}</span>
            <span v-else>{{ 'purchase' | lang }}</span>
        </BaseButton>
    </div>
</template>

<script>
export default {
    props: {
        pkg: Object,
    },
    computed: {
        isTimed: function () {
            return this.pkg.valid_for;
        },
        ownsTimedVariant: function () {
            return this.pkg.active_purchases.some(
                (purchase) => purchase.expires_at !== null
            );
        },
    },
};
</script>
