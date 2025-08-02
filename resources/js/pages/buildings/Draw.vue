<script setup>
import * as turf from '@turf/turf';
import axios from 'axios';
import { Canvas, Circle, Line, Point, Polygon, Rect } from 'fabric';
import { defineProps, onMounted, onUnmounted, ref, watch } from 'vue';
import Editable from "./structure/Editable.vue";


const props = defineProps({
    building: {
        type: Object,
        required: true
    }
});


const snackbar = ref({
    show: false,
    text: '',
    color: 'success',
});


function showSnackbar(text, color = 'success') {
    snackbar.value.text = text;
    snackbar.value.color = color;
    snackbar.value.show = true;
}

const selectedFloorId = ref(null);
watch(
    () => props.building,
    () => {
        if (!props.building.floors || props.building.floors.length === 0) {
            if (fabricCanvas) {
                fabricCanvas.clear();
            }
            return;
        }
        props.building.floors?.forEach(floor => {
            floor.type = 'floor';
            floor.units?.forEach(unit => {
                unit.type = 'unit';
                unit.rooms?.forEach(room => {
                    room.type = 'room';
                    room.walls?.forEach(wall => {
                        wall.type = 'wall';
                        wall.windows?.forEach(window => {
                            window.type = 'window';
                        });
                    });
                });
            });
        });
        if (selectedFloorId.value) {
            renderFloor(selectedFloorId.value);
        }
    },
    { deep: true, immediate: true }
)


const canvasEl = ref(null);
const canvasContainer = ref(null);
let fabricCanvas = null;
let resizeObserver = null;


let isPanning = false;
let lastPosX = 0;
let lastPosY = 0;


const drawingMode = ref('none');
const drawingShape = ref('rectangle');


const currentPoints = ref([]);
let previewLine = null;
let previewPoints = [];
let previewPathLines = [];
let rectOrigin = null;
let previewRect = null;
let isDrawingRect = false;


const activeObject = ref(null);
const dialog = ref(false);

const snapToGrid = ref(true);
const orthoMode = ref(false);
const gridSize = 20;

function createFloor() {
    axios.post(`/buildings/${props.building.id}/floors`, {
        floor_number: props.building.floors.length + 1,
    }).then(response => {
        props.building.floors.push(response.data)
        selectedFloorId.value = response.data.id
        showSnackbar('樓層已成功新增')
    }).catch(error => {
        showSnackbar('新增樓層失敗', 'error')
        console.error("Error creating floor:", error);
    })
}


function updateFloor(floor, coords, removeChildren = false) {
    if (coords) {
        floor.coordinates = coords;
    }
    axios.put(`/buildings/${props.building.id}/floors/${floor.id}`, floor).then(response => {
        const index = props.building.floors.findIndex(f => f.id === response.data.id)
        if (index > -1) {
            props.building.floors[index] = response.data


            if (removeChildren) {
                for (const unit of props.building.floors[index].units) {
                    deleteUnit(props.building.floors[index], unit)
                }
            }
        }
        showSnackbar(`樓層 ${floor.floor_number} 已更新`)
    }).catch(error => {
        showSnackbar('更新樓層失敗', 'error')
        console.error("Error updating floor:", error);
    })
}


function deleteFloor(floor) {
    axios.delete(`/buildings/${props.building.id}/floors/${floor.id}`).then(() => {
        const index = props.building.floors.indexOf(floor)
        if (index > -1) {
            const deletedFloorNumber = floor.floor_number;
            props.building.floors.splice(index, 1)


            props.building.floors.slice(index).forEach(f => {
                f.floor_number -= 1
                updateFloor(f)
            })
            dialog.value = false
            showSnackbar(`樓層 ${deletedFloorNumber} 已刪除`)


            if (props.building.floors.length == 0) {
                window.location.reload();
            } else {
                selectedFloorId.value = props.building.floors[props.building.floors.length - 1]?.id;
            }
        }
    }).catch(error => {
        showSnackbar('刪除樓層失敗', 'error')
        console.error("Error deleting floor:", error);
    })
}


