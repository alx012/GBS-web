<script setup>
import { computed, defineEmits, defineProps } from "vue"

const props = defineProps({
    object: {
        type: Object,
        required: true,
    },
    type: {
        type: String,
        required: true,
    },
})

const emit = defineEmits()

const isWall = computed(() => props.type === 'wall')
const isWindow = computed(() => props.type === 'window')
const isFloor = computed(() => props.type === 'floor')
const isDisabled = computed(() => isWall.value || isWindow.value)
const scales = [
    { title: '1:1', value: 1 },
    { title: '1:10', value: 10 },
    { title: '1:100', value: 100 },
]

const handleUpdate = () => {
    emit(`update-${props.type}`, props.object)
    emit('update', props.object)
}

const handleDelete = () => {
    emit(`delete-${props.type}`, props.object)
    emit('delete', props.object)
}
</script>

<template>
    <v-card flat class="mb-4" rounded="lg">
        <v-card-title class="mb-4">
            <v-row align="center">
                <v-col class="d-flex align-center">
                    <span class="text-capitalize mr-2">{{ props.type }}</span>

                    <v-text-field v-if="!isDisabled" v-model="props.object[`${props.type}_number`]" variant="outlined"
                        hide-details @change="handleUpdate" />
                    <span v-else>{{ props.object.id }}</span>
                </v-col>

                <v-col v-if="!isWall" class="text-right flex-grow-0">
                    <v-btn variant="text" icon="mdi-delete" @click="handleDelete" />
                </v-col>
            </v-row>
        </v-card-title>

        <v-card-text>
            <v-row v-if="!isFloor">
                <v-col>
                    <v-text-field v-model="props.object.angle" label="Angle(°)" type="number" :readonly="isDisabled"
                        :bg-color="isDisabled ? 'grey-lighten-3' : ''" variant="outlined" hide-details
                        @change="handleUpdate" />
                </v-col>
            </v-row>

            <v-row>
                <v-col>
                    <v-text-field v-model="props.object.length" label="Length(cm)" type="number" :readonly="isWall"
                        :bg-color="isWall ? 'grey-lighten-3' : ''" variant="outlined" hide-details
                        @change="handleUpdate" />
                </v-col>
                <v-col>
                    <v-text-field v-if="!isDisabled" v-model="props.object.width" label="Width(cm)" type="number"
                        variant="outlined" hide-details @change="handleUpdate" />
                </v-col>
            </v-row>

            <v-row>
                <v-col>
                    <v-text-field v-model="props.object.height" label="Height(cm)" type="number" variant="outlined"
                        hide-details @change="handleUpdate" />
                </v-col>
                <v-col>
                    <v-text-field v-model="props.object.area" label="Area(cm²)" type="number" readonly
                        bg-color="grey-lighten-3" variant="outlined" hide-details />
                </v-col>
            </v-row>

            <slot name="children"></slot>
        </v-card-text>
    </v-card>
</template>
