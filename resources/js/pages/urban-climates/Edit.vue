<script setup>
import axios from 'axios'
import App from '../../layouts/App.vue'
import { ref } from 'vue'

import ClimateDraw from './Draw.vue'
import ClimateSelect from './Select.vue'

const building = ref(buildingData)
const climate = ref(climateData)
</script>

<template>
    <App>
        <v-container>
            <h1 class="mb-4">建築街廓微氣候專案建置</h1>

            <v-card class="mb-4 bg-green-lighten-5">
                <v-card-title class="text-h6">
                    目前專案: <span class="text-blue font-weight-bold">{{ climate.name }}</span> <br>
                </v-card-title>
            </v-card>

            <!-- <climate-draw v-if="climate.input_method == 'draw'"></climate-draw>
            <climate-select v-else></climate-select> -->
            <climate-select></climate-select>
        </v-container>
    </App>
</template>