function createUnit(floor, coords) {
    floor.units = floor.units || [];
    const newUnit = {
        unit_number: floor.units.length + 1,
        coordinates: coords,
    };
    axios.post(`/buildings/${props.building.id}/floors/${floor.id}/units`, newUnit).then(response => {
        floor.units.push(response.data)
        showSnackbar('單位已成功新增')
    }).catch(error => {
        showSnackbar('新增單位失敗', 'error')
        console.error("Error creating unit:", error);
    })
}


function updateUnit(floor, unit) {
    axios.put(`/buildings/${props.building.id}/floors/${floor.id}/units/${unit.id}`, unit).then(response => {
        const index = floor.units.findIndex(u => u.id === response.data.id)
        if (index > -1) {
            floor.units[index] = response.data
        }
        showSnackbar(`單位 ${unit.unit_number} 已更新`)
    }).catch(error => {
        showSnackbar('更新單位失敗', 'error')
        console.error("Error updating unit:", error);
    })
}


function deleteUnit(floor, unit) {
    axios.delete(`/buildings/${props.building.id}/floors/${floor.id}/units/${unit.id}`).then(() => {
        const index = floor.units.indexOf(unit)
        if (index > -1) {
            const deletedUnitNumber = unit.unit_number;
            floor.units.splice(index, 1)


            floor.units.slice(index).forEach(u => {
                u.unit_number -= 1
                updateUnit(floor, u)
            })
            dialog.value = false
            showSnackbar(`單位 ${deletedUnitNumber} 已刪除`)
        }
    }).catch(error => {
        showSnackbar('刪除單位失敗', 'error')
        console.error("Error deleting unit:", error);
    })
}


function createRoom(floor, unit, coords) {
    unit.rooms = unit.rooms || [];
    const newRoom = { room_number: unit.rooms.length + 1, coordinates: coords, walls: [] };
    for (let i = 0; i < coords.length; i++) {
        const p1 = coords[i];
        const p2 = coords[(i + 1) % coords.length];
        newRoom.walls.push({ coordinates: [p1, p2], windows: [] });
    }
    axios.post(`/buildings/${props.building.id}/floors/${floor.id}/units/${unit.id}/rooms`, newRoom).then(response => {
        unit.rooms.push(response.data)
        showSnackbar('房間已成功新增')
    }).catch(error => {
        showSnackbar('新增房間失敗', 'error')
        console.error("Error creating room:", error);
    })
}


function updateRoom(floor, unit, room) {
    axios.put(`/buildings/${props.building.id}/floors/${floor.id}/units/${unit.id}/rooms/${room.id}`, room).then(response => {
        const index = unit.rooms.findIndex(f => f.id === response.data.id)
        if (index > -1) {
            unit.rooms[index] = response.data
        }
        showSnackbar(`房間 ${room.room_number} 已更新`)
    }).catch(error => {
        showSnackbar('更新房間失敗', 'error')
        console.error("Error updating room:", error);
    })
}


function deleteRoom(floor, unit, room) {
    axios.delete(`/buildings/${props.building.id}/floors/${floor.id}/units/${unit.id}/rooms/${room.id}`).then(() => {
        const index = unit.rooms.indexOf(room)
        if (index > -1) {
            const deletedRoomNumber = room.room_number;
            unit.rooms.splice(index, 1)


            unit.rooms.slice(index).forEach(r => {
                r.room_number -= 1
                updateRoom(floor, unit, r)
            })
            dialog.value = false
            showSnackbar(`房間 ${deletedRoomNumber} 已刪除`)
        }
    }).catch(error => {
        showSnackbar('刪除房間失敗', 'error')
        console.error("Error deleting room:", error);
    })
}


function updateWall(floor, unit, room, wall) {
    axios.put(`/buildings/${props.building.id}/floors/${floor.id}/units/${unit.id}/rooms/${room.id}/walls/${wall.id}`, wall).then(response => {
        const index = room.walls.findIndex(w => w.id === response.data.id)
        if (index > -1) {
            room.walls[index] = response.data
        }
        showSnackbar(`墻壁 ${wall.id} 已更新`)
    }).catch(error => {
        showSnackbar('更新墻壁失敗', 'error')
        console.error("Error updating wall:", error);
    })
}


