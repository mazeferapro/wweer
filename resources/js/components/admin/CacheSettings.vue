<template>
    <BaseCard header="Cache settings">
        <BaseButton :icon="['fas', 'fa-trash']" @click="clearCache">Clear cache</BaseButton>
    </BaseCard>
</template>

<script>
export default {
    methods: {
        clearCache: function () {
            Swal.fire({
                title: 'Confirm clearing the cache',
                text: 'Are you sure you want to clear the cache?',
                icon: 'question',
                showCancelButton: true,
                confirmButtonText: 'Clear',
            }).then((result) => {
                if (result.value) {
                    this.$http.delete('/api/cache').then(() =>
                        Swal.fire({
                            icon: 'success',
                            title: 'Cache cleared',
                        })
                    );
                }
            });
        },
    },
};
</script>
