<template>
    <span v-if="((pkg.cost_credits_discounted != null ? pkg.cost_credits_discounted : pkg.cost_credits) > 0) || (activeProcessor != 'credits' && (pkg.cost_currency_discounted != null ? pkg.cost_currency_discounted : pkg.cost_currency) > 0)">
        <span v-if="activeProcessor == 'credits' || pkg.cost_currency <= 0">
            <small class="text-muted text-decoration-line-through" v-if="pkg.cost_credits_discounted != null && pkg.cost_credits_discounted != pkg.cost_credits">{{ pkg.cost_credits }}</small>
            {{ pkg.cost_credits_discounted ? pkg.cost_credits_discounted : pkg.cost_credits }}
            <small class="text-muted">{{ 'package_listing_credits'|lang }}</small>
        </span>
        <span v-else>
            <small class="text-muted text-decoration-line-through" v-if="pkg.cost_currency_discounted != null && pkg.cost_currency_discounted != pkg.cost_currency">{{ pkg.cost_currency / 100 }}</small>
            {{ (pkg.cost_currency_discounted ? pkg.cost_currency_discounted : pkg.cost_currency) / 100 }}
            <small class="text-muted">{{ store.currency }}</small>
        </span>
    </span>
    <span v-else>
        <small class="text-muted text-decoration-line-through" v-if="pkg.cost_credits_discounted != null && pkg.cost_credits != null">
            <span v-if="activeProcessor == 'credits' || pkg.cost_currency <= 0">{{ pkg.cost_credits }} {{ 'package_listing_credits'|lang }}</span>
            <span v-else>{{ pkg.cost_currency / 100 }} {{ store.currency }}</span>
            <br>
        </small>
        {{ 'package_listing_free'|lang }}
    </span>
</template>

<script>
export default {
    props: {
        activeProcessor: String,
        store: Object,
        pkg: Object,
    },
};
</script>
