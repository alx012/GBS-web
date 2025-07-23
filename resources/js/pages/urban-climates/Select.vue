<script setup>
import * as turf from '@turf/turf'
import axios from 'axios'
import L from 'leaflet'
import 'leaflet-draw'
import 'leaflet-draw/dist/leaflet.draw.css'
import 'leaflet/dist/leaflet.css'
import osmtogeojson from 'osmtogeojson'
import { defineProps, nextTick, onMounted, onUnmounted, ref, watch } from 'vue'

delete L.Icon.Default.prototype._getIconUrl
L.Icon.Default.mergeOptions({
    iconRetinaUrl: 'https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/images/marker-icon-2x.png',
    iconUrl: 'https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/images/marker-icon.png',
    shadowUrl: 'https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/images/marker-shadow.png',
})

const props = defineProps({
    buildingData: Object,
    climateData: Object,
})

const snackbar = ref({
    isVisible: false,
    text: '',
    color: 'success',
})
const isLoading = ref(false)
const isDialogVisible = ref(false)
const isInteracting = ref(false)
const mapContainer = ref(null)
const activeShape = ref(null)
const editableHeight = ref(null)

let map = null
let drawnItemsLayer = null
let layerShapeMap = new Map()

const showSnackbar = (text, color = 'success') => {
    snackbar.value = { isVisible: true, text, color }
}

const handleAsyncOperation = async (asyncFn, messages) => {
    isLoading.value = true
    showSnackbar(messages.loading, 'info')
    try {
        await asyncFn()
        showSnackbar(messages.success, 'success')
        return true
    } catch (error) {
        console.error(`${messages.error}:`, error)
        showSnackbar(messages.error, 'error')
        return false
    } finally {
        isLoading.value = false
    }
}

const openShapeDialog = shape => {
    if (isInteracting.value) return
    activeShape.value = shape
    editableHeight.value = (shape.height !== null && shape.height !== undefined) ? parseFloat(shape.height) : null
    isDialogVisible.value = true
}

const getCoordinatesFromLayer = layer => {
    if (layer instanceof L.Polygon) {
        const latlngs = layer.getLatLngs()[0]
        return [...latlngs.map(p => [p.lng, p.lat]), [latlngs[0].lng, latlngs[0].lat]]
    }
    if (layer instanceof L.Rectangle) {
        const b = layer.getBounds()
        return [
            [b.getWest(), b.getNorth()],
            [b.getEast(), b.getNorth()],
            [b.getEast(), b.getSouth()],
            [b.getWest(), b.getSouth()],
            [b.getWest(), b.getNorth()],
        ]
    }
    return []
}

const shapeApiService = {
    async create(shapeData) {
        const { data } = await axios.post(`/buildings/${props.buildingData.id}/urban-climates/${props.climateData.id}/shapes`, shapeData)
        return data
    },
    async update(shapeId, shapeData) {
        const { data } = await axios.put(`/buildings/${props.buildingData.id}/urban-climates/${props.climateData.id}/shapes/${shapeId}`, shapeData)
        return data
    },
    async destroy(shapeId) {
        await axios.delete(`/buildings/${props.buildingData.id}/urban-climates/${props.climateData.id}/shapes/${shapeId}`)
    },
}

const fetchBuildingsFromOSM = async bounds => {
    try {
        const overpassUrl = 'https://overpass-api.de/api/interpreter'
        const s = bounds.getSouth()
        const w = bounds.getWest()
        const n = bounds.getNorth()
        const e = bounds.getEast()
        const bboxStr = `${s},${w},${n},${e}`

        const query = `
                        [out:json][timeout:25];
                        (
                            way["building"]["height"](${bboxStr});
                            relation["building"]["height"](${bboxStr});
                        );
                        out geom;
                    `
        const response = await axios.post(overpassUrl, `data=${encodeURIComponent(query)}`, {
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        })
        const geojson = osmtogeojson(response.data)
        return geojson.features.filter(f => f.geometry && (f.geometry.type === 'Polygon' || f.geometry.type === 'MultiPolygon'))
    } catch (error) {
        console.error('從 OSM 獲取建築物資料時發生錯誤:', error)
        showSnackbar('無法獲取建築物資料，可能請求過於頻繁。', 'error')
        return []
    }
}

