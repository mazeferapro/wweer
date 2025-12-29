<template>
    <div>
        <IconInput v-model="filter" :icon="['fas', 'fa-filter']" placeholder="Filter by user name, model name, model ID or data" @change="getData()" />
        <BaseTable
            :columns="['Author', 'Model ID', 'Model type', 'Model user', 'Event', 'Timestamp', 'Data']"
            :data="data"
            :is-loading="isLoading"
        >
            <template v-for="item in data">
                <tr slot="data" :key="item.id">
                    <td>
                        <UserInfo :id="item.user.id" :name="item.user.name" :avatar="item.user.avatar" :color="item.user.role ? item.user.role.color : ''" v-if="item.user" />
                    </td>
                    <td>{{ item.auditable_id }}</td>
                    <td><code>{{ item.auditable_type }}</code></td>
                    <td>
                        <UserInfo :id="item.auditable_user.id" :name="item.auditable_user.name" :avatar="item.auditable_user.avatar" :color="item.auditable_user.role ? item.auditable_user.role.color : ''" v-if="item.auditable_user" />
                    </td>
                    <td class="text-capitalize">{{ item.event }}</td>
                    <td>{{ item.created_at | moment("MMMM Do YYYY HH:mm:ss") }}</td>
                    <td class="text-center">
                        <CollapseToggle
                            v-if="item.old !== null || item.new !== null"
                            :target="`#audit-data-${item.id}`"
                        />
                    </td>
                </tr>
                <tr slot="data" :key="'audit-color-' + item.id"></tr>
                <tr slot="data" :key="'audit-data-' + item.id">
                    <td colspan="7" class="p-0">
                        <div class="collapse text-wrap text-break p-2 " :id="'audit-data-' + item.id">
                            <div class="d-flex justify-content-around gap-4">
                                <code>{{ item.attributes_original }}</code>
                                <code style="color: lime">{{ item.attributes }}</code>
                            </div>
                        </div>
                    </td>
                </tr>
            </template>
        </BaseTable>
        <div class="d-flex flex-wrap">
            <BasePagination :total-rows="totalRows" v-model="currentPage" :per-page="perPage" @change="getData" />
            <span class="ms-auto" v-if="canTruncate">
                <button class="btn btn-outline-custom" @click="truncateData"><i class="fas fa-trash me-1"></i>Truncate</button>
            </span>
        </div>
    </div>
</template>

<script>
export default {
    props: {
        canTruncate: Boolean,
    },
    data() {
        return {
            data: {},
            currentPage: 1,
            perPage: 10,
            totalRows: null,
            filter: null,
            isLoading: true,
        }
    },
    methods: {
        getData: function (targetPage = 1) {
            this.isLoading = true;
            this.$http.get('/api/auditlogs', { params: { targetPage, perPage: this.perPage, filter: this.filter } }).then(res => {
                this.data = res.data.data,
                this.currentPage = res.data.current_page,
                this.totalRows = res.data.total,
                this.isLoading = false;
            });
        },
        truncateData: function () {
            Swal.fire({
                title: 'Truncate audit logs',
                text: 'Are you sure you want to truncate the audit logs?',
                icon: 'question',
                showCancelButton: true,
                confirmButtonText: 'Yes'
            }).then((result) => {
                if (result.value) this.$http.delete('/api/auditlogs').then(res => {
                    this.getData();
                    Swal.fire({ icon: 'success', title: 'Audit logs truncated', showConfirmButton: false, timer: 1000 });
                });
            });
        }
    },
    beforeMount() {
        this.getData();
    }
}
</script>
