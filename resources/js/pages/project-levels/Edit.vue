<script setup>
import axios from 'axios'
import App from '../../layouts/App.vue'
import { computed, ref, watch } from 'vue'
import { onMounted } from 'vue'

const level = ref(levelData)
const building = ref(buildingData)
const costs = ref(costsData.map(cost => {
    return {
        ...cost,
        total_cost: Math.round(cost.total_cost * 100) / 100,
        unit_cost_per_ping: Math.round(cost.unit_cost_per_ping * 100) / 100,
        unit_cost_per_sqm: Math.round(cost.unit_cost_per_sqm * 100) / 100,
    }
}))
const translations = ref(translationsData)
const tableToColMap = {
    'envelopes': 'envelope_design_plan',
    'air_conditionings': 'air_conditioning_design_plan',
    'lightings': 'lighting_design_plan',
    'co2_reductions': 'co2_reduction_plan',
    'waste_reductions': 'waste_reduction_plan',
    'indoor_environments': 'indoor_environment_design_plan',
    'green_designs': 'green_design_plan',
    'site_water_retentions': 'site_water_retention_design_plan',
    'water_resources': 'water_resource_saving_plan',
    'sewage_wastes': 'sewage_waste_improvement_plan',
}
const itemsPerPageOptions = [
    { value: 10, title: '10' },
    { value: 25, title: '25' },
    { value: 50, title: '50' },
    { value: 100, title: '100' },
]
const tables = [
    { title: '外殼', value: 'envelopes' },
    { title: '空調', value: 'air_conditionings' },
    { title: '照明', value: 'lightings' },
    { title: 'CO2減量', value: 'co2_reductions' },
    { title: '廢棄物減量', value: 'waste_reductions' },
    { title: '室內環境', value: 'indoor_environments' },
    { title: '綠化設計', value: 'green_designs' },
    { title: '基地保水', value: 'site_water_retentions' },
    { title: '水資源', value: 'water_resources' },
    { title: '污水垃圾', value: 'sewage_wastes' },
]

const costsHeader = [
    { title: '編號', value: 'plan_id', sortable: false },
    ...translations.value.filter(t => t.table_name === 'costs').map(t => ({
        title: t.chinese_name,
        value: t.field_name
    }))
]

const filters = ref(level.value.filters || [])

const filtersMap = ref({})
const filteredCosts = computed(() => {
    let filtered = costs.value

    if (filters.value.length > 0) {
        for (const filter of filters.value) {
            const table = filter.table_name
            const values = filtersMap.value[table]
            const col = tableToColMap[table]

            if (!table || !values || !col) continue

            filtered = filtered.filter(item => {
                return values.includes(item[col])
            })
        }
    }

    return filtered
})

function fetchFilteredCosts() {
    if (!building.value || !building.value.id) {
        snackbar.value = {
            value: true,
            text: '建築物資料不存在',
            color: 'error'
        }
        return
    }

    axios.get(`/buildings/${building.value.id}/project-levels/get-filtered-costs`, {
        params: {
            filters: filters.value
        }
    }).then(response => {
        filtersMap.value = response.data
        snackbar.value = {
            value: true,
            text: '篩選條件已加入',
            color: 'success'
        }
    }).catch(error => {
        snackbar.value = {
            value: true,
            text: '加入篩選條件失敗',
            color: 'error'
        }
    })
}

const selectedTable = ref({
    title: '',
    value: null
})

const fields = computed(() => {
    if (!selectedTable.value.value) return []

    return translations.value
        .filter(t => t.table_name === selectedTable.value.value)
        .map(t => ({
            title: t.chinese_name,
            value: t.field_name,
            is_numeric: t.is_numeric === "1" || t.is_numeric === 1
        }))
})
const selectedField = ref({
    title: '',
    value: null,
    is_numeric: false
})

const values = ref([])
function fetchFieldValues() {
    if (!selectedTable.value || !selectedTable.value.value) {
        snackbar.value = {
            value: true,
            text: '請先選擇表格類型',
            color: 'warning'
        }
        return
    }

    if (!selectedField.value || !selectedField.value.value) {
        snackbar.value = {
            value: true,
            text: '請先選擇欄位',
            color: 'warning'
        }
        return
    }

    if (!building.value || !building.value.id) {
        snackbar.value = {
            value: true,
            text: '建築物資料不存在',
            color: 'error'
        }
        return
    }

    axios.get(`/buildings/${building.value.id}/project-levels/get-field-values`, {
        params: {
            table: selectedTable.value.value,
            field: selectedField.value.value
        }
    })
        .then(response => {
            values.value = response.data.sort((a, b) => {
                if (a < b) return -1
                if (a > b) return 1
                return 0
            })
        })
        .catch(error => {
            snackbar.value = {
                value: true,
                text: '載入欄位值失敗',
                color: 'error'
            }
        })
}
const valueOne = ref(null)
const valueTwo = ref(null)

