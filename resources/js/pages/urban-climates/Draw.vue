<script setup>
import axios from 'axios'
import { computed, defineProps, nextTick, onMounted, onUnmounted, ref, watch } from 'vue'

const props = defineProps({
    buildingData: Object,
    climateData: Object,
})

const snackbar = ref({ isVisible: false, text: '', color: 'success' })
const isLoading = ref(false)
const isDialogVisible = ref(false)
const activeShape = ref(null)
const editableInfo = ref({ name: '', height: null, is_target: false })

const canvasRef = ref(null)
let canvasContext = null
const shapeList = ref([])

const drawingState = ref({
    mode: 'select',
    isDrawing: false,
    points: [],
    mousePosition: null,
    snappedVertex: null,
})

const canvasState = ref({
    scale: 1,
    offset: { x: 0, y: 0 },
    isPanning: false,
    panStart: { x: 0, y: 0 },
})

const drawingOptions = ref({
    snapToGrid: false,
    orthoMode: false,
})

const GRID_SIZE = 20
const SNAP_DISTANCE = 10
const SCALE_UNIT = 0.01
const PIXEL_TO_SQ_METER = SCALE_UNIT * SCALE_UNIT

const isDrawingPoly = computed(() => drawingState.value.isDrawing && drawingState.value.mode === 'polygon')
const isOrthoModeDisabled = computed(() => drawingState.value.mode !== 'polygon')

const displaySnackbar = (text, color = 'success') => {
    snackbar.value = { isVisible: true, text, color }
}

const executeAsyncOperation = async (asyncFn, messages) => {
    isLoading.value = true
    displaySnackbar(messages.loading, 'info')
    try {
        const result = await asyncFn()
        displaySnackbar(messages.success, 'success')
        return result
    } catch (error) {
        console.error(`${messages.error}:`, error)
        displaySnackbar(`${messages.error}: ${error.message || '未知錯誤'}`, 'error')
        return null
    } finally {
        isLoading.value = false
    }
}

