<template>
    <BaseTable
        :columns="['name', 'Identifier', 'Version', 'Enabled', 'Loaded']"
        :data="modules"
        :is-loading="isLoading"
    >
        <tr v-for="module in modules" slot="data" :key="module.identifier">
            <td>
                {{ module.name }}
                <BaseTooltip
                    v-if="module.description"
                    class="ms-1"
                    :text="module.description"
                />
            </td>
            <td>
                <code>{{ module.identifier }}</code>
            </td>
            <td>{{ module.version }}</td>
            <td>
                <BaseCheckbox
                    v-if="module.identifier !== 'core'"
                    v-model="module.enabled"
                    :disabled="!canManage"
                    @input="toggleModule(module)"
                />
            </td>
            <td>
                <BaseIcon
                    :icon="['fas', module.loaded ? 'fa-check' : 'fa-times']"
                />
            </td>
        </tr>
    </BaseTable>
</template>

<script>
export default {
    props: {
        canManage: Boolean,
    },
    data () {
        return {
            isLoading: true,
            modules: {},
        };
    },
    beforeMount () {
        this.getModules();
    },
    methods: {
        getModules: function () {
            this.isLoading = true;
            this.$http
                .get('/api/modules', {})
                .then(({ data: { data: modules } }) => {
                    this.modules = modules;
                })
                .finally(() => (this.isLoading = false));
        },
        toggleModule ({ identifier, enabled }) {
            this.$http.patch(`/api/modules/${identifier}`, { enabled });
        },
    },
};
</script>
