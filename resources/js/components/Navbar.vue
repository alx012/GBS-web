<script setup>
import { useLanguageStore } from '@/stores/i18n'
import { useAuthStore } from '@/stores/auth'
import { useBuildingsStore } from '@/stores/buildings'
import { computed, ref } from 'vue'
import { useI18n } from 'vue-i18n'

const { t: $t, locale } = useI18n()

const languageStore = useLanguageStore()
const authStore = useAuthStore()
const buildingsStore = useBuildingsStore()

const isUserMenuVisible = ref(false)
const snackbar = ref({
    visible: false,
    text: '',
    color: 'error'
})

const supportedLanguages = [
    { title: '中文', value: 'zhHant' },
    { title: 'English', value: 'en' }
]

const currentProject = computed(() => buildingsStore.project)
const isProjectSelected = computed(() => !!currentProject.value?.id)

function setLanguage(lang) {
    languageStore.setLocale(lang)
}

async function handleLogout() {
    try {
        await authStore.logout()
        isUserMenuVisible.value = false
        window.location.href = '/'
    } catch (error) {
        console.error('Logout failed:', error)
        snackbar.value = {
            visible: true,
            text: $t('logoutFailed'),
            color: 'error'
        }
    }
}
</script>

<template>
    <v-snackbar v-model="snackbar.visible" :color="snackbar.color" timeout="3000" location="top">
        {{ snackbar.text }}
        <template #actions>
            <v-btn variant="text" @click="snackbar.visible = false">
                {{ $t('close') }}
            </v-btn>
        </template>
    </v-snackbar>

    <v-app-bar app color="primary">
        <div class="px-4">
            <a class="font-weight-bold text-h6 text-white text-decoration-none" href="/">
                GreenBuildingStation
            </a>
        </div>

        <v-menu open-on-hover>
            <template #activator="{ props }">
                <v-btn v-bind="props" class="text-capitalize">
                    {{ `${$t('green')}${$t('building')}${$t('performance')}` }}
                </v-btn>
            </template>
            <v-list>
                <v-list-item href="/buildings/create">
                    <v-list-item-title>{{ $t('new') }} {{ $t('project') }}</v-list-item-title>
                </v-list-item>
                <v-list-item href="/buildings">
                    <v-list-item-title>{{ $t('browse') }} {{ $t('projects') }}</v-list-item-title>
                </v-list-item>
            </v-list>
        </v-menu>

        <v-menu :disabled="!isProjectSelected" open-on-hover>
            <template #activator="{ props }">
                <v-btn v-bind="props" :class="{ 'text-grey-lighten-1': !isProjectSelected }" class="text-capitalize">
                    {{ $t('urbanClimate') }}
                </v-btn>
            </template>
            <v-list>
                <v-list-item :href="`/buildings/${currentProject.id}/urban-climates/create`">
                    <v-list-item-title>{{ $t('new') }} {{ $t('project') }}</v-list-item-title>
                </v-list-item>
                <v-list-item :href="`/buildings/${currentProject.id}/urban-climates`">
                    <v-list-item-title>{{ $t('browse') }} {{ $t('projects') }}</v-list-item-title>
                </v-list-item>
            </v-list>
        </v-menu>

        <v-menu :disabled="!isProjectSelected" open-on-hover>
            <template #activator="{ props }">
                <v-btn v-bind="props" :class="{ 'text-grey-lighten-1': !isProjectSelected }" class="text-capitalize">
                    {{ `${$t('project')}${$t('badge')}` }}
                </v-btn>
            </template>
            <v-list>
                <v-list-item :href="`/buildings/${currentProject.id}/project-levels/create`">
                    <v-list-item-title>{{ $t('new') }} {{ $t('project') }}</v-list-item-title>
                </v-list-item>
                <v-list-item :href="`/buildings/${currentProject.id}/project-levels`">
                    <v-list-item-title>{{ $t('browse') }} {{ $t('projects') }}</v-list-item-title>
                </v-list-item>
            </v-list>
        </v-menu>

        <v-menu v-if="isProjectSelected" open-on-hover>
            <template #activator="{ props }">
                <v-btn v-bind="props" rounded="pill" class="text-capitalize" size="large" color="white"
                    variant="outlined">
                    {{ $t('currentProject') }}
                    <span class="font-weight-bold">：{{ currentProject.name }}</span>
                    <v-icon class="ms-2" size="large">mdi-menu-down</v-icon>
                </v-btn>
            </template>
            <v-list>
                <v-list-item :href="`/buildings/${currentProject.id}/edit`">
                    <v-list-item-title>編輯專案</v-list-item-title>
                </v-list-item>
                <v-list-item href="/buildings" @click="buildingsStore.clearSelectedProject()">
                    <v-list-item-title>離開專案</v-list-item-title>
                </v-list-item>
            </v-list>
        </v-menu>
        <v-chip v-else size="large" color="grey-lighten-1" variant="outlined">
            {{ $t('currentProject') }}
            <span class="font-weight-bold">：{{ $t('noProjectSelected') }}</span>
        </v-chip>

        <v-spacer></v-spacer>

        <div>
            <v-select v-model="locale" class="mx-4" :items="supportedLanguages" density="compact" variant="outlined"
                hide-details @update:model-value="setLanguage($event)"></v-select>
        </div>

        <div v-if="authStore.isLoading" class="d-flex align-center mx-2">
            <v-progress-circular indeterminate size="20"></v-progress-circular>
            <span class="ml-2 text-body-2">{{ $t('loading') }}...</span>
        </div>

        <template v-else-if="authStore.isLoggedIn">
            <v-menu v-model="isUserMenuVisible" offset-y>
                <template #activator="{ props }">
                    <v-btn v-bind="props" size="large" color="white" variant="outlined">
                        <v-icon start>mdi-account-circle</v-icon>
                        {{ authStore.userName }}
                        <v-icon end>mdi-chevron-down</v-icon>
                    </v-btn>
                </template>
                <v-list>
                    <v-list-item href="/user/profile">
                        <template #prepend><v-icon>mdi-account</v-icon></template>
                        <v-list-item-title>{{ $t('profile') }}</v-list-item-title>
                    </v-list-item>
                    <v-divider></v-divider>
                    <v-list-item @click="handleLogout">
                        <template #prepend><v-icon color="error">mdi-logout</v-icon></template>
                        <v-list-item-title class="text-error">{{ $t('logout') }}</v-list-item-title>
                    </v-list-item>
                </v-list>
            </v-menu>
        </template>

        <template v-else>
            <v-btn size="large" href="/login">{{ $t('login') }}</v-btn>
            <v-btn size="large" href="/register">{{ $t('register') }}</v-btn>
        </template>
    </v-app-bar>
</template>
