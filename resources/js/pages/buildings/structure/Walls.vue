<script setup>
import axios from "axios"
import { defineProps, ref } from "vue"
import Editable from "./Editable.vue"
import Windows from "./Windows.vue"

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
})

const propsRoom = ref({
    ...props.room,
    walls: [],
})

function updateWall(wall) {
    axios.put(`/buildings/${props.building.id}/floors/${props.floor.id}/units/${props.unit.id}/rooms/${props.room.id}/walls/${wall.id}`, wall).then(response => {
        const index = props.room.walls.findIndex(w => w.id === response.data.id)
        if (index > -1) {
            props.room.walls[index] = response.data
        }
    })
}
</script>

<template>
    <Editable v-for="wall in props.room.walls" :object="wall" type="wall" @update-wall="updateWall">

        <template #children>
            <v-row>
                <v-col class="mb-4 border-lg rounded-lg">
                    <Windows :building="props.building" :floor="props.floor" :unit="props.unit" :room="propsRoom"
                        :wall="wall" />
                </v-col>
            </v-row>
        </template>
    </Editable>
</template>