function makeFilter() {
    if (!selectedTable.value.value || !selectedField.value.value) {
        snackbar.value = {
            value: true,
            text: '請選擇類型和欄位',
            color: 'warning'
        }
        return
    }

    if (!valueOne.value && valueOne.value !== 0) {
        snackbar.value = {
            value: true,
            text: selectedField.value.is_numeric ? '請輸入最小值' : '請選擇值',
            color: 'warning'
        }
        return
    }

    if (selectedField.value.is_numeric) {
        if (isNaN(Number(valueOne.value))) {
            snackbar.value = {
                value: true,
                text: '最小值必須是有效數字',
                color: 'warning'
            }
            return
        }

        if (valueTwo.value && isNaN(Number(valueTwo.value))) {
            snackbar.value = {
                value: true,
                text: '最大值必須是有效數字',
                color: 'warning'
            }
            return
        }

        if (valueTwo.value && Number(valueOne.value) > Number(valueTwo.value)) {
            snackbar.value = {
                value: true,
                text: '最小值不能大於最大值',
                color: 'warning'
            }
            return
        }

        if (valueTwo.value && Number(valueOne.value) === Number(valueTwo.value)) {
            snackbar.value = {
                value: true,
                text: '最小值和最大值不能相等',
                color: 'warning'
            }
            return
        }
    }

    const filter = {
        table_name: selectedTable.value.value,
        table_title: selectedTable.value.title,
        field_name: selectedField.value.value,
        field_title: selectedField.value.title,
        is_numeric: selectedField.value.is_numeric,
        value_one: valueOne.value,
        value_two: valueTwo.value
    }
    filters.value.push(filter)

    fetchFilteredCosts()

    selectedTable.value = {
        title: '',
        value: null
    }
    selectedField.value = {
        title: '',
        value: null,
        is_numeric: false
    }
    valueOne.value = null
    valueTwo.value = null
}

function clearAllFilters() {
    if (filters.value.length === 0) {
        snackbar.value = {
            value: true,
            text: '沒有篩選條件可以清除',
            color: 'warning'
        }
        return
    }

    for (const filter of filters.value) {
        removeFilter(filter)
    }

    filtersMap.value = {}
    snackbar.value = {
        value: true,
        text: '已清除所有篩選條件',
        color: 'success'
    }
}

function removeFilter(filter) {
    if (!filter) {
        snackbar.value = {
            value: true,
            text: '篩選條件不存在',
            color: 'warning'
        }
        return
    }

    filters.value = filters.value.filter(f => f !== filter)

    if (filter.id) {
        axios.delete(`/buildings/${building.value.id}/project-levels/${level.value.id}/filters/${filter.id}`)
            .then((response) => {
                snackbar.value = {
                    value: true,
                    text: '篩選條件已移除',
                    color: 'success'
                }
            })
            .catch(error => {
                snackbar.value = {
                    value: true,
                    text: '移除篩選條件失敗',
                    color: 'error'
                }
            })
    } else {
        snackbar.value = {
            value: true,
            text: '篩選條件已移除',
            color: 'success'
        }
    }
}

function saveFilter() {
    if (filters.value.length === 0) {
        snackbar.value = {
            value: true,
            text: '沒有篩選條件可以儲存',
            color: 'warning'
        }
        return
    }

    if (!building.value || !building.value.id) {
        snackbar.value = {
            value: true,
            text: '建築物資料不存在',
            color: 'error'
        }
        return
    }

    if (!level.value || !level.value.id) {
        snackbar.value = {
            value: true,
            text: '層級資料不存在',
            color: 'error'
        }
        return
    }

    for (const filter of filters.value) {
        if (!filter.table_name || !filter.field_name) {
            snackbar.value = {
                value: true,
                text: '篩選條件資料不完整',
                color: 'warning'
            }
            return
        }

        if (!filter.value_one && filter.value_one !== 0) {
            snackbar.value = {
                value: true,
                text: '篩選條件的值不能為空',
                color: 'warning'
            }
            return
        }
    }

    axios.post(`/buildings/${building.value.id}/project-levels/${level.value.id}/filters`, {
        filters: filters.value,
    }).then((response) => {
        filters.value = response.data
        snackbar.value = {
            value: true,
            text: '篩選條件已儲存',
            color: 'success'
        }
    }).catch(error => {
        snackbar.value = {
            value: true,
            text: '儲存篩選條件失敗',
            color: 'error'
        }
    })
}

