<template>
    <BaseManager
        title="Sales"
        model="storesale"
        primaryKey="id"
        :items.sync="items"
        :activeItem.sync="activeItem"
        :addItem="addItem"
        v-on:update:items="salesUpdated(items)"
    >
        <div v-if="activeItem">
            <h5 class="title">Details</h5>
            <div class="row g-2 mb-2">
                <FormInput class="col-md-3" id="name" label="Name" :icon="['fas', 'fa-pen']" :max="50" v-model="activeItem.name" @change="$emit('updateItem')" />
                <FormInput class="col-md-9" id="description" label="Description" :icon="['fas', 'fa-pen']" :max="150" v-model="activeItem.description" @change="$emit('updateItem')" />
                <div class="mb-3 col-12 col-md-3">
                    <label class="form-label" for="color"><i class="fas fa-palette me-1"></i>Color</label>
                    <ColorPicker :key="activeItem.id" v-model="activeItem.color" @hide-picker="$emit('updateItem')" />
                </div>
                <FormInput class="col-md-3" id="base_discount" label="Base discount" :icon="['fas', 'fa-percentage']" placeholder="0" type="number" :min="0" :max="100" v-model="activeItem.base_discount" @change="$emit('updateItem')" />
                <FormInput class="col-md-3" id="starts_at" label="Starts at (UTC)" :icon="['fas', 'fa-calendar']" type="datetime-local" v-model="startTime" @change="$emit('updateItem')" />
                <FormInput class="col-md-3" id="ends_at" label="Ends at (UTC)" :icon="['fas', 'fa-calendar']" type="datetime-local" v-model="endTime" @change="$emit('updateItem')" />
            </div>
            <h5 class="title" v-if="dataServers.count > 0">Discounts</h5>
            <div class="row mb-2" v-for="server in dataServers" :key="server.id">
                <h6 class="title">{{ server.name }}</h6>
                <FormInput class="col-md-2" :id="'server_' + server.id + '_discount'" label="Server discount" :icon="['fas', 'fa-percentage']" :placeholder="activeItem.base_discount || '0'" type="number" :min="0" :max="100" v-model="server['sale_' + activeItem.id + '_discount']" @change="updateDiscount(server, true)" />
                <FormInput class="col-md-2" :id="'package_' + pkg.id + '_discount'" :label="pkg.name" :icon="['fas', 'fa-percentage']" :placeholder="server['sale_' + activeItem.id + '_discount'] || activeItem.base_discount || '0'" type="number" :min="0" :max="100" v-model="pkg['sale_' + activeItem.id + '_discount']" @change="updateDiscount(pkg, false)" v-for="pkg in server.packages" :key="pkg.id" />
            </div>
        </div>
    </BaseManager>
</template>

<script>
export default {
    props: {
        servers: Object,
    },
    data() {
        return {
            items: null,
            activeItem: null,
            dataServers: this.servers,
        }
    },
    computed: {
        startTime: {
            get: function() {
                return this.activeItem.starts_at ? this.activeItem.starts_at.substr(0, 16) : null;
            },
            set: function(value) {
                this.activeItem.starts_at = value;
            },
        }, 
        endTime: {
            get: function() {
                return this.activeItem.ends_at ? this.activeItem.ends_at.substr(0, 16) : null;
            },
            set: function(value) {
                this.activeItem.ends_at = value;
            },
        },
    },
    methods: {
        addItem: function() {
            Swal.fire({
                title: 'Create a new sale',
                input: 'text',
                inputPlaceholder: 'sale name',
                showCancelButton: true,
                inputValidator: (value) => {
                    if (!value) {
                        return 'A name is required!'
                    }
                    var order = this.items.length > 0 ? this.items[this.items.length - 1].order: 1;
                    this.$http.post('/api/storesales', { name: value, color: '#DC3545', order: order })
                        .then((res) => {
                            this.items.splice(this.items.length, 0, res.data.data);
                            this.activeItem = this.items[this.items.length - 1];
                        })
                }
            })
        },
        findDiscountable: function({ store_sale_discountable_id: discountableId, store_sale_discountable_type: discountableType }) {
            if (!this.dataServers) return;

            if (discountableType.endsWith('Server'))
                return this.dataServers[discountableId];
            else if (discountableType.endsWith('StorePackage'))
                for (const server of Object.values(this.dataServers)) {
                    const discountedPackage = server.packages[discountableId];
                    if (discountedPackage) return discountedPackage;
                }
        },
        salesUpdated: function(sales) {
            sales.forEach((sale) => {
                sale.discountables.forEach((polymorphicDiscountable) => {
                    const discountable = this.findDiscountable(polymorphicDiscountable);
                    if (!discountable) return;

                    const { discount, id } = polymorphicDiscountable;
                    discountable['sale_' + sale.id + '_discount'] = discount || '0';
                    discountable['sale_' + sale.id + '_discountable_id'] = id;
                });
            });
        },
        updateDiscount: function(value, isServer) {
            let discount = value['sale_' + this.activeItem.id + '_discount'],
                discountable_id = value['sale_' + this.activeItem.id + '_discountable_id'];

            if (discount) {
                let type = isServer ? 'App\\Models\\Server' : 'App\\Models\\StorePackage';
                let params = { store_sale_id: this.activeItem.id, store_sale_discountable_id: value.id, store_sale_discountable_type: type, discount: discount };

                if (!discountable_id) {
                    this.$http.post(`/api/storesalediscountables`, params).then((res) => {
                        value['sale_' + this.activeItem.id + '_discountable_id'] = res.data.data.id;
                    });
                } else {
                    this.$http.put(`/api/storesalediscountables/${discountable_id}`, { id: discountable_id, ...params });
                }

            } else {
                this.$http.delete(`/api/storesalediscountables/${discountable_id}`);
            }
        },
    },
};
</script>
