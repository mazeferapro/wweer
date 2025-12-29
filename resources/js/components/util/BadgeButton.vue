<template>
    <div
        class="d-inline-block"
        :class="{ 'cursor-pointer': !disabled }"
        style="overflow: hidden; white-space: nowrap"
        @click="!disabled && $emit('click')"
    >
        <BaseBadge
            v-if="active"
            :name="name"
            :color="color"
            :icon="icon"
        />
        <span v-else :style="`color: ${color}`" class="title">
            <BaseIcon v-if="icon" :class="{ 'me-1': name }" :icon="icon" />{{
                name
            }}
        </span>
    </div>
</template>

<script>
export default {
    props: {
        active: {
            type: Boolean,
            default: true,
        },
        color: {
            type: String,
            default: 'var(--bs-secondary)',
        },
        disabled: Boolean,
        icon: [Array, String],
        name: String,
    },
};
</script>
