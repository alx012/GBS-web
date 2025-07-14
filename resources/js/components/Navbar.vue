<script setup>
import { useLanguageStore } from '../../stores/i18n'
import { useAuthStore } from '../../stores/auth'
import { useBuildingsStore } from '../../stores/buildings'
import { computed, ref, watch } from 'vue'
import { useI18n } from 'vue-i18n'
import axios from 'axios'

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
        { title: `${$t('project')}${$t('badge')}`, value: 'project-levels' }
    ]
})

const currentProject = computed(() => buildingsStore.project)

const newLevelDialog = ref(false)
const newLevelName = ref('')
watch(newLevelDialog, (newValue) => {
    if (newValue) {
        newLevelName.value = ''
    }
})

function createLevel() {
    if (!newLevelName.value.trim()) {
        alert($t('projectNameRequired'))
        return
    }

    axios.post(`/buildings/${currentProject.value?.id}/${systems.value[2].value}`, {
        name: newLevelName.value
    }).then(response => {
        newLevelDialog.value = false
        newLevelName.value = ''
        window.location.href = `/buildings/${currentProject.value?.id}/${systems.value[2].value}/${response.data.id}/edit`
    }).catch(error => {
        console.error('專案創建失敗:', error)
        alert($t('projectCreationFailed'))
    })
}
</script>

<template>
    <v-app-bar app color="primary">
        <div class="px-4">
            <a class="font-weight-bold text-h5 text-white text-decoration-none" href="/">GreenBuildingStation</a>
        </div>

        <v-menu open-on-hover>
            <template #activator="{ props }">
                <v-btn v-bind="props" class="text-capitalize" size="large">
                    {{ systems[0].title }}
                </v-btn>
            </template>

            <v-list>
                <v-list-item :href="`/${systems[0].value}/create`">
                    <v-list-item-title>{{ $t('new') }} {{ $t('project') }}</v-list-item-title>
                </v-list-item>
                <v-list-item :href="`/${systems[0].value}`">
                    <v-list-item-title>{{ $t('browse') }} {{ $t('projects') }}</v-list-item-title>
                </v-list-item>
            </v-list>
        </v-menu>

        <v-menu :disabled="!currentProject || !currentProject?.id" open-on-hover>
            <template #activator="{ props }">
                <v-btn v-bind="props" :class="{ 'text-grey-lighten-1': !currentProject || !currentProject?.id }"
                    class="text-capitalize" size="large">
                    {{ systems[1].title }}
                </v-btn>
            </template>

            <v-list>
                <v-list-item :href="`/buildings/${currentProject?.id}/${systems[1].value}/create`">
                    <v-list-item-title>{{ $t('new') }} {{ $t('project') }}</v-list-item-title>
                </v-list-item>
                <v-list-item :href="`/buildings/${currentProject?.id}/${systems[1].value}`">
                    <v-list-item-title>{{ $t('browse') }} {{ $t('projects') }}</v-list-item-title>
                </v-list-item>
            </v-list>
        </v-menu>

        <v-menu :disabled="!currentProject || !currentProject?.id" open-on-hover>
            <template #activator="{ props }">
                <v-btn v-bind="props" :class="{ 'text-grey-lighten-1': !currentProject || !currentProject?.id }"
                    class="text-capitalize" size="large">
                    {{ systems[2].title }}
                </v-btn>
            </template>

            <v-list>
                <v-dialog v-model="newLevelDialog" max-width="500px">
                    <template #activator="{ props: levelsProps }">
                        <v-list-item v-bind="levelsProps" :disabled="!authStore.isLoggedIn">
                            <v-list-item-title>{{ $t('new') }} {{ $t('project') }}</v-list-item-title>
                        </v-list-item>
                    </template>

                    <v-card>
                        <v-card-title>{{ $t('new') }} {{ $t('project') }}</v-card-title>
                        <v-card-text>
                            <v-text-field v-model="newLevelName" label="專案名稱"></v-text-field>
                        </v-card-text>
                        <v-card-actions>
                            <v-btn color="success" @click="createLevel">新增</v-btn>
                        </v-card-actions>
                    </v-card>
                </v-dialog>
                <v-list-item :href="`/buildings/${currentProject?.id}/${systems[2].value}`">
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

        <template v-else>
            <v-btn size="large" href="/login">{{ $t('login') }}</v-btn>
            <v-btn size="large" href="/register">{{ $t('register') }}</v-btn>
        </template>
    </v-app-bar>
</template>