function createWindow(floor, unit, room, wall, coords) {
    wall.windows = wall.windows || [];
    const newWindow = { wall_id: wall.id, coordinates: coords };
    axios.post(`/buildings/${props.building.id}/floors/${floor.id}/units/${unit.id}/rooms/${room.id}/walls/${wall.id}/windows`, newWindow).then(response => {
        wall.windows.push(response.data)
        showSnackbar('窗戶已成功新增')
    }).catch(error => {
        showSnackbar('新增窗戶失敗', 'error')
        console.error("Error creating window:", error);
    })
}


function updateWindow(floor, unit, room, wall, window) {
    axios.put(`/buildings/${props.building.id}/floors/${floor.id}/units/${unit.id}/rooms/${room.id}/walls/${wall.id}/windows/${window.id}`, window).then(response => {
        const index = wall.windows.findIndex(f => f.id === response.data.id)
        if (index > -1) {
            wall.windows[index] = response.data
        }
        showSnackbar(`窗戶 ${window.id} 已更新`)
    }).catch(error => {
        showSnackbar('更新窗戶失敗', 'error')
        console.error("Error updating window:", error);
    })
}


function deleteWindow(floor, unit, room, wall, window) {
    axios.delete(`/buildings/${props.building.id}/floors/${floor.id}/units/${unit.id}/rooms/${room.id}/walls/${wall.id}/windows/${window.id}`).then(() => {
        const index = wall.windows.indexOf(window)
        if (index > -1) {
            wall.windows.splice(index, 1)
        }
        showSnackbar(`窗戶 ${window.id} 已刪除`)
    }).catch(error => {
        showSnackbar('刪除窗戶失敗', 'error')
        console.error("Error deleting window:", error);
    })
}


function findParents(childObject) {
    let floor, unit, room, wall;
    const targetId = childObject.id;
    const type = childObject.type;


    if (type === 'floor') {
        return { floor: childObject };
    }


    for (const f of props.building.floors) {
        if (type === 'unit') {
            if (f.units?.some(u => u.id === targetId)) {
                return { floor: f, unit: childObject };
            }
        } else if (type === 'room') {
            for (const u of f.units || []) {
                if (u.rooms?.some(r => r.id === targetId)) {
                    return { floor: f, unit: u, room: childObject };
                }
            }
        } else if (type === 'wall') {
            for (const u of f.units || []) {
                for (const r of u.rooms || []) {
                    if (r.walls?.some(w => w.id === targetId)) {
                        return { floor: f, unit: u, room: r, wall: childObject };
                    }
                }
            }
        } else if (type === 'window') {
            for (const u of f.units || []) {
                for (const r of u.rooms || []) {
                    for (const w of r.walls || []) {
                        if (w.windows?.some(win => win.id === targetId)) {
                            return { floor: f, unit: u, room: r, wall: w, window: childObject };
                        }
                    }
                }
            }
        }
    }
    return { floor, unit, room, wall };
}


function handleUpdate(objectToUpdate) {
    const { floor, unit, room, wall } = findParents(objectToUpdate);
    switch (objectToUpdate.type) {
        case 'floor':
            updateFloor(objectToUpdate);
            break;
        case 'unit':
            if (floor) updateUnit(floor, objectToUpdate);
            break;
        case 'room':
            if (floor && unit) updateRoom(floor, unit, objectToUpdate);
            break;
        case 'wall':
            if (floor && unit && room) updateWall(floor, unit, room, objectToUpdate);
            break;
        case 'window':
            if (floor && unit && room && wall) updateWindow(floor, unit, room, wall, objectToUpdate);
            break;
    }
}
function handleDelete(objectToDelete) {
    const { floor, unit, room, wall } = findParents(objectToDelete);
    switch (objectToDelete.type) {
        case 'floor':
            deleteFloor(objectToDelete);
            break;
        case 'unit':
            if (floor) deleteUnit(floor, objectToDelete);
            break;
        case 'room':
            if (floor && unit) deleteRoom(floor, unit, objectToDelete);
            break;
        case 'window':
            if (floor && unit && room && wall) deleteWindow(floor, unit, room, wall, objectToDelete);
            break;
    }
}


