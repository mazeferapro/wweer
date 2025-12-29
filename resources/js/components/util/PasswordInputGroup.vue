<template>
    <BaseInputGroup>
        <slot />
        <BaseInput
            :id="id || name"
            :icon="icon"
            :max="max"
            :maxlength="maxlength"
            :min="min"
            :name="name"
            :placeholder="placeholder"
            :readonly="readonly"
            :required="required"
            :type="hidden ? 'password' : 'text'"
            :value="value"
            :onclick="onclick"
            @input="$emit('input', $event)"
            @change="$emit('change', $event)"
        />
        <BaseButton :icon="icon" @click="toggleVisibility" />
    </BaseInputGroup>
</template>

<script>
export default {
    props: {
        id: String,
        max: Number,
        maxlength: Number,
        min: Number,
        name: String,
        onclick: String,
        placeholder: [Number, String],
        readonly: Boolean,
        required: Boolean,
        value: [Number, String],
    },
    data: function () {
        return {
            hidden: true,
        };
    },
    computed: {
        icon: function () {
            return ['fas', this.hidden ? 'fa-eye' : 'fa-eye-slash'];
        },
    },
    methods: {
        toggleVisibility: function () {
            this.hidden = !this.hidden;
        },
    },
};
</script>
