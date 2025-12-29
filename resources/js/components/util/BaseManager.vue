<template>
    <div class="card">
        <div class="d-flex nav-wrap">
            <div :class="{ 'col-6': sidenav, 'col-2': !sidenav }" class="sidenav col-md-2 bg-darken p-3">
                <p class="title d-flex">
                    <span class="text-nowrap">
                        <BaseIcon :icon="['fas', 'fa-bars']" class="d-md-none cursor-pointer text-muted" @click="sidenav = !sidenav" />
                        <span class="ms-1">{{ title }}</span>
                    </span>
                    <span class="ms-auto">
                        <BaseIcon :icon="['fas', 'fa-plus']" class="cursor-pointer" @click="createItem" />
                    </span>
                </p>
                <Draggable
                    :value="items"
                    :options="{ disabled: !reordering }"
                    :move="canReorderItems"
                    @change="reorderItems"
                >
                    <TransitionGroup>
                        <div v-for="item in items" :key="item[primaryKey]">
                            <BadgeButton
                                :name="item[nameKey] + '' || 'Untitled'"
                                :icon="item.icon"
                                :color="item.color"
                                :active="item === activeItem"
                                @click="$emit('update:activeItem', item)"
                            />
                        </div>
                    </TransitionGroup>
                </Draggable>
            </div>
            <form
                v-if="activeItem"
                ref="form"
                :class="{ 'col-6': sidenav }"
                class="col-md-10 p-3"
            >
                <fieldset :disabled="disabled">
                    <p class="position-absolute end-0 me-3 fs-5 text-muted">#{{ activeItem[primaryKey] }}</p>
                    <slot />
                    <div class="d-flex mt-4">
                        <slot name="footer">
                            <slot name="footer-actions" />
                            <BaseButton :icon="['fas', 'fa-trash']" class="ms-auto" @click="removeItem(activeItem)">Remove</BaseButton>
                        </slot>
                    </div>
                </fieldset>
            </form>
        </div>
    </div>
</template>

<script>
import Draggable from 'vuedraggable';
import Swal from 'sweetalert2';

export default {
    components: {
        Draggable,
    },
    props: {
        model: String,
        getFilter: String,
        primaryKey: {
            type: String,
            default: 'id',
        },
        nameKey: {
            type: String,
            default: 'name',
        },
        reordering: {
            type: Boolean,
            default: true,
        },
        items: Array,
        activeItem: Object,
        title: String,
        pseudoItemCount: {
            type: Number,
            default: 0,
        },
        addItem: Function,
        addItemDefaultProperties: Object,
        addItemPostPayload: Object,
        addItemSpliceIndex: {
            type: Function,
            default: (length, pseudoItemCount) => length - pseudoItemCount,
        },
        canReorderItems: {
            type: Function,
            default: () => true,
        },
        disabled: Boolean,
    },
    data () {
        return {
            sidenav: false,
        };
    },
    computed: {
        resourceBaseUri () {
            return `/api/${this.model}s`;
        },
        resourceNameSingular () {
            return this.title.toLowerCase().replace(/s$/, '');
        },
    },
    beforeMount () {
        this.getItems();
    },
    created () {
        this.$parent.$on('updateItem', this.updateItem);
    },
    methods: {
        getItems: function () {
            this.$http.get(this.resourceBaseUri + (this.getFilter ? this.getFilter: ''))
                .then((res) => {
                    this.$emit('update:items', res.data.data);
                    this.$emit('update:activeItem', res.data.data.length > 0 ? res.data.data[0] : null);
                });
        },
        createItem: function () {
            if (typeof this.addItem !== 'undefined')
                return this.addItem();

            Swal.fire({
                title: `Create a new ${this.resourceNameSingular}`,
                input: 'text',
                inputPlaceholder: 'name',
                showCancelButton: true,
                confirmButtonText: 'Create',
                inputValidator: (value) => {
                    if (!value) return 'A name is required!';

                    const spliceIndex = this.addItemSpliceIndex(this.items.length, this.pseudoItemCount);
                    const order =
                        this.items.length > this.pseudoItemCount
                            ? this.items[spliceIndex - 1].order + 1
                            : 1;

                    this.$http
                        .post(this.resourceBaseUri, {
                            ...this.addItemPostPayload,
                            name: value,
                            order: order,
                        })
                        .then((res) => {
                            let newItems = this.items.slice(0);
                            newItems.splice(spliceIndex, 0, { ...this.addItemDefaultProperties, ...res.data.data });
                            this.$emit('update:items', newItems);
                            this.$nextTick(() => this.$emit('update:activeItem', this.items[spliceIndex]));
                        });
                },
            });
        },
        updateItem: function (item = this.activeItem) {
            if (!this.$refs.form.reportValidity())
                return;

            this.$http.put(`${this.resourceBaseUri}/${item[this.primaryKey]}`, item);
        },
        removeItem: function (item = this.activeItem) {
            Swal.fire({
                title: 'Confirm removal',
                text: `Are you sure you want to remove this ${this.resourceNameSingular}?`,
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                confirmButtonText: 'Remove',
            }).then(({ value }) => {
                if (!value)
                    return;

                this.$http.delete(`${this.resourceBaseUri}/${item[this.primaryKey]}`)
                    .then(() => this.getItems());
            });
        },
        reorderItems: function ({ moved: { newIndex, oldIndex } }) {
            let reorderedItems = [...this.items],
                order = {};

            const movedItem = reorderedItems.splice(oldIndex, 1)[0];
            reorderedItems.splice(newIndex, 0, movedItem);

            const [startIndex, endIndex] =
                oldIndex > newIndex
                    ? [newIndex, oldIndex]
                    : [oldIndex, newIndex];

            let ordinal = this.items[startIndex].order;

            for (let i = startIndex; i <= endIndex; i++, ordinal++) {
                reorderedItems[i].order = ordinal;
                order[reorderedItems[i][this.primaryKey]] = ordinal;
            }

            this.$emit('update:items', reorderedItems);
            this.$http.post(`${this.resourceBaseUri}/order`, { order });
        },
    },
};
</script>

<style>
.sidenav {
    transition: 0.25s;
    overflow: hidden;
}
</style>
