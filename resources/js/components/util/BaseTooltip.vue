<template>
    <BaseIcon
        v-tooltip.hover.bottom="text"
        class="fs-6 text-primary cursor-pointer"
        :icon="['fas', 'fa-circle-question']"
    />
</template>

<script>
export default {
    props: {
        text: String,
    },
};
</script>
