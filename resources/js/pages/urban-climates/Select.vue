<script setup>
import axios from 'axios'
import { ref, onMounted, onUnmounted, computed, nextTick, watch } from 'vue'
import L from 'leaflet'
import 'leaflet/dist/leaflet.css'
import 'leaflet-draw/dist/leaflet.draw.css'
import 'leaflet-draw'
import * as turf from '@turf/turf'
import osmtogeojson from 'osmtogeojson'

delete L.Icon.Default.prototype._getIconUrl
L.Icon.Default.mergeOptions({
    iconRetinaUrl: 'https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/images/marker-icon-2x.png',
    iconUrl: 'https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/images/marker-icon.png',
    shadowUrl: 'https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/images/marker-shadow.png',
})

const building = ref(buildingData)
const climate = ref(climateData)

const mapContainer = ref(null)
let map = null
let drawControl = null
let drawnItems = null

const drawingPoints = ref([])
const drawnPoints = ref([])
const currentAreaInfo = ref({
    area: 0,
    buildings: []
})

const mapOptions = {
    center: [25.0330, 121.5654],
    zoom: 16,
    maxZoom: 19,
    minZoom: 10,
    zoomControl: true,
    attributionControl: false,
    dragging: true,
    scrollWheelZoom: true,
    doubleClickZoom: true,
}

const initMap = () => {
    if (mapContainer.value && !map) {
        map = L.map(mapContainer.value, mapOptions)

        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            attribution: '© OpenStreetMap contributors',
            maxZoom: 19,
        }).addTo(map)

        initDrawingFeatures()

        nextTick(() => {
            map.invalidateSize()
        })
    }
}

const initDrawingFeatures = () => {
    drawnItems = new L.FeatureGroup()
    map.addLayer(drawnItems)
    drawControl = new L.Control.Draw({
        position: 'topright',
        draw: {
            polygon: {
                shapeOptions: {
                    color: '#3388ff',
                    weight: 3,
                    fillOpacity: 0.2
                },
                allowIntersection: false,
                drawError: {
                    color: '#e1e100',
                    message: '<strong>錯誤:</strong> 多邊形邊緣不能相交!'
                },
                icon: new L.DivIcon({
                    iconSize: new L.Point(8, 8),
                    className: 'leaflet-div-icon leaflet-editing-icon'
                })
            },
            polyline: false,
            rectangle: {
                shapeOptions: {
                    color: '#3388ff',
                    weight: 3,
                    fillOpacity: 0.2
                }
            },
            circle: false,
            marker: false,
            circlemarker: false
        },
        edit: {
            featureGroup: drawnItems,
            remove: true
        }
    })
    map.addControl(drawControl)
    map.on(L.Draw.Event.CREATED, onDrawCreated)
    map.on(L.Draw.Event.EDITED, onDrawEdited)
    map.on(L.Draw.Event.DELETED, onDrawDeleted)
}

const onDrawCreated = async (e) => {
    const { layer, layerType } = e
    let coordinates = []
    if (layerType === 'polygon') {
        coordinates = layer.getLatLngs()[0].map(latlng => [latlng.lng, latlng.lat])
    } else if (layerType === 'rectangle') {
        const bounds = layer.getBounds()
        coordinates = [
            [bounds.getWest(), bounds.getNorth()],
            [bounds.getEast(), bounds.getNorth()],
            [bounds.getEast(), bounds.getSouth()],
            [bounds.getWest(), bounds.getSouth()]
        ]
    }
    drawingPoints.value = coordinates

    await calculateAreaInfo(coordinates)

    drawnItems.addLayer(layer)
    drawnPoints.value.push({
        area: currentAreaInfo.value.area,
        coordinates: coordinates,
        type: layerType,
    })

    const popupContent = createPopupContent()
    layer.bindPopup(popupContent).openPopup()
}

const onDrawEdited = async (e) => {
    const layers = e.layers
    layers.eachLayer(async (layer) => {
        let OldCoordinates = [...drawingPoints.value]

        let coordinates = []
        if (layer instanceof L.Polygon) {
            coordinates = layer.getLatLngs()[0].map(latlng => [latlng.lng, latlng.lat])
        } else if (layer instanceof L.Rectangle) {
            const bounds = layer.getBounds()
            coordinates = [
                [bounds.getWest(), bounds.getNorth()],
                [bounds.getEast(), bounds.getNorth()],
                [bounds.getEast(), bounds.getSouth()],
                [bounds.getWest(), bounds.getSouth()]
            ]
        }
        drawingPoints.value = coordinates

        await calculateAreaInfo(coordinates)

        const drawnItem = drawnPoints.value.find(item =>
            item.coordinates.length === OldCoordinates.length &&
            item.coordinates.every((coord, index) =>
                coord[0] === OldCoordinates[index][0] && coord[1] === OldCoordinates[index][1]
            )
        )
        if (drawnItem) {
            drawnItem.coordinates = coordinates
            drawnItem.area = currentAreaInfo.value.area
        }

        const popupContent = createPopupContent()
        layer.setPopupContent(popupContent)
    })
}

