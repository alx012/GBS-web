<script setup>
import App from '@/layouts/App.vue'
import { useBuildingsStore } from '@/stores/buildings.js'
import { ref } from 'vue'
import { useI18n } from 'vue-i18n'

const props = defineProps({
    buildingsData: {
        type: Array,
        required: true
    }
})

const { t: $t } = useI18n()
const buildingsStore = useBuildingsStore()
const selected = ref(props.buildingsData.filter(b => b.id === buildingsStore.project?.id) || [])

const handleClick = (building) => {
    buildingsStore.clearSelectedProject()
    buildingsStore.setSelectedProject(building)
    window.location.href = `/buildings/${building.id}/edit`
}
</script>

<template>
    <App>
        <v-container>
            <v-card rounded="lg" border>
                <v-card-title class="bg-grey-lighten-3">
                    {{ $t('greenBuildingPerformance') }}{{ $t('projectHistoryList') }}
                </v-card-title>

                <v-divider></v-divider>

                <v-card-text>
                    <v-alert v-if="props.buildingsData.length == 0" type="warning">
                        {{ $t('noGreenBuildingProject') }}
                    </v-alert>

                    <v-list v-else v-model:selected="selected">
                        <v-list-item v-for="building in props.buildingsData" :key="building.id" :value="building"
                            rounded="lg" height="70" density="comfortable" active-color="green"
                            @click="handleClick(building)">
                            <v-list-item-title>{{ building.name }}</v-list-item-title>
                            <v-list-item-subtitle>
                                {{ new Date(building.created_at).toLocaleString('zh-TW') }}
                            </v-list-item-subtitle>
                        </v-list-item>
                    </v-list>
                </v-card-text>
            </v-card>
        </v-container>
    </App>
</template>
