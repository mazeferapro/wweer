<template>
    <div class="col-12 col-lg-8">
        <BaseTable
            :columns="['Requirement', 'Fulfilled']"
            :data="data"
            :is-loading="isLoading"
        >
            <template v-for="item in data">
                <tr slot="data" :key="item.id">
                    <td>
                        <!-- eslint-disable-next-line vue/no-v-html -->
                        <span v-html="item.name" />
                        <BaseTooltip :text="item.description" class="ms-1" />
                    </td>
                    <td class="text-center">
                        <BaseIcon
                            :icon="[
                                'fas',
                                item.fulfilled ? 'fa-check' : 'fa-times',
                            ]"
                        />
                        <BaseTooltip
                            v-if="item.error"
                            :text="item.error"
                            class="ms-1"
                        />
                    </td>
                </tr>
            </template>
        </BaseTable>
        <div class="text-center">
            <BaseButton v-if="fulfilled" primary @click="$emit('continue')">
                Continue
            </BaseButton>
            <BaseButton v-else :disabled="isLoading" @click="getData">
                Refresh
            </BaseButton>
        </div>
    </div>
</template>

<script>
import BaseButton from '../util/BaseButton.vue';
import BaseIcon from '../util/BaseIcon.vue';
import BaseTable from '../util/BaseTable.vue';
import BaseTooltip from '../util/BaseTooltip.vue';

export default {
    components: { BaseButton, BaseIcon, BaseTable, BaseTooltip },
    data () {
        return {
            data: {},
            isLoading: true,
            fulfilled: false,
        };
    },
    beforeMount () {
        this.getData();
    },
    methods: {
        getData: async function () {
            this.isLoading = true;
            const { data } = await this.$http.get('/api/updater/dependencies');
            this.data = data;
            this.isLoading = false;
            if (!data.some((item) => !item.fulfilled)) this.fulfilled = true;
        },
    },
};
</script>
