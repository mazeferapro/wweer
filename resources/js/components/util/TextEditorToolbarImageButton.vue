<template>
    <BaseIcon :icon="icon" @click="setImage" />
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
        setImage () {
            const { src: previousSrc } = this.editor.getAttributes('image');

            const inputValidator = (value) => {
                if (value.match(/.(jpg|jpeg|png|gif)/) === null)
                    return 'A valid image URL is required!';

                this.editor
                    .chain()
                    .focus()
                    .setImage({ src: value })
                    .run();
            };

            Swal.fire({
                title: 'Set image URL',
                input: 'url',
                inputPlaceholder: 'https://example.com/image.jpg',
                inputValue: previousSrc,
                showCancelButton: true,
                inputValidator,
            });
        },
    },
};
</script>