function getProcessedPointer(rawPointer) {
    let point = { ...rawPointer };

    if (snapToGrid.value) {
        point.x = Math.round(point.x / gridSize) * gridSize;
        point.y = Math.round(point.y / gridSize) * gridSize;
    }

    if (orthoMode.value && drawingShape.value === 'polygon' && currentPoints.value.length > 0) {
        const lastPoint = currentPoints.value[currentPoints.value.length - 1];
        const deltaX = Math.abs(point.x - lastPoint.x);
        const deltaY = Math.abs(point.y - lastPoint.y);

        if (deltaX > deltaY) {
            point.y = lastPoint.y;
        } else {
            point.x = lastPoint.x;
        }
    }

    return point;
}


function toTurfPolygonCoords(points) {
    if (!points || points.length === 0) return [];
    const coords = points.map(p => [p.x, p.y]);
    coords.push(coords[0]);
    return [coords];
}



function processNewShape(coords) {
    const floor = props.building.floors.find(f => f.id === selectedFloorId.value);


    if (drawingMode.value !== 'floor' && !floor) {
        showSnackbar("無效的操作，請先選擇一個樓層。", "warning");
        return;
    }


    switch (drawingMode.value) {
        case 'floor':
            updateFloor(floor, coords, true);
            break;
        case 'unit':
            if (!floor.coordinates || floor.coordinates.length < 3) {
                showSnackbar("樓層邊界尚未定義，無法新增單位。", "error");
                return;
            }
            const floorPolygon = turf.polygon(toTurfPolygonCoords(floor.coordinates));
            const unitPolygon = turf.polygon(toTurfPolygonCoords(coords));

            if (!turf.booleanContains(floorPolygon, unitPolygon)) {
                showSnackbar("新增的單位必須完全繪製在樓層範圍內。", "error");
                return;
            }

            createUnit(floor, coords);
            break;
        case 'room':
            const roomPolygon = turf.polygon(toTurfPolygonCoords(coords));
            const isValidUnit = unit => unit.coordinates && unit.coordinates.length >= 3;
            const validUnits = (floor.units || []).filter(isValidUnit);


            let targetUnit = validUnits.find(unit =>
                turf.booleanContains(
                    turf.polygon(toTurfPolygonCoords(unit.coordinates)),
                    roomPolygon
                )
            );


            if (!targetUnit) {
                showSnackbar("無法確定房間的歸屬單位。請確保房間完全繪製在一個單位內部。", "error");
                return;
            }


            createRoom(floor, targetUnit, coords);
            break;
    }


    setTimeout(() => { renderFloor(selectedFloorId.value); }, 100);
    resetDrawingState();
}



function finishPolygonDrawing() {
    if (currentPoints.value.length < 3) {
        resetDrawingState();
        return;
    }
    processNewShape([...currentPoints.value]);
    resetDrawingState();
}



function placeWindow(pointer) {
    const clickPoint = turf.point([pointer.x, pointer.y]);
    const shapes = fabricCanvas.getObjects().filter(obj => obj.originalObject && obj.originalObject.type === 'wall');


    let wall;
    let minDistance = Infinity;


    for (const shape of shapes) {
        const lineCoords = shape.originalObject.coordinates.map(point => [point.x, point.y]);
        const line = turf.lineString(lineCoords);
        const distance = turf.pointToLineDistance(clickPoint, line);
        if (distance < minDistance) {
            minDistance = distance;
            wall = shape.originalObject;
        }
    }


    if (!wall) {
        showSnackbar("請點擊離牆壁更近的位置以放置窗戶。", "warning");
        return;
    }


    const { floor, unit, room } = findParents(wall);


    if (floor && unit && room && wall) {
        const coords = [{ x: pointer.x, y: pointer.y }];
        createWindow(floor, unit, room, wall, coords)
        resetDrawingState();
    } else {
        showSnackbar("無法定位窗戶所屬的牆壁。", "error");
    }
}


onMounted(() => {
    fabricCanvas = new Canvas(canvasEl.value, {
        backgroundColor: '#f3f3f3',
        selection: true,
        stopContextMenu: true,
        fireRightClick: true,
        fireMiddleClick: true,
    });
    fabricCanvas.defaultCursor = 'default';
    fabricCanvas.hoverCursor = 'default';
    fabricCanvas.moveCursor = 'default';


    handleResize();
    const { width, height } = canvasContainer.value.getBoundingClientRect();
    const center = { x: width / 2, y: height / 2 };
    fabricCanvas.setViewportTransform([1, 0, 0, 1, center.x, center.y]);


    fabricCanvas.renderAll();


    resizeObserver = new ResizeObserver(handleResize);
    if (canvasContainer.value) {
        resizeObserver.observe(canvasContainer.value);
    }


    addCanvasEventListeners();


    if (props.building.floors && props.building.floors.length > 0) {
        selectedFloorId.value = props.building.floors[0]?.id;
    }
});


