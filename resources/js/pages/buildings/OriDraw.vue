<script setup>
import * as turf from '@turf/turf'
import { computed, defineEmits, defineProps, onMounted, ref, watch } from "vue"

const props = defineProps({
    building: Object,
})

const emit = defineEmits([
    "createModel",
    "updateModel",
    "deleteModel",
])

const drawingTools = ref({
    selectedSpace: 'floor',
    selectedFloor: {
        floor_number: '請選取樓層',
    },
    snapToGrid: true,
    orthographicMode: true,
    scale: 1,
    scaleOptions: [
        { title: '1:1', value: 1 },
        { title: '1:10', value: 10 },
        { title: '1:100', value: 100 },
    ],
    zoom: 1,
    zoomInfo: {
        panX: 0,
        panY: 0,
    },
    gridInfo: {
        x: 0,
        y: 0,
    },
})

const alert = ref({
    title: '歡迎使用繪圖工具',
    text: '請選擇一個樓層開始繪圖，並使用工具欄上的選項來調整繪圖方式。',
    type: 'info',
})

const canvasElement = ref(null)
const ctx = ref(null)
const snapIndicator = ref(null)

const zoomPercentage = computed(() => {
    return (drawingTools.value.zoom * 100).toFixed(0)
})

const isDrawing = ref(false)
const drawingPoints = ref([])
const mouseWorldPos = ref({ x: 0, y: 0 })

const closingThreshold = 15
const snapToPointThreshold = 10
const snapThreshold = 10

const canDrawUnit = computed(() => {
    return drawingTools.value.selectedFloor && drawingTools.value.selectedFloor.coordinates && drawingTools.value.selectedFloor.coordinates.length >= 3
})

const canDrawRoom = computed(() => {
    if (!drawingTools.value.selectedFloor || !drawingTools.value.selectedFloor.units) return false
    return drawingTools.value.selectedFloor.units.some(unit => unit.coordinates && unit.coordinates.length >= 3)
})

const canDrawWindow = computed(() => {
    if (!drawingTools.value.selectedFloor || !drawingTools.value.selectedFloor.units) return false
    return drawingTools.value.selectedFloor.units.some(unit => unit.rooms && unit.rooms.some(room => room.coordinates && room.coordinates.length >= 3))
})

function handleSpaceChange(newSpace) {
    if (!drawingTools.value.selectedFloor) {
        alert.value = {
            title: '請選擇樓層',
            text: '您必須先選擇一個樓層才能進行繪圖。',
            type: 'warning',
        }
        drawingTools.value.selectedSpace = 'floor'
        return
    }

    if (newSpace === 'unit' && !canDrawUnit.value) {
        alert.value = {
            title: '無法繪製單元',
            text: '請先繪製並完成樓層多邊形。',
            type: 'warning',
        }
        drawingTools.value.selectedSpace = 'floor'
    } else if (newSpace === 'room' && !canDrawRoom.value) {
        alert.value = {
            title: '無法繪製房間',
            text: '請先繪製並完成至少一個單元。',
            type: 'warning',
        }
        drawingTools.value.selectedSpace = 'floor'
    } else if (newSpace === 'window' && !canDrawWindow.value) {
        alert.value = {
            title: '無法繪製窗戶',
            text: '請先繪製並完成至少一個房間。',
            type: 'warning',
        }
        drawingTools.value.selectedSpace = 'floor'
    }

    if ((newSpace === 'floor' && drawingTools.value.selectedFloor) ||
        (newSpace === 'unit' && canDrawUnit.value) ||
        (newSpace === 'room' && canDrawRoom.value) ||
        (newSpace === 'window' && canDrawWindow.value)) {
        alert.value = {
            title: '開始繪製',
            text: `您已選擇繪製${newSpace === 'floor' ? '樓層' : newSpace === 'unit' ? '單元' : newSpace === 'room' ? '房間' : '窗戶'}。`,
            type: 'info',
        }
    }
    cancelDrawing()
}

function screenToWorld(screenX, screenY) {
    const worldX = (screenX - drawingTools.value.zoomInfo.panX) / drawingTools.value.zoom
    const worldY = (screenY - drawingTools.value.zoomInfo.panY) / drawingTools.value.zoom
    return { x: worldX, y: worldY }
}

function worldToScreen(worldX, worldY) {
    const screenX = worldX * drawingTools.value.zoom + drawingTools.value.zoomInfo.panX
    const screenY = worldY * drawingTools.value.zoom + drawingTools.value.zoomInfo.panY
    return { x: screenX, y: screenY }
}

