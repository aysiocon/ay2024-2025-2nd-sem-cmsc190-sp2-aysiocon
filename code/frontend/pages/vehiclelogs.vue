<script setup lang="ts">
import Icon from '@nuxt/ui/runtime/components/Icon.vue';
import { useDateFormat, useDebounceFn } from '@vueuse/core';
import { ref, onMounted, watch, computed } from 'vue';
import SearchBar from '~/components/searchbar.vue';
import Filter from '~/components/filter.vue';
import type { VehicleLogsInterface } from '~/interface/types';
import { VehicleClass, VehicleMakeModel } from '~/interface/enums';
import Echo from 'laravel-echo'
import type Vehicletable from '~/components/vehicletable.vue';

import VehicleVideo from '~/components/vehiclevideo.vue';


definePageMeta({
    middleware: ['sanctum:auth'],
});



// const echo = useEcho();
const runtimeConfig = useRuntimeConfig();

const vehicles = ref<VehicleLogsInterface[]>([]);
const defaultLogs = ref<VehicleLogsInterface[]>([]);
const loading = ref(true);
const page = ref(1);
const total = ref(1);
const firstLoad = ref(false);


const controller = ref<AbortController | null>(null);

const showSedan = ref(false);
// const showCoupe = ref(false);
const showMPV = ref(false);
const showJeep = ref(false);
const showVan = ref(false);
// const showBus = ref(false);
const showEbike = ref(false);
const showHatchback = ref(false);

const showFord = ref(false);
const showHonda = ref(false);
const showHyundai = ref(false);
const showIsuzu = ref(false);
const showMitsubishi = ref(false);
const showNissan = ref(false);
const showSuzuki = ref(false);
const showToyota = ref(false);
const showKia = ref(false);

const showUPSticker = ref<'checked' | 'unchecked' | 'none'>('none');

const vehicle_class = ref<VehicleClass[]>([] as VehicleClass[]);
const vehicle_make_model = ref<VehicleMakeModel[]>([] as VehicleMakeModel[]);

let currentRequestId = 0;

const currentDate = new Date().toLocaleString()

  const headers = ref<Record<string, string>>({});

const getCSRFToken = () => {
  const cookie = useCookie('XSRF-TOKEN');
  return cookie.value ? decodeURIComponent(cookie.value) : '';
};

const startDate = ref<Date | undefined>();
const endDate = ref<Date | undefined>();



// Fetch logs
async function fetchLogs({ search = '', filters = false, filterByDate = false} = {}) {
  loading.value = true;
  controller.value?.abort();
  controller.value = new AbortController();

  const requestId = ++currentRequestId;

  try {
    let url = `${runtimeConfig.public.API_URL}/api/vehicle_movements?page=${page.value}`;
    let method: 'GET' | 'POST' = 'GET';
    let body;

    if (search) {
      page.value = 1
      url = `${runtimeConfig.public.API_URL}/api/vehicle_movements/search?page=${page.value}`;
      method = 'POST';
      body = { query: search };
    } else if (filters) {
      page.value = 1
      url = `${runtimeConfig.public.API_URL}/api/vehicle_movements/filter?page=${page.value}`;
      method = 'POST';
      body = {
        vehicle_class: vehicle_class.value,
        vehicle_make_model: vehicle_make_model.value,
        with_UP_sticker: showUPSticker.value === 'none' ? undefined : showUPSticker.value === 'checked',
      };
    } else if(filterByDate) {
      page.value = 1
      url = `${runtimeConfig.public.API_URL}/api/vehicle_movements/filter_by_date?page=${page.value}`;
      method = 'POST';
      body = {
        start_date: startDate?.value ? toPHISOString(startDate.value) : undefined,
        end_date: endDate?.value ? toPHISOString(endDate.value) : undefined,
      };
    }

    const res = await $fetch<{ data: { data: VehicleLogsInterface[]; total: number } }>(url, {
      method,
      headers: headers.value,
      body,
      credentials: 'include',
      signal: controller.value.signal,
    });

    if (requestId !== currentRequestId) return;

    vehicles.value = res.data.data;
    total.value = res.data.total ?? 1;
    firstLoad.value = true;
    if (!search && !filters && !filterByDate) {
      defaultLogs.value = [...res.data.data];
    }
  } catch (err) {
    console.error(err);
  } finally {
    if (requestId === currentRequestId) loading.value = false;
  }
}

