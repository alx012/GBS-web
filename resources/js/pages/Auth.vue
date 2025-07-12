<script setup>
import { ref, computed, onMounted, onUnmounted } from 'vue'
import { useI18n } from 'vue-i18n'
import { useAuthStore } from '../../stores/auth'
import { useAuthWatcher } from '../../stores/authUtils'

const { t: $t } = useI18n()
const authStore = useAuthStore()
const { watchAuthChanges } = useAuthWatcher()

const showError = ref(false)
const showSuccess = ref(false)
const errorMessage = ref('')
const successMessage = ref('')
const authEvents = ref([])
const unsubscribe = ref(null)

const authStatusText = computed(() => {
    if (authStore.isLoading) {
        return $t('checkingAuthStatus')
    }
    return authStore.isLoggedIn
        ? `${$t('welcome')}, ${authStore.userName}!`
        : $t('pleaseLoginToContinue')
})

const lastCheckTime = computed(() => {
    if (!authStore.lastAuthCheck) return $t('neverChecked')
    return new Date(authStore.lastAuthCheck).toLocaleString('zh-TW')
})

onMounted(async () => {
    try {
        await authStore.initAuth()

        // 監聽認證狀態變化
        unsubscribe.value = watchAuthChanges((authChange) => {
            const message = authChange.type === 'login'
                ? `${$t('user')} ${authChange.user?.name} ${$t('loggedIn')}`
                : $t('userLoggedOut')

            addAuthEvent(authChange.type, message)
        })

        // 初始事件
        if (authStore.isLoggedIn) {
            addAuthEvent('login', $t('detectedLoggedInStatus'))
        }
    } catch (err) {
        console.error('初始化認證失敗:', err)
    }
})

onUnmounted(() => {
    if (unsubscribe.value) {
        unsubscribe.value()
    }
})

const showMessage = (message, type = 'error') => {
    if (type === 'error') {
        errorMessage.value = message
        showError.value = true
    } else {
        successMessage.value = message
        showSuccess.value = true
    }
}

const handleLogout = async () => {
    try {
        await authStore.logout()
        showMessage($t('logoutSuccessful'), 'success')
        addAuthEvent('logout', $t('userLoggedOutSuccessfully'))
        window.location.reload()
    } catch (err) {
        showMessage(err.message || $t('logoutFailed'), 'error')
    }
}

const manualCheck = async () => {
    try {
        await authStore.checkAuthStatus()
        addAuthEvent('check', $t('manualAuthCheck'))
    } catch (error) {
        console.error('手動檢查失敗:', error)
    }
}

const addAuthEvent = (type, message) => {
    authEvents.value.unshift({
        type,
        message,
        time: new Date().toLocaleTimeString('zh-TW')
    })

    if (authEvents.value.length > 10) {
        authEvents.value = authEvents.value.slice(0, 10)
    }
}
</script>

<template>
    <v-container>
        <v-row justify="center">
            <v-col cols="12" md="8">
                <v-card class="mb-4">
                    <v-card-title class="text-h5">
                        {{ $t('userProfile') }}
                    </v-card-title>

                    <v-card-text>
                        <v-alert :type="authStore.isLoggedIn ? 'success' : 'warning'" :text="authStatusText"
                            class="mb-4"></v-alert>

                        <v-list>
                            <v-list-item>
                                <template #prepend>
                                    <v-icon>mdi-account</v-icon>
                                </template>
                                <v-list-item-title>{{ $t('name') }}</v-list-item-title>
                                <v-list-item-subtitle>{{ authStore.userName }}</v-list-item-subtitle>
                            </v-list-item>

                            <v-list-item>
                                <template #prepend>
                                    <v-icon>mdi-email</v-icon>
                                </template>
                                <v-list-item-title>{{ $t('email') }}</v-list-item-title>
                                <v-list-item-subtitle>{{ authStore.userEmail }}</v-list-item-subtitle>
                            </v-list-item>

                            <v-list-item>
                                <template #prepend>
                                    <v-icon :color="authStore.isLoggedIn ? 'success' : 'error'">
                                        {{ authStore.isLoggedIn ? 'mdi-check-circle' : 'mdi-alert-circle' }}
                                    </v-icon>
                                </template>
                                <v-list-item-title>{{ $t('authStatus') }}</v-list-item-title>
                                <v-list-item-subtitle>
                                    {{ authStore.isLoggedIn ? $t('loggedIn') : $t('notLoggedIn') }}
                                </v-list-item-subtitle>
                            </v-list-item>

                            <v-list-item>
                                <template #prepend>
                                    <v-icon>mdi-clock</v-icon>
                                </template>
                                <v-list-item-title>{{ $t('lastCheckTime') }}</v-list-item-title>
                                <v-list-item-subtitle>
                                    {{ lastCheckTime }}
                                </v-list-item-subtitle>
                            </v-list-item>
                        </v-list>
                    </v-card-text>

                    <v-card-actions>
                        <v-btn @click="manualCheck" :loading="authStore.isLoading" prepend-icon="mdi-refresh">
                            {{ $t('manualAuthCheck') }}
                        </v-btn>

                        <v-spacer></v-spacer>

                        <v-btn color="error" @click="handleLogout" :loading="authStore.isLoading"
                            prepend-icon="mdi-logout">
                            {{ $t('logout') }}
                        </v-btn>
                    </v-card-actions>
                </v-card>

                <!-- 認證事件日誌 -->
                <v-card v-if="authEvents.length > 0">
                    <v-card-title>{{ $t('authEventLog') }}</v-card-title>
                    <v-card-text>
                        <v-timeline density="compact">
                            <v-timeline-item v-for="(event, index) in authEvents" :key="index"
                                :dot-color="event.type === 'login' ? 'success' : 'blue'" size="small">
                                <template #opposite>
                                    <span class="text-caption">{{ event.time }}</span>
                                </template>
                                <div>
                                    <strong>
                                        {{ event.type === 'login' ? $t('login') :
                                            event.type === 'logout' ? $t('logout') :
                                                $t('check') }}
                                    </strong>
                                    <br>
                                    <span class="text-caption">{{ event.message }}</span>
                                </div>
                            </v-timeline-item>
                        </v-timeline>
                    </v-card-text>
                </v-card>
            </v-col>
        </v-row>

        <v-snackbar v-model="showError" color="error" timeout="5000">
            {{ errorMessage }}
            <template #actions>
                <v-btn @click="showError = false">{{ $t('close') }}</v-btn>
            </template>
        </v-snackbar>

        <v-snackbar v-model="showSuccess" color="success" timeout="3000">
            {{ successMessage }}
        </v-snackbar>
    </v-container>
</template>
