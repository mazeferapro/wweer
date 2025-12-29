<template>
    <div class="card">
        <div class="card-header" v-if="!!$slots.header || header">
            <slot name="header">
                <span class="fs-5"
                    ><BaseIcon
                        class="me-1"
                        :icon="headerIcon"
                        v-if="headerIcon"
                    />{{ header }}</span
                >
            </slot>
        </div>
        <div class="card-img-caption" v-if="caption || captionImgSrc">
            <a :href="captionHref" v-if="captionImgSrc">
                <BaseImage
                    :class="captionImgClass"
                    :src="captionImgSrc"
                    :src-fallback="imgSrcFallback"
                />
            </a>
            <div class="card-img-top">
                <BaseImage
                    :class="imgClass"
                    :src="imgSrc"
                    :src-fallback="imgSrcFallback"
                />
            </div>
        </div>
        <BaseImage
            class="card-img-top"
            :class="imgClass"
            :src="imgSrc"
            :src-fallback="imgSrcFallback"
            v-else-if="imgSrc"
        />
        <div class="card-body" :class="bodyClassModifiers">
            <h5 class="card-title" v-if="title">{{ title }}</h5>
            <slot />
        </div>
        <div class="card-footer" v-if="!!$slots.footer || footer">
            <slot name="footer">{{ footer }}</slot>
        </div>
    </div>
</template>

<script>
export default {
    props: {
        caption: Boolean,
        captionHref: String,
        bodyClassModifiers: [Array, String],
        captionImgClass: String,
        captionImgSrc: String,
        footer: String,
        header: String,
        headerIcon: [Array, String],
        imgClass: String,
        imgSrc: String,
        imgSrcFallback: String,
        title: String,
    },
};
</script>
