<script setup>
import axios from "axios"
import { defineProps } from "vue"
import Editable from "./Editable.vue"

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
    room: {
        type: Object,
        required: true,
    },
    wall: {
        type: Object,
        required: true,
    },
})

function createWindow() {
    axios.post(`/buildings/${props.building.id}/floors/${props.floor.id}/units/${props.unit.id}/rooms/${props.room.id}/walls/${props.wall.id}/windows`, {}).then(response => {
        props.wall.windows.push(response.data)
    })
}

function updateWindow(window) {
    axios.put(`/buildings/${props.building.id}/floors/${props.floor.id}/units/${props.unit.id}/rooms/${props.room.id}/walls/${props.wall.id}/windows/${window.id}`, window).then(response => {
        const index = props.wall.windows.findIndex(f => f.id === response.data.id)
        if (index > -1) {
            props.wall.windows[index] = response.data
        }
    })
}

function deleteWindow(window) {
    axios.delete(`/buildings/${props.building.id}/floors/${props.floor.id}/units/${props.unit.id}/rooms/${props.room.id}/walls/${props.wall.id}/windows/${window.id}`).then(() => {
        const index = props.wall.windows.indexOf(window)
        if (index > -1) {
            props.wall.windows.splice(index, 1)
        }
    })
}
</script>

<template>
    <Editable v-for="window in props.wall.windows" :object="window" type="window" @delete-window="deleteWindow"
        @update-window="updateWindow">
    </Editable>
    <div class="d-flex justify-end">
        <v-btn variant="text" color="primary" @click="createWindow">新增Window</v-btn>
    </div>
</template>
