<script setup>
import * as turf from '@turf/turf'
import axios from 'axios'
import { computed, defineEmits, defineProps, nextTick, onMounted, onUnmounted, reactive, ref, watch } from 'vue'

const props = defineProps({
    building: {
        type: Object,
        required: true,
    },
})

const emit = defineEmits(['update:building'])

const snackbar = ref({ isVisible: false, text: '', color: 'success' })
const isLoading = ref(false)
const isDialogVisible = ref(false)
const activeShape = ref(null)
const editableInfo = ref({ name: '' })

const canvasRef = ref(null)
let canvasContext = null

const buildingData = reactive({ floors: [] })

const drawingContext = ref({
    floor: null,
    unit: null,
    room: null,
})

const drawingState = ref({
    mode: 'select',
    isDrawing: false,
    points: [],
    mousePosition: null,
    snappedInfo: null,
})

const canvasState = ref({
    scale: 1,
    offset: { x: 0, y: 0 },
    isPanning: false,
    panStart: { x: 0, y: 0 },
})

const drawingOptions = ref({
    snapToFeatures: true,
    orthoMode: false,
})

const drawingMode = ref('floor')

const SNAP_DISTANCE = 15
const GRID_SIZE = 50
const SCALE_UNIT = 0.01
const PIXEL_TO_SQ_METER = SCALE_UNIT * SCALE_UNIT

const isDrawingPoly = computed(() => drawingState.value.isDrawing && drawingState.value.mode === 'polygon')
const isOrthoModeDisabled = computed(() => drawingState.value.mode !== 'polygon')

const canDrawUnit = computed(() => drawingContext.value.floor?.coordinates?.length > 0)
const canDrawRoom = computed(() => drawingContext.value.unit?.coordinates?.length > 0)
const canDrawWindow = computed(() => drawingContext.value.room?.coordinates?.length > 0)

const parentShape = computed(() => {
    switch (drawingMode.value) {
        case 'unit': return drawingContext.value.floor
        case 'room': return drawingContext.value.unit
        case 'window': return drawingContext.value.room
        default: return null
    }
})

const siblingShapes = computed(() => {
    if (!parentShape.value) return []
    switch (drawingMode.value) {
        case 'floor': return buildingData.floors.filter(f => f.id !== drawingContext.value.floor?.id)
        case 'unit': return parentShape.value.units || []
        case 'room': return parentShape.value.rooms || []
        default: return []
    }
})

const drawableShapes = computed(() => {
    const shapes = []
    const floor = drawingContext.value.floor
    if (!floor) return []

    if (floor.coordinates) {
        shapes.push({ ...floor, type: 'floor', style: { fill: 'rgba(128, 128, 128, 0.1)', stroke: '#808080', lineWidth: 4 } })
    }

    (floor.units || []).forEach(unit => {
        if (unit.coordinates) {
            const isSelected = drawingContext.value.unit?.id === unit.id
            shapes.push({ ...unit, type: 'unit', style: { fill: isSelected ? 'rgba(128, 0, 128, 0.4)' : 'rgba(128, 0, 128, 0.2)', stroke: '#800080', lineWidth: 3 } })
        }
        (unit.rooms || []).forEach(room => {
            if (room.coordinates) {
                const isSelected = drawingContext.value.room?.id === room.id
                shapes.push({ ...room, type: 'room', style: { fill: isSelected ? 'rgba(0, 128, 128, 0.4)' : 'rgba(0, 128, 128, 0.2)', stroke: '#008080', lineWidth: 2 } })
            }
            (room.windows || []).forEach(window => {
                shapes.push({ ...window, type: 'window', style: { stroke: '#0000FF', lineWidth: 6 } })
            })
        })
    })
    return shapes.sort((a, b) => (a.style.lineWidth > b.style.lineWidth ? -1 : 1));
})

