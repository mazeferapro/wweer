<template>
    <button
        class="btn"
        :class="{
            [classModifiers]: classModifiers !== null,
            'btn-primary': primary,
            'btn-tertiary': tertiary,
            'btn-outline-custom':
                !primary && !tertiary && classModifiers === null,
        }"
        type="button"
        @click="$emit('click', $event)"
    >
        <BaseIcon
            v-if="icon || isLoading"
            :class="[
                isLoading === true
                    ? ['fas', 'fa-circle-notch', 'fa-spin']
                    : icon,
                $slots['default'] ? 'me-1' : '',
            ]"
        />
        <slot />
    </button>
</template>

<script>
export default {
    props: {
        icon: [Array, String],
        isLoading: Boolean,
        classModifiers: {
            type: [Array, String],
            default: null,
        },
        primary: Boolean,
        tertiary: Boolean,
    },
};
</script>
