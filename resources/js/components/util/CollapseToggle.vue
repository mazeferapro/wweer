<template>
    <span
        class="cursor-pointer collapsed"
        data-bs-toggle="collapse"
        :data-bs-target="target"
    >
        <BaseIcon class="icon" :icon="['fas', 'fa-chevron-up']" />
    </span>
</template>

<script>
export default {
    props: {
        target: String,
    },
};
</script>

<style scoped>
[data-bs-toggle='collapse'] {
    .icon {
        transition: 0.25s;
    }
    
    &[aria-expanded='false'] .icon {
        transform: rotate(0deg);
    }

    &[aria-expanded='true'] .icon {
        transform: rotate(180deg);
    }
}
</style>
