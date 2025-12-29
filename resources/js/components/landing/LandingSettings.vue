<template>
    <SettingsForm
        title="Landing page settings"
        category="landing"
        :settings="settings"
    >
        <div class="row g-2">
            <FormInput
                id="center_logo"
                v-model="settings.center_logo"
                class="col-md-3"
                label="Center logo"
                placeholder="/img/landing/logo.png"
                :icon="['fas', 'fa-image']"
            />
            <FormInput
                id="parallax_background"
                v-model="settings.parallax_background"
                class="col-md-6 col-xl-3"
                label="Parallax background (img/video)"
                placeholder="/img/landing/background.jpg"
                :icon="['fas', 'fa-image']"
            />
            <FormInput
                id="discord_server_id"
                v-model="settings.discord_server_id"
                class="col-md-6 col-xl-3"
                label='Discord widget Server ID <a target="_blank" href="https://discord.com/blog/add-the-discord-widget-to-your-site" rel="noopener">(info)</a>'
                placeholder="511499632082288661"
                :icon="['fab', 'fa-discord']"
            />
            <FormInput
                id="steam_group_custom_url"
                v-model="settings.steam_group_custom_url"
                class="col-md-4 col-xl-3"
                label="Steam group URL slug"
                placeholder="Valve"
                :icon="['fab', 'fa-steam']"
            />
            <div class="container">
                <div class="row g-2 justify-content-center">
                    <FormCheckbox label="<br>Community section" name="display_community" icon="fas fa-users" v-model="settings.display_community" />
                    <FormCheckbox label="<br>Features section" name="display_features" icon="fas fa-check" v-model="settings.display_features" />
                    <FormCheckbox label="<br>Discord section" name="display_discord" icon="fab fa-discord" v-model="settings.display_discord" />
                    <FormCheckbox label="<br>Servers section" name="display_servers" icon="fas fa-server" v-model="settings.display_servers" />
                    <FormCheckbox label="<br>Team section" name="display_team" icon="fas fa-user-circle" v-model="settings.display_team" />
                </div>
            </div>
        </div>
    </SettingsForm>
</template>

<script>
export default {
    props: {
        settings: Object,
    },
};
</script>
