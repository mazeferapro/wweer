<template>
    <div class="row">
        <template v-for="(field, key) in fields">
            <div
                :key="key"
                :class="[
                    ...Object.keys(field.meta?.width || {}).map(
                        (breakpoint) =>
                            'col-' +
                            (breakpoint === 'xs' ? '' : breakpoint + '-') +
                            field.meta.width[breakpoint]
                    ),
                ]"
            >
                <div v-if="field.type === 'textarea'" class="mb-3">
                    <BaseLabel
                        v-if="field.meta?.label"
                        :id="key"
                        v-tooltip.hover.bottom="field.meta.tooltip || false"
                        :icon="field.meta.icon"
                        :title="field.meta.tooltip | lang"
                        :label="field.meta.label | lang"
                    />
                    <TextEditor
                        :name="key"
                        :disabled="field.disabled"
                        :value="getValue(key, field)"
                        :placeholder="field.meta?.placeholder | lang"
                        @input="updateValue(key, $event)"
                    />
                </div>
                <template v-else-if="field.type === 'select'">
                    <FormSelect
                        v-tooltip.hover.bottom="field.meta?.tooltip || false"
                        :name="key"
                        :disabled="field.disabled"
                        :label="field.meta?.label | lang"
                        :placeholder="field.meta?.placeholder | lang"
                        :value="getValue(key, field)"
                        :icon="field.meta?.icon"
                        :title="field.meta?.tooltip"
                        @input="updateValue(key, $event)"
                    >
                        <option
                            v-for="(option, index) in field.options"
                            :key="index"
                            :value="option.value"
                        >
                            {{ option.text | lang }}
                        </option>
                    </FormSelect>
                </template>
                <template v-else-if="field.type === 'checkbox'">
                    <FormCheckbox
                        v-tooltip.hover.bottom="field.meta?.tooltip || false"
                        :name="key"
                        :disabled="field.disabled"
                        :label="field.meta?.label | lang"
                        :placeholder="field.meta?.placeholder | lang"
                        :value="getValue(key, field)"
                        :icon="field.meta?.icon"
                        :title="field.meta?.tooltip | lang"
                        @input="updateValue(key, $event)"
                    />
                </template>
                <template v-else>
                    <FormInput
                        v-tooltip.hover.bottom="field.meta?.tooltip || false"
                        :name="key"
                        :disabled="field.disabled"
                        :label="field.meta?.label | lang"
                        :placeholder="field.meta?.placeholder | lang"
                        :type="field.type"
                        :value="getValue(key, field)"
                        :icon="field.meta?.icon"
                        :title="field.meta?.tooltip"
                        @input="updateValue(key, $event)"
                    />
                </template>
            </div>
        </template>
    </div>
</template>

<script>
import BaseLabel from './BaseLabel.vue';
import FormCheckbox from './FormCheckbox.vue';
import FormInput from './FormInput.vue';
import FormSelect from './FormSelect.vue';
import TextEditor from './TextEditor.vue';

export default {
    components: { BaseLabel, FormCheckbox, FormInput, FormSelect, TextEditor },
    props: {
        fields: Object,
        values: Object,
    },
    methods: {
        getValue (key, { value: fallback }) {
            const value = this.values[key];

            if (value == null && fallback != null)
                this.updateValue(key, fallback);

            return value;
        },
        updateValue (key, value) {
            this.$emit('update:value', { key, value });
        },
    },
};
</script>
