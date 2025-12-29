<template>
    <BaseManager
        title="Webhooks"
        model="webhook"
        :items.sync="items"
        :active-item.sync="activeItem"
        :add-item="addItem"
    >
        <div v-if="activeItem">
            <div class="row g-2">
                <FormInput
                    id="webhook_name"
                    v-model="activeItem.name"
                    class="col-md-6"
                    label="Name"
                    :icon="['fas', 'fa-pen']"
                    :max="20"
                    @change="$emit('updateItem')"
                />
                <FormSelect
                    id="model"
                    v-model="activeItem.model"
                    required
                    class="col-md-3"
                    label="Model"
                    :icon="['fas', 'fa-database']"
                    @input="$emit('updateItem')"
                >
                    <option v-for="model in models" :key="model" :value="model">
                        {{ model }}
                    </option>
                </FormSelect>
                <FormSelect
                    id="event"
                    v-model="activeItem.event"
                    required
                    class="col-md-3"
                    label="Event"
                    :icon="['fas', 'fa-history']"
                    @input="$emit('updateItem')"
                >
                    <option value="created">Created</option>
                    <option value="updated">Updated</option>
                    <option value="saved">Saved</option>
                    <option value="deleted">Deleted</option>
                </FormSelect>
                <FormInput
                    id="webhook_condition"
                    v-model="activeItem.condition"
                    label="Condition"
                    :placeholder="
                        '{{ id }} == 1 && {{ name }} != {{ name_original }}'
                    "
                    :icon="['fas', 'fa-filter']"
                    :max="300"
                    @change="$emit('updateItem')"
                />
                <FormInput
                    id="webhook_url"
                    v-model="activeItem.url"
                    class="col-md-11"
                    label="URL"
                    :icon="['fas', 'fa-link']"
                    :max="1000"
                    @change="$emit('updateItem')"
                />
                <FormCheckbox
                    v-model="activeItem.enabled"
                    label="Enabled"
                    name="enabled"
                    @input="$emit('updateItem')"
                />
                <ArrayInput
                    v-model="activeItem.headers"
                    label="Headers"
                    placeholder="Content-Type: application/json"
                    :icon="['fas', 'fa-columns']"
                    @change="$emit('updateItem')"
                />
                <div class="mb-3 col-12">
                    <label
                        class="form-label"
                        for="body"
                    ><i class="fas fa-file-alt me-1" />Body</label>
                    <CodeEditor
                        id="body"
                        :key="activeItem.id"
                        v-model="activeItem.body"
                        name="body"
                        language="json"
                        @blur="$emit('updateItem')"
                    />
                </div>
            </div>
        </div>
        <template #footer-actions>
            <BaseButton
                :disabled="!canTestWebhookExecution"
                :icon="['fas', 'fa-vial']"
                @click="testWebhookExecution"
            >
                Test
            </BaseButton>
        </template>
    </BaseManager>
</template>

<script>
import Swal from 'sweetalert2';
import CodeEditor from '../util/CodeEditor.vue';

export default {
    components: { CodeEditor },
    props: {
        models: Object,
    },
    data () {
        return {
            items: null,
            activeItem: null,
        };
    },
    computed: {
        canTestWebhookExecution: function () {
            const { model, url } = this.activeItem || {};
            return model && url;
        },
    },
    methods: {
        addItem: function () {
            Swal.fire({
                title: 'Create a new webhook',
                input: 'text',
                inputPlaceholder: 'webhook name',
                showCancelButton: true,
                inputValidator: (value) => {
                    if (!value) return 'A name is required!';

                    const order =
                        this.items.length > 0
                            ? this.items[this.items.length - 1].order
                            : 1;

                    this.$http
                        .post('/api/webhooks', { name: value, order })
                        .then(({ data: { data: item } }) => {
                            this.items.splice(this.items.length, 0, item);
                            this.activeItem = this.items[this.items.length - 1];
                        });
                },
            });
        },
        testWebhookExecution: function () {
            if (!this.canTestWebhookExecution) return;

            Swal.fire({
                title: 'Test webhook execution',
                html:
                    `The "${this.activeItem.name}" webhook will be executed with the first ` +
                    `available instance of the <code>${this.activeItem.model}</code> model, if any.`,
                confirmButtonText: 'Execute',
                showCancelButton: true,
                showLoaderOnConfirm: true,
                preConfirm: () => {
                    return this.$http
                        .post(`/api/webhooks/${this.activeItem.id}/test`)
                        .then(({ data: { data } }) => data);
                },
            }).then(({ isConfirmed, value }) => {
                if (!isConfirmed) return;

                Swal.fire({
                    title: 'Execution result',
                    html: `<code>${value}</code>`,
                });
            });
        },
    },
};
</script>
