<script setup>
import axios from "axios"
import { defineProps, ref } from "vue"
import Editable from "./Editable.vue"
import Rooms from "./Rooms.vue"

const props = defineProps({
    building: {
        type: Object,
        required: true,
    },
    floor: {
        type: Object,
        required: true,
    },
})

const propsFloor = ref({
    ...props.floor,
    units: [],
})

function createUnit() {
    axios.post(`/buildings/${props.building.id}/floors/${props.floor.id}/units`, {
        unit_number: props.floor.units.length + 1,
    }).then(response => {
        props.floor.units.push(response.data)
    })
}

function updateUnit(unit) {
    axios.put(`/buildings/${props.building.id}/floors/${props.floor.id}/units/${unit.id}`, unit).then(response => {
        const index = props.floor.units.findIndex(u => u.id === response.data.id)
        if (index > -1) {
            props.floor.units[index] = response.data
        }
    })
}

function deleteUnit(unit) {
    axios.delete(`/buildings/${props.building.id}/floors/${props.floor.id}/units/${unit.id}`).then(() => {
        const index = props.floor.units.indexOf(unit)
        if (index > -1) {
            props.floor.units.splice(index, 1)

            props.floor.units.slice(index).forEach(unit => {
                unit.unit_number -= 1
                updateUnit(unit)
            })
        }
    })
}
</script>

<template>
    <Editable v-for="unit in props.floor.units" :object="unit" type="unit" @delete-unit="deleteUnit"
        @update-unit="updateUnit">

        <template #children>
            <v-row>
                <v-col class="mb-4 border-lg rounded-lg">
                    <Rooms :building="props.building" :floor="propsFloor" :unit="unit" />
                </v-col>
            </v-row>
        </template>
    </Editable>
    <div class="d-flex justify-end">
        <v-btn variant="text" color="primary" @click="createUnit">新增Unit</v-btn>
    </div>
</template>
