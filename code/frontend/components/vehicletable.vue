<script setup lang="ts">
import { useDateFormat } from '@vueuse/core';
import type { VehicleLogsInterface } from '~/interface/types';


defineProps<{
    vehicles: VehicleLogsInterface[]
}>();
</script>
<template>
    <table class="w-full bg-white rounded-3xl text-sm border-none">
        <thead class="bg-white rounded-3xl text-gray-500 text-center">
          <tr>
            <th class="px-4 py-2">License Plate Number</th>
            <th class="px-4 py-2">Make</th>
            <th class="px-4 py-2">Brand</th>
            <th class="px-4 py-2">Color</th>
            <th class="px-4 py-2">with UP Sticker?</th>
            <th class="px-4 py-2">Entry Date & Time</th>
          </tr>
        </thead>
        <tbody class="text-center bg-white">
          <tr v-for="(vehicle, index) in vehicles" :key="vehicle.id" class="border-t hover:bg-gray-100 cursor-pointer hover:scale-[1.02]" @click="navigateTo(`/vehicles/${vehicle.license_plate_number}`)">
            <td class="px-4 py-2 font-medium text-gray-800">
              {{ vehicle.license_plate_number }}
            </td>
            <td class="px-4 py-2 text-gray-600">{{ vehicle.vehicle.vehicle_class }}</td>
            <td class="px-4 py-2 text-gray-600">{{ vehicle.vehicle.vehicle_make_model }}</td>
            <td class="px-4 py-2 text-gray-600">{{ vehicle.vehicle.vehicle_color }}</td>
            <td class="px-4 py-2">
              <span v-if="vehicle.vehicle.with_UP_sticker === true"
                class="inline-flex items-center gap-1 text-green-600 bg-green-600/10 border border-green-600 rounded-md px-2 py-1"
                aria-label="Vehicle has a UP sticker">
                <Icon name="i-lucide-circle-check" size="30" />
                Yes
              </span>
              <span v-else
                class="inline-flex items-center gap-1 text-red-600 bg-red-600/10 border border-red-600 rounded-md px-2 py-1"
                aria-label="Vehicle does not have a UP sticker">
                <Icon name="i-lucide-circle-x" size="30" />
                No
              </span>
            </td>
            <td class="px-4 py-2 text-blue-700">
              <span class="inline-flex items-center gap-1">
                {{ useDateFormat(vehicle.timestamp, "MMMM D, YYYY h:mm:ss A") }}
              </span>
            </td>
          </tr>
        </tbody>
      </table>
</template>