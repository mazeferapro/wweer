<template>
    <SettingsForm
        title="General settings"
        category="general"
        :settings="settings"
    >
        <div class="row g-2">
            <FormInput
                id="community_name"
                v-model="settings.community_name"
                class="col-auto"
                label="Community name"
                :maxlength="100"
                :icon="['fas', 'fa-pen']"
            />
            <FormInput
                id="community_slogan"
                v-model="settings.community_slogan"
                class="col-auto col-md-3"
                label="Community slogan"
                :maxlength="500"
                :icon="['fas', 'fa-pen']"
            />
            <FormSelect
                v-model="settings.primary_auth_provider"
                class="col-auto"
                name="primary_auth_provider"
                label="Authentication provider"
                :icon="['fas', 'fa-key']"
                tooltip="The authentication provider to be used when creating a new account and signing in."
            >
                <option value="any">Any</option>
                <option v-for="provider, id in authProviders" :key="id" :value="id">{{ provider.name }}</option>
            </FormSelect>
            <FormSelect
                v-model="settings.user_list_visibility"
                class="col-auto"
                name="user_list_visibility"
                label="User list"
                :icon="['fas', 'fa-users']"
            >
                <option value="public">Public</option>
                <option value="hidden">Hidden</option>
            </FormSelect>
            <FormSelect
                v-model="settings.ban_list_visibility"
                class="col-auto"
                name="ban_list_visibility"
                label="Ban list"
                :icon="['fas', 'fa-ban']"
            >
                <option :value="null">Disabled</option>
                <option value="public">Public</option>
                <option value="hidden">Hidden</option>
            </FormSelect>
        </div>
        <div class="row g-2">
            <div class="d-flex flex-wrap align-items-center">
                <p>
                    <BaseButton
                        class="me-2"
                        :icon="['fas', 'fa-gavel']"
                        data-bs-toggle="collapse"
                        data-bs-target="#collapseTerms"
                    >
                        Terms
                    </BaseButton>
                    <BaseButton
                        class="me-2"
                        :icon="['fas', 'fa-user-secret']"
                        data-bs-toggle="collapse"
                        data-bs-target="#collapsePrivacy"
                    >
                        Privacy
                    </BaseButton>
                    <BaseButton
                        class="me-2"
                        :icon="['fas', 'fa-briefcase']"
                        data-bs-toggle="collapse"
                        data-bs-target="#collapseImpressum"
                    >
                        Impressum
                    </BaseButton>
                </p>
                <FormCheckbox
                    v-model="settings.home_enabled"
                    label="Home"
                    name="home_enabled"
                    icon="fas fa-home"
                />
                <FormCheckbox
                    v-if="
                        auth.isSuperAdmin ||
                            auth.permissions.includes('store_manage_settings')
                    "
                    v-model="settings.store_enabled"
                    label="Store"
                    name="store_enabled"
                    :icon="['fas', 'fa-credit-card']"
                />
                <FormCheckbox
                    v-model="settings.footer_enabled"
                    label="Footer"
                    name="footer_enabled"
                    icon="fas fa-paperclip"
                />
                <FormCheckbox
                    v-if="auth.isSuperAdmin"
                    v-model="settings.audit_logs_enabled"
                    label="Audit logs"
                    name="audit_logs_enabled"
                    icon="fas fa-magnifying-glass"
                />
                <FormCheckbox
                    v-model="settings.web_push_enabled"
                    v-tooltip.hover.bottom="
                        !webPushExtensions
                            ? 'Web push notifications require the mbstring and OpenSSL extensions for PHP.'
                            : ''
                    "
                    label="Push notifications"
                    name="web_push_enabled"
                    icon="fas fa-bullhorn"
                    :disabled="!webPushExtensions && !settings.web_push_enabled"
                />
            </div>
        </div>
        <div id="collapseTerms" class="collapse row g-2">
            <div class="mb-3 col-12">
                <label class="form-label"><i class="fas fa-gavel me-1" />Terms of Service</label>
                <TextEditor v-model="settings.terms" />
            </div>
        </div>
        <div id="collapsePrivacy" class="collapse row g-2">
            <div class="mb-3 col-12">
                <label class="form-label"><i class="fas fa-user-secret me-1" />Privacy Policy</label>
                <TextEditor v-model="settings.privacy" />
            </div>
        </div>
        <div id="collapseImpressum" class="collapse row g-2">
            <div class="mb-3 col-12">
                <label class="form-label"><i class="fas fa-briefcase me-1" />Impressum</label>
                <TextEditor v-model="settings.impressum" />
            </div>
        </div>
    </SettingsForm>
</template>

<script>
export default {
    props: {
        auth: Object,
        authProviders: Object,
        initialSettings: Object,
        phpExtensions: Object,
    },
    data () {
        return {
            settings: this.initialSettings,
        };
    },
    computed: {
        webPushExtensions: function () {
            const { mbstring, openssl } = this.phpExtensions;
            return mbstring && openssl;
        },
    },
};
</script>
