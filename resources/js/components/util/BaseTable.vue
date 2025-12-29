<template>
    <div class="table-responsive mb-3">
        <table class="table table-bordered table-striped table-custom text-nowrap align-middle">
            <thead>
                <tr>
                    <th v-for="col in columns" :key="col" scope="col">{{ col | lang }}</th>
                </tr>
            </thead>
            <tbody v-if="!isLoading && dataLength > 0">
                <slot name="data">
                    <tr v-for="(row, rowIndex) in data" :key="rowIndex">
                        <td v-for="(col, colIndex) in row" :key="colIndex">{{ col }}</td>
                    </tr>
                </slot>
            </tbody>
            <tbody v-else-if="!isLoading && dataLength === 0">
                <tr>
                    <td class="text-center" :colspan="columns.length">
                        <span>{{ fallbackText | lang }}</span>
                    </td>
                </tr>
            </tbody>
            <tbody v-else>
                <slot name="placeholder">
                    <tr v-for="row in placeholderRowCount" :key="row" class="skeleton skeleton-animation-pulse">
                        <td v-for="col in columns.length" :key="col" class="text-center">
                            <div class="bone bone-type-text" :class="{ 'col-12': col == 1 }" />
                        </td>
                    </tr>
                </slot>
            </tbody>
        </table>
    </div>
</template>

<script>
export default {
    props: {
        columns: Array,
        data: {
            type: [Array, Object],
            default: () => [],
        },
        fallbackText: {
            default: 'no_records_found',
            type: String,
        },
        isLoading: Boolean,
        placeholderRowCount: {
            default: 10,
            type: Number,
        },
    },
    computed: {
        dataLength () {
            return Array.isArray(this.data)
                ? this.data.length
                : Object.keys(this.data).length;
        },
    },
};
</script>
