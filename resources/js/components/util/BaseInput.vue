<template>
    <input
        :id="id || name"
        :max="max"
        :maxlength="maxlength || max"
        :min="min"
        :name="name"
        :placeholder="placeholder"
        :readonly="readonly"
        :required="required"
        :step="step"
        :type="type"
        :value="value"
        :onclick="onclick"
        :class="{
            'form-control': type !== 'range',
            'form-range': type === 'range',
        }"
        @input="$emit('input', $event.target.value)"
        @change="$emit('change', $event)"
        @focus="$emit('focus', $event)"
        @keyup="$emit('keyup', $event)"
    >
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
        step: Number,
        type: String,
        value: [Number, String],
    },
};
</script>
