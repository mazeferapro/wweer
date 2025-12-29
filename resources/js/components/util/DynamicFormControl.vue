<template>
    <div class="mb-3">
        <BaseLabel
            :id="id"
            :icon="icon"
            :label="label"
            :tooltip="tooltip"
        />
        <Component
            :is="controlComponent"
            :id="id"
            :language="language"
            :min="min"
            :name="id"
            :placeholder="placeholder"
            :required="required"
            :roles="roles"
            :type="type"
            :value="value"
            @input="$emit('input', $event)"
            @change="$emit('change', $event)"
        />
    </div>
</template>

<script>
export default {
    props: {
        icon: [Array, String],
        id: String,
        label: String,
        language: String,
        min: Number,
        placeholder: [Number, String],
        required: Boolean,
        roles: Object,
        tooltip: String,
        type: String,
        value: [Number, String],
    },
    computed: {
        controlComponent: function () {
            if (this.type === 'code') return 'CodeEditor';
            if (this.type === 'role') return 'RoleSelect';

            return 'BaseInput';
        },
    },
};
</script>
