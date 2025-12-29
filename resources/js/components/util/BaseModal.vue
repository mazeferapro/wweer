<template>
    <div>
        <div
            class="modal fade"
            :class="{ 'd-block': block, show: show }"
            tabindex="-1"
            role="dialog"
        >
            <div
                class="modal-dialog"
                :class="{
                    'modal-dialog-centered': centered,
                    'modal-md': size == 'md',
                    'modal-lg': size == 'lg',
                    'modal-xl': size == 'xl',
                }"
                role="document"
            >
                <div
                    class="modal-content"
                    tabindex="-1"
                    v-click-outside="handleClickOutside"
                >
                    <div class="modal-header">
                        <slot name="header">
                            <span class="fs-5"
                                ><BaseIcon
                                    class="fa-fw me-2"
                                    :icon="headerIcon"
                                    v-if="headerIcon"
                                />{{ header }}</span
                            >
                        </slot>
                        <span
                            class="cursor-pointer fs-5"
                            @click="$emit('input', false)"
                        >
                            <BaseIcon :icon="['far', 'fa-times-circle']" />
                        </span>
                    </div>
                    <div class="modal-body">
                        <slot />
                    </div>
                    <div class="modal-footer">
                        <slot name="footer" />
                    </div>
                </div>
            </div>
        </div>
        <div class="modal-backdrop fade show" v-if="value" />
    </div>
</template>

<script>
export default {
    data() {
        return {
            block: false,
            show: false,
        };
    },
    props: {
        centered: {
            type: Boolean,
            default: false,
        },
        header: String,
        headerIcon: [Array, String],
        size: {
            type: String,
            default: 'md',
        },
        value: Boolean,
    },
    methods: {
        handleClickOutside ({ type, target }) {
            if (
                type !== 'click' ||
                [target, target.parentElement].every(
                    ({ tagName }) => tagName.toLowerCase() !== 'button'
                )
            )
                this.$emit('input', false);
        },
        updateVisibility(value) {
            if (value) {
                this.block = true;
                document.body.classList.add('modal-open');
            } else {
                setTimeout(() => (this.block = false), 100);
                document.body.classList.remove('modal-open');
            }
            setTimeout(() => (this.show = value), 1);
        },
    },
    watch: {
        value: function (value) {
            this.updateVisibility(value);
        },
    },
    mounted() {
        this.updateVisibility(true);
    },
};
</script>
