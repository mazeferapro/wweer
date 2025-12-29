<template>
    <div class="text-center">
        <p class="mb-4">
            Ensure any old data is backed up and all new files are present
            before proceeding.
        </p>
        <BaseButton
            primary
            :is-loading="isLoading"
            :disabled="isLoading"
            @click="migrate"
        >
            Run migrations
        </BaseButton>
        <p class="text-muted mt-2">
            Alternatively run the <code>php cli db:migrate</code> command from
            the installation directory.
        </p>
    </div>
</template>

<script>
import BaseButton from '../util/BaseButton.vue';
import BaseTooltip from '../util/BaseTooltip.vue';

export default {
    components: { BaseButton, BaseTooltip },
    data () {
        return {
            isLoading: false,
        };
    },
    methods: {
        migrate: async function () {
            this.isLoading = true;
            await this.$http.post('/api/updater/migrate');
            this.isLoading = false;
            this.$emit('continue');
        },
    },
};
</script>
