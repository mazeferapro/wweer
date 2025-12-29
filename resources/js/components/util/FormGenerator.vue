<template>
    <Component
        :is="wrapper.name"
        v-bind="{ [wrapper.fieldValuesProp]: fieldValues, ...wrapper.props }"
    >
        <template v-for="(section, sectionKey) in sections">
            <h5 class="title">
                <BaseIcon v-if="(icon = section.meta?.icon)" :icon="icon" />
                {{ (section.meta?.title || sectionKey) | lang }}
            </h5>
            <FormGeneratorFields
                class="mb-4"
                :fields="section.fields"
                :values="fieldValues"
                @update:value="updateFieldValue"
            />
        </template>
    </Component>
</template>

<script>
import BaseIcon from './BaseIcon.vue';
import FormGeneratorFields from './FormGeneratorFields.vue';

export default {
    components: { BaseIcon, FormGeneratorFields },
    props: {
        wrapper: {
            type: Object,
            default () {
                return {
                    name: 'base-card',
                    fieldValuesProp: 'value',
                    props: {},
                };
            },
        },
        sections: Object,
    },
    data () {
        return {
            fieldValues: {},
        };
    },
    methods: {
        updateFieldValue ({ key, value }) {
            this.$set(this.fieldValues, key, value);
        },
    },
};
</script>
