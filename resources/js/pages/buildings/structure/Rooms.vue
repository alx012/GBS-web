<script setup>
import axios from "axios"
import { defineProps, ref } from "vue"
import Editable from "./Editable.vue"
import Walls from "./Walls.vue"

const props = defineProps({
    building: {
        type: Object,
        required: true,
    },
    floor: {
        type: Object,
        required: true,
    },
    unit: {
        type: Object,
        required: true,
    },
})

const propsUnit = ref({
    ...props.unit,
    rooms: [],
})

function createRoom() {
    axios.post(`/buildings/${props.building.id}/floors/${props.floor.id}/units/${props.unit.id}/rooms`, {
        room_number: props.unit.rooms.length + 1,
    }).then(response => {
        props.unit.rooms.push(response.data)
    })
}

function updateRoom(room) {
    axios.put(`/buildings/${props.building.id}/floors/${props.floor.id}/units/${props.unit.id}/rooms/${room.id}`, room).then(response => {
        const index = props.unit.rooms.findIndex(f => f.id === response.data.id)
        if (index > -1) {
            props.unit.rooms[index] = response.data
        }
    })
}

function deleteRoom(room) {
    axios.delete(`/buildings/${props.building.id}/floors/${props.floor.id}/units/${props.unit.id}/rooms/${room.id}`).then(() => {
        const index = props.unit.rooms.indexOf(room)
        if (index > -1) {
            props.unit.rooms.splice(index, 1)

            props.unit.rooms.slice(index).forEach(room => {
                room.room_number -= 1
                updateRoom(room)
            })
        }
    })
}
</script>

<template>
    <Editable v-for="room in props.unit.rooms" :object="room" type="room" @delete-room="deleteRoom"
        @update-room="updateRoom">

        <template #children>
            <v-row v-if="room.walls && room.walls.length > 0">
                <v-col class="mb-4 border-lg rounded-lg">
                    <Walls :building="props.building" :floor="props.floor" :unit="propsUnit" :room="room" />
                </v-col>
            </v-row>
        </template>
    </Editable>
    <div class="d-flex justify-end">
        <v-btn variant="text" color="primary" @click="createRoom">新增Room</v-btn>
    </div>
</template>
