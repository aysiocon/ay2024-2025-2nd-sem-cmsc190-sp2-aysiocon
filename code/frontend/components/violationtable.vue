<script setup lang="ts">
import { useDateFormat } from '@vueuse/core';
import { ViolationClassification } from '~/interface/enums';
import type { ViolationLogsInterface } from '~/interface/types';
defineProps<{
    violations: ViolationLogsInterface[],
    hideDetails? : boolean,
}>();
</script>

<template>
    <table class="w-full bg-white rounded-3xl text-sm border-none">
        <thead class="bg-white rounded-3xl text-gray-500 text-center">
          <tr>
            <th v-show="!hideDetails" class="px-4 py-2">License Plate Number</th>
            <th class="px-4 py-2">Violation Type</th>
            <th class="px-4 py-2">Date & Time</th>
            <th class="px-4 py-2">is Resolved?</th>
          </tr>
        </thead>
        <tbody class="text-center bg-white">
          <tr v-for="(violation, index) in violations" :key="violation.id" class="border-t hover:bg-gray-50 cursor-pointer hover:scale-[1.02]" @click="navigateTo(`/vehicles/${violation.license_plate_number}`)">
            <td v-show="!hideDetails" class="px-4 py-2 font-medium text-gray-800">
              {{ violation.license_plate_number }}
            </td>
            <td class="px-4 py-2 text-gray-600">{{ violation.classification }}</td>
            <td class="px-4 py-2 text-blue-700">
                <span class="inline-flex items-center gap-1">
                    {{ useDateFormat(violation.date_identified, "MMMM D, YYYY h:mm:ss A") }}
                </span>
            </td>
            <td class="px-4 py-2">
              <span v-if="violation.is_resolved === true" 
                class="inline-flex items-center gap-1 text-green-600 bg-green-600/10 border border-green-600 rounded-md px-2 py-1"
                aria-label="violation is resolved">
                <Icon name="i-lucide-circle-check" size="30" />
                Yes
              </span>
              <span v-else
                class="inline-flex items-center gap-1 text-red-600 bg-red-600/10 border border-red-600 rounded-md px-2 py-1"
                aria-label="violation is not resolved">
                <Icon name="i-lucide-circle-x" size="30" />
                No
              </span>
            </td>

          </tr>
        </tbody>
      </table>
</template>