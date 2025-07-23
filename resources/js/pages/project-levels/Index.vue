<script setup>
import { ref } from 'vue'
import App from '../../layouts/App.vue'

const levels = ref(levelsData)
const building = ref(buildingData)
</script>

<template>
    <App>
        <v-container>
            <v-card rounded="lg" border>
                <v-card-title class="bg-grey-lighten-3">
                    專案徽章歷史清單
                </v-card-title>

                <v-divider></v-divider>

                <v-card-text>
                    <v-alert v-if="levels.length == 0" type="warning">
                        尚無歷史專案，請創建新專案
                    </v-alert>

                    <v-list v-else>
                        <v-list-item v-for="level in levels" :key="level.id" rounded="lg" height="70"
                            density="comfortable" active-color="green"
                            :href="`/buildings/${building.id}/project-levels/${level.id}/edit`">
                            <v-list-item-title>{{ level.name }}</v-list-item-title>
                            <v-list-item-subtitle>
                                {{ new Date(level.created_at).toLocaleString('zh-TW') }}
                            </v-list-item-subtitle>
                        </v-list-item>
                    </v-list>
                </v-card-text>
            </v-card>
        </v-container>
    </App>
</template>