// Debounced search
const searchLogs = useDebounceFn((query: string) => {
  if (!query.trim()) {
    vehicles.value = [...defaultLogs.value];
    return;
  }
  fetchLogs({ search: query.trim() });
}, 300);


// ------------------------------------- DROPDOWN MENU -------------------------------------------------
const items = computed(() => [
  {
    label: 'Vehicle Type',
    icon: 'i-lucide-car-front',
    children: [
      createVehicleCheckboxItem(VehicleClass.SEDAN, showSedan),
      createVehicleCheckboxItem(VehicleClass.MPV, showMPV),
      createVehicleCheckboxItem(VehicleClass.HATCHBACK, showHatchback),
      createVehicleCheckboxItem(VehicleClass.JEEPNEY, showJeep),
      createVehicleCheckboxItem(VehicleClass.VAN, showVan),
      createVehicleCheckboxItem(VehicleClass.EBIKE, showEbike),
    ],
  },
  {
    label: 'Vehicle Make Model',
    icon: 'i-lucide-car',
    children: [
      createVehicleMakeModelCheckboxItem(VehicleMakeModel.FORD, showFord),
      createVehicleMakeModelCheckboxItem(VehicleMakeModel.HONDA, showHonda),
      createVehicleMakeModelCheckboxItem(VehicleMakeModel.HYUNDAI, showHyundai),
      createVehicleMakeModelCheckboxItem(VehicleMakeModel.ISUZU, showIsuzu),
      createVehicleMakeModelCheckboxItem(VehicleMakeModel.MITSUBISHI, showMitsubishi),
      createVehicleMakeModelCheckboxItem(VehicleMakeModel.NISSAN, showNissan),
      createVehicleMakeModelCheckboxItem(VehicleMakeModel.SUZUKI, showSuzuki),
      createVehicleMakeModelCheckboxItem(VehicleMakeModel.TOYOTA, showToyota),
      createVehicleMakeModelCheckboxItem(VehicleMakeModel.KIA, showKia),
    ],
  },
  {
    label: 'With UP Sticker',
    icon: 'i-lucide-sticker',
    slot: 'sticker' as const,
    onSelect() {
      // Cycle between the states: checked -> unchecked -> none
      if (showUPSticker.value === 'none') {
        showUPSticker.value = 'checked';
      } else if (showUPSticker.value === 'checked') {
        showUPSticker.value = 'unchecked';
      } else {
        showUPSticker.value = 'none';
      }
    }
  },
]);

// Helper functions to generate dropdown items for vehicle type and make/model
function createVehicleCheckboxItem(label: VehicleClass, showFlag: Ref<boolean>) {
  return {
    label,
    type: 'checkbox' as const,
    checked: showFlag.value,
    onUpdateChecked(checked: boolean) {
      showFlag.value = checked;
      updateVehicleClassOrMakeModel(vehicle_class, label, checked);
    },
    onSelect(e: Event) {
      e.preventDefault();
    }
  };
}

function createVehicleMakeModelCheckboxItem(label: VehicleMakeModel, showFlag: Ref<boolean>) {
  return {
    label,
    type: 'checkbox' as const,
    checked: showFlag.value,
    onUpdateChecked(checked: boolean) {
      showFlag.value = checked;
      updateVehicleClassOrMakeModel(vehicle_make_model, label, checked);
    },
    onSelect(e: Event) {
      e.preventDefault();
    }
  };
}

function updateVehicleClassOrMakeModel(list: Ref<any[]>, label: any, checked: boolean) {
  if (checked) {
    list.value.push(label);
  } else {
    const index = list.value.indexOf(label);
    if (index > -1) list.value.splice(index, 1);
  }
}
// ------------------------------------- DROPDOWN MENU -------------------------------------------------

