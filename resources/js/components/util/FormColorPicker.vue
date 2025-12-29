<template>
    <div class="mb-3">
        <BaseLabel
            :id="id || name"
            :label="label"
            :icon="icon ?? ['fas', 'fa-palette']"
        />
        <ColorPicker
            :id="id || name"
            :key="id || name"
            :value="value"
            :name="name"
            @input="$emit('input', $event)"
        />
    </div>
</template>

<script>
export default {
    props: {
        icon: [Array, String],
        id: String,
        label: String,
        name: String,
        value: [Boolean, Number, String],
    },
};
</script>
