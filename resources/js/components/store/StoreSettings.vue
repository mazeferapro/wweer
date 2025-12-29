<template>
    <SettingsForm
        title="Store settings"
        category="store"
        :settings="settings"
    >
        <div>
            <h5 class="title">General</h5>
            <div class="row g-2 mb-2">
                <FormInput
                    id="monthly_goal"
                    v-model="settings.monthly_goal"
                    class="col-6 col-md-2"
                    label="Monthly goal"
                    type="number"
                    :icon="['fas', 'fa-trophy']"
                    :maxlength="30"
                    :min="0"
                />
                <FormInput
                    id="minimum_purchase"
                    v-model="settings.minimum_purchase"
                    class="col-6 col-md-2"
                    label="Minimum purchase"
                    placeholder="(credits)"
                    type="number"
                    :icon="['fas', 'fa-coins']"
                    :maxlength="30"
                    :min="1"
                />
                <FormSelect
                    id="currency"
                    v-model="settings.currency"
                    class="col-6 col-md-2"
                    label="Currency"
                    tooltip="Ensure all enabled payment processors support this currency."
                    type="number"
                    required
                    :icon="['fas', 'fa-money-bill']"
                >
                    <option v-for="currency in currencyOptions" :key="currency">{{ currency }}</option>
                </FormSelect>
                <FormCheckbox
                    id="credits_enabled"
                    v-model="settings.credits_enabled"
                    label="Credits"
                    :icon="['fas', 'fa-coins']"
                />
                <FormCheckbox
                    id="credits_purchase_enabled"
                    v-model="settings.credits_purchase_enabled"
                    label="Credits purchases"
                    tooltip="Enable the purchase of credits using real currency."
                    :disabled="!settings.credits_enabled"
                    :icon="['fas', 'fa-coins']"
                />
                <FormCheckbox
                    id="display_store_users"
                    v-model="settings.display_store_users"
                    class="col-xl-2"
                    label="Top & recent contributors"
                    :icon="['fas', 'fa-users']"
                />
            </div>
            <div v-for="(processor, key) in paymentProcessors" :key="key">
                <h5 class="title">
                    <BaseIcon v-if="processor.icon" :icon="processor.icon" class="me-1" />
                    {{ processor.name }}
                </h5>
                <div class="row g-2">
                    <FormCheckbox
                        v-model="settings[`${key}_enabled`]"
                        label="Enabled"
                        :name="`${key}_enabled`"
                    />
                    <template v-for="setting in processor.settings">
                        <template v-if="setting.callback">
                            <FormInput
                                :key="setting.id"
                                :class="setting.class || 'col-md-6'"
                                :icon="setting.icon"
                                :label="setting.label"
                                :name="setting.name"
                                :onclick="'this.select()'"
                                :readonly="true"
                                :value="setting.callback ? baseUrl + setting.callback : setting.value"
                            />
                        </template>
                        <template v-else>
                            <FormInput
                                v-if="setting.type != 'checkbox'"
                                :key="setting.id"
                                v-model="settings[setting.name]"
                                :class="setting.class || 'col-md-6'"
                                :icon="setting.icon"
                                :label="setting.label"
                                :max="setting.max"
                                :name="setting.name"
                                :placeholder="setting.placeholder"
                                :type="setting.type"
                            />
                            <FormCheckbox
                                v-else
                                :key="setting.id"
                                v-model="settings[setting.name]"
                                :class="setting.class"
                                :icon="setting.icon"
                                :label="setting.label"
                                :name="setting.name"
                            />
                        </template>
                    </template>
                </div>
            </div>
        </div>
    </SettingsForm>
</template>

<script>
export default {
    props: {
        baseUrl: String,
        currencyOptions: Array,
        initialSettings: Object,
    },
    data: function () {
        return {
            paymentProcessors: globalThis.store.paymentProcessors,
            settings: this.initialSettings,
        };
    },
};
</script>
