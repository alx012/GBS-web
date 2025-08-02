<script setup>
import { useBuildingsStore } from '@/stores/buildings.js'
import axios from 'axios'
import { computed, onMounted, ref, watch } from 'vue'
import App from '../../layouts/App.vue'
import BuildingsDraw from './Draw.vue'
import BuildingsTable from './Table.vue'

const props = defineProps({
    buildingData: {
        type: Object,
        required: true,
    }
})
const buildingsStore = useBuildingsStore()
const isUpdating = ref(false)

const localBuildingData = ref(JSON.parse(JSON.stringify(props.buildingData)))
watch(() => props.buildingData, (newVal) => {
    localBuildingData.value = JSON.parse(JSON.stringify(newVal))
}, { deep: true })

const isInputMethodLocked = computed(() => props.buildingData.input_method === 'table')

const snackbarState = ref({
    show: false,
    text: '',
    color: 'success',
    timeout: 2000,
})

function showSnackbar({ text, color = 'success' }) {
    snackbarState.value.text = text
    snackbarState.value.color = color
    snackbarState.value.show = true
}

const isConfirmDialogVisible = ref(false)

async function handleAngleChange(newAngle) {
    if (newAngle === null || newAngle === '' || isNaN(newAngle)) {
        localBuildingData.value.orientation = ''
        return
    }

    try {
        const response = await axios.get(`/calculate-orientation/${newAngle}`)
        localBuildingData.value.orientation = response.data
    } catch (error) {
        showSnackbar({ text: '無法獲取方位資訊', color: 'error' })
    }
}

function resetBuildingInfo() {
    localBuildingData.value = JSON.parse(JSON.stringify(props.buildingData))
    showSnackbar({ text: '已重設所有變更', color: 'info' })
}

let pendingInputMethodChange = null
async function handleUpdateBuildingInfo() {
    if (!localBuildingData.value.name) {
        showSnackbar({ text: '請填寫專案名稱', color: 'error' })
        return
    }

    if (localBuildingData.value.input_method === 'table' && props.buildingData.input_method === 'draw') {
        isConfirmDialogVisible.value = true
        pendingInputMethodChange = async () => await executeUpdate()
        return
    }

    await executeUpdate()
}

async function executeUpdate() {
    isUpdating.value = true
    try {
        const response = await axios.patch(
            `/buildings/${localBuildingData.value.id}`,
            localBuildingData.value
        )
        buildingsStore.setSelectedProject(response.data)
        showSnackbar({ text: '專案更新成功！' })

        location.reload()
    } catch (error) {
        console.error('專案更新失敗:', error)
        showSnackbar({ text: '專案更新失敗，請稍後再試', color: 'error' })
    } finally {
        isUpdating.value = false
        isConfirmDialogVisible.value = false
        pendingInputMethodChange = null
    }
}

function cancelSwitch() {
    localBuildingData.value.input_method = props.buildingData.input_method || 'draw'
    isConfirmDialogVisible.value = false
    pendingInputMethodChange = null
}

onMounted(() => {
    if (!localBuildingData.value.floors || localBuildingData.value.floors.length === 0) {
        axios.post(`/buildings/${localBuildingData.value.id}/floors`, {
            floor_number: localBuildingData.value.floors.length + 1,
        }).then(response => {
            localBuildingData.value.floors.push(response.data)
            const floor = localBuildingData.value.floors[0]

            if (props.buildingData.input_method === 'draw') {
                return
            }

            axios.post(`/buildings/${localBuildingData.value.id}/floors/${floor.id}/units`, {
                unit_number: floor.units.length + 1,
            }).then(response => {
                floor.units.push(response.data)
                const unit = floor.units[0]

                axios.post(`/buildings/${localBuildingData.value.id}/floors/${floor.id}/units/${unit.id}/rooms`, {
                    room_number: unit.rooms.length + 1,
                }).then(response => {
                    unit.rooms.push(response.data)
                })
            })
        })
    }
})
</script>

