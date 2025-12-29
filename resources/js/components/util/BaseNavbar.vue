<template>
    <nav class="navbar navbar-secondary navbar-expand-lg pb-0 navbar-dark">
        <div class="container overflow-auto pb-2 sh-1">
            <div
                class="navbar-nav flex-row text-nowrap"
                :class="{ 'nav flex-nowrap': tabs }"
                :role="tabs ? 'tablist' : ''"
            >
                <a
                    v-for="link in links"
                    :key="link.url"
                    :ref="isActive(link) ? 'activeLinks' : null"
                    class="nav-link mx-2 mx-lg-1"
                    :class="{
                        active: isActive(link),
                        disabled: link.disabled,
                    }"
                    :data-bs-toggle="tabs ? 'tab' : ''"
                    :href="link.url || '#'"
                    :role="tabs ? 'tab' : ''"
                    @click="tabs ? replaceLocation(link.url) : null"
                >
                    <BaseIcon
                        v-if="link.icon"
                        :icon="link.icon"
                        class="me-1"
                    />{{ link.name }}
                </a>
            </div>
        </div>
    </nav>
</template>

<script>
export default {
    props: {
        currentUrl: String,
        links: Array,
        tabs: Boolean,
    },
    mounted: function () {
        if (this.$refs.activeLinks) {
            const link = this.$refs.activeLinks[0];

            link.offsetParent.scroll({
                top: link.offsetTop,
                left:
                    link.offsetLeft +
                    link.offsetWidth / 2 +
                    parseInt(globalThis.getComputedStyle(link).marginLeft) -
                    window.innerWidth / 2,
            });
        }
    },
    methods: {
        isActive (link) {
            return link.active || (this.currentUrl && this.currentUrl.includes(link.url));
        },
        replaceLocation (value) {
            window.location.replace(value);
        },
    },
};
</script>
