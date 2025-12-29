<template>
    <BaseInputGroup>
        <BaseInputGroupText>
            <BaseIcon :icon="icon" />
        </BaseInputGroupText>
        <BaseInput
            :id="id || name"
            :max="max"
            :maxlength="maxlength"
            :min="min"
            :name="name"
            :placeholder="placeholder"
            :readonly="readonly"
            :type="type"
            :value="value"
            :onclick="onclick"
            @input="$emit('input', $event)"
            @change="$emit('change', $event)"
        />
    </BaseInputGroup>
</template>

<script>
export default {
    props: {
        id: String,
        icon: [Array, String],
        max: Number,
        maxlength: Number,
        min: Number,
        name: String,
        onclick: String,
        placeholder: [Number, String],
        readonly: Boolean,
        type: String,
        value: [Number, String],
    },
};
</script>
