<script setup>
import App from '../../layouts/App.vue'

import ClimateDraw from './Draw.vue'
import ClimateSelect from './Select.vue'

const props = defineProps({
    buildingData: Object,
    climateData: Object
})
</script>

<template>
    <App>
        <v-container>
            <h1 class="mb-4">建築街廓微氣候專案建置</h1>

            <v-card class="mb-4 bg-green-lighten-5">
                <v-card-title class="text-h6">
                    目前專案: <span class="text-blue font-weight-bold">{{ props.climateData.name }}</span> <br>
                </v-card-title>
            </v-card>

            <climate-draw v-if="props.climateData.input_method == 'draw'" :building-data="props.buildingData"
                :climate-data='props.climateData'></climate-draw>
            <climate-select v-else :building-data="props.buildingData" :climate-data='props.climateData'>
            </climate-select>
        </v-container>
    </App>
</template>