const generateMockData = () => {
    const mockFloor = {
        id: 'floor-1', name: '範例一樓', coordinates: [{ x: 100, y: 100 }, { x: 900, y: 100 }, { x: 900, y: 700 }, { x: 100, y: 700 }], units: []
    };
    const mockUnit = {
        id: 'unit-1', name: 'A戶', coordinates: [{ x: 120, y: 120 }, { x: 880, y: 120 }, { x: 880, y: 450 }, { x: 120, y: 450 }], rooms: []
    };
    const mockRoom = {
        id: 'room-1', name: '主臥室', coordinates: [{ x: 140, y: 140 }, { x: 480, y: 140 }, { x: 480, y: 430 }, { x: 140, y: 430 }], windows: []
    };
    const mockWindow = {
        id: 'window-1', name: '主臥窗', coordinates: [{ x: 310, y: 140 }]
    };
    mockRoom.windows.push(mockWindow);
    mockUnit.rooms.push(mockRoom);
    mockFloor.units.push(mockUnit);
    buildingData.floors = [mockFloor];
};

watch(() => props.building, (newBuilding) => {
    if (newBuilding && newBuilding.floors && newBuilding.floors.length > 0) {
        buildingData.floors = JSON.parse(JSON.stringify(newBuilding.floors))
    } else {
        generateMockData();
    }
    if (drawingContext.value.floor) {
        drawingContext.value.floor = buildingData.floors.find(f => f.id === drawingContext.value.floor.id) || buildingData.floors[0] || null;
    } else {
        drawingContext.value.floor = buildingData.floors[0] || null;
    }
}, { deep: true, immediate: true });

watch(() => drawingContext.value.floor, (newFloor, oldFloor) => {
    if (newFloor?.id !== oldFloor?.id) {
        drawingContext.value.unit = null;
        drawingContext.value.room = null;
    }
    nextTick(refreshCanvas);
}, { deep: true });

const displaySnackbar = (text, color = 'success') => {
    snackbar.value = { isVisible: true, text, color }
}

const notifyParentOfChanges = () => {
    const updatedBuilding = {
        ...props.building,
        floors: JSON.parse(JSON.stringify(buildingData.floors))
    };
    emit('update:building', updatedBuilding);
};

const findParentContext = (childId) => {
    for (const floor of buildingData.floors) {
        if (floor.id === childId) return { type: 'floor' };
        if (!floor.units) continue;
        for (const unit of floor.units) {
            if (unit.id === childId) return { type: 'unit', floorId: floor.id };
            if (!unit.rooms) continue;
            for (const room of unit.rooms) {
                if (room.id === childId) return { type: 'room', floorId: floor.id, unitId: unit.id };
                if (!room.windows) continue;
                for (const window of room.windows) {
                    if (window.id === childId) return { type: 'window', floorId: floor.id, unitId: unit.id, roomId: room.id };
                }
            }
        }
    }
    return null;
}

