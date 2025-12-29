<template>
    <BaseManager
        title="Packages"
        model="storepackage"
        primary-key="id"
        :get-filter="`?server_id=${server.id}`"
        :items.sync="items"
        :active-item.sync="activeItem"
        :add-item="addItem"
    >
        <div v-if="activeItem">
            <h5 class="title">Details</h5>
            <div class="row g-2 mb-2">
                <FormInput
                    id="package_name"
                    v-model="activeItem.name"
                    class="col-md-4"
                    label="Name"
                    :icon="['fas', 'fa-pen']"
                    :maxlength="50"
                    @change="$emit('updateItem')"
                />
                <FormSelect
                    id="category_id"
                    v-model="activeItem.category_id"
                    class="col-8 col-md-3"
                    label="Category"
                    :icon="['fas', 'fa-layer-group']"
                    @input="$emit('updateItem')"
                >
                    <option :value="null">{{ 'none' | lang }}</option>
                    <option
                        v-for="category in categories"
                        :key="category.id"
                        :value="category.id"
                    >
                        {{ category.name }}
                    </option>
                </FormSelect>
                <FormCheckbox
                    id="visible"
                    v-model="activeItem.visible"
                    label="Visible"
                    tooltip="Make the package available for purchase."
                    :icon="['fas', 'fa-eye']"
                    @input="$emit('updateItem')"
                />
                <FormInput
                    id="cost_credits"
                    v-model="activeItem.cost_credits"
                    class="col-md-3"
                    label="Cost (credits)"
                    type="number"
                    :icon="['fas', 'fa-coins']"
                    :min="0"
                    :maxlength="30"
                    @change="$emit('updateItem')"
                />
                <FormInput
                    id="cost_currency"
                    required
                    class="col-md-3"
                    label="Cost (currency)"
                    type="number"
                    :icon="['fas', 'fa-money-bill']"
                    :maxlength="30"
                    :min="0"
                    :step="0.01"
                    :value="activeItem.cost_currency / 100"
                    @change="
                        activeItem.cost_currency = $event.target.value * 100;
                        $emit('updateItem');
                    "
                />
                <FormInput
                    id="valid_for"
                    v-model="activeItem.valid_for"
                    class="col-md-3"
                    label="Valid for (days)"
                    placeholder="forever"
                    type="number"
                    :icon="['fas', 'fa-stopwatch']"
                    :min="1"
                    @change="$emit('updateItem')"
                />
                <FormInput
                    id="purchase_limit"
                    v-model="activeItem.purchase_limit"
                    class="col-md-3"
                    label="Purchase limit"
                    placeholder="unlimited"
                    type="number"
                    :icon="['fas', 'fa-cubes']"
                    :min="1"
                    @change="$emit('updateItem')"
                />
                <FormInput
                    id="image"
                    v-model="activeItem.image"
                    class="col-md-3"
                    label="Image URL"
                    :icon="['fas', 'fa-image']"
                    :maxlength="350"
                    @change="$emit('updateItem')"
                />
                <div class="mb-3">
                    <BaseLabel
                        label="Short description"
                        :icon="['fas', 'fa-pen']"
                    />
                    <input
                        v-model="activeItem.short_description"
                        type="hidden"
                        name="short_description"
                    >
                    <TextEditor
                        v-model="activeItem.short_description"
                        @blur="$emit('updateItem')"
                    />
                </div>
                <div class="mb-3">
                    <BaseLabel
                        label="Full description"
                        :icon="['fas', 'fa-pen']"
                    />
                    <input
                        v-model="activeItem.description"
                        type="hidden"
                        name="description"
                    >
                    <TextEditor
                        v-model="activeItem.description"
                        @blur="$emit('updateItem')"
                    />
                </div>
            </div>
            <h5 class="title">Actions</h5>
            <StorePackageManagerActions
                :key="activeItem.id"
                :actions="actions"
                :action-phases="actionPhases"
                :package="activeItem"
                :roles="roles"
            />
        </div>
    </BaseManager>
</template>

<script>
import Swal from 'sweetalert2';
import StorePackageManagerActions from './StorePackageManagerActions.vue';

export default {
    components: { StorePackageManagerActions },
    props: {
        actions: Object,
        actionPhases: Object,
        server: Object,
        roles: Object,
        categories: Array,
    },
    data () {
        return {
            items: null,
            activeItem: null,
        };
    },
    methods: {
        addItem: function () {
            Swal.fire({
                title: 'Create a new package',
                input: 'text',
                inputPlaceholder: 'package name',
                showCancelButton: true,
                inputValidator: (value) => {
                    if (!value) return 'A name is required!';

                    const order =
                        this.items.length > 0
                            ? this.items[this.items.length - 1].order
                            : 1;

                    this.$http
                        .post('/api/storepackages', {
                            name: value,
                            server_id: this.server.id,
                            order: order,
                        })
                        .then(({ data: { data: item } }) => {
                            this.items.splice(this.items.length, 0, item);
                            this.activeItem = this.items[this.items.length - 1];
                        });
                },
            });
        },
        pushEmpty: function (obj, key) {
            if (obj[key] === null) this.$set(obj, key, []);

            obj[key].push('');
        },
    },
};
</script>
