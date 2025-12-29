<template>
    <div
        class="mb-3"
        :class="{
            'col-4 col-md-2 text-center': !horizontal,
            'col-xl-1': !tooltip && !horizontal,
            'd-flex flex-row-reverse justify-content-end': horizontal,
        }"
    >
        <BaseLabel
            :id="id || name"
            :label="label"
            :icon="icon"
            :tooltip="tooltip"
        />
        <BaseCheckbox
            :id="id || name"
            class="d-flex justify-content-center"
            :disabled="disabled"
            :name="name"
            :value="value"
            @input="$emit('input', $event)"
        />
    </div>
</template>

<script>
export default {
    props: {
        disabled: Boolean,
        horizontal: Boolean,
        icon: [Array, String],
        id: String,
        label: String,
        tooltip: String,
        name: String,
        value: [Boolean, Number, String],
    },
};
</script>