function getAllExistingGeometry() {
    const points = []
    const lines = []
    const floor = drawingTools.value.selectedFloor
    if (!floor || !floor.id) return { points, lines }

    const polygons = []
    if (floor.coordinates) polygons.push(floor.coordinates)
    if (floor.units) {
        floor.units.forEach(u => {
            if (u.coordinates) polygons.push(u.coordinates)
            if (u.rooms) u.rooms.forEach(r => r.coordinates && polygons.push(r.coordinates))
        })
    }

    polygons.forEach(polygon => {
        if (!polygon || polygon.length === 0) return
        for (let i = 0; i < polygon.length; i++) {
            points.push(polygon[i])
            const p1 = polygon[i]
            const p2 = polygon[(i + 1) % polygon.length]
            if (p1 && p2 && (p1.x !== p2.x || p1.y !== p2.y)) {
                lines.push([p1, p2])
            }
        }
    })

    return { points, lines }
}

function getAdjustedWorldCoordinates(screenX, screenY, isClicking = false) {
    let worldCoord = screenToWorld(screenX, screenY)
    snapIndicator.value = null

    const snapThresholdWorld = snapThreshold / drawingTools.value.zoom
    let minSnapDistSq = Math.pow(snapThresholdWorld, 2)
    let snappedPoint = null

    const { points: existingPoints, lines: existingLines } = getAllExistingGeometry()

    for (const p of existingPoints) {
        const distSq = Math.pow(worldCoord.x - p.x, 2) + Math.pow(worldCoord.y - p.y, 2)
        if (distSq < minSnapDistSq) {
            minSnapDistSq = distSq
            snappedPoint = { x: p.x, y: p.y, type: 'point' }
        }
    }

    if (!snappedPoint) {
        for (const line of existingLines) {
            const [p1, p2] = line
            const l2 = Math.pow(p2.x - p1.x, 2) + Math.pow(p2.y - p1.y, 2)
            if (l2 === 0) continue

            let t = ((worldCoord.x - p1.x) * (p2.x - p1.x) + (worldCoord.y - p1.y) * (p2.y - p1.y)) / l2
            t = Math.max(0, Math.min(1, t))

            const projection = { x: p1.x + t * (p2.x - p1.x), y: p1.y + t * (p2.y - p1.y) }
            const distSq = Math.pow(worldCoord.x - projection.x, 2) + Math.pow(worldCoord.y - projection.y, 2)

            if (distSq < minSnapDistSq) {
                minSnapDistSq = distSq
                snappedPoint = { ...projection, type: 'line' }
            }
        }
    }

    if (snappedPoint) {
        worldCoord.x = Math.round(snappedPoint.x)
        worldCoord.y = Math.round(snappedPoint.y)
        snapIndicator.value = { x: worldCoord.x, y: worldCoord.y, type: snappedPoint.type }
    } else {
        if (drawingTools.value.orthographicMode && isDrawing.value && drawingPoints.value.length > 0) {
            const lastPoint = drawingPoints.value[drawingPoints.value.length - 1]
            const deltaX = Math.abs(worldCoord.x - lastPoint.x)
            const deltaY = Math.abs(worldCoord.y - lastPoint.y)

            if (deltaX > deltaY) {
                worldCoord.y = lastPoint.y
            } else {
                worldCoord.x = lastPoint.x
            }
        }

        if (drawingTools.value.snapToGrid) {
            const gridSize = 1
            worldCoord.x = Math.round(worldCoord.x / gridSize) * gridSize
            worldCoord.y = Math.round(worldCoord.y / gridSize) * gridSize
        }
    }

    if (isDrawing.value && drawingPoints.value.length > 1) {
        const snapToCurrentThresholdWorld = snapToPointThreshold / drawingTools.value.zoom
        const firstPoint = drawingPoints.value[0]
        const firstPointDistSq = Math.pow(worldCoord.x - firstPoint.x, 2) + Math.pow(worldCoord.y - firstPoint.y, 2)
        if (firstPointDistSq < Math.pow(snapToCurrentThresholdWorld, 2)) {
            worldCoord.x = Math.round(firstPoint.x)
            worldCoord.y = Math.round(firstPoint.y)
            snapIndicator.value = { ...firstPoint, type: 'point' }
        }
    }

    return worldCoord
}

function isPointInPolygon(point, polygon) {
    if (!polygon || polygon.length < 3) return false

    let inside = false
    for (let i = 0, j = polygon.length - 1; i < polygon.length; j = i++) {
        const xi = polygon[i].x, yi = polygon[i].y
        const xj = polygon[j].x, yj = polygon[j].y

        const intersect = ((yi > point.y) !== (yj > point.y)) &&
            (point.x < (xj - xi) * (point.y - yi) / (yj - yi) + xi)
        if (intersect) inside = !inside
    }
    return inside
}

