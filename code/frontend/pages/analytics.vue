    <script setup lang="ts">
    import { ref, computed, watchEffect, onMounted, watch, onWatcherCleanup, nextTick } from 'vue';
    import Daterangepicker from '~/components/daterangepicker.vue';
    import { usePieChartOptions } from '~/utils/piechart';
    import { useBarChartOptions } from '~/utils/barchart';
    import { useAreaChartOptions } from '~/utils/areachart'; 
    import html2canvas from "html2canvas-pro";

definePageMeta({
    middleware: ['sanctum:auth'],
});

    const runtimeConfig = useRuntimeConfig();

  const headers = ref<Record<string, string>>({});

const getCSRFToken = () => {
  const cookie = useCookie('XSRF-TOKEN');
  return cookie.value ? decodeURIComponent(cookie.value) : '';
};




    const loadingVehicleType = ref(true);
    const loadingUPSticker = ref(true);
    const loadingVehicleTrend = ref(true);
    const loadingViolationClassification = ref(true);
    const loadingTop10 = ref(true);

    const vehicleType = ref<Record<string, number>>({});
    const withUPSticker = ref<Record<string, number>>({});
    const violationClassification = ref<Record<string, number>>({});
    const vehicleTrend = ref<any[]>([]); // clarified generic
    const top10 = ref<any[]>([]); // clarified generic

    const startDate = ref(new Date(Date.now() - 30 * 24 * 60 * 60 * 1000));
    const endDate = ref(new Date());

    const optionsVehicleType = ref({});
    const optionsUPSticker = ref({});
    const optionsViolationClassification = ref({});
    const optionVehicleTrend = ref({});



    const transformData = (data: Ref<Record<string, number>>) =>
      computed(() => Object.entries(data.value).map(([key, value]) => ({ name: key, y: value })));

    const fetchAllData = async () => {
        const controller = new AbortController();
        try {
          await Promise.all([
            getViolationPerClassification(startDate.value, endDate.value, controller),
            getVehicleTypeNum(startDate.value, endDate.value, controller),
            getWithUPStickerNum(startDate.value, endDate.value, controller),
            getVehicleTrend(startDate.value, endDate.value, controller),
            getTop10Vehicles(startDate.value, endDate.value, controller),
          ]);
        } catch (error) {
          console.error('Error fetching data:', error);
        }
    };

    function transformedVehicleTrendData(data: any[]) {
      const withUP: [number, number][] = [];
      const withoutUP: [number, number][] = [];

      data.forEach(({ time, with_UP_sticker, count }) => {
        const [hour, minute] = time.split(':').map(Number);
        const decimalTime = hour + minute / 60;
        (with_UP_sticker ? withUP : withoutUP).push([decimalTime, count]);
      });

      return [
        {
          name: 'With UP Sticker',
          data: withUP,
        },
        {
          name: 'Without UP Sticker',
          data: withoutUP,
        },
      ];
    }

    async function getVehicleTypeNum(newStartDate: Date, newEndDate: Date, controller: AbortController) {
      try {
        const res = await $fetch<{ data: Record<string, number> }>(
          `${runtimeConfig.public.API_URL}/api/vehicle_movements/num_by_vehicle_class`,
          {
            method: 'POST',
            headers: headers.value,
            body: {
              start_date: toPHISOString(newStartDate),
              end_date: toPHISOString(newEndDate),
            },
            credentials: 'include',
            signal: controller.signal,
          }
        );
        vehicleType.value = res.data;
      } catch (error) {
        console.error('Error fetching vehicle type percentage:', error);
      }
    }

    async function getWithUPStickerNum(newStartDate: Date, newEndDate: Date, controller: AbortController) {
      try {
        const res = await $fetch<{ data: Record<string, number> }>(
          `${runtimeConfig.public.API_URL}/api/vehicle_movements/num_by_sticker`,
          {
            method: 'POST',
            headers: headers.value,
            body: {
              start_date: toPHISOString(newStartDate),
              end_date: toPHISOString(newEndDate),
            },
            credentials: 'include',
            signal: controller.signal,
          }
        );
        withUPSticker.value = res.data;
      } catch (error) {
        console.error('Error fetching with UP sticker percentage:', error);
      }
    }


    async function getViolationPerClassification(newStartDate: Date, newEndDate: Date, controller: AbortController) {
      try {
        const res = await $fetch<{ data: Record<string, number> }>(
          `${runtimeConfig.public.API_URL}/api/violations/num_per_classification`,
            {
              method: 'POST',
              headers: headers.value,
              body: {
                start_date: toPHISOString(newStartDate),
                end_date: toPHISOString(newEndDate),
              },
              credentials: 'include',
              signal: controller.signal,
            }
          );
        violationClassification.value = res.data;
      } catch (error) {
        console.error('Error fetching with UP sticker percentage:', error);
      }
    }

    

    async function getVehicleTrend(newStartDate: Date, newEndDate: Date, controller: AbortController) {
      try {
        const res = await $fetch<{ data: any[] }>(
          `${runtimeConfig.public.API_URL}/api/vehicle_movements/num_by_date`,
          {
            method: 'POST',
            headers: headers.value,
            body: {
              start_date: toPHISOString(newStartDate),
              end_date: toPHISOString(newEndDate),
            },
            credentials: 'include',
            signal: controller.signal,
          }
        );
        vehicleTrend.value = res.data;
      } catch (error) {
        console.error('Error fetching vehicle trends depending on date:', error);
      }
    }

    async function getTop10Vehicles(newStartDate: Date, newEndDate: Date, controller: AbortController) {
      try {
        const res = await $fetch<{ data: any[] }>(
          `${runtimeConfig.public.API_URL}/api/vehicle_movements/top10`,
          {
            method: 'POST',
            headers: headers.value,
            body: {
              start_date: toPHISOString(newStartDate),
              end_date: toPHISOString(newEndDate),
            },
            credentials: 'include',
            signal: controller.signal,
          }
        );
        top10.value = res.data;
      } catch (error) {
        console.error('Error fetching top 10 vehicles depending on date:', error);
      }
    }


  // TODO: not capturing correctly, the 1st row
