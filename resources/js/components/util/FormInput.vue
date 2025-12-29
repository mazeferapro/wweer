<template>
    <div class="mb-3">
        <BaseLabel
            :id="id || name"
            :label="label"
            :icon="icon"
            :tooltip="tooltip"
        />
        <Component
            :is="inputComponent"
            :id="id || name"
            :disabled="disabled"
            :max="max"
            :maxlength="maxlength"
            :min="min"
            :name="name"
            :placeholder="placeholder"
            :readonly="readonly"
            :required="required"
            :step="step"
            :type="type"
            :value="value"
            :onclick="onclick"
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
        disabled: Boolean,
        label: String,
        tooltip: String,
        max: Number,
        maxlength: Number,
        min: Number,
        name: String,
        onclick: String,
        placeholder: [Number, String],
        readonly: Boolean,
        required: Boolean,
        step: Number,
        type: String,
        value: [Number, String],
    },
    computed: {
        inputComponent: function () {
            return this.type !== 'password' ? 'BaseInput' : 'PasswordInputGroup';
        },
    },
};
</script>
