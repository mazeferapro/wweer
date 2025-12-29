<template>
    <div>
        <BaseCard :header="'administration' | lang">
            <div class="row g-2">
                <StoreCreditsBalanceForm v-if="creditsEnabled" :user="user" />
                <div class="mb-3 col-12 col-md-6">
                    <label class="form-label"><i class="fas fa-shopping-cart me-1"></i>{{ 'package'|lang }}</label>
                    <div class="input-group">
                        <button @click="givePackage" class="btn btn-outline-custom"><i class="fas fa-gift me-1"></i>{{ 'give'|lang }}</button>
                        <select class="form-select border-custom" v-model="server">
                            <option :value="server" :key="server.id" v-for="server in servers">{{ server.name }}</option>
                        </select>
                        <select class="form-select border-custom" v-model="pkg">
                            <option :value="pkg.id" :key="pkg.id" v-for="pkg in server.packages">{{ pkg.name }}</option>
                        </select>
                    </div>
                </div>
            </div>
        </BaseCard>
    </div>
</template>

<script>
    export default {
        props: {
            user: Object,
            servers: Array,
            creditsEnabled: Boolean
        },
        data() {
            return {
                server: this.servers.length > 0 ? this.servers[0] : null,
                pkg: this.servers.length > 0 ? this.servers[0].packages[0].id : null
            }
        },
        methods: {
            givePackage: function() {
                Swal.fire({ title: 'Confirm giving package', text: 'Are you sure you want to give the selected package?', icon: 'question', showCancelButton: true, confirmButtonText: 'Yes' })
                    .then((result) => {
                        if (result.value)
                            this.$http.post(`/api/users/${this.user.id}/packages`, { id: this.pkg })
                                .then(res => Swal.fire({ icon: 'success', title: 'Package given', showConfirmButton: false, timer: 1000 }));
                    });
            }
        },
        watch: {
            server: function() {
                this.pkg = this.server.packages[0].id;
            }
        }
    }
</script>
