<template>
    <ColorPicker
        :value="value"
        minimal
        @input="input"
    />
</template>

<script>
export default {
    props: {
        editor: Object,
        fallbackColor: {
            type: [String],
            default: '#6C757D',
        },
    },
    data: function () {
        return {
            value: this.fallbackColor,
        };
    },

    computed: {
        activeColor () {
            return this.editor.getAttributes('textStyle').color;
        },
    },
    watch: {
        activeColor: {
            handler (color) {
                this.value = color || this.fallbackColor;
            },
            deep: true,
        },
    },
    methods: {
        input: function (event) {
            this.editor.commands.setColor(event);
        },
    },
};
</script>