const apiShapeService = {
    async create(type, payload) {
        let url = '';
        const buildingId = props.building.id;

        switch (type) {
            case 'floor':
                payload.floor_number = (buildingData.floors?.length || 0) + 1;
                url = `/buildings/${buildingId}/floors`;
                break;
            case 'unit':
                const floorId = drawingContext.value.floor.id;
                payload.unit_number = (drawingContext.value.floor.units?.length || 0) + 1;
                url = `/buildings/${buildingId}/floors/${floorId}/units`;
                break;
            case 'room':
                const floorId_r = drawingContext.value.floor.id;
                const unitId_r = drawingContext.value.unit.id;
                payload.room_number = (drawingContext.value.unit.rooms?.length || 0) + 1;
                url = `/buildings/${buildingId}/floors/${floorId_r}/units/${unitId_r}/rooms`;
                break;
            case 'window':
                const floorId_w = drawingContext.value.floor.id;
                const unitId_w = drawingContext.value.unit.id;
                const roomId_w = drawingContext.value.room.id;
                url = `/buildings/${buildingId}/floors/${floorId_w}/units/${unitId_w}/rooms/${roomId_w}/windows`;
                break;
            default:
                throw new Error(`Unknown shape type for creation: ${type}`);
        }
        const response = await axios.post(url, payload);
        return response.data;
    },
    async update(shape, newName) {
        const buildingId = props.building.id;
        const payload = { ...shape, name: newName };
        let url = '';
        const context = findParentContext(shape.id);
        if (!context) throw new Error("Could not find context for shape update.");

        switch (shape.type) {
            case 'floor':
                url = `/buildings/${buildingId}/floors/${shape.id}`;
                break;
            case 'unit':
                url = `/buildings/${buildingId}/floors/${context.floorId}/units/${shape.id}`;
                break;
            case 'room':
                url = `/buildings/${buildingId}/floors/${context.floorId}/units/${context.unitId}/rooms/${shape.id}`;
                break;
            case 'window':
                url = `/buildings/${buildingId}/floors/${context.floorId}/units/${context.unitId}/rooms/${context.roomId}/windows/${shape.id}`;
                break;
            default:
                throw new Error(`Unknown shape type for update: ${shape.type}`);
        }
        const response = await axios.put(url, payload);
        return response.data;
    },
    async destroy(shape) {
        const buildingId = props.building.id;
        const context = findParentContext(shape.id);
        if (!context) throw new Error("Could not find context for shape deletion.");
        let url = '';

        switch (shape.type) {
            case 'floor':
                url = `/buildings/${buildingId}/floors/${shape.id}`;
                break;
            case 'unit':
                url = `/buildings/${buildingId}/floors/${context.floorId}/units/${shape.id}`;
                break;
            case 'room':
                url = `/buildings/${buildingId}/floors/${context.floorId}/units/${context.unitId}/rooms/${shape.id}`;
                break;
            case 'window':
                url = `/buildings/${buildingId}/floors/${context.floorId}/units/${context.unitId}/rooms/${context.roomId}/windows/${shape.id}`;
                break;
            default:
                throw new Error(`Unknown shape type for deletion: ${shape.type}`);
        }
        await axios.delete(url);
        return true;
    }
}

const handleSpaceChange = newMode => {
    resetDrawingState()
    drawingMode.value = newMode
    drawingState.value.mode = (newMode === 'window') ? 'select' : 'polygon'
}

const showShapeDialog = shape => {
    activeShape.value = shape
    editableInfo.value = { name: shape.name || '未命名' }
    isDialogVisible.value = true
}

const saveShapeChanges = async () => {
    if (!activeShape.value) return;
    isLoading.value = true;
    try {
        const updatedShapeData = await apiShapeService.update(activeShape.value, editableInfo.value.name);
        const context = findParentContext(activeShape.value.id);
        if (context) {
            let itemIndex;
            switch (activeShape.value.type) {
                case 'floor':
                    itemIndex = buildingData.floors.findIndex(f => f.id === activeShape.value.id);
                    if (itemIndex > -1) buildingData.floors[itemIndex] = { ...buildingData.floors[itemIndex], ...updatedShapeData };
                    break;
                case 'unit':
                    const parentFloor = buildingData.floors.find(f => f.id === context.floorId);
                    itemIndex = parentFloor.units.findIndex(u => u.id === activeShape.value.id);
                    if (itemIndex > -1) parentFloor.units[itemIndex] = { ...parentFloor.units[itemIndex], ...updatedShapeData };
                    break;
                case 'room':
                    const pFloor = buildingData.floors.find(f => f.id === context.floorId);
                    const pUnit = pFloor.units.find(u => u.id === context.unitId);
                    itemIndex = pUnit.rooms.findIndex(r => r.id === activeShape.value.id);
                    if (itemIndex > -1) pUnit.rooms[itemIndex] = { ...pUnit.rooms[itemIndex], ...updatedShapeData };
                    break;
            }
        }
        displaySnackbar('資訊已更新', 'success');
        isDialogVisible.value = false;
        notifyParentOfChanges();
        refreshCanvas();
    } catch (error) {
        console.error("Failed to save shape changes:", error);
        displaySnackbar('更新失敗', 'error');
    } finally {
        isLoading.value = false;
    }
};

