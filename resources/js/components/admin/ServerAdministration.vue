<template>
    <div>
        <ServerGroupManager
            v-if="auth.isSuperAdmin || Object.values(auth.permissions).includes('server_groups_manage')"
            :servers="servers"
            :server-groups.sync="serverGroups"
        />
        <ServerManager
            :games="games"
            :servers.sync="servers"
            :server-groups="serverGroups"
        />
    </div>
</template>

<script>
import ServerGroupManager from './ServerGroupManager.vue';
import ServerManager from './ServerManager.vue';

export default {
    components: { ServerManager, ServerGroupManager },
    props: {
        auth: Object,
        games: Object,
    },
    data () {
        return {
            servers: [],
            serverGroups: [],
        };
    },
};
</script>
