<template>
    <div class="btn-group">
        <BaseButton
            :class-modifiers="state === 'deny' ? 'btn-danger' : null"
            :disabled="disabled"
            :icon="['fas', 'fa-times']"
            @click="$emit('switch', 'deny')"
        />
        <BaseButton
            :class-modifiers="state == null ? 'btn-secondary' : null"
            :disabled="disabled"
            :icon="['fas', 'fa-slash']"
            @click="$emit('switch', 'inherit')"
        />
        <BaseButton
            :class-modifiers="state === 'allow' ? 'btn-success' : null"
            :disabled="disabled"
            :icon="['fas', 'fa-check']"
            @click="$emit('switch', 'allow')"
        />
    </div>
</template>

<script>
export default {
    props: {
        disabled: Boolean,
        state: String,
    },
};
</script>
