<script setup>
import axios from 'axios'
import App from '../../layouts/App.vue'
import { ref, reactive } from 'vue'

const props = defineProps({
    buildingData: {
        type: Object,
        required: true
    }
})

const levelName = ref('')
const loading = ref(false)

const snackbar = reactive({
    show: false,
    text: '',
    color: 'error'
})

function showSnackbar(message, color = 'error') {
    snackbar.text = message
    snackbar.color = color
    snackbar.show = true
}

async function createLevel() {
    if (!levelName.value.trim()) {
        showSnackbar('專案名稱為必填項', 'warning')
        return
    }
    loading.value = true

    try {
        const response = await axios.post(`/buildings/${props.buildingData.id}/project-levels`, {
            name: levelName.value
        })
        window.location.href = `/buildings/${props.buildingData.id}/project-levels/${response.data.id}/edit`

    } catch (error) {
        console.error('專案創建失敗:', error)
        const errorMessage = error.response?.data?.message || '專案創建失敗，請稍後再試'
        showSnackbar(errorMessage, 'error')
    } finally {
        loading.value = false
    }
}
</script>

<template>
    <App>
        <v-container>
            <h1 class="mb-4">專案徽章建置</h1>

            <v-card rounded="lg" border>
                <v-card-title>{{ $t('new') }} {{ $t('project') }}</v-card-title>
                <v-card-text>
                    <v-text-field v-model="levelName" label="專案名稱" variant="outlined" @keyup.enter="createLevel"
                        :disabled="loading"></v-text-field>
                </v-card-text>
                <v-card-actions>
                    <v-spacer></v-spacer>
                    <v-btn color="success" @click="createLevel" :loading="loading" :disabled="loading">
                        新增
                    </v-btn>
                </v-card-actions>
            </v-card>

            <v-snackbar v-model="snackbar.show" :color="snackbar.color" :timeout="3000" location="top center">
                {{ snackbar.text }}
                <template v-slot:actions>
                    <v-btn color="white" variant="text" @click="snackbar.show = false">
                        關閉
                    </v-btn>
                </template>
            </v-snackbar>
        </v-container>
    </App>
</template>
