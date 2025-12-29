<template>
    <div class="text-editor form-control">
        <template v-if="editor && !disabled">
            <TextEditorToolbar
                class="d-flex flex-wrap ms-1"
                :editor="editor"
                :toolbar-categories="toolbarCategories"
            />
            <hr class="mt-1 mb-2">
        </template>
        <BubbleMenu
            v-if="editor"
            class="toolbar-bubble"
            :editor="editor"
            :tippy-options="{ duration: 100, maxWidth: 'none' }"
        >
            <TextEditorToolbar
                v-if="editor"
                :editor="editor"
                :toolbar-categories="toolbarCategories"
                bubble-mode
            />
        </BubbleMenu>
        <EditorContent class="editor-content" :editor="editor" />
    </div>
</template>

<script>
import { BubbleMenu, Editor, EditorContent } from '@tiptap/vue-2';
import { Color } from '@tiptap/extension-color';
import Image from '@tiptap/extension-image';
import Link from '@tiptap/extension-link';
import Mention from '@tiptap/extension-mention';
import StarterKit from '@tiptap/starter-kit';
import TextAlign from '@tiptap/extension-text-align';
import TextStyle from '@tiptap/extension-text-style';
import Underline from '@tiptap/extension-underline';

import TextEditorMentionList from './TextEditorMentionList.vue';

import suggestion from '../../scripts/tiptap/suggestion.js';
import getToolbarCategories from '../../scripts/tiptap/toolbar.js';

const CustomLink = Link.extend({
    inclusive: false,
});

export default {
    components: {
        EditorContent,
        BubbleMenu,
    },
    props: {
        disabled: Boolean,
        value: {
            type: String,
            default: '',
        },
        markdownMode: Boolean,
        mentionItemCallback: Function,
        mentionNodeHrefCallback: Function,
    },
    data () {
        return {
            editor: null,
            toolbarCategories: getToolbarCategories({
                markdownMode: this.markdownMode,
            }),
        };
    },
    watch: {
        disabled (disabled) {
            this.editor.setEditable(!disabled, false);
        },
        value (value) {
            const changed = this.editor.getHTML() !== value;

            if (!changed) return;

            this.editor.commands.setContent(value, false);
        },
    },
    mounted () {
        this.editor = new Editor({
            content: this.value,
            editable: !this.disabled,
            extensions: [
                !this.markdownMode && Color,
                Image.configure({
                    inline: true,
                }),
                CustomLink.configure({
                    openOnClick: false,
                }),
                this.mentionItemCallback &&
                    Mention.configure({
                        HTMLAttributes: {
                            class: 'mention',
                        },
                        suggestion: suggestion(
                            TextEditorMentionList,
                            this.mentionItemCallback
                        ),
                        hrefCallback: this.mentionNodeHrefCallback,
                        renderHTML: function (args) {
                            const { node, HTMLAttributes } = args;

                            if (!this.hrefCallback)
                                return Mention.options.renderHTML(args);

                            return [
                                'a',
                                {
                                    ...HTMLAttributes,
                                    href: this.hrefCallback(node.attrs),
                                    style: 'pointer-events: none;',
                                },
                                `${node.attrs.label ?? node.attrs.id}`,
                            ];
                        },
                    }),
                StarterKit,
                TextAlign.configure({
                    types: ['heading', 'paragraph'],
                }),
                TextStyle,
                !this.markdownMode && Underline,
            ],
            onUpdate: () => {
                const value = this.editor.isEmpty ? '' : this.editor.getHTML();
                this.$emit('input', value);
            },
            onBlur: ({ event }) => {
                this.$emit('blur', event);
            },
        });
    },
    beforeDestroy () {
        this.editor.destroy();
    },
};
</script>