const exportToPDF = async () => {
  const pdfContent = document.getElementById('pdfSection')
  if (!pdfContent) return

  // Add PDF-specific header (but not to innerHTML)
  const { jsPDF } = await import('jspdf')
  const doc = new jsPDF({ orientation: 'landscape', unit: 'px', format: 'a4' })

  // Set the title directly in the PDF (on the A4 paper)
  const title = `Analytics Summary Report`
  const subtitle = `From ${toPHISOString(startDate.value)} to ${toPHISOString(endDate.value)}`
  
  doc.setFont('helvetica', 'bold')
  doc.setFontSize(20)
  doc.text(title, doc.internal.pageSize.getWidth() / 2, 30, { align: 'center' })

  doc.setFont('helvetica', 'normal')
  doc.setFontSize(14)
  doc.text(subtitle, doc.internal.pageSize.getWidth() / 2, 50, { align: 'center' })

  // Proceed with rendering the content after the header
  await nextTick()

  // Create the canvas for the chart
  const canvas = await html2canvas(pdfContent, {
    scrollX: 0,
    scrollY: 0,
    useCORS: true,
    scale: 4, // This will scale the chart a bit larger
    backgroundColor: '#ffffff'
  })

  const imgData = canvas.toDataURL('image/png')

  // Resize image proportionally to fit the page
  const pdfWidth = doc.internal.pageSize.getWidth()
  const pdfHeight = doc.internal.pageSize.getHeight()
  const imgWidth = canvas.width
  const imgHeight = canvas.height
  const ratio = Math.min(pdfWidth / imgWidth, pdfHeight / imgHeight)

  const imgX = (pdfWidth - imgWidth * ratio) / 2
  const imgY = 60 // Just below the title

  // Add image to PDF
  doc.addImage(imgData, 'PNG', imgX, imgY, imgWidth * ratio, imgHeight * ratio)

  // Save the PDF
  doc.save(`Report_${toPHISOString(startDate.value)}_to_${toPHISOString(endDate.value)}.pdf`)
}




  // TODO: add fallback when the data is empty and it finishes calling the api
    watchEffect(() => {
    if (violationClassification.value && Object.keys(violationClassification.value).length > 0) {
      const transformed = transformData(violationClassification);
      optionsViolationClassification.value = usePieChartOptions(transformed.value, 'Violation Classification').value;
      loadingViolationClassification.value = false;
    }

    if (vehicleType.value && Object.keys(vehicleType.value).length > 0) {
      const transformed = transformData(vehicleType);
      optionsVehicleType.value = useBarChartOptions(transformed.value, 'Vehicle Type').value;
      loadingVehicleType.value = false;
    }

    if (withUPSticker.value && Object.keys(withUPSticker.value).length > 0) {
      const transformed = transformData(withUPSticker);
      optionsUPSticker.value = usePieChartOptions(transformed.value, 'With UP Sticker').value;
      loadingUPSticker.value = false;
    }

    if (vehicleTrend.value && vehicleTrend.value.length > 0) {
      const transformedTrend = transformedVehicleTrendData(vehicleTrend.value);
      optionVehicleTrend.value = useAreaChartOptions(transformedTrend, 'Vehicle Movements by Time (With & Without UP Sticker)');
      loadingVehicleTrend.value = false;
    }

    if (top10.value && top10.value.length > 0) {
      loadingTop10.value = false;
    }
  });


  watch([startDate, endDate], ([newStartDate, newEndDate]) => {
    const controller = new AbortController();

    if (newStartDate && newEndDate) {
      getViolationPerClassification(newStartDate, newEndDate, controller);
      getVehicleTypeNum(newStartDate, newEndDate, controller);
      getWithUPStickerNum(newStartDate, newEndDate, controller);
      getVehicleTrend(newStartDate, newEndDate, controller);
      getTop10Vehicles(newStartDate, newEndDate, controller);

      onWatcherCleanup(() => {
        controller.abort()
      })
    }

  });


  onMounted(async () => {

    //  await $fetch(`${runtimeConfig.public.API_URL}/sanctum/csrf-cookie`, {
    //   credentials: 'include' 
    // });

    headers.value = {
    'X-API-KEY': runtimeConfig.public.API_SECRET_KEY || '',
    // 'X-XSRF-TOKEN': getCSRFToken(),
    'Authorization': `Bearer ${localStorage.getItem('sanctum_token')}`,
    'Content-Type': 'application/json',
  };
   
    fetchAllData()
  });
    </script>


  <template>
  <div class="bg-white rounded-md flex flex-col h-full w-full">
    <!-- Header -->
    <div class="flex justify-between font-bold text-2xl m-12">
      <header>Data Analytics</header>
      <div class="flex justify-between space-x-4">
        <Daterangepicker v-model:startDate="startDate" v-model:endDate="endDate" />
        <UButton
          @click="exportToPDF"
          icon="i-lucide-download"
          size="md"
          variant="solid"
          class="bg-[#12553C] text-white hover:bg-[#0f4734] cursor-pointer"
        >
          Download
        </UButton>
      </div>
    </div>

    <!-- Chart Section -->
    <div id="pdfSection" class="flex flex-col flex-1 px-12 space-y-4 min-h-0">
      <!-- First Row -->
      <div class="flex flex-1 min-h-0 space-x-4">
        <div class="border rounded-xl p-2 hover:scale-[1.02] transition w-full overflow-hidden">
          <highchart :options="optionsViolationClassification" v-if="!loadingViolationClassification" />
        </div>
        <div class="border rounded-xl p-2 hover:scale-[1.02] transition w-full overflow-hidden">
          <highchart :options="optionsVehicleType" v-if="!loadingVehicleType" />
        </div>
        <div class="border rounded-xl p-2 hover:scale-[1.02] transition w-full overflow-hidden">
          <highchart :options="optionsUPSticker" v-if="!loadingUPSticker" />
        </div>
      </div>

      <!-- Second Row -->
      <div class="flex flex-1 min-h-0 space-x-4 pb-8">
        <div class="border rounded-xl py-2 hover:scale-[1.01] transition w-3/4 overflow-hidden">
          <highchart :options="optionVehicleTrend" v-if="!loadingVehicleTrend" />
        </div>
        <div class="flex flex-col space-y-4 border rounded-xl p-2 hover:scale-[1.01] transition w-1/4 overflow-hidden">
          <header class="font-bold text-center">Top 10 Vehicles Without UP Sticker</header>
          <ol class="list-decimal list-inside overflow-y-auto" v-if="!loadingTop10">
            <li v-for="vehicle in top10" :key="vehicle.id" class="ml-4">
              {{ vehicle.license_plate_number }}
            </li>
          </ol>
        </div>
      </div>
    </div>
  </div>
</template>