const calculateShapeDetails = async shape => {
    if (!shape.coordinates || shape.coordinates.length < 3) return

    const turfPolygon = turf.polygon([shape.coordinates])
    shape.area = turf.area(turfPolygon)

    const bbox = turf.bbox(turfPolygon)
    const bounds = L.latLngBounds([bbox[1], bbox[0]], [bbox[3], bbox[2]])
    const buildings = await fetchBuildingsFromOSM(bounds)

    shape.buildingDetails = buildings
        .map(b => {
            const tags = b.properties.tags || {}
            const addressParts = [
                tags['addr:city'],
                tags['addr:district'],
                tags['addr:street'],
                tags['addr:housenumber'] ? `${tags['addr:housenumber']}號` : '',
            ].filter(Boolean)

            return {
                id: b.id,
                name: tags.name || tags['name:zh'] || '未命名建築物',
                address: addressParts.length > 0 ? addressParts.join('') : '無地址資訊',
                height: parseFloat(tags.height) || null,
            }
        })
        .filter(b => b.height !== null && b.height > 0)

    const heights = shape.buildingDetails.map(b => b.height)

    shape.height = heights.length > 0
        ? heights.reduce((sum, h) => sum + h, 0) / heights.length
        : null
}

const getStyleForShape = shape => {
    const baseStyle = { weight: 3, fillOpacity: 0.2 }
    if (shape.is_target) {
        return { ...baseStyle, color: '#ff8c00' }
    }
    return { ...baseStyle, color: '#3388ff' }
}

const addShapeToMap = shape => {
    let layer
    const style = getStyleForShape(shape)

    if (!shape.coordinates || shape.coordinates.length === 0) {
        console.warn('Shape with no coordinates, skipping:', shape)
        return
    }
    const latlngs = shape.coordinates.map(coord => L.latLng(coord[1], coord[0]))

    if (shape.type === 'polygon') {
        layer = L.polygon(latlngs, style)
    } else if (shape.type === 'rectangle') {
        const bounds = L.latLngBounds(latlngs)
        layer = L.rectangle(bounds, style)
    }

    if (layer) {
        const layerId = L.Util.stamp(layer)
        layerShapeMap.set(layerId, shape)
        layer.on('click', () => openShapeDialog(shape))
        drawnItemsLayer.addLayer(layer)
    }
}

const handleDrawCreate = async e => {
    const { layer, layerType } = e

    const newShape = {
        type: layerType,
        coordinates: getCoordinatesFromLayer(layer),
        is_target: false,
        area: 0,
        height: null,
        buildingDetails: [],
    }

    const success = await handleAsyncOperation(async () => {
        await calculateShapeDetails(newShape)
        const createdShape = await shapeApiService.create(newShape)
        Object.assign(newShape, createdShape)
        props.climateData.shapes.push(newShape)

        const layerId = L.Util.stamp(layer)
        layerShapeMap.set(layerId, newShape)
        layer.on('click', () => openShapeDialog(newShape))
        layer.setStyle(getStyleForShape(newShape))
        drawnItemsLayer.addLayer(layer)
    }, {
        loading: '正在分析並儲存新區域...',
        success: '新區域已成功儲存',
        error: '儲存新區域失敗',
    })

    if (!success) {
        drawnItemsLayer.removeLayer(layer)
    }
}

const handleDrawEdit = e => {
    e.layers.eachLayer(async layer => {
        const layerId = L.Util.stamp(layer)
        const shape = layerShapeMap.get(layerId)
        if (!shape) return

        shape.coordinates = getCoordinatesFromLayer(layer)

        await handleAsyncOperation(async () => {
            await calculateShapeDetails(shape)
            const payload = {
                coordinates: shape.coordinates,
                area: shape.area,
                height: shape.height,
                is_target: shape.is_target,
                type: shape.type,
            }
            const updatedShape = await shapeApiService.update(shape.id, payload)
            Object.assign(shape, updatedShape)
            layer.setStyle(getStyleForShape(shape))
        }, {
            loading: '正在更新區域資料...',
            success: '區域資料已更新',
            error: '更新區域資料失敗',
        })
    })
}

const handleDrawDelete = e => {
    e.layers.eachLayer(async layer => {
        const layerId = L.Util.stamp(layer)
        const shape = layerShapeMap.get(layerId)
        if (!shape) return

        await handleAsyncOperation(async () => {
            await shapeApiService.destroy(shape.id)
            const index = props.climateData.shapes.findIndex(s => s.id === shape.id)
            if (index > -1) {
                props.climateData.shapes.splice(index, 1)
            }
            layerShapeMap.delete(layerId)
        }, {
            loading: '正在刪除區域...',
            success: '區域已成功刪除',
            error: '刪除區域失敗',
        })
    })
}

