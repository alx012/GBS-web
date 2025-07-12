<script setup>
import { defineProps, defineEmits } from "vue"

const props = defineProps({
    building: Object,
})

const emit = defineEmits([
    "createModel",
    "updateModel",
    "deleteModel",
])

function addCoordinate(type, space) {
    if (!space.coordinates) {
        space.coordinates = []
    }
    space.coordinates.push({ x: 0, y: 0 })
}

function removeCoordinate(type, space, index) {
    space.coordinates.splice(index, 1)
}

function calCoordinatesAndArea(type, space, inputType = null, value = null) {
    if (!space.coordinates) {
        space.coordinates = []
    }

    if (inputType && value) {
        while (space.coordinates.length < 4) {
            space.coordinates.push({ x: 0, y: 0 })
        }

        if (space.coordinates.length > 4) {
            space.coordinates.splice(4)
        }

        // length: x, width: y
        const half = value / 2
        if (inputType === "x") {
            space.coordinates[0].x = -half
            space.coordinates[1].x = half
            space.coordinates[2].x = half
            space.coordinates[3].x = -half
        } else if (inputType === "y") {
            space.coordinates[0].y = half
            space.coordinates[1].y = half
            space.coordinates[2].y = -half
            space.coordinates[3].y = -half
        }
    }

    if (type === "floor" || type === "unit" || type === "room") {
        if (space['length'] && space.width) {
            space.area = space['length'] * space.width
        }
    }
}
</script>

