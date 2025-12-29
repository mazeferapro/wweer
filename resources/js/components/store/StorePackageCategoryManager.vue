<template>
    <BaseManager
        title="Categories"
        model="storepackagecategorie"
        primary-key="id"
        :get-filter="`?server_id=${serverId}`"
        :items.sync="items"
        :active-item.sync="activeItem"
        :add-item="addItem"
        @update:items="$emit('update:categories', items)"
    >
        <div v-if="activeItem">
            <div class="row g-2 mb-2">
                <FormInput
                    id="store-package-category-name"
                    v-model="activeItem.name"
                    class="col-md-6"
                    label="Name"
                    :icon="['fas', 'fa-pen']"
                    :max="50"
                    @change="
                        $emit('updateItem');
                        $emit('update:categories', items);
                    "
                />
            </div>
        </div>
    </BaseManager>
</template>

<script>
import Swal from 'sweetalert2';

export default {
    props: {
        serverId: Number,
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
                title: 'Create a new category',
                input: 'text',
                inputPlaceholder: 'category name',
                showCancelButton: true,
                inputValidator: (value) => {
                    if (!value) return 'A name is required!';

                    const order =
                        this.items.length > 0
                            ? this.items[this.items.length - 1].order
                            : 1;

                    this.$http
                        .post('/api/storepackagecategories', {
                            name: value,
                            server_id: this.serverId,
                            order: order,
                        })
                        .then((res) => {
                            this.items.splice(
                                this.items.length,
                                0,
                                res.data.data
                            );
                            this.activeItem = this.items[this.items.length - 1];
                        });
                },
            });
        },
    },
};
</script>
