<template>
    <div class="toolbar">
        <span
            v-for="(category, categoryIndex) in activeCategories"
            :key="category.name"
            :class="{
                'me-4':
                    (buttonsToRender = getActiveButtons(category)).length &&
                    categoryIndex !== activeCategories.length - 1,
            }"
        >
            <Component
                :is="button.component || 'BaseIcon'"
                v-for="(button, buttonIndex) in buttonsToRender"
                :key="button.name"
                v-tooltip.hover.bottom
                :class="{
                    'ms-2': buttonIndex !== 0,
                    'text-muted': !editor.isActive(
                        ...(button.isActiveArgs || [
                            button?.key || button.name.toLowerCase(),
                            ...(button.args || []),
                        ])
                    ),
                    'cursor-pointer': true,
                }"
                :icon="button.icon"
                :title="
                    !bubbleMode &&
                        button.name +
                        (button.shortcut
                            ? ` (Ctrl+${button.shortcut})`
                            : '')
                "
                :disabled="button.condition && !editor.can()[button.key]()"
                :editor="editor"
                @click="runButtonCommands(button)"
            />
        </span>
    </div>
</template>

<script>
export default {
    props: {
        toolbarCategories: Array,
        editor: Object,
        bubbleMode: Boolean,
    },
    computed: {
        activeCategories: function () {
            return this.toolbarCategories.filter(
                (category) =>
                    !this.bubbleMode || category.includeInBubbleMenu !== false
            );
        },
    },
    methods: {
        getActiveButtons: function (category) {
            return category.buttons.filter(({ disabled }) => !disabled);
        },
        runButtonCommands: function (button) {
            if (button.component) return;

            const commands = button.commands || [
                `toggle${
                    button.key
                        ? button.key[0].toUpperCase() + button.key.slice(1)
                        : button.name
                }`,
            ];

            const transaction = this.editor.chain().focus();

            commands.map((command) =>
                transaction[command](...(button.args || []))
            );

            transaction.run();
        },
    },
};
</script>