// Subscribe to real-time updates for vehicle logs
function subscribeToVehicleLogs() {
  console.log("calling vehicle logs, added a vehicle log");
  window.Echo.channel('vehicle-logs')
    .listen('.vehicle_movement.created', (event: { id: string; vehicle_class: string; vehicle_make_model: string; vehicle_color: string; with_UP_sticker: boolean; license_plate_number: string; timestamp: string }) => {
      console.log('New vehicle log added:', event);
      vehicles.value.unshift({
        id: event.id,
        vehicle: {
          vehicle_class: event.vehicle_class,
          vehicle_make_model: event.vehicle_make_model,
          vehicle_color: event.vehicle_color,
          with_UP_sticker: event.with_UP_sticker,
        },
        license_plate_number: event.license_plate_number,
        timestamp: event.timestamp,
      });

      vehicles.value = vehicles.value.slice(0, 10);
      total.value += 1;
    })
    .error((error: Error) => {
      console.error('Error listening to vehicle logs channel:', error);
      subscribeToVehicleLogs();  
    })
    .listenForWhisper('pusher:connection_established', () => {
      console.log("Connected to Pusher!");
    })
    .listenForWhisper('pusher:disconnected', () => {
      console.log("Disconnected from Pusher, reconnecting...");
      subscribeToVehicleLogs();  // Reconnect if disconnected
    });

}


watch(page, () => {
  fetchLogs();
});

// Watchers to trigger filtering when values change
watch([vehicle_class, vehicle_make_model, showUPSticker], () => {
  fetchLogs({ filters: true });
}, { deep: true });

// Watchers to trigger filtering when values change
watch([startDate, endDate], () => {
  fetchLogs({ filterByDate: true });
}, { deep: true });

// Fetch logs and subscribe to updates on component mount
onMounted(() => {
   headers.value = {
    'X-API-KEY': runtimeConfig.public.API_SECRET_KEY || '',
    // 'X-XSRF-TOKEN': getCSRFToken(),
    'Authorization': `Bearer ${localStorage.getItem('sanctum_token')}`,
    'Content-Type': 'application/json',
  };
  fetchLogs();
  subscribeToVehicleLogs();
});

onBeforeUnmount(() => {
  controller.value?.abort();
});
</script>

<template >
  <div class="flex flex-row space-x-4 rounded-md h-full w-full">
    <!-- Left: Vehicle Video -->
    <div class="flex flex-col w-1/2 h-full bg-white rounded-md">
      <VehicleVideo />
    </div>
    <!-- Right: Vehicle Logs -->
    <div class="flex flex-col w-1/2 h-full bg-white rounded-md p-8">
      <div class="flex justify-between font-bold text-2xl mb-8">
        <header>Vehicle Logs</header>
        <header>{{ useDateFormat(currentDate, "MMMM D, YYYY h:mm:ss A") }}</header>
      </div>
      <div class="flex justify-end items-end gap-x-2 mb-8">
        <SearchBar label="Searching for more vehicle logs" :searchQuery="searchLogs" />
        <Filter :items="items" :show="showUPSticker" v-model:startDate="startDate" v-model:endDate="endDate"/>
        <Daterangepicker v-model:startDate="startDate" v-model:endDate="endDate"/>
      </div>
      <div v-if="loading" class="flex items-center justify-center h-5/10 w-full text-center  text-gray-500">
        Loading vehicle logs...
      </div>
      <div v-else-if="!loading && vehicles.length > 0"
        class="flex flex-col space-y-4 rounded-3xl bg-white">
        <Vehicletable :vehicles="vehicles"/>
        <UPagination v-model:page="page" :sibling-count="1" :total="total" :itemsPerPage=10 size="md"
          class="flex justify-center items-end bottom-0 cursor-pointer" :ui="{
            label: 'cursor-pointer',
            list: 'flex items-center gap-1',
            ellipsis: 'pointer-events-none',
            first: 'cursor-pointer',
            prev: 'cursor-pointer',
            item: 'cursor-pointer',
            next: 'cursor-pointer',
            last: 'cursor-pointer'
          }" />
      </div>
      <div v-else class="flex items-center justify-center w-full h-5/10 text-center  text-gray-500">
        No vehicle logs found
      </div>
    </div>
  </div>
</template>