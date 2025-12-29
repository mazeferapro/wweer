<template>
    <BaseCard header="Remote console" :header-icon="['fas', 'fa-terminal', 'me-2']">
        <BaseInputGroup>
            <BaseInput name="command" :max="128" required v-model="command" @keyup.enter="sendCommand()" />
            <BaseButton :icon="sendIcon" @click="sendCommand()" />
        </BaseInputGroup>
        <code>{{ response }}</code>
    </BaseCard>
</template>

<script>
export default {
    props: {
        server: Object
    },
    computed: {
        sendIcon: function() {
            var icon
            switch (this.status) {
                case 'loading':
                    icon = 'fas fa-sync-alt fa-spin'
                    break;
                case 'success':
                    icon = 'fas fa-check'
                    break;
                case 'failure':
                    icon = 'fas fa-times'
                    break;
                default:
                    icon = 'fas fa-paper-plane'
            }
            return icon
        }
    },
    data() {
        return {
           command: '',
           response: null,
           status: 'idle'
        }
    },
    methods: {
        sendCommand: function() {
            this.message = null
            this.status = 'loading'
            this.$http.post(`/api/servers/${this.server.id}/rcon?command=${this.command}`)
                .then((response) => {
                    this.status = response.data.success ? 'success' : 'failure'
                    this.response = response.data.data
                })
                .catch(error => {
                    this.status = 'failure'
                    console.error(error)
                })
        }
    }
}
</script>
