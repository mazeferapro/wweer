<template>
    <BaseManager
        title="Loading screens"
        model="loadingscreen"
        :reordering="false"
        :items.sync="items"
        :active-item.sync="activeItem"
    >
        <div v-if="activeItem">
            <div class="row g-2">
                <h5 class="title">Details</h5>
                <FormInput
                    id="name"
                    v-model="activeItem.name"
                    label="Name"
                    :icon="['fas', 'fa-pen']"
                    :maxlength="50"
                    @change="$emit('updateItem')"
                />
                <FormInput
                    id="background"
                    v-model="activeItem.background"
                    class="col-md-6"
                    label="Background (image/WebM)"
                    :icon="['far', 'fa-image']"
                    :maxlength="350"
                    @change="$emit('updateItem')"
                />

                <FormInput
                    id="profile_cover"
                    v-model="activeItem.profile_cover"
                    class="col-md-6"
                    label="Profile cover"
                    :icon="['far', 'fa-image']"
                    :maxlength="350"
                    @change="$emit('updateItem')"
                />
                <div class="mb-3">
                    <BaseLabel label="About us" :icon="['fas', 'fa-pen']" />
                    <TextEditor
                        v-model="activeItem.about_us"
                        @blur="$emit('updateItem')"
                    />
                </div>
                <div class="mb-3">
                    <BaseLabel label="Rules" :icon="['fas', 'fa-pen']" />
                    <TextEditor
                        v-model="activeItem.rules"
                        @blur="$emit('updateItem')"
                    />
                </div>
                <h5 class="title">Database</h5>
                <FormInput
                    id="db_host"
                    v-model="activeItem.db_host"
                    class="col-md-4"
                    label="Host"
                    placeholder="127.0.0.1"
                    :icon="['fas', 'fa-wifi']"
                    :maxlength="30"
                    @change="$emit('updateItem')"
                />
                <FormInput
                    id="db_port"
                    v-model="activeItem.db_port"
                    class="col-6 col-md-2"
                    label="Port"
                    placeholder="3306"
                    type="number"
                    :icon="['fas', 'fa-wifi']"
                    :min="1"
                    :max="65535"
                    @change="$emit('updateItem')"
                />
                <FormInput
                    id="db_username"
                    v-model="activeItem.db_username"
                    class="col-6 col-md-3"
                    label="Username"
                    tooltip="Use a read-only user whitelisted only for this web server's IP address."
                    :icon="['fas', 'fa-user']"
                    :maxlength="20"
                    @change="$emit('updateItem')"
                />
                <FormInput
                    id="db_password"
                    v-model="activeItem.db_password"
                    class="col-md-3"
                    label="Password"
                    tooltip="This password is stored in cleartext (insecure)."
                    type="password"
                    :icon="['fas', 'fa-key']"
                    :maxlength="50"
                    @change="$emit('updateItem')"
                />
                <FormInput
                    id="db_darkrp_database"
                    v-model="activeItem.db_darkrp_database"
                    class="col-md-3"
                    placeholder="optional"
                    tooltip="DarkRP wallet database."
                    label="DarkRP database"
                    :icon="['fas', 'fa-database']"
                    :maxlength="20"
                    @change="$emit('updateItem')"
                />
                <FormInput
                    id="db_pointshop_database"
                    v-model="activeItem.db_pointshop_database"
                    class="col-md-3"
                    placeholder="optional"
                    tooltip="Pointshop points database."
                    label="Pointshop database"
                    :icon="['fas', 'fa-database']"
                    :maxlength="20"
                    @change="$emit('updateItem')"
                />

                <FormInput
                    id="db_pointshop2_database"
                    v-model="activeItem.db_pointshop2_database"
                    class="col-md-3"
                    label="Pointshop 2 database"
                    placeholder="optional"
                    tooltip="Pointshop 2 & LibK database."
                    :icon="['fas', 'fa-database']"
                    :maxlength="20"
                    @change="$emit('updateItem')"
                />
                <h5 class="title">Preview</h5>
                <div class="mb-3">
                    <BaseLabel
                        label='Loading URL <a target="_blank" href="https://wiki.facepunch.com/gmod/Loading_URL">(wiki)</a>'
                        :icon="['fas', 'fa-link']"
                    />
                    <BaseInputGroup>
                        <BaseInput
                            readonly
                            onclick="this.select()"
                            :value='`sv_loadingurl "${loadingUrl}${activeItem.id}?steamid=%s"`'
                        />
                        <a
                            class="btn btn-primary"
                            target="_blank"
                            :href="`${loadingUrl}${activeItem.id}?steamid=${steamid}`"
                        >
                            <BaseIcon :icon="['fas', 'fa-eye']" />
                            Preview
                        </a>
                    </BaseInputGroup>
                </div>
            </div>
        </div>
    </BaseManager>
</template>

<script>
export default {
    props: {
        loadingUrl: String,
        steamid: String,
    },
    data () {
        return {
            items: null,
            activeItem: null,
        };
    },
};
</script>
