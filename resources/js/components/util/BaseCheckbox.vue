<template>
    <div class="form-check form-switch">
        <input
            :id="id || name"
            class="form-check-input"
            type="checkbox"
            :checked="value"
            :disabled="disabled"
            :name="name"
            @change="$emit('input', $event.target.checked)"
        >
    </div>
</template>

<script>
export default {
    props: {
        disabled: Boolean,
        id: String,
        name: String,
        value: [Boolean, Number, String],
    },
};
</script>
