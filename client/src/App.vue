<script setup lang="ts">
import { onMounted } from 'vue'
import { RouterView } from 'vue-router'
import { useCafeStore } from '@/stores/cafe'

const cafeStore = useCafeStore()

onMounted(() => {
  cafeStore.fetchSettings()
})
</script>

<template>
  <RouterView />
</template>