const onDrawDeleted = (e) => {
    const layers = e.layers
    layers.eachLayer(async (layer) => {
        let OldCoordinates = [...drawingPoints.value]

        let coordinates = []
        if (layer instanceof L.Polygon) {
            coordinates = layer.getLatLngs()[0].map(latlng => [latlng.lng, latlng.lat])
        } else if (layer instanceof L.Rectangle) {
            const bounds = layer.getBounds()
            coordinates = [
                [bounds.getWest(), bounds.getNorth()],
                [bounds.getEast(), bounds.getNorth()],
                [bounds.getEast(), bounds.getSouth()],
                [bounds.getWest(), bounds.getSouth()]
            ]
        }

        const drawnItem = drawnPoints.value.find(item =>
            item.coordinates.length === OldCoordinates.length &&
            item.coordinates.every((coord, index) =>
                coord[0] === OldCoordinates[index][0] && coord[1] === OldCoordinates[index][1]
            )
        )
        if (drawnItem) {
            drawnItem.needDelete = true
        }
    })
}

const fetchBuildingsFromOSM = async (minLat, minLng, maxLat, maxLng) => {
    const overpassUrl = 'https://overpass.kumi.systems/api/interpreter'
    const query = `
        [out:json][timeout:25];
        (
        way["building"]["height"](${minLat},${minLng},${maxLat},${maxLng});
        relation["building"]["height"](${minLat},${minLng},${maxLat},${maxLng});
        );
        out geom;
    `

    const response = await axios.post(overpassUrl, query, {
        headers: { 'Content-Type': 'text/plain' }
    })
    const geojson = osmtogeojson(response.data)

    const buildings = geojson.features.map((feature, index) => {
        const properties = feature.properties || {}
        const geometry = feature.geometry
        let centerLat, centerLng
        if (geometry.type === 'Polygon' && geometry.coordinates[0]) {
            const coords = geometry.coordinates[0]
            const lats = coords.map(coord => coord[1])
            const lngs = coords.map(coord => coord[0])
            centerLat = lats.reduce((a, b) => a + b, 0) / lats.length
            centerLng = lngs.reduce((a, b) => a + b, 0) / lngs.length
        } else if (geometry.type === 'Point') {
            centerLng = geometry.coordinates[0]
            centerLat = geometry.coordinates[1]
        }
        return {
            id: properties.id,
            name: properties.tags.name || '未命名建築物',
            buildingType: properties.tags.building || '未指定',
            height: properties.tags.height,
            levels: properties.tags['building:levels'] || null,
            address: properties.tags['addr:full'] ||
                (properties.tags['addr:street'] ?
                    `${properties.tags['addr:postcode']}${properties.tags['addr:city']}${properties.tags['addr:district']}${properties.tags['addr:place'] ?? ''}${properties.tags['addr:street']}${properties.tags['addr:housenumber']}號`.trim() :
                    '地址未知'),
            centerLat: centerLat,
            centerLng: centerLng,
            geometry: geometry,
            properties: properties
        }
    })

    return buildings
}

const calculateAreaInfo = async (coordinates) => {
    if (coordinates.length < 4) return

    const closedCoordinates = [...coordinates, coordinates[0]]
    const polygon = turf.polygon([closedCoordinates])
    const area = turf.area(polygon)
    const bbox = turf.bbox(polygon)
    const [minLng, minLat, maxLng, maxLat] = bbox

    const buildingsData = await fetchBuildingsFromOSM(minLat, minLng, maxLat, maxLng)

    currentAreaInfo.value = {
        area: area,
        buildings: buildingsData
    }
}

const createPopupContent = () => {
    const areaInSqMeters = currentAreaInfo.value.area
    const areaInSqKm = (areaInSqMeters / 1000000).toFixed(6)
    const buildings = currentAreaInfo.value.buildings

    let buildingListHtml = ''
    if (buildings.length > 0) {
        buildingListHtml = `
            <div class="building-list" style="max-height: 200px; overflow-y: auto; margin-top: 10px;">
                <strong>建築物詳細資訊:</strong>
                ${buildings.slice(0, 10).map((building, index) => `
                    <div style="margin: 8px 0; padding: 8px; border: 1px solid #ddd; border-radius: 4px; background-color: #f9f9f9;">
                        <div><strong>建築物 ${index + 1}:</strong> ${building.name}</div>
                        <div><strong>類型:</strong> ${building.buildingType}</div>
                        ${building.height ? `<div><strong>高度:</strong> ${building.height}</div>` : ''}
                        ${building.levels ? `<div><strong>樓層數:</strong> ${building.levels}</div>` : ''}
                        <div><strong>地址:</strong> ${building.address}</div>
                    </div>
                `).join('')}
                ${buildings.length > 10 ? `<div style="text-align: center; color: #666; font-style: italic;">... 還有 ${buildings.length - 10} 棟建築物</div>` : ''}
            </div>
        `
    }

    return `
        <div style="min-width: 300px; max-width: 400px;">
            <h4 style="margin: 0 0 10px 0; color: #333;">圈選區域資訊</h4>
            <div style="margin-bottom: 10px;">
                <strong>面積:</strong> ${areaInSqMeters.toFixed(2)} 平方米 (${areaInSqKm} 平方公里)
            </div>
            <div style="margin-bottom: 10px;">
                <strong>查詢到公開建築物資料:</strong> ${buildings.length} 棟
            </div>
            ${buildingListHtml}
        </div>
    `
}

