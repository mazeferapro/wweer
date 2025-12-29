<template>
    <label v-if="label" class="form-label text-nowrap" :for="id">
        <BaseIcon v-if="icon" :icon="icon" />
        <span class="text-wrap">
            <span
                v-for="item in extractAllowedElements(label)"
                :key="(id ?? '').concat(item.href ?? item.value)"
            >
                <span v-if="item.type === 'text'">{{ item.value }}</span>
                <br v-else-if="item.type === 'break'">
                <BaseAnchor v-else-if="item.type === 'url'" :href="item.href">{{
                    item.value
                }}</BaseAnchor>
            </span>
        </span>
        <BaseTooltip v-if="tooltip" class="ms-1" :text="tooltip" />
    </label>
</template>

<script>
export default {
    props: {
        icon: [Array, String],
        id: String,
        label: String,
        tooltip: String,
    },
    methods: {
        extractAllowedElements (input) {
            const regex = /[^<]+|<br>|<a\s+.*?href="([^"]*)"[^>]*>([^<]+)<\/a>/g;
            const result = [];

            for (const [value, href, anchorText] of input.matchAll(regex))
                result.push(
                    value === '<br>'
                        ? { type: 'break' }
                        : anchorText
                            ? { type: 'url', href, value: anchorText }
                            : { type: 'text', value }
                );

            return result;
        },
    },
};
</script>
