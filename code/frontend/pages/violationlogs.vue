<script setup lang="ts">
import Icon from '@nuxt/ui/runtime/components/Icon.vue';
import { useDateFormat, useDebounceFn } from '@vueuse/core';
import { ref, computed } from 'vue';
import SearchBar from '~/components/searchbar.vue';
import Filter from '~/components/filter.vue';
import type { ViolationLogsInterface } from '~/interface/types';
import { ViolationClassification } from '~/interface/enums';
import Echo from 'laravel-echo'
import Violationtable from '~/components/violationtable.vue';

definePageMeta({
    middleware: ['sanctum:auth'],
});

const runtimeConfig = useRuntimeConfig();

const violations = ref<ViolationLogsInterface[]>([]);
const defaultLogs = ref<ViolationLogsInterface[]>([]);
const loading = ref(true);
const page = ref(1);
const total = ref(1);

const showParking = ref(false);
const showOverspeeding = ref(false);
const showWrongTurn = ref(false);
const showNotYielding = ref(false);

const showIsResolved = ref<'checked' | 'unchecked' | 'none'>('none');

const violation_type = ref<ViolationClassification[]>([]);

const controller = ref<AbortController | null>(null);
const startDate = ref<Date | undefined>();
const endDate = ref<Date | undefined>();

let currentRequestId = 0;


const currentDate = new Date().toLocaleString()

  const headers = ref<Record<string, string>>({});

const getCSRFToken = () => {
  const cookie = useCookie('XSRF-TOKEN');
  return cookie.value ? decodeURIComponent(cookie.value) : '';
};




async function fetchLogs({ search = '', filters = false, filterByDate = false } = {}) {
  loading.value = true;
  controller.value?.abort();
  controller.value = new AbortController();

  const requestId = ++currentRequestId;

  try {
    let url = `${runtimeConfig.public.API_URL}/api/violations/logs?page=${page.value}`
    let method: 'GET' | 'POST' = 'GET';
    let body;

    if (search) {
      page.value = 1
      url = `${runtimeConfig.public.API_URL}/api/violations/search?page=${page.value}`;
      method = 'POST';
      body = { query: search };
    } else if (filters) {
      page.value = 1
      url = `${runtimeConfig.public.API_URL}/api/violations/filter_type_is_resolved?page=${page.value}`;
      method = 'POST';
      body = {
        type: violation_type.value,
        is_resolved: showIsResolved.value=== 'none' ? undefined : showIsResolved.value === 'checked',
      };
    }  else if(filterByDate) {
      page.value = 1
      url = `${runtimeConfig.public.API_URL}/api/violations/filter_by_date?page=${page.value}`;
      method = 'POST';
      body = {
        start_date: startDate?.value ? toPHISOString(startDate.value) : undefined,
        end_date: endDate?.value ? toPHISOString(endDate.value) : undefined,
      };
    }

    const res = await $fetch(url, {
      method,
      headers: headers.value,
      body,
      credentials: 'include',
      signal: controller.value.signal,
    });

    if (requestId !== currentRequestId) return;

    // Robustly handle backend response shape
    if (res && typeof res === 'object' && 'data' in res && Array.isArray((res as any).data)) {
      violations.value = (res as any).data;
      total.value = (res as any).data.length;
    } else if (res && typeof res === 'object' && 'data' in res && (res as any).data && Array.isArray((res as any).data.data)) {
      violations.value = (res as any).data.data;
      total.value = (res as any).data.total ?? 1;
    } else {
      violations.value = [];
      total.value = 1;
    }
    if (!search && !filters) {
      defaultLogs.value = [...violations.value];
    }
  } catch (err) {
    console.error(err);
  } finally {
    if (requestId === currentRequestId) loading.value = false;
  }
}

// Debounced search
const searchViolation = useDebounceFn((query: string) => {
  if (!query.trim()) {
    violations.value = [...defaultLogs.value];
    return;
  }
  fetchLogs({ search: query.trim() });
}, 300);



