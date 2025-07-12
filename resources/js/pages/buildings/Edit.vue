<script setup>
import axios from 'axios'
import App from '../../layouts/App.vue'
import { ref } from 'vue'
import { useBuildingsStore } from '../../../stores/buildings.js'

import BuildingsTable from './Table.vue'
import BuildingsDraw from './Draw.vue'

const buildingsStore = useBuildingsStore()

const defaultBuilding = buildingData
const building = ref({
    ...buildingData,
})

const inputMethod = ref(buildingData.input_method || 'draw')

const nameMap = {
    building: '建築物',
    floor: '樓層',
    unit: '單位',
    room: '房間',
    wall: '牆',
    window: '窗戶',
}

const snackbar = ref(false)
const snackbarText = ref('')
const snackbarColor = ref('success')

async function resetProject() {
    building.value.name = defaultBuilding.name || ''
    building.value.address = defaultBuilding.address || ''
    building.value.angle = defaultBuilding.angle || 0
    building.value.orientation = changeAngle(defaultBuilding.angle, building)
    building.value.input_method = defaultBuilding.input_method || 'draw'
}

function updateProject() {
    if (!building.value.name) {
        alert('請填寫名稱')
        return
    }

    if (building.value.input_method === 'table' && defaultBuilding.input_method === 'draw') {
        if (!confirm('切換到表格輸入後，不能再切換回繪圖輸入，是否繼續？')) {
            return
        }
        defaultBuilding.input_method = 'table'
        inputMethod.value = 'table'
    }

    axios.patch(`/buildings/${building.value.id}`, building.value)
        .then(response => {
            buildingsStore.setSelectedProject(response.data)

            snackbarText.value = '專案更新成功！'
            snackbarColor.value = 'success'
            snackbar.value = true
        })
        .catch(error => {
            console.error('更新專案失敗:', error)
            snackbarText.value = '專案更新失敗，請刷新頁面後重試'
            snackbarColor.value = 'error'
            snackbar.value = true
        })
}

function changeAngle(angle, model) {
    if (!angle || isNaN(angle)) {
        return ''
    }

    axios.get(`/calculate-orientation/${angle}`).then(response => {
        model.orientation = response.data
    })
}

function createModel(type, model, parent, parentType, route) {
    if (!parent[`${type}s`]) {
        parent[`${type}s`] = []
    }
    const index = parent[`${type}s`].length + 1

    axios.post(route, {
        [`${parentType}_id`]: parent.id,
        [`${type}_number`]: index,
        height: model.height || null,
        length: model['length'] || null,
        width: model.width || null,
        area: model.area || null,
        scale: model.scale || 1.0,
        angle: model.angle || parent.angle || building.value.angle || null,
        coordinates: model.coordinates || [],
    })
        .then(response => {
            if (!parent[`${type}s`]) {
                parent[`${type}s`] = []
            }
            parent[`${type}s`].push(response.data)
            snackbarText.value = `新增${nameMap[type]}成功！`
            snackbarColor.value = 'success'
            snackbar.value = true
        })
}

function updateModel(type, model, parent, route) {
    axios.patch(route, model)
        .then(response => {
            Object.assign(
                parent[`${type}s`].find(item => item.id === model.id) || {},
                response.data
            )

            snackbarText.value = `${nameMap[type]}已更新`
            snackbarColor.value = 'success'
            snackbar.value = true
        })
        .catch(() => {
            snackbarText.value = `更新${nameMap[type]}失敗，請重試`
            snackbarColor.value = 'error'
            snackbar.value = true
        })
}

function deleteModel(type, model, parent, route) {
    axios.delete(route)
        .then(() => {
            parent[`${type}s`] = parent[`${type}s`].filter(item => item.id !== model.id)

            parent[`${type}s`].forEach(element => {
                if (!isNaN(element[`${type}_number`]) && element[`${type}_number`] > model[`${type}_number`]) {
                    element[`${type}_number`] -= 1
                    const newRoute = route.replace(/\/\d+$/, `/${element.id}`)
                    updateModel(type, element, parent, newRoute)
                }
            })

            snackbarText.value = `${nameMap[type]}已刪除`
            snackbarColor.value = 'success'
            snackbar.value = true
        })
        .catch(() => {
            snackbarText.value = `刪除${nameMap[type]}失敗，請重試`
            snackbarColor.value = 'error'
            snackbar.value = true
        })
}
</script>

<template>
    <App>
        <v-snackbar v-model="snackbar" :color="snackbarColor" timeout="1500" location="top">
            {{ snackbarText }}
            <template #actions>
                <v-btn color="white" variant="text" @click="snackbar = false">
                    關閉
                </v-btn>
            </template>
        </v-snackbar>

        <v-container>
            <h1 class="mb-4">編輯專案</h1>

            <v-expansion-panels class="mb-4">
                <v-expansion-panel>
                    <v-expansion-panel-title class="text-h6 font-weight-bold">編輯專案資訊</v-expansion-panel-title>
                    <v-expansion-panel-text>
                        <div class="text-h6">專案名稱</div>
                        <v-text-field v-model="building.name" variant="outlined" placeholder="專案名稱"></v-text-field>

                        <div class="text-h6">專案地址</div>
                        <v-text-field v-model="building.address" variant="outlined" placeholder="專案地址"></v-text-field>

                        <div class="text-subtitle-1">角度</div>
                        <v-number-input v-model="building.angle" variant="outlined" placeholder="例如: 45" :min="0"
                            :precision="null" max="360"
                            @update:modelValue="changeAngle(building.angle, building)"></v-number-input>

                        <div class="text-subtitle-1">方位</div>
                        <v-text-field v-model="building.orientation" bg-color="grey-lighten-3" variant="outlined"
                            placeholder="請輸入角度" readonly></v-text-field>

                        <v-radio-group v-model="building.input_method" inline>
                            <v-radio label="表格輸入" value="table"></v-radio>
                            <v-radio label="繪圖輸入" value="draw"
                                :disabled="defaultBuilding.input_method == 'table'"></v-radio>
                        </v-radio-group>

                        <v-btn color="grey" size="x-large" rounded="lg" variant="text" @click="resetProject">
                            取消
                        </v-btn>

                        <v-btn color="primary" size="x-large" rounded="lg" variant="text" @click="updateProject"
                            :loading="isLoading">
                            更新專案
                        </v-btn>
                    </v-expansion-panel-text>
                </v-expansion-panel>
            </v-expansion-panels>

            <v-sheet class="elevation-8 rounded-lg pa-4">
                <h1>綠建築編輯</h1>
                <v-radio-group v-model="inputMethod" inline>
                    <v-radio label="表格輸入" value="table"></v-radio>
                    <v-radio label="繪圖輸入" value="draw" :disabled="defaultBuilding.input_method == 'table'"></v-radio>
                </v-radio-group>

                <buildings-table v-if="inputMethod === 'table'" :building="building" @createModel="createModel"
                    @updateModel="updateModel" @deleteModel="deleteModel">
                </buildings-table>

                <buildings-draw v-if="inputMethod === 'draw'" :building="building" @createModel="createModel"
                    @updateModel="updateModel" @deleteModel="deleteModel">
                </buildings-draw>
            </v-sheet>
        </v-container>
    </App>
</template>