const removeShape = async () => {
    if (!activeShape.value) return;
    isLoading.value = true;
    try {
        await apiShapeService.destroy(activeShape.value);
        const context = findParentContext(activeShape.value.id);
        if (context) {
            switch (activeShape.value.type) {
                case 'floor':
                    const floorIndex = buildingData.floors.findIndex(f => f.id === activeShape.value.id);
                    if (floorIndex > -1) {
                        buildingData.floors.splice(floorIndex, 1);
                        if (drawingContext.value.floor?.id === activeShape.value.id) {
                            drawingContext.value.floor = buildingData.floors[0] || null;
                        }
                    }
                    break;
                case 'unit':
                    const parentFloor = buildingData.floors.find(f => f.id === context.floorId);
                    const unitIndex = parentFloor.units.findIndex(u => u.id === activeShape.value.id);
                    if (unitIndex > -1) {
                        parentFloor.units.splice(unitIndex, 1);
                        if (drawingContext.value.unit?.id === activeShape.value.id) drawingContext.value.unit = null;
                    }
                    break;
                case 'room':
                    const pFloor = buildingData.floors.find(f => f.id === context.floorId);
                    const pUnit = pFloor.units.find(u => u.id === context.unitId);
                    const roomIndex = pUnit.rooms.findIndex(r => r.id === activeShape.value.id);
                    if (roomIndex > -1) {
                        pUnit.rooms.splice(roomIndex, 1);
                        if (drawingContext.value.room?.id === activeShape.value.id) drawingContext.value.room = null;
                    }
                    break;
                case 'window':
                    const pFloor_w = buildingData.floors.find(f => f.id === context.floorId);
                    const pUnit_w = pFloor_w.units.find(u => u.id === context.unitId);
                    const pRoom_w = pUnit_w.rooms.find(r => r.id === context.roomId);
                    const windowIndex = pRoom_w.windows.findIndex(w => w.id === activeShape.value.id);
                    if (windowIndex > -1) pRoom_w.windows.splice(windowIndex, 1);
                    break;
            }
        }
        displaySnackbar('圖形已刪除', 'success');
        isDialogVisible.value = false;
        notifyParentOfChanges();
        refreshCanvas();
    } catch (error) {
        console.error("Failed to remove shape:", error);
        displaySnackbar('刪除失敗', 'error');
    } finally {
        isLoading.value = false;
    }
};

const resetDrawingState = () => {
    drawingState.value.isDrawing = false
    drawingState.value.points = []
    drawingState.value.mousePosition = null
    drawingState.value.snappedInfo = null
    refreshCanvas()
}

const getDistance = (p1, p2) => Math.hypot(p2.x - p1.x, p2.y - p1.y)

const toGeoJsonPoint = point => turf.point([point.x, point.y])
const toGeoJsonPolygon = points => {
    if (!points || points.length < 3) return null
    const coords = points.map(p => [p.x, p.y])
    if (getDistance(points[0], points[points.length - 1]) > 1e-6) {
        coords.push(coords[0])
    }
    return turf.polygon([coords])
}

const processCoordinates = rawPos => {
    let pos = { ...rawPos }
    drawingState.value.snappedInfo = null

    if (drawingOptions.value.snapToFeatures) {
        const snapTargets = drawableShapes.value.flatMap(s =>
            (s.coordinates || []).map(p => ({ point: p, shape: s }))
        );
        (drawingState.value.points || []).forEach(p => snapTargets.push({ point: p, shape: null }));

        let minDistance = SNAP_DISTANCE / canvasState.value.scale
        let closestPoint = null

        for (const target of snapTargets) {
            const distance = getDistance(pos, target.point)
            if (distance < minDistance) {
                minDistance = distance
                closestPoint = target.point
            }
        }
        if (closestPoint) {
            drawingState.value.snappedInfo = { type: 'vertex', point: closestPoint }
            return { ...closestPoint };
        }
    }

    if (drawingMode.value === 'window' && parentShape.value) {
        const parentPolygon = toGeoJsonPolygon(parentShape.value.coordinates)
        if (parentPolygon) {
            const parentLine = turf.polygonToLine(parentPolygon)
            const snapped = turf.pointOnLine(parentLine, toGeoJsonPoint(pos))
            const snappedPos = { x: snapped.geometry.coordinates[0], y: snapped.geometry.coordinates[1] }
            drawingState.value.snappedInfo = { type: 'line', point: snappedPos }
            return snappedPos
        }
    }

    if (drawingOptions.value.orthoMode && drawingState.value.points.length > 0) {
        const lastPoint = drawingState.value.points[drawingState.value.points.length - 1]
        if (Math.abs(pos.x - lastPoint.x) > Math.abs(pos.y - lastPoint.y)) pos.y = lastPoint.y
        else pos.x = lastPoint.x
    }
    return pos
}

