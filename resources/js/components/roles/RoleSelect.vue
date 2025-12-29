<template>
    <BaseSelect
        name="rid"
        :value="value"
        @input="select"
    >
        <option value="">None</option>
        <option
            v-for="role in roles"
            :key="role.rid"
            :value="role.rid"
        >
            {{ role.name }}
        </option>
    </BaseSelect>
</template>

<script>
import BaseSelect from '../util/BaseSelect.vue';

export default {
    components: { BaseSelect },
    props: {
        value: [String, Number],
        roles: [Array, Object],
    },
    methods: {
        select (value) {
            this.$emit('input', value);
            this.$emit('change', value);
        },
    },
};
</script>
