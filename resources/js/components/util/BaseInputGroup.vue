<template>
    <div
        class="input-group"
        :class="{
            [classModifiers]: true,
            'input-group-md': size == 'md',
            'input-group-lg': size == 'lg',
            'input-group-xl': size == 'xl',
        }"
    >
        <slot />
    </div>
</template>

<script>
export default {
    props: {
        classModifiers: {
            type: [Array, String],
            default: 'mb-3 border-custom',
        },
        size: {
            type: String,
            default: 'md',
        },
    },
};
</script>
