<template>
    <SettingsForm
        title="Appearance settings"
        category="appearance"
        :settings="settings"
    >
        <h5 class="title mt-2">Branding</h5>
        <div class="row g-2">
            <template
                v-for="({ label, icon, placeholder, maxlength },
                        name) in brandingInputs"
            >
                <template v-for="scheme in colorSchemes">
                    <FormInput
                        :id="`${name}_${scheme}`"
                        :key="`${name}_${scheme}`"
                        v-model="
                            settings[
                                `${name}${
                                    scheme === 'light' ? '' : `_${scheme}`
                                }`
                            ]
                        "
                        class="col-md-2"
                        :label="
                            `${label} ${
                                scheme === 'light' ? '' : `(${scheme})`
                            }`
                        "
                        :maxlength="maxlength"
                        :placeholder="placeholder"
                        :readonly="scheme !== 'light' && !settings[name]"
                        :icon="icon || ['fas', 'fa-image']"
                    />
                </template>
            </template>
        </div>
        <h5 class="title mt-2">Colors</h5>
        <div class="row g-2">
            <FormSelect
                v-model="settings.color_scheme"
                class="col-md-2"
                name="color_scheme"
                label="Color scheme"
                :icon="['fas', 'fa-paint-roller']"
            >
                <option value="user_preference">User preference</option>
                <option value="light">Light</option>
                <option value="dark">Dark</option>
            </FormSelect>
            <template v-for="(label, name) in colorInputs">
                <FormColorPicker
                    v-for="scheme in colorSchemes"
                    :key="`color_${name}_${scheme}`"
                    v-model="settings[getColorSettingKey(name, scheme)]"
                    class="col-md-2"
                    :label="`${label} (${scheme})`"
                    :name="`color_${name}_${scheme}`"
                />
            </template>
        </div>
        <h5 class="title mt-2">Modifiers</h5>
        <div class="row g-2 justify-content-center">
            <FormCheckbox
                v-model="settings.modifier_box_shadow"
                label="Box shadows"
                name="modifier_box_shadow"
                icon="fas fa-cube"
                tooltip="Replaces borders with box shadows for certain elements in the light color scheme."
                :disabled="settings.color_scheme === 'dark'"
            />
            <FormCheckbox
                v-model="settings.modifier_gradient"
                label="Gradients"
                name="modifier_gradient"
                icon="fas fa-swatchbook"
            />
            <FormCheckbox
                v-model="settings.modifier_slant"
                label="Slant"
                name="modifier_slant"
                tooltip="Clips certain elements to give them a slanted appearance."
                icon="fas fa-hill-rockslide"
            />
            <FormCheckbox
                v-model="settings.modifier_header_centered"
                label="Centered page headers"
                name="modifier_header_centered"
                icon="fas fa-align-center"
            />
            <FormCheckbox
                v-model="settings.modifier_uppercase"
                label="Uppercase titles"
                name="modifier_uppercase"
                icon="fas fa-font"
            />
            <FormCheckbox
                v-model="settings.modifier_navbar_wide"
                label="Wide navbar"
                name="modifier_navbar_wide"
                icon="fas fa-arrows-alt-h"
            />
            <FormCheckbox
                v-model="settings.modifier_auth_branding_uniform"
                label="Uniform auth branding"
                name="modifier_auth_branding_uniform"
                tooltip="Uses a button component in place of Steam's official sign-in button."
                icon="fab fa-steam"
            />
            <FormCheckbox
                v-model="settings.modifier_seasonal_winter"
                label="Snowstorm"
                name="modifier_seasonal_winter"
                tooltip="Enables a script-based snow effect."
                icon="fas fa-snowflake"
            />
        </div>
        <div class="row g-4 justify-content-center">
            <FormInput
                id="modifier_border_radius"
                v-model="settings.modifier_border_radius"
                class="col-md-2"
                label="Border radius"
                type="range"
                tooltip="Sets the rounding of the corners of certain elements."
                :min="0.01"
                :max="1"
                :step="0.01"
                :icon="['fas', 'fa-border-top-left']"
            />
            <FormInput
                id="modifier_blur"
                v-model="settings.modifier_blur"
                class="col-md-2"
                label="Blur opacity"
                type="range"
                tooltip="Applies a blur filter to the backdrop of the navbar and adjusts the opacity of certain elements."
                :min="0"
                :max="0.8"
                :step="0.01"
                :icon="['fas', 'fa-glasses']"
            />
        </div>
        <h5 class="title mt-2">Advanced</h5>
        <div class="row g-2">
            <div class="mb-3">
                <BaseLabel
                    :icon="['fab', 'fa-css3']"
                    label="Custom CSS"
                    tooltip="Specify a stylesheet to modify any aspect of the design."
                />
                <CodeEditor
                    v-model="settings.custom_css"
                    name="custom_css"
                    language="css"
                />
            </div>
        </div>
    </SettingsForm>
</template>

<script>
export default {
    props: {
        appearance: Object,
        initialSettings: Object,
    },
    data () {
        return {
            settings: this.initialSettings,
            colorSchemes: ['light', 'dark'],
            brandingInputs: {
                community_logo: {
                    label: 'Community logo',
                },
                background_image: {
                    label: 'Background image',
                },
                favicon: {
                    label: 'Favicon',
                    placeholder: '/img/ember.ico',
                    icon: ['fas', 'fa-globe'],
                },
            },
            colorInputs: {
                primary: 'Primary',
                secondary: 'Secondary',
                background_page: 'Page BG',
                background_primary: 'Primary BG',
                background_secondary: 'Secondary BG',
            },
        };
    },
    created: function () {
        this.loadFallbacks();
    },
    methods: {
        getColorSettingKey: function (name, scheme) {
            return `color_${name}${scheme !== 'light' ? `_${scheme}` : ''}`;
        },
        loadFallbacks: function () {
            this.settings.modifier_border_radius = this.settings.modifier_border_radius || 0.25;
            this.settings.modifier_blur = this.settings.modifier_blur || 0;

            for (const scheme of this.colorSchemes)
                for (const name of Object.keys(this.colorInputs)) {
                    const hex = this.appearance[`color_${name}_hex`][scheme];

                    const settingKey = this.getColorSettingKey(name, scheme);
                    if (typeof this.settings[settingKey] === 'undefined')
                        this.settings[settingKey] = hex;
                }
        },
    },
};
</script>