const createAndSaveShape = async () => {
    const { points } = drawingState.value;
    if (points.length < 3) {
        displaySnackbar('多邊形至少需要3個點', 'warning'); resetDrawingState(); return;
    }

    const newShapePolygon = toGeoJsonPolygon(points);
    if (!newShapePolygon) { displaySnackbar('無效的圖形', 'error'); return; }

    if (parentShape.value) {
        const parentPolygon = toGeoJsonPolygon(parentShape.value.coordinates);
        if (!turf.booleanWithin(newShapePolygon, parentPolygon)) {
            displaySnackbar(`繪製的${drawingMode.value}必須完全在父層級範圍內`, 'error'); return;
        }
    }

    for (const sibling of siblingShapes.value) {
        const siblingPolygon = toGeoJsonPolygon(sibling.coordinates);
        if (siblingPolygon && (turf.booleanOverlap(newShapePolygon, siblingPolygon) || turf.booleanContains(newShapePolygon, siblingPolygon) || turf.booleanContains(siblingPolygon, newShapePolygon))) {
            displaySnackbar(`繪製的${drawingMode.value}不能與同層級的其他空間重疊`, 'error'); return;
        }
    }

    const newShapeData = {
        name: `新${drawingMode.value}`,
        coordinates: points,
        area: calculatePolygonArea(points),
    };

    const type = drawingMode.value;
    if (type === 'floor') newShapeData.units = [];
    if (type === 'unit') newShapeData.rooms = [];
    if (type === 'room') newShapeData.windows = [];

    try {
        isLoading.value = true;
        const serverResponse = await apiShapeService.create(drawingMode.value, newShapeData);

        if (serverResponse) {
            const createdShape = { ...newShapeData, ...serverResponse };
            const targetCollection = parentShape.value ? (parentShape.value[`${drawingMode.value}s`]) : buildingData.floors;
            if (Array.isArray(targetCollection)) {
                targetCollection.push(createdShape);
            }
            displaySnackbar('圖形建立成功', 'success');
            notifyParentOfChanges();
        }
    } catch (error) {
        console.error("Failed to create shape:", error);
        displaySnackbar('建立失敗', 'error');
    } finally {
        isLoading.value = false;
        resetDrawingState();
    }
};

const handleMousePress = event => {
    event.preventDefault()
    if (event.button === 1) {
        canvasState.value.isPanning = true
        canvasState.value.panStart = { x: event.clientX, y: event.clientY }
        return
    }
    if (event.button === 2) {
        if (drawingState.value.isDrawing) resetDrawingState()
        return
    }
}

const handleMouseMovement = event => {
    if (canvasState.value.isPanning) {
        const { scale } = canvasState.value;
        const dx = (event.clientX - canvasState.value.panStart.x) / scale;
        const dy = (event.clientY - canvasState.value.panStart.y) / scale;
        canvasState.value.offset.x += dx;
        canvasState.value.offset.y += dy;
        canvasState.value.panStart = { x: event.clientX, y: event.clientY };
        refreshCanvas();
        return;
    }

    const rect = canvasRef.value.getBoundingClientRect();
    const worldPos = convertScreenToWorld(event.clientX - rect.left, event.clientY - rect.top);
    drawingState.value.mousePosition = worldPos;
    refreshCanvas();
}

const handleMouseRelease = async event => {
    if (canvasState.value.isPanning && event.button === 1) {
        canvasState.value.isPanning = false
    }
}

