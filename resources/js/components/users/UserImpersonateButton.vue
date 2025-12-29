<template>
    <BaseButton
        :icon="['fas', 'fa-user-secret']"
        :disabled="isLoading"
        :is-loading="isLoading"
        @click="impersonate"
    >
        Impersonate
    </BaseButton>
</template>

<script>
export default {
    props: {
        user: Object,
    },
    data: function () {
        return {
            isLoading: false,
        };
    },
    methods: {
        impersonate: function () {
            this.isLoading = true;
            this.$http
                .post(`/auth/users/${this.user.id}/impersonate`)
                .then(() => window.location.reload());
        },
    },
};
</script>
