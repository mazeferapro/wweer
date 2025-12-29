import draggable from 'vuedraggable';
import Vue from 'vue';

// eslint-disable-next-line vue/multi-word-component-names
Vue.component('Draggable', draggable);

const files = require.context('../../components', true, /\.vue$/i);

files.keys().forEach((key) =>
    Vue.component(
        key
            .split('/')
            .pop()
            .split('.')[0],
        async () => files(key).default
    )
);

/**
 * Redundantly register the text editor component to set up an alias.
 *
 * @deprecated 2.14.0 Use the TextEditor component directly instead.
 */
Vue.component(
    'quill-editor', // eslint-disable-line vue/component-definition-name-casing
    async () => files('./util/TextEditor.vue').default
);
