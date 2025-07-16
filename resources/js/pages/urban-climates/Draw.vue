<script setup>
import { onMounted, ref } from 'vue'
import axios from 'axios'

const canvasElement = ref(null)
const ctx = ref(null)

const zoomInfo = ref({
    panX: 0,
    panY: 0,
    zoom: 1
})

const drawingPoints = ref([])
const isDrawing = ref(false)
const mouseWorldPos = ref({ x: 0, y: 0 })
const snapIndicator = ref(null)
const closingThreshold = 10

function initCanvas() {
    if (!canvasElement.value) return

    ctx.value = canvasElement.value.getContext('2d')

    const canvasContainer = document.getElementById('canvasContainer')
    canvasElement.value.width = canvasContainer.clientWidth
    canvasElement.value.height = canvasContainer.clientHeight

    zoomInfo.value.panX = canvasElement.value.width / 2
    zoomInfo.value.panY = canvasElement.value.height / 2

    drawCanvasContent()
}

function drawCanvasContent() {
    if (!ctx.value || !canvasElement.value) return

    ctx.value.clearRect(0, 0, canvasElement.value.width, canvasElement.value.height)
    ctx.value.save()

    ctx.value.translate(zoomInfo.value.panX, zoomInfo.value.panY)
    ctx.value.scale(zoomInfo.value.zoom, zoomInfo.value.zoom)

    const worldLeft = (0 - zoomInfo.value.panX) / zoomInfo.value.zoom
    const worldTop = (0 - zoomInfo.value.panY) / zoomInfo.value.zoom
    const worldRight = (canvasElement.value.width - zoomInfo.value.panX) / zoomInfo.value.zoom
    const worldBottom = (canvasElement.value.height - zoomInfo.value.panY) / zoomInfo.value.zoom

    ctx.value.strokeStyle = '#E0E0E0'
    ctx.value.lineWidth = 1 / zoomInfo.value.zoom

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
    ctx.value.lineWidth = 2 / zoomInfo.value.zoom

    ctx.value.beginPath()
    ctx.value.moveTo(-10, 0)
    ctx.value.lineTo(10, 0)
    ctx.value.moveTo(0, -10)
    ctx.value.lineTo(0, 10)
    ctx.value.stroke()

    ctx.value.beginPath()
    ctx.value.arc(0, 0, 3, 0, 2 * Math.PI)
    ctx.value.fill()

    ctx.value.font = `${16 / zoomInfo.value.zoom}px Arial`
    ctx.value.fillText('(0,0)', 5, -5)

    if (drawingPoints.value.length > 0) {
        ctx.value.strokeStyle = '#007BFF'
        ctx.value.lineWidth = 2 / zoomInfo.value.zoom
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
            ctx.value.arc(point.x, point.y, 4 / zoomInfo.value.zoom, 0, 2 * Math.PI)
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
                ctx.value.lineWidth = 3 / zoomInfo.value.zoom
                ctx.value.beginPath()
                ctx.value.arc(firstPoint.x, firstPoint.y, 6 / zoomInfo.value.zoom, 0, 2 * Math.PI)
                ctx.value.stroke()
            }
        }
    }

    if (snapIndicator.value) {
        ctx.value.strokeStyle = '#39FF14'
        ctx.value.lineWidth = 2 / zoomInfo.value.zoom
        ctx.value.beginPath()
        ctx.value.arc(snapIndicator.value.x, snapIndicator.value.y, 8 / zoomInfo.value.zoom, 0, 2 * Math.PI)
        ctx.value.stroke()
    }

    ctx.value.restore()
}

onMounted(() => {
    initCanvas()
})
</script>

<template>
    <div id="canvasContainer" style="min-height: 720px;">
        <canvas ref="canvasElement" id="canvasElement" class="border" @wheel="handleWheel" @mousedown="handleMouseDown"
            @mousemove="handleMouseMove" @mouseup="handleMouseUp" @mouseleave="handleMouseLeave"></canvas>
    </div>
</template>
