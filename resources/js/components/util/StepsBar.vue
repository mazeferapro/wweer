<template>
    <div>
        <ul class="steps-bar">
            <li
                v-for="(step, index) in steps"
                :key="step.title"
                class="border-custom"
                :class="{
                    active: stepIndex === index,
                    complete: stepIndex > index,
                }"
            >
                <p class="d-flex align-items-center">
                    <BaseIcon :icon="step.icon" />
                    <span class="d-none d-md-block ms-md-1">{{
                        step.title
                    }}</span>
                </p>
            </li>
        </ul>
    </div>
</template>

<script>
export default {
    props: {
        steps: Array,
        stepIndex: Number,
    },
};
</script>

<style lang="scss">
@use 'sass:math';

$stepSize: 1.5em;

ul.steps-bar {
    display: flex;
    align-items: center;
    list-style-position: inside;
    padding: 0;
}

.steps-bar li {
    position: relative;
    display: flex;
    flex-basis: 100%;
    flex-direction: column;
    flex-grow: 1;
    align-items: center;

    &::before {
        content: '';
        margin-bottom: 0.25em;
        border-radius: 100%;
        border: math.div($stepSize, 5) solid var(--bs-gray-400);
        width: $stepSize;
        height: $stepSize;
        background-color: var(--bs-light);
    }

    &.active::before {
        border-color: var(--bs-primary);
    }

    &.complete::before {
        content: '\f00c';
        display: flex;
        align-items: center;
        justify-content: center;
        border: 0;
        font-family: 'Font Awesome 6 Free';
        font-weight: 900;
        background-color: var(--bs-primary);
        color: var(--bs-light);
    }

    $barHeight: math.div($stepSize, 6);

    &::after {
        content: '';
        position: absolute;
        top: math.div($stepSize - $barHeight, 2);
        left: calc(50% + #{math.div($stepSize, 2)});
        width: 100%;
        height: $barHeight;
        background-color: var(--bs-gray-400);
    }

    &.complete::after {
        background-color: var(--bs-primary);
    }

    &:last-child::after {
        content: none;
    }
}
</style>
