<script setup>
import { ref, watch } from 'vue'
import { useI18n } from 'vue-i18n'
import Index from './Index.vue'

const { t: $t } = useI18n()

const dialog = ref(false)
watch(() => dialog.value, () => {
    account.value = ''
    password.value = ''
    visible.value = false
})

const form = ref()

const name = ref('')
const account = ref('')
const password = ref('')
const confirmPassword = ref('')
const visible = ref(false)
const confirmVisible = ref(false)

const rules = ref({
    name: [
        v => !!v || $t('$vuetify.rules.required'),
        v => (v && v.length >= 2) || $t('$vuetify.rules.minLength', [2]),
        v => /^[a-zA-Z0-9_]+$/.test(v) || $t('invalidName', { name: v })
    ],
    account: [
        v => !!v || $t('$vuetify.rules.required'),
        v => (v && v.length >= 3) || $t('$vuetify.rules.minLength', [3]),
        v => /^(([^<>()[\]\\.,;:\s@']+(\.[^<>()\[\]\\.,;:\s@']+)*)|('.+'))@((\[[0-9]{1,3}\.[0-9]{1,3}\.[0-9]{1,3}\.[0-9]{1,3}\])|(([a-zA-Z\-0-9]+\.)+[a-zA-Z]{2,}))$/.test(v) || $t('$vuetify.rules.email'),
    ],
    password: [
        v => !!v || $t('$vuetify.rules.required'),
        v => (v && v.length >= 8) || $t('$vuetify.rules.minLength', [8])
    ],
    confirmPassword: [
        v => !!v || $t('$vuetify.rules.required'),
        v => v === password.value || $t('passwordsDoNotMatch')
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
                <v-form ref="form" method="post" action="/register" @submit.prevent="submitForm">
                    <slot name="default"></slot>
                    <div class="text-subtitle-1 text-medium-emphasis">{{ $t('name') }}</div>

                    <v-text-field v-model="name" name="name" :rules="rules.name" density="compact"
                        :placeholder="$t('namePlaceholder')" prepend-inner-icon="mdi-account-outline"
                        variant="outlined"></v-text-field>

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

                    <v-text-field v-model="password" name="password" :rules="rules.password"
                        :append-inner-icon="visible ? 'mdi-eye-off' : 'mdi-eye'" :type="visible ? 'text' : 'password'"
                        density="compact" :placeholder="$t('passwordPlaceholder')" prepend-inner-icon="mdi-lock-outline"
                        variant="outlined" @click:append-inner="visible = !visible"></v-text-field>

                    <div class="text-subtitle-1 text-medium-emphasis">{{ $t('confirmPassword') }}</div>

                    <v-text-field v-model="confirmPassword" name="password_confirmation" :rules="rules.confirmPassword"
                        class="mb-12" :append-inner-icon="visible ? 'mdi-eye-off' : 'mdi-eye'"
                        :type="confirmVisible ? 'text' : 'password'" density="compact"
                        :placeholder="$t('passwordPlaceholder')" prepend-inner-icon="mdi-lock-outline"
                        variant="outlined" @click:append-inner="confirmVisible = !confirmVisible"></v-text-field>

                    <v-btn class="mb-8" color="primary" size="large" variant="tonal" block @click="submitForm">
                        {{ $t('register') }}
                    </v-btn>
                    <slot name="error"></slot>
                </v-form>
            </v-card>
        </v-container>
    </Index>
</template>