const updateShapeFromDialog = async () => {
    if (!activeShape.value) return

    const shape = activeShape.value
    const originalHeight = shape.height
    shape.height = editableHeight.value

    const success = await handleAsyncOperation(async () => {
        const payload = { height: shape.height, is_target: shape.is_target }
        const updatedShape = await shapeApiService.update(shape.id, payload)
        Object.assign(shape, updatedShape)

        const oldTarget = props.climateData.shapes.find(s => s.id !== shape.id && s.is_target)
        if (shape.is_target && oldTarget) {
            oldTarget.is_target = false
            await shapeApiService.update(oldTarget.id, { is_target: false })
        }
    }, {
        loading: '正在儲存變更...',
        success: '區域資訊已成功更新',
        error: '更新失敗',
    })

    renderShapesOnMap()

    if (success) {
        isDialogVisible.value = false
    } else {
        shape.height = originalHeight
    }
}

const renderShapesOnMap = () => {
    if (!map || !props.climateData?.shapes) return

    drawnItemsLayer.clearLayers()
    layerShapeMap.clear()
    props.climateData.shapes.forEach(addShapeToMap)
}

const loadInitialShapeData = async () => {
    const shapesToUpdate = props.climateData?.shapes?.filter(s => s && s.coordinates)
    if (!shapesToUpdate || shapesToUpdate.length === 0) return

    await handleAsyncOperation(async () => {
        const promises = shapesToUpdate.map(shape => calculateShapeDetails(shape))
        await Promise.all(promises)
    }, {
        loading: '正在載入現有區域的建築資料...',
        success: '建築資料載入完成',
        error: '載入建築資料時發生錯誤',
    })
}

const initializeMap = () => {
    if (!mapContainer.value || map) return

    let center = [25.0330, 121.5654]
    if (props.climateData.shapes && props.climateData.shapes.length > 0) {
        const firstShape = props.climateData.shapes[0]
        if (firstShape.coordinates && firstShape.coordinates.length > 0) {
            const latlngs = firstShape.coordinates.map(coord => L.latLng(coord[1], coord[0]))
            const bounds = L.latLngBounds(latlngs)
            center = bounds.getCenter()
        }
    }

    map = L.map(mapContainer.value, {
        center: center,
        zoom: 16,
    })

    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '© OpenStreetMap contributors',
    }).addTo(map)

    drawnItemsLayer = new L.FeatureGroup()
    map.addLayer(drawnItemsLayer)

    const drawControl = new L.Control.Draw({
        position: 'topright',
        draw: {
            polygon: { shapeOptions: getStyleForShape({ is_target: false }) },
            rectangle: { shapeOptions: getStyleForShape({ is_target: false }) },
            polyline: false, circle: false, marker: false, circlemarker: false,
        },
        edit: { featureGroup: drawnItemsLayer },
    })
    map.addControl(drawControl)

    map.on(L.Draw.Event.CREATED, handleDrawCreate)
    map.on(L.Draw.Event.EDITED, handleDrawEdit)
    map.on(L.Draw.Event.DELETED, handleDrawDelete)
    map.on('draw:editstart', () => isInteracting.value = true)
    map.on('draw:deletestart', () => isInteracting.value = true)
    map.on('draw:editstop', () => isInteracting.value = false)
    map.on('draw:deletestop', () => isInteracting.value = false)

    renderShapesOnMap()
}

watch(() => props.climateData, (newData) => {
    if (map && newData?.shapes) {
        renderShapesOnMap()
    }
}, { deep: true, immediate: true })

onMounted(() => {
    nextTick(() => {
        initializeMap()
        loadInitialShapeData()
    })
})

onUnmounted(() => {
    if (map) {
        map.off()
        map.remove()
        map = null
    }
})
</script>

