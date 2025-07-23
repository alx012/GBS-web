<script setup>
import axios from 'axios'
import { ref } from 'vue'
import App from '../../layouts/App.vue'

const building = ref(buildingData)

const form = ref(null)

const climate = ref({
    name: '',
    length: 0,
    width: 0,
    input_method: 'draw'
})

const nameRules = [
    (v) => !!v || '此欄位為必填',
    (v) => v.length <= 50 || '專案名稱不能超過50個字'
]

async function createClimate() {
    const { valid } = await form.value.validate()

    if (valid) {
        axios.post(`/buildings/${building.value.id}/urban-climates`, climate.value)
            .then(response => {
                window.location.href = `/buildings/${building.value.id}/urban-climates/${response.data.id}/edit`
            })
    }
}
</script>

<template>
    <App>
        <v-container>
            <h1 class="mb-4">建築街廓微氣候專案建置</h1>

            <v-card rounded="lg" border>
                <v-card-title class="font-weight-bold">
                    輸入專案資訊
                </v-card-title>

                <v-card-text>
                    <v-form ref="form">
                        <v-row>
                            <v-col>
                                <v-text-field v-model="climate.name" label="專案名稱" :rules="nameRules"></v-text-field>
                            </v-col>
                        </v-row>

                        <v-row>
                            <v-col>
                                <v-number-input v-model="climate['length']" label="長度"></v-number-input>
                            </v-col>
                        </v-row>

                        <v-row>
                            <v-col>
                                <v-number-input v-model="climate.width" label="寬度"></v-number-input>
                            </v-col>
                        </v-row>

                        <v-row>
                            <v-col>
                                <div class="text-h6">輸入方式</div>
                                <v-radio-group v-model="climate.input_method" inline>
                                    <v-radio label="繪圖輸入" value="draw"></v-radio>
                                    <v-radio label="框選輸入" value="select"></v-radio>
                                </v-radio-group>
                            </v-col>
                        </v-row>
                    </v-form>
                </v-card-text>

                <v-card-actions class="d-flex justify-end">
                    <v-btn color="success" @click="createClimate">創建</v-btn>
                </v-card-actions>
            </v-card>
        </v-container>
    </App>
</template>
