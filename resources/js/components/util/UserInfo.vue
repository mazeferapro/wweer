<template>
    <a class="text-nowrap nounderline" :href="`/users/${id}`">
        <BaseImage class="avism" :src="avatar" src-fallback="/img/avatar.svg" />
        <span :style="{ color: color }">{{ name }}</span>
    </a>
</template>

<script>
export default {
    props: {
        id: Number,
        name: String,
        avatar: String,
        color: String,
    },
};
</script>