function closePolygon(polygonPoints) {
    if (!polygonPoints || polygonPoints.length < 1) {
        return []
    }
    const closedPolygon = [...polygonPoints]
    const firstPoint = closedPolygon[0]
    const lastPoint = closedPolygon[closedPolygon.length - 1]

    if (firstPoint.x !== lastPoint.x || firstPoint.y !== lastPoint.y) {
        closedPolygon.push({ x: firstPoint.x, y: firstPoint.y })
    }
    return closedPolygon
}

function isPolygonInPolygon(innerPolygon, outerPolygon) {
    if (!innerPolygon || innerPolygon.length < 3) return false
    if (!outerPolygon || outerPolygon.length < 3) return false

    const closedOuterPolygon = closePolygon(outerPolygon)
    if (closedOuterPolygon.length < 4) return false

    try {
        const outerTurfPolygon = turf.polygon([closedOuterPolygon.map(p => [p.x, p.y])])

        for (const point of innerPolygon) {
            const pointTurf = turf.point([point.x, point.y])
            if (!turf.booleanPointInPolygon(pointTurf, outerTurfPolygon)) {
                return false
            }
        }
    } catch (e) {
        console.error("Turf.js error in isPolygonInPolygon:", e)
        return false
    }
    return true
}

function isPointOnLineSegment(point, segmentStart, segmentEnd) {
    const crossProduct = (point.y - segmentStart.y) * (segmentEnd.x - segmentStart.x) -
        (segmentEnd.y - segmentStart.y) * (point.x - segmentStart.x)

    const epsilon = 1e-9

    if (Math.abs(crossProduct) > epsilon) {
        return false
    }

    const isInXRange = (point.x >= Math.min(segmentStart.x, segmentEnd.x) - epsilon &&
        point.x <= Math.max(segmentStart.x, segmentEnd.x) + epsilon)
    const isInYRange = (point.y >= Math.min(segmentStart.y, segmentEnd.y) - epsilon &&
        point.y <= Math.max(segmentStart.y, segmentEnd.y) + epsilon)

    return isInXRange && isInYRange
}

function checkOverlapWithTurf(newPolygonCoords, existingPolygons) {
    if (!newPolygonCoords || newPolygonCoords.length < 3) return false

    const closedNewPolygonCoords = closePolygon(newPolygonCoords)
    if (closedNewPolygonCoords.length < 4) return false

    try {
        const newPoly = turf.polygon([closedNewPolygonCoords.map(p => [p.x, p.y])])

        for (const existingPolyData of existingPolygons) {
            if (!existingPolyData.coordinates || existingPolyData.coordinates.length < 3) continue
            const closedExistingPolyCoords = closePolygon(existingPolyData.coordinates)
            if (closedExistingPolyCoords.length < 4) continue

            const existingPoly = turf.polygon([closedExistingPolyCoords.map(p => [p.x, p.y])])

            const intersection = turf.intersect(newPoly, existingPoly)
            if (intersection && intersection.geometry.type === 'Polygon') {
                const intersectionArea = turf.area(intersection)
                if (intersectionArea > 1e-9) {
                    return true
                }
            }
        }
    } catch (e) {
        console.error("Turf.js error during overlap check:", e)
        return false
    }
    return false
}

function resetPan() {
    if (!canvasElement.value) return
    drawingTools.value.zoomInfo.panX = canvasElement.value.width / 2
    drawingTools.value.zoomInfo.panY = canvasElement.value.height / 2
}

function zoomIn() {
    if (drawingTools.value.zoom < 5) {
        drawingTools.value.zoom = parseFloat((drawingTools.value.zoom + 0.1).toFixed(1))
    }
}

function zoomOut() {
    if (drawingTools.value.zoom > 0.1) {
        drawingTools.value.zoom = parseFloat((drawingTools.value.zoom - 0.1).toFixed(1))
    }
}

function resetZoom() {
    drawingTools.value.zoom = 1
    resetPan()
}

function handleWheel(event) {
    event.preventDefault()

    const oldZoom = drawingTools.value.zoom

    if (event.deltaY < 0) {
        drawingTools.value.zoom += 0.1
    } else {
        drawingTools.value.zoom -= 0.1
    }

    drawingTools.value.zoom = Math.max(0.1, Math.min(drawingTools.value.zoom, 5))
    drawingTools.value.zoom = parseFloat(drawingTools.value.zoom.toFixed(1))


    const rect = canvasElement.value.getBoundingClientRect()
    const mouseX = event.clientX - rect.left
    const mouseY = event.clientY - rect.top

    const worldX = (mouseX - drawingTools.value.zoomInfo.panX) / oldZoom
    const worldY = (mouseY - drawingTools.value.zoomInfo.panY) / oldZoom

    drawingTools.value.zoomInfo.panX = mouseX - (worldX * drawingTools.value.zoom)
    drawingTools.value.zoomInfo.panY = mouseY - (worldY * drawingTools.value.zoom)
}

