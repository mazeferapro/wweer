<template>
    <div class="mb-3">
        <div class="d-flex mb-2">
            <BaseLabel :label="label" :icon="icon" />
            <BaseButton
                class="ms-auto"
                :icon="['fas', 'fa-plus']"
                @click="add"
            />
        </div>
        <div class="d-flex flex-wrap">
            <BaseInputGroup
                v-for="(_item, index) in value"
                :key="index"
                class-modifiers="col-md-6 mb-1"
                :class="inputGroupClass"
            >
                <slot :value="value" :index="index">
                    <BaseInput
                        :value="value[index]"
                        class="border-custom"
                        :placeholder="placeholder"
                        @change="update($event, index)"
                    />
                </slot>
                <BaseButton
                    :icon="['fas', 'fa-trash']"
                    @click="remove(index)"
                />
            </BaseInputGroup>
        </div>
    </div>
</template>

<script>
export default {
    props: {
        value: Array,
        label: String,
        placeholder: String,
        inputGroupClass: String,
        icon: Array,
        defaultElement: {
            default: '',
            type: [Array, Object, String],
        },
    },
    methods: {
        emit: function (value) {
            this.$emit('input', value);
            this.$emit('change', value);
        },
        add: function () {
            let array = this.value;

            if (array === null) array = [];
            array.push(this.defaultElement);

            this.emit(array);
        },
        update: function ({ target: { value } }, index) {
            const updated = this.value.map((el, i) =>
                i !== index ? el : value
            );

            this.emit(updated);
        },
        remove: function (index) {
            this.emit(this.value.filter((_el, i) => i !== index));
        },
    },
};
</script>
