<template>
    <FormInput
        :id="id"
        label='Icon <a target="_blank" href="https://fontawesome.com/v6/search?ic=free">(list)</a>'
        placeholder="fa-solid fa-trophy"
        :icon="['fa-brands', 'fa-font-awesome']"
        :max="75"
        :value="value"
        @input="$emit('input', $event)"
        @change="$emit('change', $event)"
    />
</template>

<script>
export default {
    props: {
        id: {
            type: String,
            default: 'icon',
        },
        value: [Number, String],
    },
};
</script>
