<script setup lang="ts">
import { useDebounceFn } from '@vueuse/core';
import { ref, onWatcherCleanup } from 'vue';

const props = defineProps<{
  label: string,
  searchQuery: (query: string, controller: AbortController) => void
}>();

const value = ref("");

watch(value, (newValue) => {
  const controller = new AbortController

    props.searchQuery(newValue, controller);
  
  onWatcherCleanup(() => {
    console.log('Aborting previous request ', newValue);
    controller.abort();
  })
})
</script>

<template>
    <UInput
      v-model="value"
      icon="i-lucide-search"
      :placeholder=label
      size="xl"
      variant="outline"
      class="w-80"
     
    />
</template>
<!-- :ui="{ base: 'rounded-full' }" -->