<template>
    <v-container fluid class="pb-8">
        <v-card v-for="floor in props.building.floors" :key="floor.id" class="mb-4" variant="outlined">
            <v-card-title class="d-flex align-center">
                Floor &nbsp;
                <v-number-input v-model="floor.floor_number" variant="outlined" :precision="null" density="compact"
                    hide-details></v-number-input>
                <v-spacer></v-spacer>
                <v-btn variant="text" icon="mdi-content-save"
                    @click="emit('updateModel', 'floor', floor, props.building, `/buildings/${props.building.id}/floors/${floor.id}`)"></v-btn>
                <v-btn variant="text" icon="mdi-delete"
                    @click="emit('deleteModel', 'floor', floor, props.building, `/buildings/${props.building.id}/floors/${floor.id}`)"></v-btn>
            </v-card-title>

            <v-card-text>
                <v-row>
                    <v-col>
                        樓層長度(cm):
                        <v-number-input v-model="floor['length']" variant="outlined" :precision="null" hide-details
                            :disabled="props.building.input_method == 'draw'"
                            @update:modelValue="calCoordinatesAndArea('floor', floor, 'x', floor['length'])"></v-number-input>
                    </v-col>
                    <v-col>
                        樓層寬度(cm):
                        <v-number-input v-model="floor.width" variant="outlined" :precision="null" hide-details
                            :disabled="props.building.input_method == 'draw'"
                            @update:modelValue="calCoordinatesAndArea('floor', floor, 'y', floor.width)"></v-number-input>
                    </v-col>
                </v-row>

                <v-row class="mb-4">
                    <v-col>
                        樓層高度(cm):
                        <v-number-input v-model="floor.height" variant="outlined" :precision="null"
                            hide-details></v-number-input>
                    </v-col>
                    <v-col>
                        樓層面積(cm²):
                        <v-number-input v-model="floor.area" variant="outlined" :precision="null"
                            hide-details></v-number-input>
                    </v-col>
                </v-row>

                <v-row v-if="props.building.input_method == 'draw'" class="mb-4">
                    <v-col>
                        比例尺:
                        <v-select v-model="floor.scale" :items="[1, 10, 100]" hide-details></v-select>
                    </v-col>
                </v-row>

                <!-- 
                    <v-row>
                        <v-col>
                            注意：寬度(X)和深度(Y)僅用於計算坐標，實際坐標需要手動調整。
                        </v-col>
                    </v-row>

                    <v-row v-for="(coordinate, index) in floor.coordinates" :key="index" no-gutters>
                        <v-col cols="2" class="d-flex align-center justify-start text-h6 font-weight-bold">
                            坐標 {{ index + 1 }}:
                        </v-col>
                        <v-col>
                            <v-number-input v-model="coordinate.x" variant="outlined" :precision="null" label="X"
                                density="compact" hide-details></v-number-input>
                        </v-col>
                        <v-col>
                            <v-number-input v-model="coordinate.y" variant="outlined" :precision="null" label="Y"
                                density="compact" hide-details></v-number-input>
                        </v-col>
                        <v-col cols="1" class="d-flex align-center justify-end">
                            <v-btn variant="text" icon="mdi-delete"
                                @click="removeCoordinate('floor', floor, index)"></v-btn>
                        </v-col>
                    </v-row>

                    <v-row class="mb-4">
                        <v-col class="d-flex align-center justify-end">
                            <v-btn @click="addCoordinate('floor', floor)">新增坐標</v-btn>
                        </v-col>
                    </v-row> 
                -->

                <v-expansion-panels>
                    <v-expansion-panel>
                        <v-expansion-panel-title class="text-h6 font-weight-bold">
                            Units
                        </v-expansion-panel-title>
                        <v-expansion-panel-text>
                            <v-card v-for="unit in floor.units" :key="unit.id" class="mb-4" variant="outlined">
                                <v-card-title class="d-flex align-center">
                                    Unit &nbsp;
                                    <v-number-input v-model="unit.unit_number" variant="outlined" :precision="null"
                                        density="compact" hide-details></v-number-input>
                                    <v-spacer></v-spacer>
                                    <v-btn variant="text" icon="mdi-content-save"
                                        @click="emit('updateModel', 'unit', unit, floor, `/buildings/${props.building.id}/floors/${floor.id}/units/${unit.id}`)"></v-btn>
                                    <v-btn variant="text" icon="mdi-delete"
                                        @click="emit('deleteModel', 'unit', unit, floor, `/buildings/${props.building.id}/floors/${floor.id}/units/${unit.id}`)"></v-btn>
                                </v-card-title>
                                <v-card-text>
                                    <v-row>
                                        <v-col>
                                            單位長度(cm):
                                            <v-number-input v-model="unit['length']" variant="outlined"
                                                :precision="null" density="compact" hide-details
                                                :disabled="props.building.input_method == 'draw'"
                                                @update:modelValue="calCoordinatesAndArea('unit', unit, 'x', unit['length'])"></v-number-input>
                                        </v-col>
                                        <v-col>
                                            單位寬度(cm):
                                            <v-number-input v-model="unit.width" variant="outlined" :precision="null"
                                                density="compact" hide-details
                                                :disabled="props.building.input_method == 'draw'"
                                                @update:modelValue="calCoordinatesAndArea('unit', unit, 'y', unit.width)"></v-number-input>
                                        </v-col>
                                    </v-row>

                                    <v-row>
                                        <v-col>
                                            單位高度(cm):
                                            <v-number-input v-model="unit.height" variant="outlined" :precision="null"
                                                hide-details></v-number-input>
                                        </v-col>
                                        <v-col>
                                            單位面積(cm²):
                                            <v-number-input v-model="unit.area" variant="outlined" :precision="null"
                                                hide-details></v-number-input>
                                        </v-col>
                                    </v-row>

                                    <v-row class="mb-4">
                                        <v-col>
                                            單位角度(°):
                                            <v-number-input v-model="unit.angle" variant="outlined" :precision="null"
                                                hide-details></v-number-input>
                                        </v-col>
                                    </v-row>

                                    <!--
                                        <v-row>
                                            <v-col>
                                                注意：寬度(X)和深度(Y)僅用於計算坐標，實際坐標需要手動調整。
                                            </v-col>
                                        </v-row>

                                        <v-row v-for="(coordinate, index) in unit.coordinates" :key="index" no-gutters>
                                            <v-col cols="2"
                                                class="d-flex align-center justify-start text-h6 font-weight-bold">
                                                坐標 {{ index + 1 }}:
                                            </v-col>
                                            <v-col>
                                                <v-number-input v-model="coordinate.x" variant="outlined" :precision="null"
                                                    label="X" density="compact" hide-details></v-number-input>
                                            </v-col>
                                            <v-col>
                                                <v-number-input v-model="coordinate.y" variant="outlined" :precision="null"
                                                    label="Y" density="compact" hide-details></v-number-input>
                                            </v-col>
                                            <v-col cols="1" class="d-flex align-center justify-end">
                                                <v-btn variant="text" icon="mdi-delete"
                                                    @click="removeCoordinate('unit', unit, index)"></v-btn>
                                            </v-col>
                                        </v-row>

                                        <v-row class="mb-4">
                                            <v-col class="d-flex align-center justify-end">
                                                <v-btn @click="addCoordinate('unit', unit)">新增坐標</v-btn>
                                            </v-col>
                                        </v-row>
                                    -->

                                    <v-expansion-panels>
                                        <v-expansion-panel>
                                            <v-expansion-panel-title class="text-h6 font-weight-bold">
                                                Rooms
                                            </v-expansion-panel-title>
                                            <v-expansion-panel-text>
                                                <v-card v-for="room in unit.rooms" :key="room.id" class="mb-4"
                                                    variant="outlined">
                                                    <v-card-title class="d-flex align-center">
                                                        Room &nbsp;
                                                        <v-text-field v-model="room.room_number" variant="outlined"
                                                            density="compact" hide-details></v-text-field>
                                                        <v-spacer></v-spacer>
                                                        <v-btn variant="text" icon="mdi-content-save"
                                                            @click="emit('updateModel', 'room', room, unit, `/buildings/${props.building.id}/floors/${floor.id}/units/${unit.id}/rooms/${room.id}`)"></v-btn>
                                                        <v-btn variant="text" icon="mdi-delete"
                                                            @click="emit('deleteModel', 'room', room, unit, `/buildings/${props.building.id}/floors/${floor.id}/units/${unit.id}/rooms/${room.id}`)"></v-btn>
                                                    </v-card-title>
                                                    <v-card-text>
                                                        <v-row>
                                                            <v-col>
                                                                房間長度(cm):
                                                                <v-number-input v-model="room['length']"
                                                                    variant="outlined" :precision="null"
                                                                    density="compact" hide-details
                                                                    :disabled="props.building.input_method == 'draw'"
                                                                    @update:modelValue="calCoordinatesAndArea('room', room, 'x', room['length'])"></v-number-input>
                                                            </v-col>
                                                            <v-col>
                                                                房間寬度(cm):
                                                                <v-number-input v-model="room.width" variant="outlined"
                                                                    :precision="null" density="compact" hide-details
                                                                    :disabled="props.building.input_method == 'draw'"
                                                                    @update:modelValue="calCoordinatesAndArea('room', room, 'y', room.width)"></v-number-input>
                                                            </v-col>
                                                        </v-row>

                                                        <v-row>
                                                            <v-col>
                                                                房間高度(cm):
                                                                <v-number-input v-model="room.height" variant="outlined"
                                                                    :precision="null" hide-details></v-number-input>
                                                            </v-col>
                                                            <v-col>
                                                                房間面積(cm²):
                                                                <v-number-input v-model="room.area" variant="outlined"
                                                                    :precision="null" hide-details></v-number-input>
                                                            </v-col>
                                                        </v-row>

                                                        <v-row class="mb-4">
                                                            <v-col>
                                                                房間角度(°):
                                                                <v-number-input v-model="room.angle" variant="outlined"
                                                                    :precision="null" hide-details></v-number-input>
                                                            </v-col>
                                                        </v-row>

                                                        <!--
                                                            <v-row>
                                                                <v-col>
                                                                    注意：寬度(X)和深度(Y)僅用於計算坐標，實際坐標需要手動調整。
                                                                </v-col>
                                                            </v-row>

                                                            <v-row v-for="(coordinate, index) in room.coordinates"
                                                                :key="index" no-gutters>
                                                                <v-col cols="2"
                                                                    class="d-flex align-center justify-start text-h6 font-weight-bold">
                                                                    坐標 {{ index + 1 }}:
                                                                </v-col>
                                                                <v-col>
                                                                    <v-number-input v-model="coordinate.x"
                                                                        variant="outlined" :precision="null" label="X"
                                                                        density="compact" hide-details></v-number-input>
                                                                </v-col>
                                                                <v-col>
                                                                    <v-number-input v-model="coordinate.y"
                                                                        variant="outlined" :precision="null" label="Y"
                                                                        density="compact" hide-details></v-number-input>
                                                                </v-col>
                                                                <v-col cols="1" class="d-flex align-center justify-end">
                                                                    <v-btn variant="text" icon="mdi-delete"
                                                                        @click="removeCoordinate('room', room, index)"></v-btn>
                                                                </v-col>
                                                            </v-row>

                                                            <v-row class="mb-4">
                                                                <v-col class="d-flex align-center justify-end">
                                                                    <v-btn @click="addCoordinate('room', room)">新增坐標</v-btn>
                                                                </v-col>
                                                            </v-row>
                                                        -->

                                                        <v-expansion-panels>
                                                            <v-expansion-panel>
                                                                <v-expansion-panel-title
                                                                    class="text-h6 font-weight-bold">
                                                                    Walls
                                                                </v-expansion-panel-title>
                                                                <v-expansion-panel-text>
                                                                    <v-card v-for="(wall, wallIndex) in room.walls"
                                                                        :key="wall.id" class="mb-4" variant="outlined">
                                                                        <v-card-title class="d-flex align-center">
                                                                            Wall &nbsp; {{ wallIndex + 1 }}
                                                                        </v-card-title>
                                                                        <v-card-text>
                                                                            <v-row>
                                                                                <v-col>
                                                                                    牆長度(cm):
                                                                                    <v-number-input
                                                                                        v-model="wall.length"
                                                                                        variant="outlined"
                                                                                        :precision="null" hide-details
                                                                                        readonly></v-number-input>
                                                                                </v-col>
                                                                                <v-col>
                                                                                    牆高度(cm):
                                                                                    <v-number-input
                                                                                        v-model="wall.height"
                                                                                        variant="outlined"
                                                                                        :precision="null" hide-details
                                                                                        readonly></v-number-input>
                                                                                </v-col>
                                                                            </v-row>

                                                                            <v-row>
                                                                                <v-col>
                                                                                    牆角度(°):
                                                                                    <v-number-input v-model="wall.angle"
                                                                                        variant="outlined"
                                                                                        :precision="null"
                                                                                        hide-details></v-number-input>
                                                                                </v-col>
                                                                            </v-row>

                                                                            <v-row>
                                                                                <v-col
                                                                                    class="mb-4 d-flex align-center justify-end">
                                                                                    <v-btn color="primary"
                                                                                        @click="emit('createModel', 'window', {}, wall, 'wall', `/buildings/${props.building.id}/floors/${floor.id}/units/${unit.id}/rooms/${room.id}/walls/${wall.id}/windows`)">
                                                                                        新增窗戶
                                                                                    </v-btn>
                                                                                </v-col>
                                                                            </v-row>

                                                                            <v-row v-if="wall.windows.length > 0"
                                                                                class="mb-4">
                                                                                <v-col>
                                                                                    <h1
                                                                                        class="text-h6 font-weight-bold">
                                                                                        Windows
                                                                                    </h1>
                                                                                </v-col>
                                                                            </v-row>
                                                                            <v-row
                                                                                v-for="(window, windowIndex) in wall.windows"
                                                                                :key="windowIndex" no-gutters>
                                                                                <v-col cols="2"
                                                                                    class="d-flex align-center justify-start text-h6 font-weight-bold">
                                                                                    窗戶 {{ windowIndex + 1 }}:
                                                                                </v-col>
                                                                                <v-col>
                                                                                    <v-number-input
                                                                                        v-model="window.length"
                                                                                        variant="outlined"
                                                                                        :precision="null" label="長度"
                                                                                        density="compact" hide-details>
                                                                                    </v-number-input>
                                                                                </v-col>
                                                                                <v-col>
                                                                                    <v-number-input
                                                                                        v-model="window.height"
                                                                                        variant="outlined"
                                                                                        :precision="null" label="高度"
                                                                                        density="compact" hide-details>
                                                                                    </v-number-input>
                                                                                </v-col>
                                                                                <v-col cols="1"
                                                                                    class="d-flex align-center justify-end">
                                                                                    <v-btn variant="text"
                                                                                        icon="mdi-delete"
                                                                                        @click="emit('deleteModel', 'window', window, wall, `/buildings/${props.building.id}/floors/${floor.id}/units/${unit.id}/rooms/${room.id}/walls/${wall.id}/windows/${window.id}`)"></v-btn>
                                                                                </v-col>
                                                                            </v-row>
                                                                        </v-card-text>
                                                                    </v-card>
                                                                </v-expansion-panel-text>
                                                            </v-expansion-panel>
                                                        </v-expansion-panels>
                                                    </v-card-text>
                                                </v-card>
                                                <v-btn class="float-right" color="primary"
                                                    @click="emit('createModel', 'room', {}, unit, 'unit', `/buildings/${props.building.id}/floors/${floor.id}/units/${unit.id}/rooms`)">
                                                    新增Room
                                                </v-btn>
                                            </v-expansion-panel-text>
                                        </v-expansion-panel>
                                    </v-expansion-panels>
                                </v-card-text>
                            </v-card>
                            <v-btn class="float-right" color="primary"
                                @click="emit('createModel', 'unit', {}, floor, 'floor', `/buildings/${props.building.id}/floors/${floor.id}/units`)">
                                新增Unit
                            </v-btn>
                        </v-expansion-panel-text>
                    </v-expansion-panel>
                </v-expansion-panels>
            </v-card-text>
        </v-card>
        <v-btn class="float-right" color="primary"
            @click="emit('createModel', 'floor', {}, props.building, 'building', `/buildings/${props.building.id}/floors`)">
            新增Floor
        </v-btn>
    </v-container>
</template>