function drawExistingPolygons(polygons, color = '#0056b3', fillColor = 'rgba(0, 86, 179, 0.2)') {
    if (!ctx.value) return

    ctx.value.strokeStyle = color
    ctx.value.lineWidth = 2 / drawingTools.value.zoom
    ctx.value.fillStyle = fillColor

    polygons.forEach(polygonData => {
        const displayCoordinates = closePolygon(polygonData.coordinates || [])

        if (displayCoordinates.length > 1) {
            ctx.value.beginPath()
            ctx.value.moveTo(displayCoordinates[0].x, displayCoordinates[0].y)
            for (let i = 1; i < displayCoordinates.length; i++) {
                ctx.value.lineTo(displayCoordinates[i].x, displayCoordinates[i].y)
            }
            ctx.value.closePath()
            ctx.value.stroke()
            ctx.value.fill()
        }
    })
}

function drawCanvasContent() {
    if (!ctx.value || !canvasElement.value) return

    ctx.value.clearRect(0, 0, canvasElement.value.width, canvasElement.value.height)
    ctx.value.save()

    ctx.value.translate(drawingTools.value.zoomInfo.panX, drawingTools.value.zoomInfo.panY)
    ctx.value.scale(drawingTools.value.zoom, drawingTools.value.zoom)

    const worldLeft = (0 - drawingTools.value.zoomInfo.panX) / drawingTools.value.zoom
    const worldTop = (0 - drawingTools.value.zoomInfo.panY) / drawingTools.value.zoom
    const worldRight = (canvasElement.value.width - drawingTools.value.zoomInfo.panX) / drawingTools.value.zoom
    const worldBottom = (canvasElement.value.height - drawingTools.value.zoomInfo.panY) / drawingTools.value.zoom

    ctx.value.strokeStyle = '#E0E0E0'
    ctx.value.lineWidth = 1 / drawingTools.value.zoom

    const gridSize = 10

    const startX = Math.floor(worldLeft / gridSize) * gridSize
    const endX = Math.ceil(worldRight / gridSize) * gridSize
    const startY = Math.floor(worldTop / gridSize) * gridSize
    const endY = Math.ceil(worldBottom / gridSize) * gridSize

    for (let x = startX; x <= endX; x += gridSize) {
        ctx.value.beginPath()
        ctx.value.moveTo(x, worldTop)
        ctx.value.lineTo(x, worldBottom)
        ctx.value.stroke()
    }
    for (let y = startY; y <= endY; y += gridSize) {
        ctx.value.beginPath()
        ctx.value.moveTo(worldLeft, y)
        ctx.value.lineTo(worldRight, y)
        ctx.value.stroke()
    }

    ctx.value.strokeStyle = '#FF0000'
    ctx.value.fillStyle = '#FF0000'
    ctx.value.lineWidth = 2 / drawingTools.value.zoom

    ctx.value.beginPath()
    ctx.value.moveTo(-10, 0)
    ctx.value.lineTo(10, 0)
    ctx.value.moveTo(0, -10)
    ctx.value.lineTo(0, 10)
    ctx.value.stroke()

    ctx.value.beginPath()
    ctx.value.arc(0, 0, 3, 0, 2 * Math.PI)
    ctx.value.fill()

    ctx.value.font = `${16 / drawingTools.value.zoom}px Arial`
    ctx.value.fillText('(0,0)', 5, -5)

    if (drawingTools.value.selectedFloor) {
        if (drawingTools.value.selectedFloor.coordinates) {
            drawExistingPolygons([drawingTools.value.selectedFloor], '#0056b3', 'rgba(0, 86, 179, 0.2)')
        }
        if (drawingTools.value.selectedFloor.units) {
            drawingTools.value.selectedFloor.units.forEach(unit => {
                if (unit.coordinates) {
                    drawExistingPolygons([unit], '#8A2BE2', 'rgba(138, 43, 226, 0.2)')
                }
                if (unit.rooms) {
                    unit.rooms.forEach(room => {
                        if (room.coordinates) {
                            drawExistingPolygons([room], '#FFA500', 'rgba(255, 165, 0, 0.2)')
                        }
                        if (room.windows) {
                            room.windows.forEach(window => {
                                if (window.coordinates && window.coordinates.length > 0) {
                                    ctx.value.strokeStyle = '#00BFFF'
                                    ctx.value.lineWidth = 3 / drawingTools.value.zoom
                                    ctx.value.beginPath()
                                    ctx.value.moveTo(window.coordinates[0].x, window.coordinates[0].y)
                                    for (let i = 1; i < window.coordinates.length; i++) {
                                        ctx.value.lineTo(window.coordinates[i].x, window.coordinates[i].y)
                                    }
                                    ctx.value.stroke()
                                }
                            })
                        }
                    })
                }
            })
        }
    }

    if (drawingPoints.value.length > 0) {
        ctx.value.strokeStyle = '#007BFF'
        ctx.value.lineWidth = 2 / drawingTools.value.zoom
        ctx.value.fillStyle = '#007BFF'

        ctx.value.beginPath()
        ctx.value.moveTo(drawingPoints.value[0].x, drawingPoints.value[0].y)

        for (let i = 1; i < drawingPoints.value.length; i++) {
            ctx.value.lineTo(drawingPoints.value[i].x, drawingPoints.value[i].y)
        }
        ctx.value.stroke()

        if (isDrawing.value && drawingPoints.value.length > 0) {
            ctx.value.beginPath()
            ctx.value.setLineDash([5, 5])
            ctx.value.moveTo(drawingPoints.value[drawingPoints.value.length - 1].x, drawingPoints.value[drawingPoints.value.length - 1].y)
            ctx.value.lineTo(mouseWorldPos.value.x, mouseWorldPos.value.y)
            ctx.value.stroke()
            ctx.value.setLineDash([])
        }

        for (const point of drawingPoints.value) {
            ctx.value.beginPath()
            ctx.value.arc(point.x, point.y, 4 / drawingTools.value.zoom, 0, 2 * Math.PI)
            ctx.value.fill()
        }

        if (drawingPoints.value.length > 1) {
            const firstPoint = drawingPoints.value[0]
            const firstPointScreen = worldToScreen(firstPoint.x, firstPoint.y)
            const mouseScreen = worldToScreen(mouseWorldPos.value.x, mouseWorldPos.value.y)

            const dist = Math.sqrt(
                Math.pow(firstPointScreen.x - mouseScreen.x, 2) +
                Math.pow(firstPointScreen.y - mouseScreen.y, 2)
            )

            if (dist < closingThreshold) {
                ctx.value.strokeStyle = '#FFC107'
                ctx.value.lineWidth = 3 / drawingTools.value.zoom
                ctx.value.beginPath()
                ctx.value.arc(firstPoint.x, firstPoint.y, 6 / drawingTools.value.zoom, 0, 2 * Math.PI)
                ctx.value.stroke()
            }
        }
    }

    if (snapIndicator.value) {
        ctx.value.strokeStyle = '#39FF14'
        ctx.value.lineWidth = 2 / drawingTools.value.zoom
        ctx.value.beginPath()
        ctx.value.arc(snapIndicator.value.x, snapIndicator.value.y, 8 / drawingTools.value.zoom, 0, 2 * Math.PI)
        ctx.value.stroke()
    }

    ctx.value.restore()
}

