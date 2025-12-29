<template>
    <div class="row">
        <div class="col-12" data-aos="fade-up">
            <div class="mb-3">
                <button @click="allRead" class="btn btn-outline-custom"><i class="fas fa-eye me-1"></i>{{ 'mark_all_read_btn'|lang }}</button>
                <button @click="webPushToggle" class="btn btn-outline-custom" v-if="webPushSupported">
                    <i class="fas fa-bullhorn me-1"></i>{{ (webPushSubscribed ? 'web_push_unsubscribe_btn' : 'web_push_subscribe_btn')|lang }}
                </button>
            </div>
            <div class="card">
                <div v-if="!loading" v-for="(notification, index) in notifications" :key="notification.nid">
                    <hr class="my-1" v-if="index != 0">
                    <div class="d-flex notification_content" @click="read(notification)" style="cursor: pointer">
                        <div class="p-2">
                            <h5 class="mb-0">
                                <span class="badge bg-primary" v-if="!notification.read">New</span>
                                {{ notification.message }}
                            </h5>
                            <span v-tooltip.hover.right :title="notification.timestamp">
                                <time-ago :datetime="notification.timestamp"></time-ago>
                            </span>
                        </div>
                        <div class="ms-auto py-2 me-4 align-self-center">
                            <span class="fa-2x"><i class="far fa-hand-point-left" v-if="!notification.isLoading" /><i class="fas fa-circle-notch fa-spin" v-else /></span>
                        </div>
                    </div>
                </div>
                <div v-if="loading" v-for="(n, index) in 10" :key="index">
                    <hr class="my-1" v-if="index != 0">
                    <div class="skeleton skeleton-animation-pulse col-12 p-2">
                        <div class="bone bone-type-text col-10" :class="'col-md-' + Math.round(Math.random() * (4 - 3) + 3)"></div>
                        <div class="bone bone-type-text col-3 col-md-1"></div>
                    </div>
                </div>
                <p v-if="!loading && totalRows === 0" class="align-middle text-center my-3">
                    {{ 'no_notifications'|lang }}
                </p>
            </div>
            <BasePagination :total-rows="totalRows" v-model="currentPage" :per-page="perPage" @change="getNotifications" />
        </div>
    </div>
</template>

<script>
export default {
    props: {
        vapidPublicKey: String
    },
    data() {
        return {
            notifications: {},
            currentPage: 1,
            perPage: 20,
            totalRows: null,
            loading: true,
            webPushSubscribed: false
        }
    },
    computed: {
        webPushSupported: function () {
            return 'serviceWorker' in navigator && 'Notification' in window && this.vapidPublicKey;
        }
    },
    methods: {
        getNotifications: function (targetPage = 1) {
            this.loading = true
            this.$http.get(`/api/notifications?targetPage=${targetPage}&perPage=${this.perPage}`).then(res => {
                this.notifications = Object.keys(res.data.data).length > 0 ? res.data.data : {};
                this.currentPage = res.data.current_page
                this.totalRows = res.data.total
                this.loading = false
            });
        },
        read(notification) {
            Vue.set(notification, 'isLoading', true)
            this.$http.post(`/api/notifications/read?nid=${notification.nid}`).then(res => window.location = notification.url);
        },
        allRead() {
            this.$http.post('/api/notifications/read').then(res => this.getNotifications(this.currentPage));
        },
        urlBase64ToUint8Array(base64String) {
            const padding = '='.repeat((4 - base64String.length % 4) % 4);
            const base64 = (base64String + padding)
                .replace(/\-/g, '+')
                .replace(/_/g, '/');
            const rawData = window.atob(base64);
            return Uint8Array.from([...rawData].map((char) => char.charCodeAt(0)));
        },
        webPushToggle() {
            if (!this.webPushSupported) return;

            if (this.webPushSubscribed) {
                return navigator.serviceWorker.getRegistration().then(registration => {
                    registration.pushManager.getSubscription().then(subscription => {
                        this.$http.delete('/api/notifications/subscriptions', { data : { endpoint: subscription.endpoint } })
                            .then(res => subscription.unsubscribe().then(res => this.webPushSubscribed = false));
                    });
                });
            }

            Notification.requestPermission().then(permission => {
                if (permission !== "granted") return;

                navigator.serviceWorker
                    .register('/sw.js')
                    .then(registration => {
                        navigator.serviceWorker.ready.then(registration => {
                            registration.pushManager.subscribe({
                                userVisibleOnly: true,
                                applicationServerKey: this.urlBase64ToUint8Array(this.vapidPublicKey)
                            }).then(subscription => {
                                let auth = btoa(String.fromCharCode.apply(null, new Uint8Array(subscription.getKey('auth'))));
                                let p256dh = btoa(String.fromCharCode.apply(null, new Uint8Array(subscription.getKey('p256dh'))));
                                this.$http.post('/api/notifications/subscriptions', { endpoint: subscription.endpoint, auth: auth, p256dh: p256dh })
                                    .then(res => this.webPushSubscribed = true);
                            });
                        });
                    });
                });
            }
    },
    beforeMount() {
        this.getNotifications();

        navigator.serviceWorker.getRegistration().then(registration => {
            if (typeof registration === 'undefined') return;
            registration.pushManager.getSubscription().then(subscription => {
                this.webPushSubscribed = subscription !== null;
            });
        });
    }
}
</script>