onUnmounted(() => {
    if (resizeObserver && canvasContainer.value) {
        resizeObserver.unobserve(canvasContainer.value);
    }
    window.removeEventListener('keydown', handleKeydown);
    if (fabricCanvas) {
        fabricCanvas.off();
        fabricCanvas.dispose();
    }
});


watch(selectedFloorId, (newFloorId, oldFloorId) => {
    if (!fabricCanvas) return;
    if (newFloorId !== oldFloorId && drawingMode.value !== 'none') {
        resetDrawingState();
    }
    if (newFloorId) {
        renderFloor(newFloorId);
    } else {
        fabricCanvas.clear();
        fabricCanvas.requestRenderAll();
    }
}, { immediate: true });


function renderFloor(floorId) {
    if (!fabricCanvas) return;
    fabricCanvas.clear();
    const floor = props.building.floors.find(f => f.id === floorId);
    if (!floor) {
        fabricCanvas.requestRenderAll();
        return;
    };


    if (floor.coordinates) {
        const floorShape = new Polygon(floor.coordinates, { fill: 'rgba(0,0,255,0.1)', stroke: 'blue', strokeWidth: 2, selectable: false, objectCaching: false, originalObject: floor });
        fabricCanvas.add(floorShape);
    }


    floor.units?.forEach(unit => {
        if (unit.coordinates) {
            const unitShape = new Polygon(unit.coordinates, { fill: 'rgba(0,255,0,0.1)', stroke: 'green', strokeWidth: 2, selectable: false, objectCaching: false, originalObject: unit });
            fabricCanvas.add(unitShape);
        }
        unit.rooms?.forEach(room => {
            if (room.coordinates) {
                const roomShape = new Polygon(room.coordinates, { fill: 'rgba(255,165,0,0.1)', stroke: 'orange', strokeWidth: 2, selectable: false, objectCaching: false, originalObject: room });
                fabricCanvas.add(roomShape);
            }
            room.walls?.forEach(wall => {
                if (wall.coordinates && wall.coordinates.length == 2) {
                    const p1 = wall.coordinates[0];
                    const p2 = wall.coordinates[1];
                    const wallLine = new Line([p1.x, p1.y, p2.x, p2.y], { stroke: 'purple', strokeWidth: 1, selectable: false, objectCaching: false, originalObject: wall }
                    );
                    fabricCanvas.add(wallLine);
                }
            });
        });
    });


    fabricCanvas.requestRenderAll();
}


function drawGrid() {
    if (!fabricCanvas) return;
    const ctx = fabricCanvas.getContext();
    const width = fabricCanvas.getWidth();
    const height = fabricCanvas.getHeight();
    const zoom = fabricCanvas.getZoom();
    const vpt = fabricCanvas.viewportTransform;
    const pan = { x: vpt[4], y: vpt[5] };


    const xStart = -pan.x / zoom;
    const yStart = -pan.y / zoom;
    const xEnd = xStart + width / zoom;
    const yEnd = yStart + height / zoom;


    ctx.save();
    ctx.strokeStyle = '#ccc';
    ctx.lineWidth = 1;


    for (let x = Math.floor(xStart / gridSize) * gridSize; x < xEnd; x += gridSize) {
        const canvasX = x * zoom + pan.x;
        ctx.beginPath();
        ctx.moveTo(canvasX, 0);
        ctx.lineTo(canvasX, height);
        ctx.stroke();
    }


    for (let y = Math.floor(yStart / gridSize) * gridSize; y < yEnd; y += gridSize) {
        const canvasY = y * zoom + pan.y;
        ctx.beginPath();
        ctx.moveTo(0, canvasY);
        ctx.lineTo(width, canvasY);
        ctx.stroke();
    }


    const axisX = pan.x;
    const axisY = pan.y;
    ctx.strokeStyle = '#999';
    ctx.beginPath();
    ctx.moveTo(axisX, 0); ctx.lineTo(axisX, height);
    ctx.moveTo(0, axisY); ctx.lineTo(width, axisY);
    ctx.stroke();
    ctx.fillStyle = 'red';
    ctx.font = '12px Arial';
    ctx.fillText('(0,0)', axisX + 5, axisY + 15);
    ctx.strokeStyle = 'red';
    const crossSize = 10;
    ctx.beginPath();
    ctx.moveTo(axisX - crossSize, axisY); ctx.lineTo(axisX + crossSize, axisY);
    ctx.moveTo(axisX, axisY - crossSize); ctx.lineTo(axisX, axisY + crossSize);
    ctx.stroke();


    ctx.restore();
}


