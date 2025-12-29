<template>
    <span
        :style="`background-color: ${color}`"
        class="badge fs-6 title text-white"
    >
        <BaseIcon v-if="icon" :class="{ 'me-1': name }" :icon="icon" />{{
            name
        }}
    </span>
</template>

<script>
export default {
    props: {
        color: {
            type: String,
            default: 'var(--bs-secondary)',
        },
        icon: [Array, String],
        name: String,
    },
};
</script>
