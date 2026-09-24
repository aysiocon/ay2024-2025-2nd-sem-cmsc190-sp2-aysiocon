<template>
  <UCard class="w-full h-full rounded-md">
    <template #header>
      <div class="flex justify-between mt-4 items-center ">
        <h2 class="font-bold text-2xl text-gray-700">Entry Vehicle Detection</h2>
        <div class="flex items-center gap-4">
          <UButton
            v-if="status === 'YOLO started'"
            @click="stopYolo"
            color="red"
            variant="solid"
            class="bg-red-600 hover:bg-red-700 text-white"
            :disabled="status !== 'YOLO started'"
          >
            Stop YOLO
          </UButton>
          <UButton
            v-else
            @click="runYolo"
            color="primary"
            :disabled="!mode || (mode === '1' && !videoFile)"
          >
            Run YOLO
          </UButton>
        </div>
      </div>
    </template>

    <div class="space-y-2">
      <!-- Mode Selection Tabs -->
      <UTabs
        v-model="mode"
        :items="[
          { label: 'Connect to Camera', value: '0' },
          { label: 'Connect to Video', value: '1' }
        ]"
        class="w-full"
      />

      <!-- Video Upload -->
      <div v-if="mode === '1'" class="flex flex-row w-full border rounded-md border-gray-400 mb-2">
        <input
          ref="fileInput"
          type="file"
          accept="video/*"
          @change="onFileChange"
          class="hidden"
          id="customFileInput"
        />
        <label
          for="customFileInput"
          class="max-w-[200px] flex flex-row items-center justify-center gap-2 px-3 py-1 bg-gray-400 rounded-md cursor-pointer hover:bg-gray-600 hover:text-white transition font-bold text-sm"
        >
          <UIcon name="i-heroicons-video-camera" class="w-5 h-5 text-gray-500 text-white" />
            <span class="text-white">
            Choose File
          </span>
        </label>
        <span class="ml-4 pl-2 flex items-center text-gray-600 text-sm" v-if="videoFile">
          {{ videoFile.name }}
        </span>
        <span class="ml-4 pl-1 flex items-center text-gray-400 text-sm" v-else>
          No file chosen
        </span>
      </div>

      <!-- Video Canvas -->
      <div class="relative w-full h-[600px] mx-auto border-2 border-dashed border-gray-300 rounded-lg overflow-hidden bg-gray-50">
        <canvas ref="videoCanvas" class="w-full h-full object-contain" />
        <div v-if="status !== 'YOLO started'" class="absolute inset-0 flex items-center justify-center">
          <p class="text-gray-500 text-lg font-medium">No Video Yet</p>
        </div>

        <!-- Toggle Switches when YOLO is started -->
        <div v-if="status === 'YOLO started'" class="absolute bottom-4 right-4 flex items-center gap-4 bg-white/90 backdrop-blur-sm px-4 py-2 rounded-full shadow-lg">
          <span class="text-sm text-gray-700 font-medium">Show Labels</span>
          <USwitch v-model="showLabels" @change="toggleLabels" />
          <span class="text-sm text-gray-700 font-medium">Show ROI</span>
          <USwitch v-model="showRoi" @change="toggleRoi" />
        </div>
      </div>

      <video ref="videoElement" style="display:none"></video>
    </div>
  </UCard>

</template>

<script setup>
import { ref, onMounted, onUnmounted, watch } from 'vue'
import { io } from 'socket.io-client'
import axios from 'axios'

const mode = ref('')
const videoFile = ref(null)
const status = ref('')
const socket = ref(null)
const videoCanvas = ref(null)
const showLabels = ref(true)
const showRoi = ref(true)
const videoStream = ref(null)
const videoElement = ref(null)
let cameraFrameInterval = null

// == UI ==
const toast = useToast()

const onFileChange = (event) => {
  videoFile.value = event.target.files[0]
}

// WebSocket connection to stream video frames
const connectWebSocket = () => {
  socket.value = io('http://localhost:5000', {
    transports: ['websocket'],
    reconnection: true,
    reconnectionAttempts: 5,
    reconnectionDelay: 1000,
    timeout: 5000,
    forceNew: true
  })

  socket.value.on('video_frame', (frame) => {
    if (status.value !== 'YOLO started') return;
    const blob = new Blob([frame], { type: 'image/jpeg' })
    const img = new Image()

    img.onload = () => {
      const canvas = videoCanvas.value
      if (!canvas) return

      const ctx = canvas.getContext('2d', { alpha: false })
      if (!ctx) return

      // Set canvas size to match the video frame
      canvas.width = img.width
      canvas.height = img.height

      // Draw new frame
      ctx.drawImage(img, 0, 0, canvas.width, canvas.height)
    }

    img.src = URL.createObjectURL(blob)
  })
}

onMounted(() => {
  connectWebSocket()
})

onUnmounted(() => {
  socket.value?.disconnect()
})

const runYolo = async () => {
  const formData = new FormData()
  formData.append('mode', mode.value)
  

  // UPLOAD
  if (mode.value === '1') {
    formData.append('video', videoFile.value)
  }

  try {
    // await axios.get('/api/sanctum/csrf-cookie')
    const response = await axios.post('http://localhost:5000/run', formData)
    status.value = response.data.message || 'YOLO started'
  } catch (err) {
    status.value = 'Error starting YOLO'
  }
  toast.add({ 
    title: status.value.includes('Error') ? 'Warning' : 'Success', 
    description: status.value.includes('Error') ? 'Failed to start YOLO.' : 'YOLO has been started successfully.', 
    color: status.value.includes('Error') ? 'warning' : 'success',
    class: 'border border-gray-200'
  })
}

const stopYolo = async () => {
  try {
    await axios.post('http://localhost:5000/stop')
    status.value = 'YOLO stopped'
    
    videoFile.value = null
    mode.value = ''
    // clear canvas
    const canvas = videoCanvas.value;
    const ctx = canvas.getContext("2d");
    if (ctx) {
      ctx.clearRect(0, 0, canvas.width, canvas.height);
    }
  } catch (err) {
    status.value = 'Error stopping YOLO'
  }
  toast.add({ 
    title: status.value.includes('Error') ? 'Warning' : 'Success', 
    description: status.value.includes('Error') ? 'Failed to stop YOLO.' : 'YOLO has been stopped successfully.', 
    color: status.value.includes('Error') ? 'warning' : 'error',
    class: 'border border-gray-200'
  })
}

const toggleLabels = () => {
  socket.value?.emit('toggle_labels', showLabels.value)
}

const toggleRoi = () => {
  socket.value?.emit('toggle_roi', showRoi.value)
}

</script>

<style scoped>
/* Cleaned-up styling */
</style>