function startDrawing(mode) {
    drawingMode.value = mode;
    if (drawingShape.value === 'polygon') {
        currentPoints.value = [];
    }
}


function handlePolygonClick(pointer) {
    const point = { x: pointer.x, y: pointer.y };
    currentPoints.value.push(point);


    const pointCircle = new Circle({
        radius: 4, fill: 'rgba(68, 85, 166, 0.7)', stroke: 'rgba(255,255,255,0.5)',
        strokeWidth: 1, left: point.x, top: point.y,
        originX: 'center', originY: 'center',
        selectable: false, evented: false,
    });
    fabricCanvas.add(pointCircle);
    previewPoints.push(pointCircle);


    if (currentPoints.value.length > 1) {
        const lastPoint = currentPoints.value[currentPoints.value.length - 2];
        const pathLine = new Line([lastPoint.x, lastPoint.y, point.x, point.y], {
            stroke: 'rgba(0, 0, 0, 0.4)', strokeWidth: 2,
            selectable: false, evented: false,
        });
        fabricCanvas.add(pathLine);
        previewPathLines.push(pathLine);
    }
}


function resetDrawingState() {
    drawingMode.value = 'none';
    currentPoints.value = [];
    isDrawingRect = false;


    if (fabricCanvas) {
        if (previewLine) fabricCanvas.remove(previewLine);
        if (previewRect) fabricCanvas.remove(previewRect);


        previewPoints.forEach(p => fabricCanvas.remove(p));
        previewPathLines.forEach(l => fabricCanvas.remove(l));


        previewLine = null;
        previewRect = null;
        rectOrigin = null;
        previewPoints = [];
        previewPathLines = [];
        fabricCanvas.requestRenderAll();
    }
}



function handleKeydown(e) {
    if (e.key === 'Enter' && drawingShape.value === 'polygon' && ['floor', 'unit', 'room'].includes(drawingMode.value)) {
        finishPolygonDrawing();
    } else if (e.key === 'Escape') {
        resetDrawingState();
    }
}



