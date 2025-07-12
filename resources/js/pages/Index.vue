<script setup>
import App from '../layouts/App.vue'
import { useI18n } from 'vue-i18n'
import { defineProps } from 'vue'

const props = defineProps({
    successMessage: {
        type: String,
        default: ''
    },
})

const { t: $t } = useI18n()
</script>

<template>
    <App>
        <v-container fluid class="ma-0 pa-0 h-100">
            <v-img src="/background.jpeg" cover>
                <slot name="default" :successMessage="$t(successMessage)"></slot>
            </v-img>
        </v-container>
    </App>
</template>
