<template>
    <img :src="src" @error="loadFallback" />
</template>

<script>
export default {
    props: {
        src: String,
        srcFallback: String,
    },
    methods: {
        loadFallback(event) {
            if (!this.srcFallback) return;
            event.target.src = this.srcFallback;
        },
    },
};
</script>
