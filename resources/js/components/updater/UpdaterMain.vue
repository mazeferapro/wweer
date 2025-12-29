<template>
    <BaseCard header="Ember updater">
        <StepsBar :steps="stages" :step-index="activeStageIndex" />
        <div v-if="activeStage" class="d-flex justify-content-center">
            <Component :is="activeStage.component" @continue="advanceStage" />
        </div>
    </BaseCard>
</template>

<script>
import Swal from 'sweetalert2';
import StepsBar from '../util/StepsBar.vue';
import BaseCard from '../util/BaseCard.vue';

export default {
    components: { BaseCard, StepsBar },
    data () {
        return {
            stages: [
                {
                    title: 'Dependency check',
                    icon: 'fas fa-list-check',
                    component: 'UpdaterDependencyCheck',
                },
                {
                    title: 'Database migration',
                    icon: 'fas fa-database',
                    component: 'UpdaterMigration',
                },
                {
                    title: 'Configuration',
                    icon: 'fas fa-cogs',
                },
            ],
            activeStageIndex: 0,
        };
    },
    computed: {
        activeStage: function () {
            return this.stages[this.activeStageIndex];
        },
        canAdvanceStage: function () {
            return this.activeStageIndex < this.stages.length - 1;
        },
    },
    methods: {
        advanceStage: function () {
            if (this.canAdvanceStage) this.activeStageIndex++;

            if (this.activeStageIndex === this.stages.length - 1) {
                window.location = '/admin/general';

                Swal.fire({
                    title: this.$options.filters.lang('redirecting'),
                    didOpen: () => Swal.showLoading(),
                    allowEscapeKey: false,
                    allowOutsideClick: false,
                });
            }
        },
    },
};
</script>

<style>
#app .container {
    margin-top: auto;
    margin-bottom: auto;
}
</style>