<template>
    <v-snackbar v-model="snackbar.isVisible" :color="snackbar.color" :timeout="4000" location="top">
        {{ snackbar.text }}
        <template #actions>
            <v-btn variant="text" @click="snackbar.isVisible = false">
                關閉
            </v-btn>
        </template>
    </v-snackbar>

    <v-dialog v-model="isDialogVisible" max-width="600px">
        <v-card v-if="activeShape">
            <v-card-title class="text-h5 text-primary">
                <v-icon class="mr-2">mdi-map-marker-radius</v-icon>
                區域資訊
            </v-card-title>
            <v-divider />
            <v-card-text>
                <v-list-item class="px-0">
                    <v-list-item-title class="font-weight-bold">面積</v-list-item-title>
                    <v-list-item-subtitle>{{ activeShape.area ? Math.round(activeShape.area) : 'N/A' }}
                        平方米</v-list-item-subtitle>
                </v-list-item>

                <v-divider class="my-3" />

                <v-switch v-model="activeShape.is_target" label="標記為目標區域" color="primary" inset class="pl-1" />

                <v-divider class="my-3" />

                <div class="text-subtitle-1 font-weight-bold mb-2">平均高度</div>
                <v-text-field v-model.number="editableHeight" type="number" label="平均建築物高度" suffix="公尺"
                    variant="outlined" density="compact" placeholder="無資料，可手動輸入" clearable />
                <div class="text-caption text-medium-emphasis mt-1">
                    系統自動計算值約為：{{ activeShape.height !== null ? (Math.round(activeShape.height * 100) / 100) : '無資料' }}
                    <span v-if="activeShape.height !== null">公尺</span>
                </div>

                <v-divider class="my-3" />

                <v-expansion-panels variant="accordion">
                    <v-expansion-panel>
                        <v-expansion-panel-title>
                            <div class="text-subtitle-1 font-weight-bold">
                                範圍內建築物細節 ({{ activeShape.buildingDetails ? activeShape.buildingDetails.length : 0 }} 棟)
                            </div>
                        </v-expansion-panel-title>
                        <v-expansion-panel-text class="py-0">
                            <v-list v-if="activeShape.buildingDetails && activeShape.buildingDetails.length > 0"
                                density="compact" class="py-0" style="max-height: 250px; overflow-y: auto;">
                                <div v-for="(building, index) in activeShape.buildingDetails"
                                    :key="building.id || index">
                                    <v-list-item class="px-1 py-2">
                                        <v-list-item-title class="font-weight-bold">
                                            {{ building.name }}
                                        </v-list-item-title>
                                        <v-list-item-subtitle>{{ building.address }}</v-list-item-subtitle>
                                        <template #append>
                                            <v-chip label size="small" color="primary" variant="tonal">{{
                                                Math.round(building.height * 100) / 100 }} 公尺</v-chip>
                                        </template>
                                    </v-list-item>
                                    <v-divider v-if="index < activeShape.buildingDetails.length - 1" />
                                </div>
                            </v-list>
                            <div v-else class="text-caption text-medium-emphasis pa-4 text-center">
                                在此範圍內未找到具有高度資訊的建築物。
                            </div>
                        </v-expansion-panel-text>
                    </v-expansion-panel>
                </v-expansion-panels>

            </v-card-text>
            <v-divider />
            <v-card-actions>
                <v-spacer />
                <v-btn variant="text" @click="isDialogVisible = false">
                    取消
                </v-btn>
                <v-btn color="primary" variant="flat" @click="updateShapeFromDialog">
                    儲存變更
                </v-btn>
            </v-card-actions>
        </v-card>
    </v-dialog>

    <v-card>
        <v-card-title>Urban Climate 建築物高度分析地圖</v-card-title>
        <v-card-text>
            <v-alert type="info" variant="tonal" class="mb-4" density="compact">
                <ul class="pl-4">
                    <li>使用地圖右上角的工具來繪製、編輯或刪除區域。</li>
                    <li><span class="font-weight-bold" style="color:#ff8c00">橘色</span>代表目標區域，<span
                            class="font-weight-bold" style="color:#3388ff">藍色</span>代表一般區域。</li>
                    <li>點擊已圈選的區域可查看、修改資訊或標記為目標。</li>
                </ul>
            </v-alert>
            <div ref="mapContainer" class="map-container rounded-lg border">
                <v-overlay v-model="isLoading" class="d-flex align-center justify-center" contained persistent>
                    <v-card class="pa-4 text-center" elevation="4">
                        <v-progress-circular indeterminate size="64" color="primary" />
                        <div class="mt-4 text-h6">處理中...</div>
                    </v-card>
                </v-overlay>
            </div>
        </v-card-text>
    </v-card>
</template>

<style scoped>
.map-container {
    width: 100%;
    height: 60vh;
    position: relative;
    z-index: 1;
}
</style>