function initCanvas() {
    if (!canvasElement.value) return

    ctx.value = canvasElement.value.getContext('2d')

    const canvasContainer = document.getElementById('canvasContainer')
    canvasElement.value.width = canvasContainer.clientWidth
    canvasElement.value.height = canvasContainer.clientHeight

    drawingTools.value.zoomInfo.panX = canvasElement.value.width / 2
    drawingTools.value.zoomInfo.panY = canvasElement.value.height / 2

    drawCanvasContent()
}

watch(() => [drawingTools.value.zoom, drawingTools.value.zoomInfo.panX, drawingTools.value.zoomInfo.panY], () => {
    drawCanvasContent()
})

watch(drawingPoints, () => {
    drawCanvasContent()
}, { deep: true })

watch(() => props.building, () => {
    drawCanvasContent()
}, { deep: true })

watch(mouseWorldPos, () => {
    if (isDrawing.value) {
        drawCanvasContent()
    }
})

let isPanning = false
let lastX, lastY

function handleMouseDown(e) {
    if (e.button === 1) {
        e.preventDefault()
        isPanning = true
        lastX = e.clientX
        lastY = e.clientY
        if (canvasElement.value) {
            canvasElement.value.style.cursor = 'grabbing'
        }
    } else if (e.button === 0) {
        if (!drawingTools.value.selectedFloor || !drawingTools.value.selectedFloor.id) {
            alert.value = {
                title: '無法繪圖',
                text: '請先從下拉選單中選擇一個樓層！',
                type: 'error',
            }
            return
        }

        const rect = canvasElement.value.getBoundingClientRect()
        const screenX = e.clientX - rect.left
        const screenY = e.clientY - rect.top

        const worldCoord = getAdjustedWorldCoordinates(screenX, screenY, true)

        if (!isDrawing.value) {
            isDrawing.value = true
            drawingPoints.value = [{ x: worldCoord.x, y: worldCoord.y }]
            alert.value = {
                title: '開始繪製多邊形',
                text: '點擊以新增點，將滑鼠移至第一個點附近將其閉合。',
                type: 'info',
            }
        } else {
            const firstPoint = drawingPoints.value[0]
            const distSq = Math.pow(firstPoint.x - worldCoord.x, 2) + Math.pow(firstPoint.y - worldCoord.y, 2)

            if (drawingPoints.value.length == 2 && drawingTools.value.selectedSpace == 'window') {
                finishDrawing()
            } else if (drawingPoints.value.length > 1 && distSq < 1e-9) {
                finishDrawing()
            } else {
                drawingPoints.value.push({ x: worldCoord.x, y: worldCoord.y })
            }
        }
        drawCanvasContent()
    }
}