const handleCanvasClick = async event => {
    if (event.button !== 0 || canvasState.value.isPanning) return

    const rect = canvasRef.value.getBoundingClientRect();
    const worldPos = convertScreenToWorld(event.clientX - rect.left, event.clientY - rect.top);
    const finalPos = processCoordinates(worldPos)

    if (drawingState.value.mode === 'select') {
        if (drawingMode.value === 'window' && parentShape.value) {
            const newWindowData = { name: '新窗戶', coordinates: [finalPos] };
            isLoading.value = true;
            try {
                const serverResponse = await apiShapeService.create('window', newWindowData);
                if (serverResponse) {
                    const createdWindow = { ...newWindowData, ...serverResponse };
                    if (!drawingContext.value.room.windows) drawingContext.value.room.windows = []
                    drawingContext.value.room.windows.push(createdWindow)
                    displaySnackbar('窗戶已放置', 'success');
                    notifyParentOfChanges();
                    refreshCanvas();
                }
            } catch (error) {
                console.error("Failed to create window:", error);
                displaySnackbar('放置窗戶失敗', 'error');
            } finally {
                isLoading.value = false;
            }
            return
        }

        const clickedShape = drawableShapes.value.slice().reverse().find(s => s.coordinates && s.coordinates.length > 2 && checkPointInPolygon(worldPos, s.coordinates))
        if (clickedShape) {
            showShapeDialog(clickedShape)
            if (clickedShape.type === 'unit') drawingContext.value.unit = clickedShape
            if (clickedShape.type === 'room') drawingContext.value.room = clickedShape
        }
    } else if (drawingState.value.mode === 'polygon') {
        if (parentShape.value) {
            const parentPolygon = toGeoJsonPolygon(parentShape.value.coordinates);
            if (!turf.booleanPointInPolygon(toGeoJsonPoint(finalPos), parentPolygon)) {
                displaySnackbar('點必須在父層級範圍內', 'warning');
                return;
            }
        }

        if (drawingState.value.snappedInfo?.type === 'vertex' && drawingState.value.points.length > 2 && getDistance(finalPos, drawingState.value.points[0]) < 1e-6) {
            createAndSaveShape()
            return
        }
        drawingState.value.isDrawing = true
        drawingState.value.points.push(finalPos)
        refreshCanvas()
    }
}

const handleDoubleClick = event => {
    if (drawingState.value.mode === 'polygon' && drawingState.value.isDrawing) {
        event.preventDefault()
        createAndSaveShape()
    }
}

const convertScreenToWorld = (screenX, screenY) => {
    if (!canvasRef.value) return { x: 0, y: 0 };
    const { width, height } = canvasRef.value.getBoundingClientRect();
    const { scale, offset } = canvasState.value;
    const worldX = (screenX - width / 2) / scale - offset.x;
    const worldY = (screenY - height / 2) / scale - offset.y;
    return { x: worldX, y: worldY };
}