const apiShapeService = {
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

const showShapeDialog = shape => {
    activeShape.value = shape
    editableInfo.value = {
        name: shape.name || '未命名區域',
        height: shape.height !== null ? parseFloat(shape.height) : null,
        is_target: shape.is_target,
    }
    isDialogVisible.value = true
}

const saveShapeChanges = async () => {
    if (!activeShape.value) return
    const payload = { ...editableInfo.value }
    const updatedShape = await executeAsyncOperation(
        () => apiShapeService.update(activeShape.value.id, payload),
        { loading: '正在儲存變更...', success: '區域資訊已成功更新', error: '更新失敗' },
    )
    if (updatedShape) {
        Object.assign(activeShape.value, updatedShape)
        if (activeShape.value.is_target) {
            const oldTarget = shapeList.value.find(s => s.id !== activeShape.value.id && s.is_target)
            if (oldTarget) {
                oldTarget.is_target = false
                const updatedOldTarget = await executeAsyncOperation(() => apiShapeService.update(oldTarget.id, { is_target: false }), { loading: '更新舊目標狀態...', success: '舊目標已更新', error: '更新失敗' })
                if (updatedOldTarget) Object.assign(oldTarget, updatedOldTarget)
            }
        }
        refreshCanvas()
        isDialogVisible.value = false
    }
}

const removeShape = async () => {
    if (!activeShape.value) return
    await executeAsyncOperation(async () => {
        await apiShapeService.destroy(activeShape.value.id)
        const index = shapeList.value.findIndex(s => s.id === activeShape.value.id)
        if (index > -1) shapeList.value.splice(index, 1)
        isDialogVisible.value = false
        activeShape.value = null
        refreshCanvas()
    }, { loading: '正在刪除...', success: '區域已刪除', error: '刪除失敗' })
}

const resetDrawingState = () => {
    drawingState.value.isDrawing = false
    drawingState.value.points = []
    drawingState.value.mousePosition = null
    drawingState.value.snappedVertex = null
    refreshCanvas()
}

const changeDrawingMode = mode => {
    if (drawingState.value.isDrawing) resetDrawingState()
    drawingState.value.mode = mode
}

const convertScreenToWorld = (screenX, screenY) => {
    if (!canvasRef.value) return { x: 0, y: 0 }
    const { width, height } = canvasRef.value
    const worldX = (screenX - width / 2) / canvasState.value.scale - canvasState.value.offset.x
    const worldY = (screenY - height / 2) / canvasState.value.scale - canvasState.value.offset.y
    return { x: worldX, y: worldY }
}

const processCoordinates = rawPos => {
    let pos = { ...rawPos }
    const { points } = drawingState.value
    const lastPoint = points.length > 0 ? points[points.length - 1] : null

    drawingState.value.snappedVertex = null
    if (drawingState.value.mode === 'polygon' && points.length > 0) {
        for (const point of points) {
            if (getDistance(pos, point) < SNAP_DISTANCE / canvasState.value.scale) {
                drawingState.value.snappedVertex = point
                return point
            }
        }
    }

    if (drawingOptions.value.orthoMode && lastPoint && drawingState.value.mode === 'polygon') {
        if (Math.abs(pos.x - lastPoint.x) > Math.abs(pos.y - lastPoint.y)) pos.y = lastPoint.y
        else pos.x = lastPoint.x
    }

    if (drawingOptions.value.snapToGrid) {
        pos.x = Math.round(pos.x / GRID_SIZE) * GRID_SIZE
        pos.y = Math.round(pos.y / GRID_SIZE) * GRID_SIZE
    }
    return pos
}

const getDistance = (p1, p2) => Math.hypot(p2.x - p1.x, p2.y - p1.y)

const createAndSaveShape = async () => {
    const { mode, points } = drawingState.value
    const name = mode === 'polygon' ? '新多邊形' : '新矩形'
    const newShapeData = { type: mode, coordinates: points, is_target: false, area: calculatePolygonArea(points), height: null, name }
    const createdShape = await executeAsyncOperation(() => apiShapeService.create(newShapeData), { loading: '儲存新區域...', success: '新區域已儲存', error: '儲存失敗' })
    if (createdShape) shapeList.value.push(createdShape)
    resetDrawingState()
    changeDrawingMode('select')
}

const handleWheelZoom = event => {
    event.preventDefault()
    const canvas = canvasRef.value
    const rect = canvas.getBoundingClientRect()
    const mouseX = event.clientX - rect.left
    const mouseY = event.clientY - rect.top

    const worldPosBefore = convertScreenToWorld(mouseX, mouseY)

    const oldScale = canvasState.value.scale
    const newScale = event.deltaY < 0 ? oldScale * 1.1 : oldScale / 1.1
    canvasState.value.scale = Math.max(0.1, Math.min(10, newScale))

    const worldPosAfter = convertScreenToWorld(mouseX, mouseY)

    canvasState.value.offset.x += worldPosAfter.x - worldPosBefore.x
    canvasState.value.offset.y += worldPosAfter.y - worldPosBefore.y

    refreshCanvas()
}

const handleMousePress = event => {
    event.preventDefault()
    if (event.button === 1) {
        canvasState.value.isPanning = true
        canvasState.value.panStart = { x: event.clientX, y: event.clientY }
        return
    }
    if (event.button === 2 && drawingState.value.isDrawing) {
        resetDrawingState()
        return
    }
    if (event.button === 0 && drawingState.value.mode === 'rectangle') {
        drawingState.value.isDrawing = true
        const rect = canvasRef.value.getBoundingClientRect()
        const worldPos = convertScreenToWorld(event.clientX - rect.left, event.clientY - rect.top)
        drawingState.value.points = [processCoordinates(worldPos)]
    }
}

const handleMouseMovement = event => {
    const { isPanning, panStart, scale } = canvasState.value
    if (isPanning) {
        const dx = (event.clientX - panStart.x) / scale
        const dy = (event.clientY - panStart.y) / scale
        canvasState.value.offset.x += dx
        canvasState.value.offset.y += dy
        canvasState.value.panStart = { x: event.clientX, y: event.clientY }
        refreshCanvas()
        return
    }

    const rect = canvasRef.value.getBoundingClientRect()
    const worldPos = convertScreenToWorld(event.clientX - rect.left, event.clientY - rect.top)
    drawingState.value.mousePosition = worldPos

    if (drawingState.value.isDrawing && drawingState.value.mode === 'rectangle') {
        const start = drawingState.value.points[0]
        const end = processCoordinates(worldPos)
        drawingState.value.points = [start, { x: end.x, y: start.y }, end, { x: start.x, y: end.y }]
    }
    refreshCanvas()
}

const handleMouseRelease = async event => {
    if (canvasState.value.isPanning && event.button === 1) {
        canvasState.value.isPanning = false
        return
    }
    if (drawingState.value.isDrawing && drawingState.value.mode === 'rectangle' && event.button === 0) {
        if (drawingState.value.points.length < 4) resetDrawingState()
        else await createAndSaveShape()
    }
}

const handleCanvasClick = event => {
    if (event.button !== 0 || canvasState.value.isPanning) return
    const rect = canvasRef.value.getBoundingClientRect()
    const worldPos = convertScreenToWorld(event.clientX - rect.left, event.clientY - rect.top)

    if (drawingState.value.mode === 'select') {
        const clickedShape = shapeList.value.slice().reverse().find(s => checkPointInPolygon(worldPos, s.coordinates))
        if (clickedShape) showShapeDialog(clickedShape)
    } else if (drawingState.value.mode === 'polygon') {
        if (drawingState.value.snappedVertex && drawingState.value.snappedVertex === drawingState.value.points[0] && drawingState.value.points.length >= 2) {
            createAndSaveShape()
            return
        }
        drawingState.value.isDrawing = true
        drawingState.value.points.push(processCoordinates(worldPos))
        refreshCanvas()
    }
}

const handleDoubleClick = event => {
    if (drawingState.value.mode === 'polygon' && drawingState.value.isDrawing) {
        event.preventDefault()
        if (drawingState.value.points.length < 3) {
            displaySnackbar('多邊形至少需要3個點', 'warning')
            resetDrawingState()
        } else {
            drawingState.value.points.pop()
            createAndSaveShape()
        }
    }
}

const applyCanvasTransform = () => {
    const { width, height } = canvasRef.value
    canvasContext.setTransform(1, 0, 0, 1, 0, 0)
    canvasContext.translate(width / 2, height / 2)
    canvasContext.scale(canvasState.value.scale, canvasState.value.scale)
    canvasContext.translate(canvasState.value.offset.x, canvasState.value.offset.y)
}

const refreshCanvas = () => {
    if (!canvasContext || !canvasRef.value) return
    canvasContext.save()
    canvasContext.setTransform(1, 0, 0, 1, 0, 0)
    canvasContext.clearRect(0, 0, canvasRef.value.width, canvasRef.value.height)
    canvasContext.restore()
    canvasContext.save()
    applyCanvasTransform()
    drawGridLines()
    drawOriginMarker()
    shapeList.value.forEach(s => renderShape(s.coordinates, s.is_target))
    if (drawingState.value.isDrawing) renderTempShape()
    canvasContext.restore()
}

const drawGridLines = () => {
    const { width, height } = canvasRef.value
    const scale = canvasState.value.scale
    const viewLeft = -canvasState.value.offset.x - (width / 2) / scale
    const viewTop = -canvasState.value.offset.y - (height / 2) / scale
    const viewRight = viewLeft + width / scale
    const viewBottom = viewTop + height / scale
    const startX = Math.floor(viewLeft / GRID_SIZE) * GRID_SIZE
    const endX = Math.ceil(viewRight / GRID_SIZE) * GRID_SIZE
    const startY = Math.floor(viewTop / GRID_SIZE) * GRID_SIZE
    const endY = Math.ceil(viewBottom / GRID_SIZE) * GRID_SIZE
    canvasContext.strokeStyle = '#e0e0e0'
    canvasContext.lineWidth = 1 / scale
    for (let x = startX; x <= endX; x += GRID_SIZE) { canvasContext.beginPath(); canvasContext.moveTo(x, viewTop); canvasContext.lineTo(x, viewBottom); canvasContext.stroke() }
    for (let y = startY; y <= endY; y += GRID_SIZE) { canvasContext.beginPath(); canvasContext.moveTo(viewLeft, y); canvasContext.lineTo(viewRight, y); canvasContext.stroke() }
}

const drawOriginMarker = () => {
    const scale = canvasState.value.scale
    const markerSize = 10 / scale
    const labelOffset = 5 / scale
    canvasContext.strokeStyle = 'rgba(255, 0, 0, 0.5)'; canvasContext.lineWidth = 1 / scale
    canvasContext.beginPath(); canvasContext.moveTo(-markerSize, 0); canvasContext.lineTo(markerSize, 0); canvasContext.moveTo(0, -markerSize); canvasContext.lineTo(0, markerSize); canvasContext.stroke()
    canvasContext.fillStyle = 'rgba(255, 0, 0, 0.7)'; canvasContext.font = `${12 / scale}px sans-serif`
    canvasContext.textAlign = 'left'; canvasContext.textBaseline = 'top'; canvasContext.fillText('(0,0)', labelOffset, labelOffset)
}

const drawLineWithLength = (p1, p2) => {
    const midX = (p1.x + p2.x) / 2
    const midY = (p1.y + p2.y) / 2
    const length = getDistance(p1, p2) * SCALE_UNIT
    canvasContext.fillText(length.toFixed(2) + 'm', midX, midY)
}

const renderShape = (points, isTarget) => {
    if (!canvasContext || points.length < 2) return
    canvasContext.beginPath()
    canvasContext.moveTo(points[0].x, points[0].y)
    for (let i = 1; i < points.length; i++) canvasContext.lineTo(points[i].x, points[i].y)
    canvasContext.closePath()
    canvasContext.strokeStyle = isTarget ? '#ff8c00' : '#3388ff'; canvasContext.lineWidth = 3 / canvasState.value.scale
    canvasContext.fillStyle = isTarget ? 'rgba(255, 140, 0, 0.2)' : 'rgba(51, 136, 255, 0.2)'; canvasContext.stroke(); canvasContext.fill()
    canvasContext.fillStyle = 'black'; canvasContext.font = `${10 / canvasState.value.scale}px Arial`; canvasContext.textAlign = 'center'; canvasContext.textBaseline = 'middle'
    for (let i = 0; i < points.length; i++) drawLineWithLength(points[i], points[(i + 1) % points.length])
}

const renderTempShape = () => {
    const { points, mode, mousePosition, snappedVertex } = drawingState.value
    if (points.length === 0) return
    canvasContext.beginPath(); canvasContext.moveTo(points[0].x, points[0].y)
    for (let i = 1; i < points.length; i++) canvasContext.lineTo(points[i].x, points[i].y)
    if (mode === 'rectangle') canvasContext.closePath()
    canvasContext.strokeStyle = '#3388ff'; canvasContext.lineWidth = 3 / canvasState.value.scale; canvasContext.setLineDash([5 / canvasState.value.scale, 5 / canvasState.value.scale]); canvasContext.stroke(); canvasContext.setLineDash([])
    canvasContext.fillStyle = 'black'; canvasContext.font = `${10 / canvasState.value.scale}px Arial`; canvasContext.textAlign = 'center'; canvasContext.textBaseline = 'middle'
    for (let i = 0; i < points.length - 1; i++) drawLineWithLength(points[i], points[i + 1])
    if (isDrawingPoly.value && mousePosition) {
        const lastPoint = points[points.length - 1]
        const processedMousePos = processCoordinates(mousePosition)
        canvasContext.beginPath(); canvasContext.moveTo(lastPoint.x, lastPoint.y); canvasContext.lineTo(processedMousePos.x, processedMousePos.y)
        canvasContext.strokeStyle = '#9e9e9e'; canvasContext.lineWidth = 1.5 / canvasState.value.scale; canvasContext.stroke()
        drawLineWithLength(lastPoint, processedMousePos)
    }
    if (snappedVertex) {
        canvasContext.beginPath(); canvasContext.arc(snappedVertex.x, snappedVertex.y, (SNAP_DISTANCE / 2) / canvasState.value.scale, 0, 2 * Math.PI)
        canvasContext.fillStyle = 'rgba(255, 140, 0, 0.5)'; canvasContext.fill()
    }
}

const calculatePolygonArea = polygonPoints => {
    let area = 0
    for (let i = 0; i < polygonPoints.length; i++) {
        const j = (i + 1) % polygonPoints.length
        area += polygonPoints[i].x * polygonPoints[j].y - polygonPoints[j].x * polygonPoints[i].y
    }
    return Math.abs(area / 2) * PIXEL_TO_SQ_METER
}

const checkPointInPolygon = (point, polygon) => {
    let isInside = false
    for (let i = 0, j = polygon.length - 1; i < polygon.length; j = i++) {
        const intersect = ((polygon[i].y > point.y) !== (polygon[j].y > point.y)) && (point.x < (polygon[j].x - polygon[i].x) * (point.y - polygon[i].y) / (polygon[j].y - polygon[i].y) + polygon[i].x)
        if (intersect) isInside = !isInside
    }
    return isInside
}

const setupCanvas = () => {
    const canvas = canvasRef.value
    if (!canvas) return
    canvas.width = canvas.offsetWidth
    canvas.height = canvas.offsetHeight
    canvasContext = canvas.getContext('2d')
    const eventListeners = {
        wheel: handleWheelZoom, mousedown: handleMousePress, mousemove: handleMouseMovement,
        mouseup: handleMouseRelease, click: handleCanvasClick, dblclick: handleDoubleClick,
        contextmenu: e => e.preventDefault(),
    }
    for (const event in eventListeners) canvas.addEventListener(event, eventListeners[event])
    onUnmounted(() => {
        for (const event in eventListeners) canvas.removeEventListener(event, eventListeners[event])
    })
    refreshCanvas()
}

watch(() => props.climateData, (newData) => {
    if (newData?.shapes) {
        shapeList.value = JSON.parse(JSON.stringify(newData.shapes))
        if (canvasContext) refreshCanvas()
    }
}, { deep: true, immediate: true })

onMounted(() => nextTick(setupCanvas))
</script>

<template>
    <v-snackbar v-model="snackbar.isVisible" :color="snackbar.color" :timeout="4000" location="top">
        {{ snackbar.text }}
        <template #actions><v-btn variant="text" @click="snackbar.isVisible = false">關閉</v-btn></template>
    </v-snackbar>
    <v-dialog v-model="isDialogVisible" max-width="500px" persistent>
        <v-card v-if="activeShape">
            <v-card-title class="text-h5 text-primary"><v-icon
                    class="mr-2">mdi-pencil-box-outline</v-icon>編輯區域資訊</v-card-title>
            <v-divider />
            <v-card-text>
                <v-text-field v-model="editableInfo.name" label="區域名稱" variant="outlined" density="compact"
                    class="mb-4" />
                <v-list-item class="px-0">
                    <v-list-item-title class="font-weight-bold">面積</v-list-item-title>
                    <v-list-item-subtitle>{{ activeShape.area ? Math.round(activeShape.area) : 'N/A' }}
                        平方米</v-list-item-subtitle>
                </v-list-item>
                <v-divider class="my-3" />
                <v-text-field v-model.number="editableInfo.height" type="number" label="高度" suffix="公尺"
                    variant="outlined" density="compact" clearable />
                <v-divider class="my-3" />
                <v-switch v-model="editableInfo.is_target" label="標記為目標區域" color="primary" inset />
            </v-card-text>
            <v-divider />
            <v-card-actions>
                <v-btn color="error" variant="text" @click="removeShape">刪除區域</v-btn>
                <v-spacer />
                <v-btn variant="text" @click="isDialogVisible = false">取消</v-btn>
                <v-btn color="primary" variant="flat" @click="saveShapeChanges">儲存</v-btn>
            </v-card-actions>
        </v-card>
    </v-dialog>

    <v-card>
        <v-card-title>區域繪製與資訊紀錄 (1px = 1cm)</v-card-title>
        <v-card-text>
            <v-toolbar density="compact" class="mb-4 rounded flex-wrap" height="auto">
                <v-btn-toggle v-model="drawingState.mode" mandatory color="primary" variant="outlined"
                    :disabled="isDrawingPoly" @update:model-value="changeDrawingMode">
                    <v-btn value="select"><v-icon>mdi-cursor-default</v-icon><span
                            class="ml-2 d-none d-sm-inline">選取</span></v-btn>
                    <v-btn value="polygon"><v-icon>mdi-vector-polygon</v-icon><span
                            class="ml-2 d-none d-sm-inline">多邊形</span></v-btn>
                    <v-btn value="rectangle"><v-icon>mdi-vector-rectangle</v-icon><span
                            class="ml-2 d-none d-sm-inline">矩形</span></v-btn>
                </v-btn-toggle>
                <v-divider vertical class="mx-2 my-2" />
                <div class="d-flex align-center flex-wrap">
                    <v-switch v-model="drawingOptions.snapToGrid" label="吸附網格" color="primary" hide-details
                        density="compact" class="mr-2" />
                    <v-switch v-model="drawingOptions.orthoMode" label="正交模式" color="primary" hide-details
                        density="compact" :disabled="isOrthoModeDisabled" />
                </div>
                <template v-if="isDrawingPoly">
                    <v-divider vertical class="mx-2 my-2" />
                    <v-spacer />
                    <v-btn @click="createAndSaveShape" color="success" variant="flat" size="small"><v-icon
                            left>mdi-check</v-icon> 完成</v-btn>
                    <v-btn @click="resetDrawingState" color="grey" variant="text" size="small" class="ml-2">取消</v-btn>
                </template>
            </v-toolbar>

            <v-alert type="info" variant="tonal" class="mb-4" density="compact">
                <ul class="pl-4">
                    <li><b>視圖操作</b>: 使用滑鼠<b>滾輪</b>縮放，按住<b>中鍵</b>拖曳平移。</li>
                    <li><b>繪圖操作</b>: 繪製時按<b>右鍵</b>可取消。</li>
                    <li><b>多邊形</b>: 左鍵點擊放置頂點。吸附到起點以閉合圖形，或雙擊、按「完成」結束。</li>
                    <li><b>矩形</b>: 按住滑鼠左鍵並拖曳繪製。</li>
                </ul>
            </v-alert>

            <div class="canvas-container rounded-lg border"
                :class="{ 'cursor-pan': canvasState.isPanning, [`cursor-${drawingState.mode}`]: !canvasState.isPanning }">
                <canvas ref="canvasRef" />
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
.canvas-container {
    width: 100%;
    height: 60vh;
    position: relative;
    background-color: #fcfcfc;
    overflow: hidden;
}

.canvas-container.cursor-select {
    cursor: default;
}

.canvas-container.cursor-polygon,
.canvas-container.cursor-rectangle {
    cursor: crosshair;
}

.canvas-container.cursor-pan {
    cursor: grabbing;
}

.canvas-container canvas {
    width: 100%;
    height: 100%;
}
</style>
