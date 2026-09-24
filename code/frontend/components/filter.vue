<script setup lang="ts">
import type { DropdownMenuItem } from '@nuxt/ui'
import { ref } from 'vue';
import Daterangepicker from '~/components/daterangepicker.vue';

defineProps<{
  items: Array<DropdownMenuItem>,
  show: 'checked' | 'unchecked' | 'none'
}>();


const open = ref(false);


defineShortcuts({
  o: () => open.value = !open.value
});
</script>


  <template>
    <UDropdownMenu v-model:open="open" :items="items" :content="{ align: 'start' }" :ui="{ content: 'w-50' }">
      <UButton
        size="xl"
        label="Filters"
        color="neutral"
        variant="outline"
        :icon="open ? 'i-lucide-chevron-down' : 'i-lucide-chevron-up'"
        class="transition px-10"
      />
      
      <template #sticker-trailing>
        <UIcon
          v-if="show === 'checked'"
          name="i-lucide-check"
          class="shrink-0 size-5 text-(--ui-primary)"
        />
        <UIcon
          v-else-if="show === 'unchecked'"
          name="i-lucide-x"
          class="shrink-0 size-5 text-(--ui-error)"
        />
      </template>
    </UDropdownMenu>
  </template>
