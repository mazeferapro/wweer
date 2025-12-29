<template>
    <BaseCard header="Revenue by month">
        <FormSelect v-model="year" label="Year" :icon="['fas', 'fa-calendar']">
            <option v-for="y in years" :key="y" :value="y">{{ y }}</option>
        </FormSelect>
        <LineChart :data="chartData" :options="chartOptions" />
    </BaseCard>
</template>

<script>
const LineChart = globalThis.VueChartJS.Line;
let year = new Date().getUTCFullYear();

export default {
    components: { LineChart },
    props: {
        borderColor: String,
    },
    data: function () {
        return {
            currency: null,
            data: [],
            year,
            years: [year],
        };
    },
    computed: {
        chartData () {
            let labels = [...Array(12).keys()].map((m) => {
                let date = new Date();
                date.setMonth(m);
                return date.toLocaleString(globalThis.translations['active'], {
                    month: 'long',
                });
            });

            return {
                labels,
                datasets: [
                    {
                        label: `Revenue (${this.currency})`,
                        data: this.data.map((cents) => cents / 100),
                        fill: true,
                        borderColor: this.borderColor,
                        lineTension: 0.2,
                    },
                ],
            };
        },
        chartOptions () {
            return {
                plugins: {
                    legend: { display: false },
                },
            };
        },
    },
    watch: {
        year (cur, prev) {
            if (Number(cur) !== Number(prev)) this.getData();
        },
    },
    beforeMount () {
        this.getData();
    },
    methods: {
        setYear: function (year) {
            this.year = year;
        },
        getData: function () {
            this.$http
                .get('/api/store/revenue', {
                    params: {
                        year: this.year,
                    },
                })
                .then(({ data: { currency, data, years } }) => {
                    this.currency = currency;
                    this.data =
                        this.year in data ? Object.values(data[this.year]) : [];
                    if (years.length) {
                        this.years = years.reverse();
                        if (!years.includes(Number(this.year)))
                            this.year = this.years[0];
                    }
                });
        },
    },
};
</script>
