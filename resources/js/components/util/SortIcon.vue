<template>
    <span>
        <BaseIcon
            class="cursor-pointer"
            :icon="['fas', 'fa-sort-amount-up']"
            @click="$emit('input', 'DESC')"
            v-if="value === 'ASC'"
        />
        <BaseIcon
            class="cursor-pointer"
            :icon="['fas', 'fa-sort-amount-down']"
            @click="$emit('input', 'ASC')"
            v-else
        />
    </span>
</template>

<script>
export default {
    props: {
        value: String,
    },
};
</script>
