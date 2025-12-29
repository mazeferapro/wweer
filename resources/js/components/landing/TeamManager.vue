<template>
    <BaseManager
        title="Team"
        model="team"
        primaryKey="user_id"
        nameKey="user_id"
        :items.sync="items"
        :activeItem.sync="activeItem"
        :addItem="addItem"
    >
        <div v-if="activeItem">
            <div class="row g-2">
                <div class="mb-3 col-12 col-md-4">
                    <label class="form-label" for="nameoverride"><i class="fas fa-pen me-1"></i>Name override</label>
                    <input maxlength="50" type="text" class="form-control" id="nameoverride" name="nameoverride" v-model="activeItem.nameoverride" @change="$emit('updateItem')">
                </div>
                <div class="mb-3 col-12 col-md-4">
                    <label class="form-label" for="image"><i class="far fa-image me-1"></i>Cover image URL</label>
                    <input maxlength="350" type="text" class="form-control" id="image" name="image" v-model="activeItem.image" @change="$emit('updateItem')">
                </div>
                <div class="mb-3 col-12 col-md-4">
                    <BaseLabel :icon="['fas', 'fa-server']" id="server" label="Server" />
                    <ServerSelect v-model="activeItem.server" :servers="servers" :required="false" @input="$emit('updateItem')" />
                </div>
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
            activeItem: null
        }
    },
    methods: {
        addItem: function() {
            Swal.fire({
                title: 'Add a team member',
                input: 'number',
                inputPlaceholder: 'User ID',
                showCancelButton: true,
                inputValidator: (value) => {
                    if (!value) {
                        return 'An ID is required!'
                    }
                    var order = this.items.length > 0 ? this.items[this.items.length - 1].order: 1;
                    this.$http.post('/api/teams', { user_id: value, order: order })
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
