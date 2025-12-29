<!--
This file incorporates work covered by the following copyright and permission notice:

  Copyright (c) 2019 by Lay (https://codepen.io/Brownsugar/pen/NaGPKy)

  Permission is hereby granted, free of charge, to any person obtaining a copy of this software and associated documentation files (the "Software"), to deal in the Software without restriction, including without limitation the rights to use, copy, modify, merge, publish, distribute, sublicense, and/or sell copies of the Software, and to permit persons to whom the Software is furnished to do so, subject to the following conditions:

  The above copyright notice and this permission notice shall be included in all copies or substantial portions of the Software.

  THE SOFTWARE IS PROVIDED "AS IS", WITHOUT WARRANTY OF ANY KIND, EXPRESS OR IMPLIED, INCLUDING BUT NOT LIMITED TO THE WARRANTIES OF MERCHANTABILITY, FITNESS FOR A PARTICULAR PURPOSE AND NONINFRINGEMENT. IN NO EVENT SHALL THE AUTHORS OR COPYRIGHT HOLDERS BE LIABLE FOR ANY CLAIM, DAMAGES OR OTHER LIABILITY, WHETHER IN AN ACTION OF CONTRACT, TORT OR OTHERWISE, ARISING FROM, OUT OF OR IN CONNECTION WITH THE SOFTWARE OR THE USE OR OTHER DEALINGS IN THE SOFTWARE.
-->

<template>
    <Component
        :is="minimal ? 'span' : 'BaseInputGroup'"
        ref="colorpicker"
        class="color-picker"
    >
        <BaseInput
            v-if="!minimal"
            :value="value"
            @focus="showPicker()"
            @input="$emit('input', $event)"
        />
        <Component
            :is="minimal ? 'span' : 'BaseInputGroupText'"
            class="color-picker-container"
            :class="{ 'minimal': minimal }"
        >
            <BaseIcon
                class="cursor-pointer"
                :class="{ 'me-1': !minimal }"
                :icon="['fas', 'fa-palette']"
                :style="`color: ${value};`"
                @click="togglePicker()"
            />
            <ChromePicker
                v-if="displayPicker"
                :value="colors"
                @input="handlePickerInput"
            />
        </Component>
    </Component>
</template>

<script>
import { Chrome } from 'vue-color';

import BaseIcon from './BaseIcon.vue';
import BaseInput from './BaseInput.vue';
import BaseInputGroup from './BaseInputGroup.vue';
import BaseInputGroupText from './BaseInputGroupText.vue';

export default {
    components: {
        BaseIcon,
        BaseInput,
        BaseInputGroup,
        BaseInputGroupText,
        ChromePicker: Chrome,
    },
    props: {
        value: {
            type: String,
            default: '#007BFF',
        },
        minimal: Boolean,
    },
    data () {
        return {
            colors: {
                hex: this.color,
            },
            displayPicker: false,
        };
    },
    watch: {
        value () {
            this.updateColors(this.value);
        },
    },
    mounted () {
        this.updateColors(this.value);
    },
    methods: {
        updateColors (color) {
            this.colors = {
                hex: color,
            };
        },
        showPicker () {
            document.addEventListener('click', this.documentClick);
            this.displayPicker = true;
        },
        hidePicker () {
            document.removeEventListener('click', this.documentClick);
            this.displayPicker = false;
            this.$emit('hide-picker', this.colors.hex);
        },
        togglePicker () {
            this.displayPicker ? this.hidePicker() : this.showPicker();
        },
        handlePickerInput ({ hex }) {
            this.$emit('input', hex);
        },
        documentClick (e) {
            const el = this.minimal
                    ? this.$refs.colorpicker
                    : this.$refs.colorpicker.$el,
                target = e.target;

            if (el !== target && !el.contains(target)) this.hidePicker();
        },
    },
};
</script>

<style scoped>
.vc-chrome {
    position: absolute;
    z-index: 9;
}

.color-picker-container:not(.minimal) .vc-chrome {
    top: 39px;
    right: 0;
}
</style>