const comment = ref(level.value.comment || '')
const commentDialog = ref(false)

function closeCommentDialog() {
    comment.value = level.value.comment || ''
    commentDialog.value = false
}

function saveComment() {
    if (!building.value || !building.value.id) {
        snackbar.value = {
            value: true,
            text: '建築物資料不存在',
            color: 'error'
        }
        return
    }

    if (!level.value || !level.value.id) {
        snackbar.value = {
            value: true,
            text: '層級資料不存在',
            color: 'error'
        }
        return
    }

    if (comment.value && comment.value.length > 1000) {
        snackbar.value = {
            value: true,
            text: '篩選描述不能超過1000個字元',
            color: 'warning'
        }
        return
    }

    axios.put(`/buildings/${building.value.id}/project-levels/${level.value.id}`, {
        comment: comment.value
    }).then((response) => {
        level.value.comment = response.data.comment
        snackbar.value = {
            value: true,
            text: '篩選描述已儲存',
            color: 'success'
        }
        closeCommentDialog()
    }).catch(error => {
        snackbar.value = {
            value: true,
            text: '儲存篩選描述失敗',
            color: 'error'
        }
    })
}

const searchType = ref(null)
const searchID = ref(null)
const searchedData = ref([])
const searchedDataHeader = computed(() => {
    if (!searchType.value) return []

    return [
        { title: '編號', value: 'plan_id', sortable: false },
        ...translations.value
            .filter(t => t.table_name === searchType.value)
            .map(t => ({
                title: t.chinese_name,
                value: t.field_name
            }))
    ]
})

function search() {
    if (!searchType.value) {
        snackbar.value = {
            value: true,
            text: '請選擇搜尋類型',
            color: 'warning'
        }
        return
    }

    if (!searchID.value && searchID.value !== 0) {
        snackbar.value = {
            value: true,
            text: '請輸入方案編號',
            color: 'warning'
        }
        return
    }

    if (isNaN(Number(searchID.value))) {
        snackbar.value = {
            value: true,
            text: '方案編號必須是有效數字',
            color: 'warning'
        }
        return
    }

    if (Number(searchID.value) < 0) {
        snackbar.value = {
            value: true,
            text: '方案編號必須為正數',
            color: 'warning'
        }
        return
    }

    if (!building.value || !building.value.id) {
        snackbar.value = {
            value: true,
            text: '建築物資料不存在',
            color: 'error'
        }
        return
    }

    axios.get(`/buildings/${building.value.id}/project-levels/search`, {
        params: {
            table: searchType.value,
            id: searchID.value
        }
    }).then(response => {
        searchedData.value = response.data
        if (response.data.length === 0) {
            snackbar.value = {
                value: true,
                text: '沒有找到相關資料',
                color: 'info'
            }
        } else {
            snackbar.value = {
                value: true,
                text: `找到 ${response.data.length} 筆資料`,
                color: 'success'
            }
        }
    }).catch(error => {
        snackbar.value = {
            value: true,
            text: '搜尋失敗',
            color: 'error'
        }
    })
}

const snackbar = ref({
    value: false,
    text: '',
    color: 'success'
})

watch(selectedTable, (newVal, oldVal) => {
    if (newVal !== oldVal) {
        selectedField.value = {
            title: '',
            value: null,
            is_numeric: false
        }
        valueOne.value = null
        valueTwo.value = null
    }
})

watch(selectedField, (newVal, oldVal) => {
    if (newVal !== oldVal) {
        valueOne.value = null
        valueTwo.value = null
    }
})

watch(searchType, (newVal, oldVal) => {
    if (newVal !== oldVal) {
        searchID.value = null
        searchedData.value = []
    }
})

onMounted(() => {
    if (!building.value || !building.value.id) {
        snackbar.value = {
            value: true,
            text: '建築物資料不存在',
            color: 'error'
        }
        return
    }

    if (!level.value || !level.value.id) {
        snackbar.value = {
            value: true,
            text: '專案資料不存在',
            color: 'error'
        }
        return
    }

    if (filters.value.length > 0) {
        fetchFilteredCosts()
    }
})
</script>

