<template>
    <SettingsForm
        title="Server settings"
        category="servers"
        :settings="settings"
    >
        <div class="row g-2">
            <FormCheckbox
                v-model="settings.query_prefer_tcp"
                label="Query over TCP"
                tooltip="Prefer TCP-based protocols (e.g. the Steam Web API) for server queries. May simplify firewall configuration at the cost of indirection."
                name="query_prefer_tcp"
                icon="fas fa-network-wired"
            />
            <FormCheckbox
                v-model="settings.display_address"
                label="Always show address"
                tooltip="Display server addresses in cards even when join buttons are available."
                name="display_address"
                icon="fas fa-clipboard"
            />
        </div>
    </SettingsForm>
</template>

<script>
export default {
    props: {
        initialSettings: Object,
    },
    data () {
        return {
            settings: this.initialSettings,
        };
    },
};
</script>
