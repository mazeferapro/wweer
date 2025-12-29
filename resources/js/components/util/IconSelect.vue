<template>
    <BaseInputGroup>
        <BaseInputGroupText>
            <slot name="icon">
                <BaseIcon :icon="icon" />
            </slot>
        </BaseInputGroupText>
        <BaseSelect :value="value" @input="$emit('input', $event)">
            <slot />
        </BaseSelect>
    </BaseInputGroup>
</template>

<script>
export default {
    props: {
        icon: [Array, String],
        value: String,
    },
};
</script>
