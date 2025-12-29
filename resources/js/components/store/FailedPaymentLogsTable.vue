<template>
  <div>
    <IconInput name="failed_payment_logs_table_processor_id" v-model="filter_id" :icon="['fas', 'fa-receipt']" placeholder="Processor ID" @change="getData()" />
    <BaseTable
      :columns="['Processor', 'Processor ID', 'Message', 'Timestamp']"
      :data="data"
      :is-loading="isLoading"
    >
      <tr slot="data" v-for="item in data" :key="item.id">
        <td>
          <span v-if="paymentProcessors[item.processor]"><i class="me-1" :class="paymentProcessors[item.processor].icon" v-if="paymentProcessors[item.processor].icon" />{{ paymentProcessors[item.processor].name }}</span>
          <span v-else>{{ item.processor }}</span>
        </td>
        <td>
          <a target="_blank" :href="paymentProcessors[item.processor].payment_dashboard_url.replace('%s', item.processor_id)" v-if="paymentProcessors[item.processor] && paymentProcessors[item.processor].payment_dashboard_url">{{ item.processor_id }}</a>
          <span v-else>{{ item.processor_id }}</span>
        </td>
        <td>{{ item.message }}</td>
        <td>{{ item.timestamp | moment("MMMM Do YYYY") }}</td>
      </tr>
    </BaseTable>
    <BasePagination :total-rows="totalRows" v-model="currentPage" :per-page="perPage" @change="getData" />
  </div>
</template>

<script>
  export default {
    data() {
      return {
        data: {},
        filter_id: null,
        currentPage: 1,
        perPage: 10,
        totalRows: null,
        paymentProcessors: globalThis.store.paymentProcessors,
        isLoading: true,
      }
    },
    methods: {
      getData: function (targetPage = 1) {
        this.isLoading = true;
        this.$http.get('/api/store/failedpaymentlogs', { params: { targetPage, perPage: this.perPage, filter_id: this.filter_id } }).then(res => {
          this.data = res.data.data,
          this.currentPage = res.data.current_page,
          this.totalRows = res.data.total,
          this.isLoading = false;
        });
      }
    },
    beforeMount() {
      this.getData();
    }
  }
</script>
