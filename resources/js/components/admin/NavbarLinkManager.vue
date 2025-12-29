<template>
    <BaseManager
        title="Navbar links"
        model="navbarlink"
        :items.sync="items"
        :activeItem.sync="activeItem"
        :addItem="addItem"
    >
        <div v-if="activeItem">
            <div class="row g-2">
                <div class="mb-3 col-md-3 col-6">
                    <label class="form-label" for="name"><i class="fas fa-pen me-1"></i>Name</label>
                    <input required maxlength="20" type="text" class="form-control" id="name" name="name" v-model="activeItem.name" @change="$emit('updateItem')">
                </div>
                <FormIconClassInput
                    v-model="activeItem.icon"
                    class="col-6 col-md-3"
                    @change="$emit('updateItem')"
                />
                <div class="mb-3 col-md-4 col-8" v-if="activeItem.nested_links.length == 0">
                    <label class="form-label" for="url"><i class="fas fa-link me-1"></i>URL</label>
                    <input required maxlength="300" type="text" class="form-control" id="url" name="url" v-model="activeItem.url" @change="$emit('updateItem')">
                </div>
                <FormCheckbox label="Admin only" name="admin_only" icon="fas fa-eye-slash" v-model="activeItem.admin_only" @input="$emit('updateItem')" />
                <ArrayInput label="Nested links" :icon="['fas', 'fa-link']" input-group-class="col-md-12" v-model="activeItem.nested_links" @change="$emit('updateItem')" :default-element="{}" v-slot="slotProps">
                    <input type="text" v-model="slotProps.value[slotProps.index].name" @change="$emit('updateItem')" class="form-control border-custom" placeholder="Name">
                    <input type="text" v-model="slotProps.value[slotProps.index].icon" @change="$emit('updateItem')" class="form-control border-custom" placeholder="Icon">
                    <input type="text" v-model="slotProps.value[slotProps.index].url" @change="$emit('updateItem')" class="form-control border-custom" placeholder="URL">
                </ArrayInput>
            </div>
        </div>
    </BaseManager>
</template>

<script>
export default {
    data() {
        return {
            items: null,
            activeItem: null
        }
    },
    methods: {
        addItem: function() {
            Swal.fire({
                title: 'Create a new navbar link',
                input: 'text',
                inputPlaceholder: 'link name',
                showCancelButton: true,
                inputValidator: (value) => {
                    if (!value) {
                        return 'A name is required!'
                    }
                    var order = this.items.length > 0 ? this.items[this.items.length - 1].order: 1;
                    this.$http.post('/api/navbarlinks', { name: value, order: order })
                        .then((res) => {
                            this.items.splice(this.items.length, 0, res.data.data);
                            this.activeItem = this.items[this.items.length - 1];
                        })
                }
            })
        }
    }
}
</script>