<script setup lang="ts">
import { ref, watch } from 'vue'

const props = defineProps<{
  title: string
  subtitle: string
  open: boolean
}>()

const emit = defineEmits(['update:open', 'confirm'])

const isLoading = ref(false)

function onClose() {
  emit('update:open', false)
}

function onConfirm() {
  isLoading.value = true
  emit('confirm')
}
</script>

<template>
  <UModal
    v-model:open="props.open"
    :title="props.title"
    :description="props.subtitle"
    :ui="{ footer: 'justify-end' }"
    :disable-close="isLoading"
    @close="onClose"
  >
    <template #footer>
      <UButton
        label="Cancel"
        color="neutral"
        variant="outline"
        :disabled="isLoading"
        @click="onClose"
        class="cursor-pointer"
      />
      <UButton
        :label="isLoading ? 'Logging out…' : 'Confirm Log out'"
        color="error"
        :disabled="isLoading"
        :loading="isLoading"
        @click="onConfirm"
        class="cursor-pointer"
      />
    </template>
  </UModal>
</template>
