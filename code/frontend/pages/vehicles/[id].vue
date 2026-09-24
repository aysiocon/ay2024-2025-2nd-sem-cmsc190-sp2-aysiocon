<script setup lang="ts">
const route = useRoute();
const vehicle = ref<any>({});
const numViolations = ref<Record<string, number>>({});
const loading = ref(true);
const runtimeConfig = useRuntimeConfig();
const headers = ref<Record<string, string>>({});

// Hardcoded fallbacks (will be replaced by API data if available)
const fallbackOwnerName = 'Juan Dela Cruz';
const fallbackStickerType = 'Faculty Sticker';

// <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4">
//                             <!-- Owner Name -->
//                             <div v-if="vehicle?.owner_name || fallbackOwnerName" class="col-span-1 md:col-span-3 ">
//                                 <p class="text-lg font-semibold text-gray-500">
//                                     Owner: <span class="text-gray-800">{{ vehicle?.owner_name || fallbackOwnerName
//                                         }}</span>
//                                 </p>
//                             </div>

//                             <!-- Sticker Type (aligned right) -->
//                             <div v-if="vehicle?.sticker_type || fallbackStickerType" class="col-span-1">
//                                 <span
//                                     class="inline-block bg-purple-100 text-purple-800 text-sm font-medium px-3 py-1 rounded-full">
//                                     Sticker: {{ vehicle?.sticker_type || fallbackStickerType }}
//                                 </span>
//                             </div>
//                         </div>

definePageMeta({
    middleware: ['sanctum:auth'],
});

async function fetchVehicle() {
    try {
        const res = await $fetch<{ data: any }>(`${runtimeConfig.public.API_URL}/api/vehicles/show`, {
            method: 'POST',
            headers: headers.value,
            body: {
                license_plate_number: route.params.id
            },
            credentials: "include",
        });
        vehicle.value = res.data;
    } catch (err) {
        console.error(err);
    } finally {
        loading.value = false;
    }
}

async function fetchNumViolations() {
    try {
        const res = await $fetch<{ data: any }>(`${runtimeConfig.public.API_URL}/api/violations/num_by_vehicle`, {
            method: 'POST',
            headers: headers.value,
            body: {
                license_plate_number: route.params.id
            },
            credentials: "include",
        });
        numViolations.value = res.data;
    } catch (err) {
        console.error(err);
    } finally {
        loading.value = false;
    }
}

onMounted(() => {
    headers.value = {
        'X-API-KEY': runtimeConfig.public.API_SECRET_KEY || '',
        'Authorization': `Bearer ${localStorage.getItem('sanctum_token')}`,
        'Content-Type': 'application/json',
    };
    fetchVehicle();
    fetchNumViolations();
});
</script>

<template>
    <div class="flex flex-col space-y-8 bg-white rounded-md h-full w-full">
        <div class="m-8">
            <header class="font-bold text-3xl">Vehicle Profile</header>
        </div>

        <div class="px-6 w-full flex flex-col space-y-4 h-full">
            <div v-if="!loading"
                class="bg-white shadow-lg rounded-xl border border-gray-200 p-4 flex flex-col lg:flex-row gap-4 w-full">

                <!-- Left: Icon -->
                <div class="flex justify-center items-center mx-16">
                    <div
                        class="w-36 h-36 rounded-full border border-gray-300 bg-gray-50 flex items-center justify-center">
                        <Icon name="lucide:car-front" class="text-gray-700 text-[4rem]" />
                    </div>
                </div>

                <!-- Right: Details -->
                <div class="flex flex-col justify-between w-full">
                    <!-- Vehicle Info Header -->
                    <!-- Vehicle Info Header with Owner Name and Sticker Type -->
                    <div class="flex flex-col w-full">
                        <!-- License Plate Number -->
                        <h2 class="text-3xl font-extrabold text-gray-800">
                            {{ vehicle?.license_plate_number }}
                        </h2>

                        <!-- Owner Name + Sticker Row -->
                       
                    </div>


                    <!-- Grid Layout for Info -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 gap-4 mt-4">
                        <div>
                            <p class="text-sm text-gray-500 uppercase tracking-wide">Class</p>
                            <p class="text-base font-medium text-gray-800">{{ vehicle?.vehicle_class || 'N/A' }}</p>
                        </div>
                        <div>
                            <p class="text-sm text-gray-500 uppercase tracking-wide">Brand</p>
                            <p class="text-base font-medium text-gray-800">{{ vehicle?.vehicle_make_model || 'N/A' }}
                            </p>
                        </div>
                        <div>
                            <p class="text-sm text-gray-500 uppercase tracking-wide">Color</p>
                            <p class="text-base font-medium text-gray-800">{{ vehicle?.vehicle_color || 'N/A' }}</p>
                        </div>
                        <div>
                            <p class="text-sm text-gray-500 uppercase tracking-wide">with UP sticker?</p>
                            <p class="text-base font-medium text-gray-800">
                                {{ vehicle?.with_UP_sticker === null || vehicle?.with_UP_sticker === undefined ? 'N/A' :
                                    (vehicle?.with_UP_sticker ? 'Yes' : 'No') }}
                            </p>
                        </div>
                    </div>

                    <!-- Violations Section -->
                    <div class="mt-4">
                        <h3 class="text-lg font-semibold text-gray-700 mb-2">Violations</h3>
                        <ul class="grid grid-cols-1 sm:grid-cols-2 gap-2 text-sm text-gray-700 list-disc list-inside">
                            <li>Parking: {{ numViolations.parking || 0 }}</li>
                            <li>Illegal Turning: {{ numViolations['illegal turning'] || 0 }}</li>
                            <li>Not Yielding to Stop Sign : {{ numViolations['not yielding to stop sign'] || 0 }}</li>
                            <li>Stopping on Pedestrian Lane: {{ numViolations['stopping on pedestrian lane'] || 0 }}
                            </li>
                        </ul>
                    </div>
                </div>
            </div>

            <!-- Tabs Section -->
            <div v-if="!loading"
                class="grow basis-full bg-white shadow-lg rounded-xl border border-gray-200 p-8 flex flex-col lg:flex-row gap-8 w-full h-full mb-8 ">
                <Vehicletab
                    :license_plate_number="Array.isArray(route.params.id) ? route.params.id[0] : route.params.id" />
            </div>

            <!-- Loading Placeholder -->
            <div v-else class="w-full flex justify-center items-center py-10">
                <span class="text-gray-400 italic">Loading vehicle data...</span>
            </div>
        </div>
    </div>
</template>
 