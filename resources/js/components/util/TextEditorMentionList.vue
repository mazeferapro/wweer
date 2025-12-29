<!--
Adapted from https://github.com/ueberdosis/tiptap/blob/4474d056daf9280ebb10b31f98bb000e953132e5/demos/src/Nodes/Mention/Vue/MentionList.vue

This file incorporates work covered by the following copyright and permission notice:

  Copyright (c) 2023, Tiptap GmbH

  Permission is hereby granted, free of charge, to any person obtaining a copy
  of this software and associated documentation files (the "Software"), to deal
  in the Software without restriction, including without limitation the rights
  to use, copy, modify, merge, publish, distribute, sublicense, and/or sell
  copies of the Software, and to permit persons to whom the Software is
  furnished to do so, subject to the following conditions:

  The above copyright notice and this permission notice shall be included in all
  copies or substantial portions of the Software.

  THE SOFTWARE IS PROVIDED "AS IS", WITHOUT WARRANTY OF ANY KIND, EXPRESS OR
  IMPLIED, INCLUDING BUT NOT LIMITED TO THE WARRANTIES OF MERCHANTABILITY,
  FITNESS FOR A PARTICULAR PURPOSE AND NONINFRINGEMENT. IN NO EVENT SHALL THE
  AUTHORS OR COPYRIGHT HOLDERS BE LIABLE FOR ANY CLAIM, DAMAGES OR OTHER
  LIABILITY, WHETHER IN AN ACTION OF CONTRACT, TORT OR OTHERWISE, ARISING FROM,
  OUT OF OR IN CONNECTION WITH THE SOFTWARE OR THE USE OR OTHER DEALINGS IN THE
  SOFTWARE.
-->

<template>
    <ul class="mention-list-items form-control" role="listbox">
        <template v-if="items.length">
            <li
                v-for="(item, index) in items"
                :key="index"
                class="mention-list-item"
                role="option"
                :aria-selected="index === selectedIndex"
                @click="selectItem(index)"
            >
                <img
                    v-if="item.img"
                    class="avism me-1"
                    onerror="this.onerror=null; this.src='/img/avatar.svg'"
                    :src="item.img"
                >
                {{ item.label }}
            </li>
        </template>
        <div v-else class="mention-list-item">
            No result
        </div>
    </ul>
</template>

<script>
export default {
    props: {
        items: {
            type: Array,
            required: true,
        },
        command: {
            type: Function,
            required: true,
        },
    },
    data () {
        return {
            selectedIndex: 0,
        };
    },
    watch: {
        items () {
            this.selectedIndex = 0;
        },
    },
    methods: {
        onKeyDown ({ event }) {
            if (event.key === 'ArrowUp') {
                this.upHandler();
                return true;
            }

            if (event.key === 'ArrowDown') {
                this.downHandler();
                return true;
            }

            if (event.key === 'Enter') {
                this.enterHandler();
                return true;
            }

            return false;
        },
        upHandler () {
            this.selectedIndex =
                (this.selectedIndex + this.items.length - 1) %
                this.items.length;
        },
        downHandler () {
            this.selectedIndex = (this.selectedIndex + 1) % this.items.length;
        },
        enterHandler () {
            this.selectItem(this.selectedIndex);
        },
        selectItem (index) {
            const item = this.items[index];

            if (item) this.command(item);
        },
    },
};
</script>
