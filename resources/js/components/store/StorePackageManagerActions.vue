<template>
    <div>
        <div v-for="(phaseData, phase) in actionPhases" :key="phase">
            <div class="d-flex my-3">
                <h6 class="title">{{ phaseData.label }}</h6>
                <BaseTooltip
                    v-if="phaseData.tooltip"
                    class="ms-2"
                    :text="phaseData.tooltip"
                />
                <BaseButton
                    class="ms-auto"
                    :icon="['fas', 'fa-plus']"
                    :disabled="!Object.keys(actionOptions(phase)).length"
                    @click="create(phase)"
                />
            </div>
            <div v-if="!isLoading">
                <div
                    v-for="(item, index) in items.filter(
                        (item) => item.phase === phase
                    )"
                    :key="index"
                    class="d-flex mb-3 ms-3"
                >
                    <div v-if="item.type in actions" class="flex-grow-1">
                        <DynamicFormControl
                            :id="`${item.type}_${item.id}`"
                            v-model="item.payload"
                            :class="actions[item.type].input.class"
                            :icon="actions[item.type].input.icon"
                            :label="actions[item.type].input.label"
                            :language="actions[item.type].input.language"
                            :min="actions[item.type].input.min"
                            :placeholder="actions[item.type].input.placeholder"
                            :roles="roles"
                            :tooltip="actions[item.type].input.tooltip"
                            :type="actions[item.type].input.type"
                            @change="update(item)"
                        />
                        <FormCheckbox
                            v-if="
                                item.phase !== 'ACTIVE' &&
                                    typeof actions[item.type]
                                        .user_presence_required === 'undefined'
                            "
                            :id="`user_presence_required_${item.id}`"
                            v-model="item.user_presence_required"
                            horizontal
                            label="Require user presence"
                            tooltip="Wait for the user to be present in-game before executing this action."
                            @input="update(item)"
                        />
                    </div>
                    <p v-else class="flex-grow-1 text-center text-muted">
                        Unrecognized action type <code>{{ item.type }}</code>.
                    </p>
                    <span class="align-self-start ms-2 mt-4">
                        <BaseButton
                            class="mt-2"
                            :icon="['fas', 'fa-trash']"
                            @click="destroy(item)"
                        />
                    </span>
                </div>
                <p
                    v-if="!items.some((item) => item.phase === phase)"
                    class="text-center text-muted"
                >
                    No actions to display for this lifecycle phase.
                </p>
            </div>
            <p v-else class="text-center">
                <BaseIcon
                    :icon="['fas', 'fa-sync-alt']"
                    class="fa-spin fa-2x"
                />
            </p>
        </div>
    </div>
</template>

<script>
import Swal from 'sweetalert2';

export default {
    props: {
        actions: Object,
        actionPhases: Object,
        package: Object,
        roles: Object,
    },
    data () {
        return {
            resourceBaseUri: `/api/storepackages/${this.package.id}/actions`,
            items: [],
            isLoading: true,
        };
    },
    beforeMount () {
        this.get();
    },
    methods: {
        actionOptions: function (phase) {
            return Object.fromEntries(
                Object.entries(this.actions)
                    .filter(
                        ({ [1]: { phases: actionPhases } }) =>
                            !actionPhases ||
                            Object.values(actionPhases).includes(phase)
                    )
                    .map(([k, v]) => [k, v.input.label])
            );
        },
        get: function () {
            this.isLoading = true;
            this.$http
                .get(this.resourceBaseUri)
                .then(({ data: { data: items } }) => {
                    this.items = items;
                    this.isLoading = false;
                });
        },
        create: function (phase) {
            Swal.fire({
                title: 'Create a new action',
                input: 'select',
                inputOptions: this.actionOptions(phase),
                showCancelButton: true,
                inputValidator: (type) => {
                    if (!type) return 'A type is required!';

                    this.$http
                        .post(this.resourceBaseUri, {
                            type,
                            phase,
                            user_presence_required: true,
                        })
                        .then(({ data: { data: item } }) => {
                            this.items.push(item);
                        });
                },
            });
        },
        update: function (item) {
            this.$http.put(`${this.resourceBaseUri}/${item.id}`, item);
        },
        destroy: function (item) {
            Swal.fire({
                title: 'Confirm action removal',
                html: `Are you sure you want to remove action <span class="text-muted">#${item.id}</span> of type <code>${item.type}</code>?`,
                icon: 'question',
                showCancelButton: true,
            }).then(({ value }) => {
                if (!value) return;

                this.$http
                    .delete(`${this.resourceBaseUri}/${item.id}`)
                    .then(
                        () =>
                            (this.items = this.items.filter(
                                (i) => i.id !== item.id
                            ))
                    );
            });
        },
    },
};
</script>
