<template>
    <BaseIcon :icon="icon" @click="editLink" />
</template>

<script>
import Swal from 'sweetalert2';

import BaseIcon from './BaseIcon.vue';

export default {
    components: { BaseIcon },
    props: {
        editor: Object,
        icon: Array,
    },
    methods: {
        editLink () {
            const { href: previousHref } = this.editor.getAttributes('link');

            const inputValidator = (url) => {
                const { setLink, unsetLink } = this.editor
                    .chain()
                    .focus()
                    .extendMarkRange('link');

                if (url === '') {
                    unsetLink().run();
                    return;
                }

                setLink({ href: url }).run();
            };

            Swal.fire({
                title: 'Set link URL',
                input: 'url',
                inputPlaceholder: 'Leave empty to unset.',
                inputValue: previousHref,
                showCancelButton: true,
                inputValidator,
            });
        },
    },
};
</script>
