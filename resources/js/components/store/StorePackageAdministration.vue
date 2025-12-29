<template>
    <div class="mt-3">
        <StorePackageCategoryManager
            :server-id="server.id"
            :categories.sync="categories"
        />
        <StorePackageManager
            :actions="actions"
            :action-phases="actionPhases"
            :server="server"
            :roles="roles"
            :categories="categories"
        />
    </div>
</template>

<script>
export default {
    props: {
        actions: Object,
        actionPhases: Object,
        server: Object,
        roles: Object,
    },
    data () {
        return {
            categories: null,
        };
    },
};
</script>
