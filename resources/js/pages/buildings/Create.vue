<script setup>
import axios from 'axios'
import App from '../../layouts/App.vue'
import { ref } from 'vue'
import { useBuildingsStore } from '../../../stores/buildings.js'

const buildingsStore = useBuildingsStore()

const building = ref({})

function changeAngle(event) {
    if (!event) {
        building.value.orientation = ''
        return
    }

    axios.get('/calculate-orientation/' + event)
        .then(response => {
            building.value.orientation = response.data
        })
}

function createProject() {
    if (!building.value.name) {
        alert('請填寫所有必填欄位')
        return
    }
    axios.post('/buildings', building.value)
        .then(response => {
            buildingsStore.setSelectedProject(response.data)
            window.location.href = '/buildings/' + response.data.id + '/edit'
        })
}
</script>

<template>
    <App>
        <v-container>
            <h1 class="mb-4">綠建築效能資料建置</h1>

            <v-card rounded="lg" border>
                <v-card-title class="font-weight-bold">
                    創建新專案
                </v-card-title>

                <v-card-text>
                    <v-form>
                        <div class="text-h6">專案名稱</div>
                        <v-text-field v-model="building.name" variant="outlined" placeholder="專案名稱"></v-text-field>

                        <div class="text-h6">專案地址</div>
                        <v-text-field v-model="building.address" variant="outlined" placeholder="專案地址"></v-text-field>

                        <div class="text-subtitle-1">角度</div>
                        <v-number-input v-model="building.angle" variant="outlined" placeholder="例如: 45" :min="0"
                            max="360" @update:modelValue="changeAngle"></v-number-input>

                        <div class="text-subtitle-1">方位</div>
                        <v-text-field v-model="building.orientation" bg-color="grey-lighten-3" variant="outlined"
                            placeholder="請輸入角度" readonly></v-text-field>

                        <div class="text-subtitle-1">輸入方式</div>
                        <v-radio-group v-model="building.input_method" inline>
                            <v-radio label="表格輸入" value="table"></v-radio>
                            <v-radio label="繪圖輸入" value="draw"></v-radio>
                        </v-radio-group>
                    </v-form>
                </v-card-text>

                <v-card-actions>
                    <v-btn color="primary" size="x-large" rounded="lg" variant="text" @click="createProject">
                        創建專案
                    </v-btn>
                </v-card-actions>
            </v-card>
        </v-container>
    </App>
</template>
