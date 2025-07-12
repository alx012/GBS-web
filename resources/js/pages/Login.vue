<script setup>
import { ref, watch, defineProps } from 'vue'
import { useI18n } from 'vue-i18n'
import Index from './Index.vue'

const { t: $t } = useI18n()

const props = defineProps({
    errorMessage: {
        type: String,
        default: ''
    },
})

const dialog = ref(false)
watch(() => dialog.value, () => {
    account.value = ''
    password.value = ''
    visible.value = false
})

const form = ref()

const account = ref('')
const password = ref('')
const visible = ref(false)
const rememberMe = ref(false)

const rules = ref({
    account: [
        v => !!v || $t('$vuetify.rules.required'),
        v => (v && v.length >= 3) || $t('$vuetify.rules.minLength', 3),
        v => /^(([^<>()[\]\\.,;:\s@']+(\.[^<>()\[\]\\.,;:\s@']+)*)|('.+'))@((\[[0-9]{1,3}\.[0-9]{1,3}\.[0-9]{1,3}\.[0-9]{1,3}\])|(([a-zA-Z\-0-9]+\.)+[a-zA-Z]{2,}))$/.test(v) || $t('$vuetify.rules.email'),
    ],
    password: [
        v => !!v || $t('$vuetify.rules.required'),
        v => (v && v.length >= 8) || $t('$vuetify.rules.minLength', 8)
    ]
})

async function submitForm() {
    const { valid } = await form.value.validate()

    if (valid) {
        form.value.submit()
    }
}
</script>

<template>
    <Index>
        <v-container fluid class="h-100 d-flex">
            <v-card class="ma-auto pa-12 pb-8" width="448" elevation="8" rounded="lg">
                <v-form ref="form" method="post" action="/login" @submit.prevent="submitForm">
                    <slot name="default"></slot>
                    <div class="text-subtitle-1 text-medium-emphasis">{{ $t('account') }}</div>

                    <v-text-field v-model="account" name="email" :rules="rules.account" density="compact"
                        :placeholder="$t('accountPlaceholder')" prepend-inner-icon="mdi-email-outline" type="email"
                        variant="outlined"></v-text-field>

                    <div class="text-subtitle-1 text-medium-emphasis d-flex align-center justify-space-between">
                        {{ $t('password') }}

                        <a class="text-caption text-decoration-none text-primary" href="#" rel="noopener noreferrer"
                            target="_blank">
                            {{ $t('forgotPassword') }}?</a>
                    </div>

                    <v-text-field v-model="password" name="password" :rules="rules.password" class="mb-12"
                        :append-inner-icon="visible ? 'mdi-eye-off' : 'mdi-eye'" :type="visible ? 'text' : 'password'"
                        density="compact" :placeholder="$t('passwordPlaceholder')" prepend-inner-icon="mdi-lock-outline"
                        variant="outlined" @click:append-inner="visible = !visible"></v-text-field>

                    <v-checkbox v-model="rememberMe" name="remember" :label="$t('rememberMe')"></v-checkbox>

                    <v-btn class="mb-8" color="primary" size="large" variant="tonal" block @click="submitForm">
                        {{ $t('login') }}
                    </v-btn>

                    <slot name="error" :errorMessage="$t(errorMessage)"></slot>

                    <v-card-text class="text-center">
                        <a class="text-primary text-decoration-none" href="/register" rel="noopener noreferrer">
                            {{ $t('registerNow') }} <v-icon icon="mdi-chevron-right"></v-icon>
                        </a>
                    </v-card-text>
                </v-form>
            </v-card>
        </v-container>
    </Index>
</template>
