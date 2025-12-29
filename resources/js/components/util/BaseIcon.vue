<template>
    <i :class="icon" @click="$emit('click', $event)" />
</template>

<script>
export default {
    props: {
        icon: [Array, String],
    },
};
</script>