<template>
    <App>
        <v-snackbar v-model="snackbar.value" :color="snackbar.color" timeout="1500" location="top">
            {{ snackbar.text }}
            <template #actions>
                <v-btn color="white" variant="text" @click="snackbar.value = false">
                    關閉
                </v-btn>
            </template>
        </v-snackbar>

        <v-container>
            <h1 class="mb-4">綠建築效能設計總表</h1>

            <v-card>
                <v-card-title>
                    創建篩選組別
                </v-card-title>

                <v-card-text>
                    <v-row>
                        <v-col>
                            <v-select v-model="selectedTable" label="類型" :items="tables" return-object></v-select>
                        </v-col>
                        <v-col>
                            <v-select v-model="selectedField" label="欄位" :items="fields" item-title="title"
                                return-object @update:model-value="fetchFieldValues"></v-select>
                        </v-col>
                        <v-col>
                            <v-select v-model="valueOne" v-if="!selectedField.is_numeric" :items="values"
                                label="值"></v-select>
                            <template v-else>
                                <v-text-field v-model="valueOne" label="最小值（含）"></v-text-field>
                                <v-text-field v-model="valueTwo" label="最大值（含）"></v-text-field>
                            </template>
                        </v-col>
                    </v-row>

                    <v-row class="mb-4">
                        <v-col class="d-flex justify-end">
                            <v-btn class="me-4" prepend-icon="mdi-plus" color="success" @click="makeFilter">確認加入</v-btn>
                            <v-btn prepend-icon="mdi-close" color="error" @click="clearAllFilters">清除全部</v-btn>
                        </v-col>
                    </v-row>

                    <v-row>
                        <v-col>
                            <v-card variant="outlined">
                                <v-card-title class="d-flex align-center justify-start">
                                    已篩選內容
                                    <v-spacer></v-spacer>
                                    <v-dialog v-model="commentDialog" max-width="500px" persistent>
                                        <template #activator="{ props }">
                                            <v-btn v-bind="props" variant="outlined"
                                                prepend-icon="mdi-file-edit-outline">
                                                篩選描述
                                            </v-btn>
                                        </template>

                                        <v-card rounded="lg">
                                            <v-card-title class="bg-primary d-flex align-center justify-start">
                                                編輯篩選描述
                                                <v-spacer></v-spacer>
                                                <v-btn icon="mdi-close" variant="text"
                                                    @click="closeCommentDialog"></v-btn>
                                            </v-card-title>
                                            <v-card-text>
                                                <v-textarea v-model="comment" label="篩選描述" rows="8" variant="outlined"
                                                    hide-details></v-textarea>
                                            </v-card-text>
                                            <v-card-actions>
                                                <v-btn color="success" @click="saveComment">儲存</v-btn>
                                            </v-card-actions>
                                        </v-card>
                                    </v-dialog>
                                </v-card-title>
                                <v-card-text style="min-height: 100px;">
                                    <v-chip v-for="(filter, index) in filters" :key="index" class="ma-2" size="large">
                                        <span>{{ filter.table_title }} / {{ filter.field_title }} : </span>
                                        <span v-if="filter.value_two" class="mx-4">
                                            {{ filter.value_one }} - {{ filter.value_two }}
                                        </span>
                                        <span v-else class="mx-4">{{ filter.value_one }}</span>

                                        <template #append>
                                            <v-icon class="ma-2" icon="mdi-close"
                                                @click="removeFilter(filter)"></v-icon>
                                        </template>
                                    </v-chip>
                                </v-card-text>
                                <v-card-actions class="d-flex justify-end">
                                    <v-btn color="success" @click="saveFilter()">儲存</v-btn>
                                </v-card-actions>
                            </v-card>
                        </v-col>
                    </v-row>

                    <v-row>
                        <v-col>
                            <v-data-table class="border-lg rounded-xl pa-2" :headers="costsHeader"
                                :items="filteredCosts" :items-per-page-options="itemsPerPageOptions"></v-data-table>
                        </v-col>
                    </v-row>

                    <v-divider class="my-8"></v-divider>

                    <v-row class="mb-4">
                        <v-col>
                            <v-card variant="outlined">
                                <v-card-title>
                                    依「類型」 + 「方案編號」查詢
                                </v-card-title>

                                <v-card-text>
                                    <v-row class="mb-4">
                                        <v-col>
                                            <v-select v-model="searchType" label="類型" :items="tables"
                                                hide-details></v-select>
                                        </v-col>
                                        <v-col>
                                            <v-number-input v-model="searchID" label="方案編號"
                                                hide-details></v-number-input>
                                        </v-col>
                                        <v-col class="d-flex justify-start align-center">
                                            <v-btn size="large" color="blue" @click="search">搜尋</v-btn>
                                        </v-col>
                                    </v-row>

                                    <v-row>
                                        <v-col>
                                            <v-data-table :headers="searchedDataHeader"
                                                :items="searchedData"></v-data-table>
                                        </v-col>
                                    </v-row>
                                </v-card-text>
                            </v-card>
                        </v-col>
                    </v-row>
                </v-card-text>
            </v-card>
        </v-container>
    </App>
</template>
