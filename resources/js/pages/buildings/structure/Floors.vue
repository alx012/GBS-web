<script setup>
import axios from "axios"
import { defineProps, ref } from "vue"
import Editable from "./Editable.vue"
import Units from "./Units.vue"

const props = defineProps({
    building: {
        type: Object,
        required: true,
    },
})

const propsBuilding = ref({
    ...props.building,
    floors: [],
})

function createFloor() {
    axios.post(`/buildings/${props.building.id}/floors`, {
        floor_number: props.building.floors.length + 1,
    }).then(response => {
        props.building.floors.push(response.data)
    })
}

function updateFloor(floor) {
    axios.put(`/buildings/${props.building.id}/floors/${floor.id}`, floor).then(response => {
        const index = props.building.floors.findIndex(f => f.id === response.data.id)
        if (index > -1) {
            props.building.floors[index] = response.data
        }
    })
}

function deleteFloor(floor) {
    axios.delete(`/buildings/${props.building.id}/floors/${floor.id}`).then(() => {
        const index = props.building.floors.indexOf(floor)
        if (index > -1) {
            props.building.floors.splice(index, 1)

            props.building.floors.slice(index).forEach(floor => {
                floor.floor_number -= 1
                updateFloor(floor)
            })
        }
    })
}
</script>

<template>
    <Editable v-for="floor in props.building.floors" :object="floor" type="floor" @delete-floor="deleteFloor"
        @update-floor="updateFloor">

        <template #children>
            <v-row>
                <v-col class="mb-4 border-lg rounded-lg">
                    <Units :building="propsBuilding" :floor="floor" />
                </v-col>
            </v-row>
        </template>
    </Editable>
    <div class="d-flex justify-end">
        <v-btn variant="text" color="primary" @click="createFloor">新增Floor</v-btn>
    </div>
</template>
