<script setup>
import { useLanguageStore } from '../../stores/i18n'
import { useAuthStore } from '../../stores/auth'
import { useBuildingsStore } from '../../stores/buildings'
import { computed, ref } from 'vue'
import { useI18n } from 'vue-i18n'

const { t: $t } = useI18n()

const languageStore = useLanguageStore()
const authStore = useAuthStore()
const buildingsStore = useBuildingsStore()
const showUserMenu = ref(false)

const languages = [
    { title: '中文', value: 'zhHant' },
    { title: 'English', value: 'en' }
]

function changeLanguage(lang) {
    languageStore.setLocale(lang)
}

const handleLogout = async () => {
    try {
        await authStore.logout()
        showUserMenu.value = false
        window.location.href = '/'
    } catch (error) {
        console.error('登出失敗:', error)
    }
}

const systems = computed(() => {
    return [
        { title: `${$t('green')}${$t('building')}${$t('performance')}`, value: 'buildings' },
        { title: $t('urbanClimate'), value: 'urbanclimate' },
        { title: `${$t('project')}${$t('badge')}`, value: 'projectlevel' }
    ]
})

const currentProject = computed(() => buildingsStore.project)
</script>

<template>
    <v-app-bar app color="primary">
        <div class="px-4">
            <a class="font-weight-bold text-h5 text-white text-decoration-none" href="/">GreenBuildingStation</a>
        </div>

        <v-menu v-for="system in systems" :key="system.value" open-on-hover>
            <template #activator="{ props }">
                <v-btn v-bind="props" class="text-capitalize" size="large">
                    {{ system.title }}
                </v-btn>
            </template>

            <v-list>
                <v-list-item :href="`/${system.value}/create`">
                    <v-list-item-title>{{ $t('new') }} {{ $t('project') }}</v-list-item-title>
                </v-list-item>
                <v-list-item :href="`/${system.value}`">
                    <v-list-item-title>{{ $t('browse') }} {{ $t('projects') }}</v-list-item-title>
                </v-list-item>
            </v-list>
        </v-menu>

        <v-chip v-if="currentProject" size="large" color="secondary" variant="elevated">
            {{ $t('currentProject') }} <span class="font-weight-bold">：{{ currentProject.name }}</span>
        </v-chip>
        <v-chip v-else size="large" color="grey-lighten-1" variant="outlined">
            {{ $t('currentProject') }} <span class="font-weight-bold">：{{ $t('noProjectSelected') }}</span>
        </v-chip>

        <v-spacer></v-spacer>

        <div>
            <v-select v-model="$i18n.locale" class="mx-4" @update:model-value="changeLanguage($event)"
                :items="languages" density="compact" variant="outlined" hide-details></v-select>
        </div>

        <div v-if="authStore.isLoading" class="d-flex align-center mx-2">
            <v-progress-circular indeterminate size="20"></v-progress-circular>
            <span class="ml-2 text-body-2">{{ $t('loading') }}...</span>
        </div>

        <template v-else-if="authStore.isLoggedIn">
            <v-menu v-model="showUserMenu" offset-y>
                <template #activator="{ props }">
                    <v-btn v-bind="props" size="large" color="white" variant="outlined">
                        <v-icon start>mdi-account-circle</v-icon>
                        {{ authStore.userName }}
                        <v-icon end>mdi-chevron-down</v-icon>
                    </v-btn>
                </template>

                <v-list>
                    <v-list-item href="/user/profile">
                        <template #prepend>
                            <v-icon>mdi-account</v-icon>
                        </template>
                        <v-list-item-title>{{ $t('profile') }}</v-list-item-title>
                    </v-list-item>

                    <v-divider></v-divider>

                    <v-list-item @click="handleLogout">
                        <template #prepend>
                            <v-icon color="error">mdi-logout</v-icon>
                        </template>
                        <v-list-item-title class="text-error">{{ $t('logout') }}</v-list-item-title>
                    </v-list-item>
                </v-list>
            </v-menu>
        </template>

        <!-- 未登入用戶 -->
        <template v-else>
            <v-btn size="large" href="/login">{{ $t('login') }}</v-btn>
            <v-btn size="large" href="/register">{{ $t('register') }}</v-btn>
        </template>
    </v-app-bar>
</template>
