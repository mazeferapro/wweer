<template>
    <BaseCard :header="title">
        <form ref="form">
            <slot />
            <BaseButton
                primary
                :icon="['fas', 'fa-save']"
                :is-loading="isLoading"
                @click="save"
            >
                Save
            </BaseButton>
        </form>
    </BaseCard>
</template>

<script>
import { Toast } from '../../scripts/sweetalert2';

export default {
    props: {
        title: String,
        category: String,
        settings: Object,
    },
    data () {
        return {
            isLoading: false,
        };
    },
    methods: {
        save: function () {
            if (!this.$refs.form.reportValidity()) return;

            this.isLoading = true;
            this.$http
                .put(`/api/settings/${this.category}`, this.settings)
                .then(() => {
                    Toast.fire({
                        icon: 'success',
                        title: 'Changes saved',
                    });
                })
                .finally(() => (this.isLoading = false));
        },
    },
};
</script>
