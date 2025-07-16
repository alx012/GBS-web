<script setup>
import App from '../../layouts/App.vue'
import { ref } from 'vue'

const climates = ref(climatesData)
const building = ref(buildingData)
</script>

<template>
    <App>
        <v-container>
            <v-card rounded="lg" border>
                <v-card-title class="bg-grey-lighten-3">
                    街廓微氣候專案歷史清單
                </v-card-title>

                <v-divider></v-divider>

                <v-card-text>
                    <v-alert v-if="climates.length == 0" type="warning">
                        尚無歷史專案，請創建新專案
                    </v-alert>

                    <v-list v-else>
                        <v-list-item v-for="climate in climates" :key="climate.id"
                            :href="`/buildings/${building.id}/urban-climates/${climate.id}/edit`">
                            <v-list-item-title>{{ climate.name }}</v-list-item-title>
                        </v-list-item>
                    </v-list>
                </v-card-text>
            </v-card>
        </v-container>
    </App>
</template>