const applyCanvasTransform = () => {
    const { width, height } = canvasRef.value.getBoundingClientRect();
    const { scale, offset } = canvasState.value;
    canvasContext.setTransform(1, 0, 0, 1, 0, 0);
    canvasContext.translate(width / 2, height / 2);
    canvasContext.scale(scale, scale);
    canvasContext.translate(offset.x, offset.y);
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

const refreshCanvas = () => {
    if (!canvasContext || !canvasRef.value) return;
    const dpr = window.devicePixelRatio || 1;
    const { width, height } = canvasRef.value.getBoundingClientRect();

    canvasContext.save();
    canvasContext.setTransform(dpr, 0, 0, dpr, 0, 0);
    canvasContext.clearRect(0, 0, width, height);
    canvasContext.restore();

    canvasContext.save();
    applyCanvasTransform();

    drawGridLines();
    drawOriginMarker();

    if (drawableShapes.value.length > 0) {
        drawableShapes.value.forEach(s => renderShape(s));
    }

    if (drawingState.value.isDrawing) renderTempShape()
    if (drawingState.value.snappedInfo) renderSnapIndicator()
    canvasContext.restore()
}

const renderShape = shape => {
    if (!canvasContext || !shape.coordinates || shape.coordinates.length === 0) return

    canvasContext.strokeStyle = shape.style.stroke
    canvasContext.lineWidth = shape.style.lineWidth / canvasState.value.scale

    if (shape.type === 'window') {
        canvasContext.beginPath()
        canvasContext.arc(shape.coordinates[0].x, shape.coordinates[0].y, shape.style.lineWidth / 2 / canvasState.value.scale, 0, 2 * Math.PI)
        canvasContext.fillStyle = shape.style.stroke
        canvasContext.fill()
    } else {
        canvasContext.fillStyle = shape.style.fill
        canvasContext.beginPath()
        canvasContext.moveTo(shape.coordinates[0].x, shape.coordinates[0].y)
        for (let i = 1; i < shape.coordinates.length; i++) {
            canvasContext.lineTo(shape.coordinates[i].x, shape.coordinates[i].y)
        }
        canvasContext.closePath()
        canvasContext.stroke()
        canvasContext.fill()
    }
}

const renderTempShape = () => {
    const { points, mousePosition } = drawingState.value
    if (points.length === 0) return

    canvasContext.strokeStyle = '#3388ff'
    canvasContext.lineWidth = 2 / canvasState.value.scale
    canvasContext.setLineDash([5 / canvasState.value.scale, 5 / canvasState.value.scale])

    canvasContext.beginPath()
    canvasContext.moveTo(points[0].x, points[0].y)
    for (let i = 1; i < points.length; i++) canvasContext.lineTo(points[i].x, points[i].y)

    if (mousePosition) {
        const processedMousePos = processCoordinates(mousePosition)
        canvasContext.lineTo(processedMousePos.x, processedMousePos.y)
    }
    canvasContext.stroke()
    canvasContext.setLineDash([])
}

const renderSnapIndicator = () => {
    const { snappedInfo } = drawingState.value
    if (!snappedInfo) return
    canvasContext.beginPath()
    canvasContext.arc(snappedInfo.point.x, snappedInfo.point.y, (SNAP_DISTANCE / 2) / canvasState.value.scale, 0, 2 * Math.PI)
    canvasContext.fillStyle = 'rgba(255, 140, 0, 0.7)'
    canvasContext.fill()
}

const calculatePolygonArea = polygonPoints => {
    if (!polygonPoints || polygonPoints.length < 3) return 0
    const polygon = toGeoJsonPolygon(polygonPoints)
    return polygon ? turf.area(polygon) * PIXEL_TO_SQ_METER * PIXEL_TO_SQ_METER : 0;
}

const checkPointInPolygon = (point, polygon) => {
    if (!polygon || polygon.length < 3) return false
    return turf.booleanPointInPolygon(toGeoJsonPoint(point), toGeoJsonPolygon(polygon))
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

const zoomIn = () => {
    const rect = canvasRef.value.getBoundingClientRect();
    const centerX = rect.width / 2;
    const centerY = rect.height / 2;
    handleWheelZoom({ deltaY: -1, clientX: rect.left + centerX, clientY: rect.top + centerY, preventDefault: () => { } });
}

const zoomOut = () => {
    const rect = canvasRef.value.getBoundingClientRect();
    const centerX = rect.width / 2;
    const centerY = rect.height / 2;
    handleWheelZoom({ deltaY: 1, clientX: rect.left + centerX, clientY: rect.top + centerY, preventDefault: () => { } });
}
const resetZoom = () => { canvasState.value.scale = 1; refreshCanvas() }
const resetPan = () => {
    canvasState.value.offset = { x: 0, y: 0 }
    refreshCanvas()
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
                    class="mr-2">mdi-pencil-box-outline</v-icon>編輯資訊</v-card-title>
            <v-divider />
            <v-card-text>
                <v-text-field v-model="editableInfo.name" label="名稱" variant="outlined" density="compact"
                    class="mb-4" />
                <v-list-item class="px-0" v-if="activeShape.area">
                    <v-list-item-title class="font-weight-bold">面積</v-list-item-title>
                    <v-list-item-subtitle>{{ Math.round(activeShape.area) }} 平方米</v-list-item-subtitle>
                </v-list-item>
            </v-card-text>
            <v-divider />
            <v-card-actions>
                <v-btn color="error" variant="text" @click="removeShape">刪除</v-btn>
                <v-spacer />
                <v-btn variant="text" @click="isDialogVisible = false">取消</v-btn>
                <v-btn color="primary" variant="flat" @click="saveShapeChanges">儲存</v-btn>
            </v-card-actions>
        </v-card>
    </v-dialog>

    <v-card class="ma-4">
        <v-card-title class="pa-4 bg-primary text-white">
            <v-icon>mdi-floor-plan</v-icon> 樓層平面圖繪製
        </v-card-title>

        <v-card-text class="pa-4">
            <div class="d-flex align-center flex-wrap ga-4 mb-4">
                <v-select v-model="drawingContext.floor" :items="buildingData.floors" item-title="name" label="選擇樓層"
                    variant="outlined" return-object hide-details density="compact" style="min-width: 200px;" />
                <v-chip-group v-model="drawingMode" mandatory @update:model-value="handleSpaceChange">
                    <v-chip value="floor" prepend-icon="mdi-layers-outline" color="primary">樓層</v-chip>
                    <v-chip value="unit" prepend-icon="mdi-home-outline" color="purple"
                        :disabled="!canDrawUnit">單位</v-chip>
                    <v-chip value="room" prepend-icon="mdi-bed-empty" color="teal" :disabled="!canDrawRoom">房間</v-chip>
                    <v-chip value="window" prepend-icon="mdi-window-closed-variant" color="blue"
                        :disabled="!canDrawWindow">窗戶</v-chip>
                </v-chip-group>
            </div>
            <v-divider class="my-4" />
            <v-toolbar density="compact" class="mb-4 rounded flex-wrap" height="auto">
                <v-btn-toggle v-model="drawingState.mode" mandatory color="primary" variant="outlined"
                    :disabled="isDrawingPoly || drawingMode === 'window'">
                    <v-btn value="select"><v-icon>mdi-cursor-default</v-icon><span
                            class="ml-2 d-none d-sm-inline">選取/放置</span></v-btn>
                    <v-btn value="polygon"><v-icon>mdi-vector-polygon</v-icon><span
                            class="ml-2 d-none d-sm-inline">多邊形</span></v-btn>
                </v-btn-toggle>
                <v-divider vertical class="mx-2 my-2" />
                <div class="d-flex align-center flex-wrap">
                    <v-switch v-model="drawingOptions.snapToFeatures" label="吸附" color="primary" hide-details
                        density="compact" class="mr-2" />
                    <v-switch v-model="drawingOptions.orthoMode" label="正交" color="primary" hide-details
                        density="compact" :disabled="isOrthoModeDisabled" />
                </div>
                <v-spacer />
                <v-btn-group variant="outlined" divided>
                    <v-btn icon="mdi-magnify-plus-outline" @click="zoomIn" />
                    <v-btn icon="mdi-magnify-minus-outline" @click="zoomOut" />
                    <v-btn icon="mdi-fit-to-screen-outline" @click="resetZoom" />
                    <v-btn icon="mdi-crosshairs-gps" @click="resetPan" />
                </v-btn-group>
            </v-toolbar>

            <v-alert type="info" variant="tonal" class="mb-4" density="compact">
                <ul class="pl-4">
                    <li>
                        <b>目前模式</b>: 正在繪製 <b>{{ drawingMode }}</b>。
                        {{ drawingMode === 'window' ? '請在選定房間的牆上點擊以放置窗戶。' : '' }}
                    </li>
                    <li><b>視圖</b>: 使用滑鼠<b>滾輪</b>縮放，按住<b>中鍵</b>平移。</li>
                    <li><b>繪圖</b>: 點擊放置頂點，吸附到起點或雙擊完成。<b>右鍵</b>可隨時取消當前繪圖。</li>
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
    height: 70vh;
    position: relative;
    background-color: #fcfcfc;
    overflow: hidden;
}

.canvas-container.cursor-select {
    cursor: default;
}

.canvas-container.cursor-polygon {
    cursor: crosshair;
}

.canvas-container.cursor-pan {
    cursor: grabbing;
}

.canvas-container canvas {
    display: block;
    width: 100%;
    height: 100%;
}
</style>
