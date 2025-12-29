<template>
    <select
        class="form-select"
        :id="id || name"
        :name="name"
        :value="value"
        @input="$emit('input', $event.target.value)"
    >
        <slot />
    </select>
</template>

<script>
export default {
    props: {
        id: String,
        name: String,
        value: [Number, String],
    },
};
</script>