function addCanvasEventListeners() {
    fabricCanvas.on('after:render', drawGrid);



    fabricCanvas.on('mouse:down', (e) => {
        const nativeEvent = e.e;
        const button = nativeEvent.button;
        const isLeftClick = button === 0;
        const isMiddleClick = button === 1;
        const isDrawingOff = drawingMode.value === 'none';


        if (isMiddleClick) {
            isPanning = true;
            lastPosX = nativeEvent.clientX;
            lastPosY = nativeEvent.clientY;
            return;
        }


        if (e.target && e.target.originalObject && !isPanning && isDrawingOff) {
            activeObject.value = e.target.originalObject;
            dialog.value = true;
            return;
        }


        if (!isLeftClick || isDrawingOff) return;

        // ===== 修改：使用處理過的座標 =====
        const rawPointer = fabricCanvas.getPointer(nativeEvent);
        const pointer = getProcessedPointer(rawPointer);
        // ===== 修改結束 =====

        switch (drawingMode.value) {
            case 'window':
                placeWindow(pointer);
                break;
            default:
                switch (drawingShape.value) {
                    case 'polygon':
                        handlePolygonClick(pointer);
                        break;
                    case 'rectangle':
                        isDrawingRect = true;
                        rectOrigin = { x: pointer.x, y: pointer.y };
                        previewRect = new Rect({
                            left: rectOrigin.x,
                            top: rectOrigin.y,
                            width: 0,
                            height: 0,
                            fill: 'rgba(0, 150, 255, 0.2)',
                            stroke: 'rgba(0, 100, 200, 0.8)',
                            strokeWidth: 1,
                            selectable: false,
                            evented: false
                        });
                        fabricCanvas.add(previewRect);
                        break;
                    default:
                        break;
                }
                break;
        }
    });


    fabricCanvas.on('mouse:move', (e) => {
        if (isPanning) {
            const nativeEvent = e.e;
            const delta = new Point(nativeEvent.clientX - lastPosX, nativeEvent.clientY - lastPosY);
            fabricCanvas.relativePan(delta);
            lastPosX = nativeEvent.clientX;
            lastPosY = nativeEvent.clientY;
            return;
        }

        const rawPointer = fabricCanvas.getPointer(e.e);
        const pointer = getProcessedPointer(rawPointer);

        if (drawingShape.value === 'polygon' && currentPoints.value.length > 0) {
            const lastPoint = currentPoints.value[currentPoints.value.length - 1];
            if (!previewLine) {
                previewLine = new Line([lastPoint.x, lastPoint.y, pointer.x, pointer.y], {
                    stroke: 'rgba(0, 0, 0, 0.5)', strokeDashArray: [5, 5],
                    selectable: false, evented: false,
                });
                fabricCanvas.add(previewLine);
            } else {
                previewLine.set({ x1: lastPoint.x, y1: lastPoint.y, x2: pointer.x, y2: pointer.y });
            }
        }


        if (isDrawingRect && previewRect) {
            let left = rectOrigin.x;
            let top = rectOrigin.y;
            let width = pointer.x - rectOrigin.x;
            let height = pointer.y - rectOrigin.y;
            if (width < 0) {
                left = pointer.x;
                width = Math.abs(width);
            }
            if (height < 0) {
                top = pointer.y;
                height = Math.abs(height);
            }
            previewRect.set({ left, top, width, height });
        }
        fabricCanvas.requestRenderAll();
    });


    fabricCanvas.on('mouse:up', (e) => {
        isPanning = false;


        if (isDrawingRect && previewRect) {
            const rawPointer = fabricCanvas.getPointer(e.e);
            const pointer = getProcessedPointer(rawPointer);

            let left = rectOrigin.x;
            let top = rectOrigin.y;
            let width = pointer.x - rectOrigin.x;
            let height = pointer.y - rectOrigin.y;

            if (width < 0) {
                left = pointer.x;
                width = Math.abs(width);
            }
            if (height < 0) {
                top = pointer.y;
                height = Math.abs(height);
            }

            const coords = [
                { x: left, y: top },
                { x: left + width, y: top },
                { x: left + width, y: top + height },
                { x: left, y: top + height },
            ];
            processNewShape(coords);
            resetDrawingState();
        }
    });


    fabricCanvas.on('mouse:wheel', (e) => {
        const nativeEvent = e.e;
        const delta = nativeEvent.deltaY;
        let zoom = fabricCanvas.getZoom();
        zoom *= 0.999 ** delta;
        if (zoom > 20) zoom = 20;
        if (zoom < 0.1) zoom = 0.1;
        fabricCanvas.zoomToPoint({ x: nativeEvent.offsetX, y: nativeEvent.offsetY }, zoom);
        nativeEvent.preventDefault();
        nativeEvent.stopPropagation();
    });
    window.addEventListener('keydown', handleKeydown);
}


function handleResize() {
    if (canvasContainer.value && fabricCanvas) {
        const { width, height } = canvasContainer.value.getBoundingClientRect();
        fabricCanvas.setWidth(width);
        fabricCanvas.setHeight(height);
        if (fabricCanvas.viewportTransform) {
            fabricCanvas.requestRenderAll();
        }
    }
}
</script>