function storeShape(shape) {
    const old = { ...shape }

    axios.post(`/buildings/${building.value.id}/urban-climates/${climate.value.id}/shapes`, shape).then(response => {
        const findedShape = drawnPoints.value.find(item => item.coordinates === shape.coordinates)
        if (findedShape) {
            Object.assign(findedShape, { ...response.data, oldData: old })
        }
    })
}

function updateShape(shape) {
    if (!shape.id) return

    const old = { ...shape }

    axios.put(`/buildings/${building.value.id}/urban-climates/${climate.value.id}/shapes/${shape.id}`, shape).then(response => {
        const findedShape = drawnPoints.value.find(item => item.coordinates === shape.coordinates)
        if (findedShape) {
            Object.assign(findedShape, { ...response.data, oldData: old })
        }
    })
}

function destroyShape(shape) {
    if (!shape.id) return

    axios.delete(`/buildings/${building.value.id}/urban-climates/${climate.value.id}/shapes/${shape.id}`).then(response => {
        drawnPoints.value = drawnPoints.value.filter(item => item.id !== shape.id)
    })
}

watch(drawnPoints, (newVal) => {
    newVal.forEach(newItem => {
        if (newItem.id) {
            if (newItem.needDelete) {
                destroyShape(newItem)
                return
            }

            const oldData = newItem.oldData
            const newData = { ...newItem, oldData: null }
            if (oldData.id == newData.id &&
                JSON.stringify(oldData.coordinates) === JSON.stringify(newData.coordinates) &&
                oldData.height === newData.height &&
                oldData.area === newData.area &&
                oldData.is_target === newData.is_target &&
                oldData.type === newData.type) {
                return
            }

            updateShape(newItem)
        } else {
            storeShape(newItem)
        }
    })
}, { deep: true })

onMounted(() => {
    nextTick(() => {
        initMap()
    })
})

onUnmounted(() => {
    if (map) {
        map.off()
        if (drawnItems) {
            drawnItems.clearLayers()
        }
        map.remove()
        map = null
    }
})
</script>

<template>
    <v-card>
        <v-card-title>
            Urban Climate 建築物高度分析地圖
        </v-card-title>
        <v-card-text>
            <v-row>
                <v-col>
                    <v-alert type="info" variant="outlined">
                        <ul>
                            <li>使用地圖右上角的繪圖工具圈選區域</li>
                            <li>可以繪製多邊形或矩形來圈選範圍</li>
                            <li>圈選完成後會自動計算區域面積和建築物統計資訊</li>
                            <li>點擊圈選區域的 popup 可查看詳細資訊</li>
                            <li>可以編輯或刪除已繪製的區域</li>
                        </ul>
                    </v-alert>
                </v-col>
            </v-row>
            <v-row class="mb-4">
                <v-col>
                    <v-alert type="info" variant="outlined">
                        <strong>最新圈選:</strong> {{ drawingPoints.length }} 個座標點
                    </v-alert>
                </v-col>
                <v-col>
                    <v-card class="fill-height" variant="flat" border="success lg">
                        <v-chip v-for="item in drawnPoints" :key="item.id" class="ma-2" color="blue">
                            {{ item.type.charAt(0).toUpperCase() + item.type.slice(1) }}
                            ({{ item.coordinates.length }}點)
                        </v-chip>
                    </v-card>
                </v-col>
            </v-row>
            <div ref="mapContainer" class="map-container"></div>
        </v-card-text>
    </v-card>
</template>

<style scoped>
.map-container {
    width: 100%;
    height: 60vh;
    border-radius: 8px;
    overflow: hidden;
    position: relative;
    z-index: 1;
}

:deep(.leaflet-draw-toolbar) {
    background: white;
    border-radius: 4px;
    box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
}

:deep(.leaflet-draw-toolbar a) {
    background-color: white;
    border: 1px solid #ccc;
}

:deep(.leaflet-draw-toolbar a:hover) {
    background-color: #f4f4f4;
}

:deep(.leaflet-popup-content) {
    margin: 8px 12px;
    line-height: 1.4;
}

:deep(.leaflet-popup-content h4) {
    margin: 0 0 10px 0;
    color: #1976d2;
}

:deep(.building-list) {
    max-height: 200px;
    overflow-y: auto;
}
</style>
