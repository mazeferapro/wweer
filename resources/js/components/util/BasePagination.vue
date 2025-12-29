<template>
    <ul class="pagination">
        <li class="page-item" :class="{ disabled: value == 1 || totalRows === null }"><a class="page-link" href="#" @click.prevent="navigate(value - 1)"><i class="fas fa-chevron-left align-middle"></i></a></li>
        <template v-if="totalRows !== null">
            <li class="page-item" :class="{ active: value == 1 }"><a class="page-link" href="#" @click.prevent="navigate(1)" v-if="value != 1">1</a></li>
            <li class="page-item disabled"><a class="page-link" href="#" v-if="value > 3 && lastPage > 5">...</a></li>
            <li class="page-item"><a class="page-link" href="#" @click.prevent="navigate(value - 3)" v-if="value > 4 && lastPage - value < 1">{{ value - 3 }}</a></li>
            <li class="page-item"><a class="page-link" href="#" @click.prevent="navigate(value - 2)" v-if="value > 3 && lastPage - value < 2">{{ value - 2 }}</a></li>
            <li class="page-item"><a class="page-link" href="#" @click.prevent="navigate(value - 1)" v-if="value > 2">{{ value - 1 }}</a></li>
            <li class="page-item active"><a class="page-link" href="#" @click.prevent="navigate(value)">{{ value }}</a></li>
            <li class="page-item"><a class="page-link" href="#" @click.prevent="navigate(value + 1)" v-if="lastPage > 2 && value + 1 < lastPage">{{ value + 1 }}</a></li>
            <li class="page-item"><a class="page-link" href="#" @click.prevent="navigate(value + 2)" v-if="lastPage > 3 && value + 2 < lastPage && value < 3">{{ value + 2 }}</a></li>
            <li class="page-item"><a class="page-link" href="#" @click.prevent="navigate(value + 3)" v-if="lastPage > 4 && value == 1">{{ value + 3 }}</a></li>
            <li class="page-item disabled"><a class="page-link" href="#" v-if="lastPage > value + 2 && lastPage > 5">...</a></li>
            <li class="page-item" :class="{ active: value == lastPage }"><a class="page-link" href="#" @click.prevent="navigate(lastPage)" v-if="value != lastPage">{{ lastPage }}</a></li>
        </template>
        <template v-else>
            <li class="page-item disabled">
                <a class="page-link d-flex skeleton skeleton-animation-pulse align-items-center">
                    <span class="bone bone-type-text my-0" style="width: 8em" />
                    <span>&ZeroWidthSpace;</span>
                </a>
            </li>
        </template>
        <li class="page-item" :class="{ disabled: value == lastPage || totalRows === null }"><a class="page-link" href="#" @click.prevent="navigate(value + 1)"><i class="fas fa-chevron-right align-middle"></i></a></li>
    </ul>
</template>

<script>
export default {
    props: {
        value: Number,
        totalRows: Number,
        perPage: Number,
    },
    computed: {
        lastPage() {
            return Math.ceil(this.totalRows / this.perPage) || 1;
        }
    },
    methods: {
        navigate(value) {
            this.$emit('input', value)
            this.$emit('change', value)
        }
    }
};
</script>
