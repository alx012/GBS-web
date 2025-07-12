<script setup>
import App from '../../layouts/App.vue'
import { useI18n } from 'vue-i18n'
import { ref, watch } from 'vue'
import { useBuildingsStore } from '../../../stores/buildings.js'

const { t: $t } = useI18n()
const buildingsStore = useBuildingsStore()

// buildingsData is defined in blade file
const buildings = ref(buildingsData)
const selected = ref(buildings.value.filter(b => b.id === buildingsStore.project?.id))
watch(selected, (newValue) => {
    buildingsStore.setSelectedProject(newValue[0])
})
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
                    <v-alert v-if="buildings.length == 0" type="warning">
                        {{ $t('noGreenBuildingProject') }}
                    </v-alert>

                    <v-list v-else v-model:selected="selected">
                        <v-list-item v-for="building in buildings" :key="building.id" :value="building"
                            :href="`/buildings/${building.id}/edit`">
                            <v-list-item-title>{{ building.name }}</v-list-item-title>
                        </v-list-item>
                    </v-list>
                </v-card-text>
            </v-card>
        </v-container>
    </App>
</template>
