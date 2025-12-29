<template>
    <form @submit.prevent="adjustBalance">
        <BaseLabel label="Credits balance" :icon="['fas', 'fa-coins']" />
        <BaseInputGroup>
            <BaseInput
                v-model="balance"
                readonly
                :placeholder="'credits' | lang"
            />
            <BaseInput v-model="amount" type="number" placeholder="amount" />
            <BaseInput v-model="reason" placeholder="reason" />
            <BaseButton
                type="submit"
                :icon="['fas', 'fa-money-bill-transfer']"
                :disabled="!amount || loading"
            >
                Adjust
            </BaseButton>
        </BaseInputGroup>
    </form>
</template>

<script>
import Swal from 'sweetalert2';

export default {
    props: {
        user: Object,
    },
    data () {
        return {
            balance: this.user.credits ? this.user.credits.balance : null,
            amount: null,
            reason: null,
            loading: false,
        };
    },
    methods: {
        adjustBalance: function () {
            this.loading = true;

            this.$http
                .put(`/api/users/${this.user.id}/credits`, {
                    amount: this.amount,
                    reason: this.reason,
                })
                .then(({ data: { balance } }) => {
                    this.balance = balance;
                    this.amount = null;
                    this.reason = null;

                    Swal.fire({
                        icon: 'success',
                        title: 'Credits updated',
                        showConfirmButton: false,
                        timer: 1000,
                    });
                })
                .finally(() => (this.loading = false));
        },
    },
};
</script>