function handleMouseMove(e) {
    const rect = canvasElement.value.getBoundingClientRect()
    const screenX = e.clientX - rect.left
    const screenY = e.clientY - rect.top

    const worldCoord = getAdjustedWorldCoordinates(screenX, screenY, false)

    drawingTools.value.gridInfo.x = worldCoord.x.toFixed(2)
    drawingTools.value.gridInfo.y = worldCoord.y.toFixed(2)

    if (isPanning) {
        const deltaX = e.clientX - lastX
        const deltaY = e.clientY - lastY
        drawingTools.value.zoomInfo.panX += deltaX
        drawingTools.value.zoomInfo.panY += deltaY
        lastX = e.clientX
        lastY = e.clientY
    }

    if (isDrawing.value) {
        mouseWorldPos.value = { x: worldCoord.x, y: worldCoord.y }
    } else {
        drawCanvasContent()
    }
}

function handleMouseUp(e) {
    if (isPanning) {
        isPanning = false
        if (canvasElement.value) {
            canvasElement.value.style.cursor = 'default'
        }
    }
}

function handleMouseLeave() {
    if (isPanning) {
        isPanning = false
        if (canvasElement.value) {
            canvasElement.value.style.cursor = 'default'
        }
    }
    snapIndicator.value = null
    drawCanvasContent()
}

function cancelDrawing() {
    isDrawing.value = false
    drawingPoints.value = []
    alert.value = {
        title: '繪圖已取消',
        text: '多邊形繪製已取消，您可以重新開始。',
        type: 'info',
    }
    drawCanvasContent()
}

