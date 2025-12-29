<template>
    <a
        :href="href"
        :rel="rel"
        :target="target || (isHrefExternal ? '_blank' : '_self')"
    >
        <slot />
        <BaseIcon
            v-if="isHrefExternal"
            :icon="['fas', 'fa-external-link']"
            class="fa-xs"
        />
    </a>
</template>

<script>
export default {
    props: {
        href: String,
        rel: {
            type: String,
            default: 'noopener noreferrer',
        },
        target: String,
    },
    computed: {
        isHrefExternal: function () {
            return !!this.href && /^[a-z]+:/i.test(this.href);
        },
    },
};
</script>
