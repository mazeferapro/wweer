<template>
    <BaseManager
        title="Features"
        model="feature"
        nameKey="title"
        :items.sync="items"
        :activeItem.sync="activeItem"
        :addItem="addItem"
    >
        <div v-if="activeItem">
            <div class="row g-2">
                <div class="mb-3 col-6">
                    <label class="form-label" for="title"><i class="fas fa-pen me-1"></i>Title</label>
                    <input maxlength="20" type="text" class="form-control" id="title" name="title" v-model="activeItem.title" @change="$emit('updateItem')">
                </div>
                <FormIconClassInput
                    class="col-6"
                    v-model="activeItem.icon"
                    @change="$emit('updateItem')"
                />
                <div class="mb-3 col-12">
                    <label class="form-label"><i class="fas fa-pen me-1"></i>Description</label>
                    <TextEditor v-model="activeItem.description" @blur="$emit('updateItem')" />
                </div>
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
                title: 'Create a new feature',
                input: 'text',
                inputPlaceholder: 'feature title',
                showCancelButton: true,
                inputValidator: (value) => {
                    if (!value) {
                        return 'A title is required!'
                    }
                    var order = this.items.length > 0 ? this.items[this.items.length - 1].order: 1;
                    this.$http.post('/api/features', { title: value, order: order })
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