<template>
    <div class="mb-3">
        <BaseLabel
            :id="id || name"
            :label="label"
            :icon="icon"
            :tooltip="tooltip"
        />
        <BaseSelect
            :id="id || name"
            :disabled="disabled"
            :name="name"
            :value="value"
            @input="$emit('input', $event)"
        >
            <slot />
        </BaseSelect>
    </div>
</template>

<script>
export default {
    props: {
        icon: [Array, String],
        id: String,
        disabled: Boolean,
        label: String,
        tooltip: String,
        name: String,
        value: [Number, String],
    },
};
</script>
