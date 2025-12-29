<template>
    <div>
        <SettingsForm
            title="Localization settings"
            category="localization"
            :settings="settings"
        >
            <div class="row g-2">
                <FormInput
                    class="col-md-3"
                    label='Locale string (<a href="https://tools.ietf.org/html/rfc5646" target="_blank">BCP 47</a>)'
                    :max="6"
                    name="locale"
                    placeholder="en" 
                    v-model="settings.locale"
                    @change="loadTranslations" 
                />
            </div>
        </SettingsForm>
        <BaseCard :header="`Translations for ${locale}`">
            <BadgeButton class="me-2" :name="category" :active="category === activeCategory" @click="activeCategory = category" v-for="value, category in lang" :key="category" />
            <div class="row g-2">
                <FormInput
                    class="col-md-3"
                    :max="250"
                    :label="key | langLocale('en')"
                    :name="key"
                    :placeholder="key | lang"
                    v-tooltip.hover.bottom="key"
                    v-model="strings[key]"
                    @change="updateTranslation(key)"
                    v-for="(value, key) in lang[activeCategory]" :key="key"
                />
            </div>
        </BaseCard>
    </div>
</template>

<script>
export default {
    props: {
        initialSettings: Object,
        lang: Object
    },
    data() {
        return {
            settings: this.initialSettings,
            activeCategory: Object.keys(this.lang)[0],
            strings: {}
        }
    },
    computed: {
        locale: function() {
            return this.settings.locale ? this.settings.locale : 'en';
        }
    },
    methods: {
        loadTranslations: function() {
            this.$http.get(`/api/translations/${this.locale}`)
                .then(res => {
                    this.strings = Object.keys(res.data.data).length > 0 ? res.data.data : {};
                });
        },
        updateTranslation: function(key) {
            if (this.strings[key].length == 0) {
                this.$http.delete(`/api/translations/${this.locale}/${this.activeCategory}/${key}`);
            } else {
                this.$http.put(`/api/translations/${this.locale}/${this.activeCategory}/${key}`, { value: this.strings[key] });
            }
        }
    },
    beforeMount: function() {
        this.loadTranslations();
    }
}
</script>
