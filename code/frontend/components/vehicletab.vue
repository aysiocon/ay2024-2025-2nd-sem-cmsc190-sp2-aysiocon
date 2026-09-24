<script setup lang="ts">
import { ref, onMounted } from 'vue';
import type { TabsItem } from '@nuxt/ui'
import type { VehicleLogsInterface, ViolationLogsInterface } from '~/interface/types';
import  { useDateFormat } from '@vueuse/core';

const props = defineProps<{
  license_plate_number: string,
}>();

const runtimeConfig = useRuntimeConfig();
const headers = ref<Record<string, string>>({});
const loading = ref(true);

const vehicles = ref<VehicleLogsInterface[]>([]);
const violations = ref<ViolationLogsInterface[]>([]);

const pageViolation = ref(1);
const totalViolation = ref(1);
const pageVehicle = ref(1);
const totalVehicle = ref(1);



const items = ref<TabsItem[]>([
  {
    label: 'Vehicle Logs',
    icon: 'i-lucide-car-front',
    slot: 'vehicle' as const
  },
  {
    label: 'Violation Logs',
    icon: 'i-lucide-car',
    slot: 'violation' as const
  }
])

async function fetchViolation(){
  loading.value = true;
  
   try {
        const res = await $fetch<{ data:{ data : ViolationLogsInterface[], total: number} }>(`${runtimeConfig.public.API_URL}/api/violations/vehicle?page=${pageViolation.value}`, {
            method: 'POST',
            headers: headers.value,
            body: {
                license_plate_number: props.license_plate_number
            },
            credentials: "include",
        });

        violations.value = res.data.data;
        totalViolation.value = res.data.total
    } catch (err) {
        console.error(err);
    } finally {
        loading.value = false;
    }

}

async function fetchVehicleLogs(){
  loading.value = true;
   try {
        const res = await $fetch<{ data: { data : VehicleLogsInterface[], total: number } }>(`${runtimeConfig.public.API_URL}/api/vehicle_movements/vehicle?page=${pageVehicle.value}`, {
            method: 'POST',
            headers: headers.value,
            body: {
                license_plate_number: props.license_plate_number
            },
            credentials: "include",
        });

        vehicles.value = res.data.data;
        totalVehicle.value = res.data.total
    } catch (err) {
        console.error(err);
    } finally {
        loading.value = false;
    }

}

watch(pageVehicle, () => {
  fetchVehicleLogs();
});

watch(pageViolation, () => {
  fetchViolation();
});

onMounted(() => {
   headers.value = {
    'X-API-KEY': runtimeConfig.public.API_SECRET_KEY || '',
    // 'X-XSRF-TOKEN': getCSRFToken(),
    'Authorization': `Bearer ${localStorage.getItem('sanctum_token')}`,
    'Content-Type': 'application/json',
  };
  console.log('lpr ', props.license_plate_number);
  fetchViolation();
  fetchVehicleLogs();
});
</script>

<template>
  <UTabs :items="items" class="relative grow basis-full flex flex-col h-full ">
    <!-- Vehicle Logs -->
    <template #vehicle="{ item }: { item: TabsItem }" >
      <div class=" grow basis-full flex flex-col h-full  ">
        <!-- Loading -->
        <div v-if="loading" class="flex justify-center items-center py-10 flex-grow">
          <span class="text-gray-500">Loading vehicle logs...</span>
        </div>

        <!-- Empty -->
        <div v-else-if="vehicles.length === 0" class="flex justify-center items-center py-10 flex-grow">
          <span class="text-gray-500">No vehicle logs found.</span>
        </div>

        <!-- Content -->
        <div v-else class="grow basis-full  h-full flex flex-col justify-between">
          <ul class="space-y-3 mb-4">
            <li v-for="log in vehicles" :key="log.id" class="p-3 bg-white rounded shadow text-gray-700">
              <div>
                <strong>Entry Date & Time:</strong>
                {{ useDateFormat(log.timestamp, "MMMM D, YYYY h:mm:ss A") }}
              </div>
            </li>
          </ul>

          <!-- Pagination -->
          <UPagination
            v-if="totalVehicle > 0"
            v-model:page="pageVehicle"
            :sibling-count="1"
            :total="totalVehicle"
            :itemsPerPage="5"
            size="md"
            class="absolute left-4/9 bottom-0 cursor-pointer"
            :ui="{
              label: 'cursor-pointer',
              list: 'flex items-center gap-1',
              ellipsis: 'pointer-events-none',
              first: 'cursor-pointer',
              prev: 'cursor-pointer',
              item: 'cursor-pointer',
              next: 'cursor-pointer',
              last: 'cursor-pointer'
            }"
          />
        </div>
      </div>
    </template>

    <!-- Violation Logs -->
    <template #violation="{ item }: { item: TabsItem }">
      <div class="flex flex-col grow h-full justify-between">
        <!-- Loading -->
        <div v-if="loading" class="flex justify-center items-center py-10 grow">
          <span class="text-gray-500">Loading violation logs...</span>
        </div>

        <!-- Empty -->
        <div v-else-if="violations.length === 0" class="flex justify-center items-center py-10 grow">
          <span class="text-gray-500">No violation logs found.</span>
        </div>

        <!-- Content -->
        <div v-else class="flex flex-col flex-grow justify-between">
          <div class="my-4">
            <Violationtable :violations="violations" :hideDetails="true" />
          </div>

          <!-- Pagination -->
          <UPagination
            v-if="totalViolation > 0"
            v-model:page="pageViolation"
            :sibling-count="1"
            :total="totalViolation"
            :itemsPerPage="10"
            size="md"
            class="absolute left-4/9 bottom-0 cursor-pointer"
            :ui="{
              label: 'cursor-pointer',
              list: 'flex items-center gap-1',
              ellipsis: 'pointer-events-none',
              first: 'cursor-pointer',
              prev: 'cursor-pointer',
              item: 'cursor-pointer',
              next: 'cursor-pointer',
              last: 'cursor-pointer'
            }"
          />
        </div>
      </div>
    </template>
  </UTabs>
</template>


