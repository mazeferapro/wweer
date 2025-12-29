<template>
    <BaseSelect
        :required="required"
        :value="value"
        @input="$emit('input', $event)"
        name="server"
    >
        <option value="" v-if="!required">{{ 'none' | lang }}</option>
        <option v-for="server in servers" :value="server.id" :key="server.id">
            {{ server.name }}
        </option>
    </BaseSelect>
</template>

<script>
export default {
    props: {
        value: [String, Number],
        servers: [Array, Object],
        required: Boolean,
    },
};
</script>