function finishDrawing() {
    if (isDrawing.value && drawingPoints.value.length >= 2) {
        isDrawing.value = false

        const newPolygon = closePolygon(drawingPoints.value)
        if (newPolygon.length < 4 && drawingTools.value.selectedSpace !== 'window') {
            alert.value = {
                title: '無法完成繪圖',
                text: '多邊形至少需要三個不重複的點才能形成。',
                type: 'warning',
            }
            drawingPoints.value = []
            drawCanvasContent()
            return
        }

        let parentModel = null
        let emitPath = ''
        let modelType = drawingTools.value.selectedSpace
        let eventToEmit = 'createModel'
        let modelId = null

        let existingSiblings = []

        if (modelType === 'floor') {
            if (drawingTools.value.selectedFloor && drawingTools.value.selectedFloor.id) {
                eventToEmit = 'updateModel'
                modelId = drawingTools.value.selectedFloor.id
                parentModel = props.building
                emitPath = `/buildings/${props.building.id}/floors/${modelId}`
                existingSiblings = props.building.floors.filter(f => f.id !== modelId && f.coordinates)
            } else {
                eventToEmit = 'createModel'
                existingSiblings = props.building.floors.filter(f => f.coordinates)
                parentModel = props.building
                emitPath = `/buildings/${props.building.id}/floors`
            }
        } else if (modelType === 'unit') {
            if (!drawingTools.value.selectedFloor || !isPolygonInPolygon(newPolygon, drawingTools.value.selectedFloor.coordinates)) {
                alert.value = { title: '繪圖錯誤', text: '單元必須在所選樓層的範圍內。', type: 'error' }
                cancelDrawing(); return
            }
            existingSiblings = drawingTools.value.selectedFloor.units ?
                drawingTools.value.selectedFloor.units.filter(u => u.coordinates) : []
            parentModel = drawingTools.value.selectedFloor
            emitPath = `/buildings/${props.building.id}/floors/${drawingTools.value.selectedFloor.id}/units`
        } else if (modelType === 'room') {
            let foundParentUnit = null
            if (drawingTools.value.selectedFloor && drawingTools.value.selectedFloor.units) {
                for (const unit of drawingTools.value.selectedFloor.units) {
                    if (unit.coordinates && isPolygonInPolygon(newPolygon, unit.coordinates)) {
                        foundParentUnit = unit
                        break
                    }
                }
            }
            if (!foundParentUnit) {
                alert.value = { title: '繪圖錯誤', text: '房間必須在一個現有的單元內部。', type: 'error' }
                cancelDrawing(); return
            }
            existingSiblings = foundParentUnit.rooms ?
                foundParentUnit.rooms.filter(r => r.coordinates) : []
            parentModel = foundParentUnit
            emitPath = `/buildings/${props.building.id}/floors/${drawingTools.value.selectedFloor.id}/units/${foundParentUnit.id}/rooms`
        } else if (modelType === 'window') {
            if (newPolygon.length < 2) {
                alert.value = { title: '無法完成繪圖', text: '窗戶至少需要兩個點。', type: 'warning' }
                drawingPoints.value = []
                drawCanvasContent()
                return
            }

            let foundParentRoom = null
            if (drawingTools.value.selectedFloor && drawingTools.value.selectedFloor.units) {
                for (const unit of drawingTools.value.selectedFloor.units) {
                    if (unit.rooms) {
                        for (const room of unit.rooms) {
                            if (room.coordinates && isPointInPolygon(newPolygon[0], room.coordinates) && isPointInPolygon(newPolygon[newPolygon.length - 1], room.coordinates)) {
                                foundParentRoom = room
                                break
                            }
                        }
                    }
                    if (foundParentRoom) break
                }
            }

            if (!foundParentRoom) {
                alert.value = {
                    title: '繪圖錯誤',
                    text: '窗戶必須在一個現有的房間內部。',
                    type: 'error',
                }
                cancelDrawing(); return
            }

            let foundParentWall = null
            if (foundParentRoom.walls) {
                const windowStart = newPolygon[0]
                const windowEnd = newPolygon[1]

                for (const wall of foundParentRoom.walls) {
                    const wallStart = wall.coordinates[0]
                    const wallEnd = wall.coordinates[wall.coordinates.length - 1]

                    if (isPointOnLineSegment(windowStart, wallStart, wallEnd) &&
                        isPointOnLineSegment(windowEnd, wallStart, wallEnd)) {

                        const windowLength = Math.sqrt(Math.pow(windowEnd.x - windowStart.x, 2) + Math.pow(windowEnd.y - windowStart.y, 2))
                        if (windowLength > 0) {
                            foundParentWall = wall
                            break
                        }
                    }
                }
            }

            if (!foundParentWall) {
                alert.value = {
                    title: '繪圖錯誤',
                    text: '窗戶必須畫在房間的牆壁上。',
                    type: 'error',
                }
                cancelDrawing(); return
            }

            parentModel = foundParentWall
            const parentUnit = drawingTools.value.selectedFloor.units.find(u => u.rooms && u.rooms.includes(foundParentRoom))
            if (!parentUnit) {
                console.error("找不到窗戶的父單元。")
                cancelDrawing(); return
            }
            emitPath = `/buildings/${props.building.id}/floors/${drawingTools.value.selectedFloor.id}/units/${parentUnit.id}/rooms/${foundParentRoom.id}/walls/${foundParentWall.id}/windows`
        }

        if (modelType !== 'window' && checkOverlapWithTurf(newPolygon, existingSiblings)) {
            alert.value = {
                title: '繪圖錯誤',
                text: `${modelType}不能與同層級的其他${modelType}重疊。`,
                type: 'error',
            }
            cancelDrawing()
            return
        }

        alert.value = {
            title: '多邊形繪製完成',
            text: `已${eventToEmit === 'createModel' ? '繪製' : '更新'}一個 ${modelType}。`,
            type: 'success',
        }

        const modelData = {
            coordinates: newPolygon.slice(0, -1)
        }

        if (eventToEmit === 'updateModel') {
            const payload = { ...drawingTools.value.selectedFloor, ...modelData }
            emit(eventToEmit, modelType, payload, parentModel, emitPath)
        } else {
            const payload = { ...modelData }
            emit(eventToEmit, modelType, payload, parentModel, modelType, emitPath)
        }

        drawingPoints.value = []
    } else {
        alert.value = {
            title: '無法完成繪圖',
            text: '至少需要兩點標記窗戶或三點才能形成一個多邊形。請繼續繪製或取消。',
            type: 'warning',
        }
    }
    drawCanvasContent()
}

watch(() => drawingTools.value.selectedFloor, (newVal) => {
    if (newVal && newVal.id) {
        cancelDrawing()
        drawCanvasContent()
        alert.value = {
            title: '樓層已選擇',
            text: `您已選擇樓層 ${newVal.floor_number}，現在可以開始繪圖。`,
            type: 'info',
        }
    } else {
        cancelDrawing()
    }
})

