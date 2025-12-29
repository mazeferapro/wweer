<template>
    <div :id="name" style="height: 20em; width: 100%;" />
</template>

<script>
export default {
    props: {
        name: String,
        language: String,
        value: String,
    },
    mounted: function () {
        const editor = window.ace.edit(this.name);
        const session = editor.getSession();

        editor.setTheme('ace/theme/monokai');
        session.setMode(`ace/mode/${this.language}`);

        if (this.value) session.setValue(this.value);

        session.on('change', () => this.$emit('input', session.getValue()));

        editor.on('blur', () => {
            const value = session.getValue();
            this.$emit('blur', value);
            this.$emit('change', value);
        });
    },
};
</script>
