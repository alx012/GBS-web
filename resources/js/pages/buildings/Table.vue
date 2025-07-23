<script setup>
import { defineProps } from "vue";
import Floors from "./structure/Floors.vue";

const props = defineProps({
    building: {
        type: Object,
        required: true,
    }
})
</script>

<template>
    <div>
        <Floors :building="props.building" />
    </div>
</template>