// ------------------------------------- DROPDOWN MENU -------------------------------------------------
const items = computed(() => [
  {
    label: 'Violation Type',
    icon: 'i-lucide-car-front',
    children: [
      createViolationTypeCheckboxItem(ViolationClassification.PARKING, showParking),
      createViolationTypeCheckboxItem(ViolationClassification.OVERSPEEDING, showOverspeeding),
      createViolationTypeCheckboxItem(ViolationClassification.WRONG_TURN, showWrongTurn),
      createViolationTypeCheckboxItem(ViolationClassification.NOT_YIELDING, showNotYielding),
    ],
  },
  {
    label: 'is Resolved',
    icon: 'i-lucide-sticker',
    slot: 'sticker' as const,
    onSelect() {
      // Cycle between the states: checked -> unchecked -> none
      if (showIsResolved.value === 'none') {
        showIsResolved.value = 'checked';
      } else if (showIsResolved.value === 'checked') {
        showIsResolved.value = 'unchecked';
      } else {
        showIsResolved.value = 'none';
      }
    }
  },
]);

// Helper functions to generate dropdown items for vehicle type and make/model
function createViolationTypeCheckboxItem(label: ViolationClassification, showFlag: Ref<boolean>) {
  return {
    label,
    type: 'checkbox' as const,
    checked: showFlag.value,
    onUpdateChecked(checked: boolean) {
      showFlag.value = checked;
      updateViolationType(violation_type, label, checked);
    },
    onSelect(e: Event) {
      e.preventDefault();
    }
  };
}


function updateViolationType(list: Ref<ViolationClassification[]>, label: any, checked: boolean) {
  if (checked) {
    list.value.push(label);
  } else {
    const index = list.value.indexOf(label);
    if (index > -1) list.value.splice(index, 1);
  }
}
// ------------------------------------- DROPDOWN MENU -------------------------------------------------


function subscribeToViolationLogs() {
  console.log("calling violation logs, added a violation log");
  window.Echo.channel('violation-logs')
    .listen('.violation.created', (event: { violationId: string; classification: string; violation_type: string; is_resolved: boolean; license_plate_number: string; date_identified: string }) => {
      console.log('New violation log added:', event);
      violations.value.unshift({
        id: event.violationId,
        license_plate_number: event.license_plate_number,
        date_identified: event.date_identified,
        is_resolved: event.is_resolved,
        classification: event.classification as ViolationClassification,
      });
      violations.value = violations.value.slice(0, 10);
      total.value += 1;
    })
    .error((error: Error) => {
      console.error('Error listening to vehicle logs channel:', error);
      subscribeToViolationLogs();  
    })
    .listenForWhisper('pusher:connection_established', () => {
      console.log("Connected to Pusher!");
    })
    .listenForWhisper('pusher:disconnected', () => {
      console.log("Disconnected from Pusher, reconnecting...");
      subscribeToViolationLogs();  // Reconnect if disconnected
    });

}


// Fetch logs and subscribe to updates on component mount
watch(page,  () => {
  fetchLogs();
});

// Watchers to trigger filtering when values change
watch([violation_type, showIsResolved], () => {
  fetchLogs({ filters: true });
}, { deep: true });

// Watchers to trigger filtering when values change
watch([startDate, endDate], () => {
  fetchLogs({ filterByDate: true });
}, { deep: true });

fetchLogs()
onMounted(async () => {
  //  await $fetch(`${runtimeConfig.public.API_URL}/sanctum/csrf-cookie`, {
  //     credentials: 'include' 
  //   });

    headers.value = {
    'X-API-KEY': runtimeConfig.public.API_SECRET_KEY || '',
    // 'X-XSRF-TOKEN': getCSRFToken(),
    'Authorization': `Bearer ${localStorage.getItem('sanctum_token')}`,
    'Content-Type': 'application/json',
  };
  subscribeToViolationLogs();
  fetchLogs();
});


// onBeforeUnmount(() => {
//   controller.value?.abort();
// });
</script>

<template>
  <div class="flex flex-col bg-white rounded-md h-full w-full">
    <div class="flex justify-between font-bold text-2xl m-8">
      <header class="">Violation Logs</header>
      <header>{{ useDateFormat(currentDate, "MMMM D, YYYY h:mm:ss A" ) }}</header>
    </div>
    <div class="flex justify-end items-end gap-x-2 mx-8">
      <SearchBar label="Searching for more violation logs" :searchQuery="searchViolation" />
      <Filter :items="items" :show="showIsResolved"/>
      <Daterangepicker v-model:startDate="startDate" v-model:endDate="endDate"/>
    </div>
    <div v-if="loading" class="flex items-center justify-center h-5/10 w-full text-center  text-gray-500">
      Loading violation logs...
    </div>
    
    <div v-else-if="!loading && violations.length > 0" class="flex-1 grow flex flex-col justify-between h-full space-y-4 rounded-3xl m-8 bg-white">
      <Violationtable :violations="violations"/>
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
        No violation logs found
    </div>
  </div>
</template>