<template>
    <App>
        <v-dialog v-model="isConfirmDialogVisible" max-width="500" persistent>
            <v-card>
                <v-card-title class="text-h5 font-weight-bold">
                    確認切換輸入模式
                </v-card-title>
                <v-card-text>
                    切換到「表格輸入」後，將無法再切換回「繪圖輸入」。此操作不可逆，確定要繼續嗎？
                </v-card-text>
                <v-card-actions>
                    <v-spacer></v-spacer>
                    <v-btn color="grey-darken-1" text @click="cancelSwitch">
                        取消
                    </v-btn>
                    <v-btn color="primary" text @click="pendingInputMethodChange">
                        確認切換
                    </v-btn>
                </v-card-actions>
            </v-card>
        </v-dialog>

        <v-snackbar v-model="snackbarState.show" :color="snackbarState.color" :timeout="snackbarState.timeout"
            location="top">
            {{ snackbarState.text }}
            <template #actions>
                <v-btn color="white" variant="text" @click="snackbarState.show = false">
                    關閉
                </v-btn>
            </template>
        </v-snackbar>

        <v-container>
            <h1 class="mb-6 text-h4 font-weight-bold">編輯專案</h1>

            <v-card class="mb-8" variant="outlined">
                <v-card-title class="text-h6 bg-grey-lighten-4">
                    專案基本資訊
                </v-card-title>
                <v-divider></v-divider>
                <v-card-text class="pa-5">
                    <v-form>
                        <v-row>
                            <v-col cols="12" md="6">
                                <label class="v-label font-weight-medium mb-1">專案名稱</label>
                                <v-text-field v-model="localBuildingData.name" variant="outlined" hide-details
                                    placeholder="請輸入專案名稱"></v-text-field>
                            </v-col>
                            <v-col cols="12" md="6">
                                <label class="v-label font-weight-medium mb-1">專案地址</label>
                                <v-text-field v-model="localBuildingData.address" variant="outlined" hide-details
                                    placeholder="請輸入專案地址"></v-text-field>
                            </v-col>
                            <v-col cols="12" sm="6" md="3">
                                <label class="v-label font-weight-medium mb-1">角度 (°)</label>
                                <v-text-field v-model="localBuildingData.angle" type="number" hide-details
                                    variant="outlined" placeholder="例如: 45" min="0" max="360"
                                    @change="handleAngleChange(localBuildingData.angle)"></v-text-field>
                            </v-col>
                            <v-col cols="12" sm="6" md="3">
                                <label class="v-label font-weight-medium mb-1">方位</label>
                                <v-text-field v-model="localBuildingData.orientation" bg-color="grey-lighten-3"
                                    variant="outlined" hide-details readonly></v-text-field>
                            </v-col>
                            <v-col cols="12" md="6">
                                <label class="v-label font-weight-medium mb-1">輸入模式</label>
                                <v-radio-group v-model="localBuildingData.input_method" inline>
                                    <v-radio label="表格輸入" value="table"></v-radio>
                                    <v-radio label="繪圖輸入" value="draw" :disabled="isInputMethodLocked"></v-radio>
                                </v-radio-group>
                            </v-col>
                        </v-row>
                    </v-form>
                </v-card-text>
                <v-divider></v-divider>
                <v-card-actions class="pa-4">
                    <v-spacer></v-spacer>
                    <v-btn size="large" @click="resetBuildingInfo">
                        重設
                    </v-btn>
                    <v-btn color="primary" variant="flat" size="large" @click="handleUpdateBuildingInfo"
                        :loading="isUpdating">
                        更新專案
                    </v-btn>
                </v-card-actions>
            </v-card>

            <v-card variant="outlined">
                <v-card-title class="text-h6 bg-grey-lighten-4">
                    建築結構編輯
                </v-card-title>
                <v-divider></v-divider>
                <v-card-text class="pa-0">
                    <buildings-table v-if="props.buildingData.input_method === 'table'" class="ma-4"
                        :building="localBuildingData" />
                    <buildings-draw v-else-if="props.buildingData.input_method === 'draw'"
                        :building="localBuildingData" />
                </v-card-text>
            </v-card>

        </v-container>
    </App>
</template>