onMounted(() => {
    initCanvas()

    if (props.building.floors && props.building.floors.length > 0) {
        if (!drawingTools.value.selectedFloor || !drawingTools.value.selectedFloor.id) {
            drawingTools.value.selectedFloor = props.building.floors[0]
        }
    } else {
        emit('createModel', 'floor', {}, props.building, 'building', `/buildings/${props.building.id}/floors`)
    }
})
</script>

<template>
    <v-container fluid>
        <v-card class="mb-4">
            <v-card-title class="pa-4 bg-primary text-white">
                <v-icon>mdi-draw</v-icon> 繪圖工具
            </v-card-title>
            <v-card-text class="pa-4">
                <v-chip-group v-model="drawingTools.selectedSpace" class="mb-4" mandatory
                    @update:model-value="handleSpaceChange">
                    <v-chip value="floor" prepend-icon="mdi-wall" color="primary">樓層</v-chip>
                    <v-chip value="unit" prepend-icon="mdi-home-outline" color="purple"
                        :disabled="!canDrawUnit">單元</v-chip>
                    <v-chip value="room" prepend-icon="mdi-wall-sconce" color="secondary"
                        :disabled="!canDrawRoom">房間</v-chip>
                    <v-chip value="window" prepend-icon="mdi-window-open" color="blue"
                        :disabled="!canDrawWindow">窗戶</v-chip>
                </v-chip-group>

                <div class="mb-4 d-flex justify-start align-center">
                    <v-select v-model="drawingTools.selectedFloor" class="me-4" :items="props.building.floors"
                        item-title="floor_number" label="Floor" variant="outlined" return-object
                        hide-details></v-select>
                    <v-btn size="large" color="primary" prepend-icon="mdi-plus"
                        @click="emit('createModel', 'floor', {}, props.building, 'building', `/buildings/${props.building.id}/floors`)">
                        繪畫新樓層
                    </v-btn>
                </div>

                <div class="mb-4 d-flex justify-start align-center">
                    <v-select v-model="drawingTools.selectedFloor.scale" :items="drawingTools.scaleOptions" label="比例尺"
                        prepend-icon="mdi-ruler" variant="outlined" hide-details
                        @update:model-value="emit('updateModel', 'floor', drawingTools.selectedFloor, props.building, `/buildings/${props.building.id}/floors/${drawingTools.selectedFloor.id}`)">
                    </v-select>
                    <v-spacer></v-spacer>
                    <v-btn-group variant="outlined" divided>
                        <v-btn prepend-icon="mdi-magnify-plus" @click="zoomIn">放大</v-btn>
                        <v-btn prepend-icon="mdi-magnify-minus" @click="zoomOut">縮小</v-btn>
                        <v-btn prepend-icon="mdi-fit-to-screen" @click="resetZoom">重置</v-btn>
                        <v-btn prepend-icon="mdi-crosshairs" color="primary" @click="resetPan">回到原點</v-btn>
                    </v-btn-group>
                </div>

                <div class="mb-4 d-flex justify-start align-center">
                    <v-switch v-model="drawingTools.snapToGrid" class="me-4" label="對齊網格" color="primary"
                        hide-details></v-switch>
                    <v-switch v-model="drawingTools.orthographicMode" class="me-4" label="正交模式" color="primary"
                        hide-details></v-switch>

                    <v-spacer></v-spacer>

                    <v-btn-group variant="outlined" divided>
                        <v-btn color="success" prepend-icon="mdi-check" @click="finishDrawing"
                            :disabled="!isDrawing">完成繪圖</v-btn>
                        <v-btn color="error" prepend-icon="mdi-delete" @click="cancelDrawing"
                            :disabled="!isDrawing">取消繪圖</v-btn>
                    </v-btn-group>
                </div>
            </v-card-text>
        </v-card>

        <v-alert class="mb-4" v-bind="alert"></v-alert>

        <v-row>
            <v-col>
                <v-chip prepend-icon="mdi-magnify" color="info" variant="text">
                    縮放: {{ zoomPercentage }}%
                </v-chip>
            </v-col>
            <v-col>
                <v-chip prepend-icon="mdi-ruler" color="warning" variant="text">
                    比例: 1px = {{ drawingTools.selectedFloor?.scale }} cm
                </v-chip>
            </v-col>
            <v-col>
                <v-chip prepend-icon="mdi-crosshairs-gps" color="success" variant="text">
                    <pre>X: {{ drawingTools.gridInfo.x }}   Y: {{ drawingTools.gridInfo.y }}</pre>
                </v-chip>
            </v-col>
        </v-row>

        <div id="canvasContainer" style="min-height: 720px;">
            <canvas ref="canvasElement" id="canvasElement" class="border" @wheel="handleWheel"
                @mousedown="handleMouseDown" @mousemove="handleMouseMove" @mouseup="handleMouseUp"
                @mouseleave="handleMouseLeave"></canvas>
        </div>
    </v-container>
</template>
