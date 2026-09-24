<script setup lang="ts">
import { CalendarDate, DateFormatter, getLocalTimeZone } from '@internationalized/date'

const props = defineProps({
  startDate: Date,
  endDate : Date,
})

const df = new DateFormatter('en-US', {
  dateStyle: 'medium'
})

const modelValue = shallowRef<{
  start?: CalendarDate
  end?: CalendarDate
}>({
  start: props.startDate ? new CalendarDate(
    props.startDate.getFullYear(),
    props.startDate.getMonth() + 1,
    props.startDate.getDate()
  ) : undefined,
  end: props.endDate ? new CalendarDate(
    props.endDate.getFullYear(),
    props.endDate.getMonth() + 1,
    props.endDate.getDate()
  ) : undefined,
})

const emit = defineEmits(['update:startDate', 'update:endDate']);


watch(modelValue, (newVal) => {
  const start = newVal.start?.toDate(getLocalTimeZone());
  const end = newVal.end?.toDate(getLocalTimeZone());

  if (start) emit('update:startDate', start);
  if (end) emit('update:endDate', end);
});


</script>

<template>
  <UPopover>
    <UButton size="xl" class="bg-[#12553C] text-white hover:bg-[#0f4734] cursor-pointer flex justify-center items-center"  variant="subtle" icon="i-lucide-calendar">
      <template v-if="modelValue.start">
        <template v-if="modelValue.end">
          {{ df.format(modelValue.start.toDate(getLocalTimeZone())) }} - {{ df.format(modelValue.end.toDate(getLocalTimeZone())) }}
        </template>

        <template v-else>
          {{ df.format(modelValue.start.toDate(getLocalTimeZone())) }}
        </template>
      </template>
      <template v-else >
        Pick a date
      </template>
    </UButton>

    <template #content>
      <UCalendar v-model="modelValue" class="p-2" :number-of-months="2" range />
    </template>
  </UPopover>
</template>

