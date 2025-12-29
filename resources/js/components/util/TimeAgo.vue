<template>
    <span>{{ formattedTime }}</span>
</template>

<script>
import moment from 'moment';

export default {
    props: {
        datetime: String,
        updateIntervalInSeconds: {
            type: Number,
            default: 60,
        },
    },
    data: function () {
        return {
            referenceTime: null,
            referenceUpdateTimer: null,
        };
    },
    computed: {
        formattedTime: function () {
            return moment(this.datetime).from(this.referenceTime);
        },
    },
    created () {
        this.updateReferenceTime();
        this.referenceUpdateTimer = setInterval(
            () => this.updateReferenceTime(),
            1000 * this.updateIntervalInSeconds
        );
    },
    beforeDestroy () {
        clearInterval(this.referenceUpdateTimer);
    },
    methods: {
        updateReferenceTime: function () {
            this.referenceTime = moment();
        },
    },
};
</script>