<template>
    <v-card flat>
        <v-snackbar v-model="snackbar.show" :color="snackbar.color" :timeout="3000" location="top">
            {{ snackbar.text }}
            <template v-slot:actions>
                <v-btn color="white" variant="text" @click="snackbar.show = false">
                    關閉
                </v-btn>
            </template>
        </v-snackbar>


        <v-row class="ma-2" no-gutters>
            <v-col>
                <v-btn-toggle v-model="drawingShape" variant="outlined" density="compact" mandatory
                    :disabled="drawingMode !== 'none' && drawingMode !== 'window'">
                    <v-btn value="rectangle" prepend-icon="mdi-vector-rectangle">矩形</v-btn>
                    <v-btn value="polygon" prepend-icon="mdi-vector-polygon">多邊形</v-btn>
                </v-btn-toggle>
            </v-col>
            <v-col class="d-flex justify-end">
                <v-select v-model="selectedFloorId" :items="props.building.floors" item-title="floor_number"
                    item-value="id" label="選擇樓層" density="compact" hide-details variant="outlined"
                    :disabled="drawingMode !== 'none'" no-data-text="無可用樓層">
                    <template v-slot:item="{ props, item }">
                        <v-list-item v-bind="props" :title="`${item.raw.floor_number}樓`"></v-list-item>
                    </template>
                </v-select>


                <v-btn variant="text" color="primary" @click="createFloor">新增樓層</v-btn>
                <v-btn variant="text" color="error"
                    @click="deleteFloor(props.building.floors.find(f => f.id === selectedFloorId))">
                    刪除樓層
                </v-btn>
            </v-col>
        </v-row>


        <v-row class="ma-2" no-gutters>
            <v-col>
                <v-btn-toggle v-model="drawingMode" variant="outlined" density="compact" mandatory>
                    <v-btn @click="startDrawing('floor')" prepend-icon="mdi-pencil-box-outline"
                        :disabled="!selectedFloorId">樓層輪廓</v-btn>
                    <v-btn @click="startDrawing('unit')" :disabled="!selectedFloorId"
                        prepend-icon="mdi-domain">單位</v-btn>
                    <v-btn @click="startDrawing('room')" :disabled="!selectedFloorId"
                        prepend-icon="mdi-door-closed">房間</v-btn>
                    <v-btn @click="startDrawing('window')" :disabled="!selectedFloorId"
                        prepend-icon="mdi-window-closed-variant">窗戶</v-btn>
                </v-btn-toggle>
            </v-col>
            <v-col class="d-flex justify-end align-center">
                <v-switch v-model="snapToGrid" label="吸附網格" color="primary" density="compact" hide-details
                    :disabled="drawingMode !== 'none'"></v-switch>
                <v-switch v-model="orthoMode" label="正交模式" color="primary" density="compact" hide-details class="ml-4"
                    :disabled="drawingMode === 'none' || drawingShape !== 'polygon'"></v-switch>

                <template v-if="drawingShape === 'polygon' && ['floor', 'unit', 'room'].includes(drawingMode)">
                    <v-btn @click="finishPolygonDrawing" color="primary" variant="flat" prepend-icon="mdi-check"
                        class="ml-4">完成
                        (Enter)</v-btn>
                </template>
                <template v-if="drawingMode !== 'none'">
                    <v-btn @click="resetDrawingState" variant="flat" prepend-icon="mdi-close" class="ml-2">取消
                        (Esc)</v-btn>
                </template>
            </v-col>
        </v-row>


        <v-dialog v-model="dialog" v-if="activeObject">
            <v-card>
                <v-card-title>
                    修改
                    <span class="text-capitalize">{{ activeObject.type }}</span>
                    ({{ activeObject[`${activeObject.type}_number`] || activeObject.id }})
                    資訊
                </v-card-title>
                <v-card-text>
                    <Editable :object="activeObject" :type="activeObject.type" @update="handleUpdate"
                        @delete="handleDelete">


                        <template v-if="activeObject.type === 'wall' && activeObject.windows.length > 0" #children>
                            <v-row>
                                <v-col class="mb-4 border-lg rounded-lg">
                                    <Editable v-for="window in activeObject.windows" :key="window.id" :object="window"
                                        type="window" @delete-window="handleDelete" @update-window="handleUpdate">
                                    </Editable>
                                </v-col>
                            </v-row>
                        </template>
                    </Editable>
                </v-card-text>
            </v-card>
        </v-dialog>


        <div class="canvas-container" ref="canvasContainer">
            <canvas ref="canvasEl"></canvas>
        </div>
    </v-card>
</template>


<style scoped>
.canvas-container {
    width: 100%;
    height: 50vh;
    overflow: hidden;
    background-color: #f3f3f3;
}
</style>
