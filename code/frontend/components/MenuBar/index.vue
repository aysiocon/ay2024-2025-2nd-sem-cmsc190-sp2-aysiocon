<script setup>
import { ref } from 'vue'
import { useRouter, useRoute } from 'vue-router'
import { useSanctumAuth } from '#imports'
import Popup from '../popup.vue'

const { logout } = useSanctumAuth()
const router = useRouter()
const route = useRoute()

const showPopup = ref(false)

const items = ref([
  {
    title: 'Vehicle Logs',
    path: '/vehiclelogs',
    icon: 'i-lucide-car-front',
  },
  {
    title: 'Violation Logs',
    path: '/violationlogs',
    icon: 'i-lucide-car',
  },
  {
    title: 'Analytics',
    path: '/analytics',
    icon: 'i-lucide-chart-area',
  },
  {
    title: 'Logout',
    icon: 'i-lucide-log-out',
    isLogout: true,
  },
])

function handleLogout(item) {
  if (item.isLogout) {
    showPopup.value = true
  }
}
const runtimeConfig = useRuntimeConfig();


async function confirmLogout() {
  try {
    // Send POST /logout to Sanctum endpoint with credentials
      const res = await $fetch(`${runtimeConfig.public.API_URL}/api/logout`, {
        method: 'POST',
        credentials: 'include',
        headers: {
          'Authorization': `Bearer ${localStorage.getItem('sanctum_token')}`,
        }
      
    })

    if (res?.message === 'Token revoked') {
      // await logout({
      //   'Authorization': `Bearer ${localStorage.getItem('sanctum_token')}`,
      // }) // this clears local auth state
      router.push('/login')
    } else {
      console.error('Unexpected logout response', res)
    }
  } catch (error) {
    console.error('Error during logout', error)
  } finally {
    showPopup.value = false
  }
}
</script>

<template>
  <div class="px-4">
    <div class="flex gap-4 px-4 rounded-md">
      <NuxtLink
        :to="item.isLogout ? '' : item.path"
        @click.prevent="handleLogout(item)"
        v-for="(item, index) in items"
        :key="index"
        class="flex items-center gap-2 px-2 py-1 transition rounded-md cursor-pointer hover:bg-white hover:text-bg"
        :class="{
          'bg-white text-bg': route.path === item.path,
          'text-white': route.path !== item.path,
        }"
      >
        <Icon
          size="20"
          :name="item.icon"
          :color="route.path === item.path ? 'currentColor' : 'white'"
        />
        <span>{{ item.title }}</span>
      </NuxtLink>
    </div>
  </div>

 <Popup
  v-model:open="showPopup"
  title="Confirm Log out"
  subtitle="Are you sure you want to log out?"
  @confirm="confirmLogout"
/>
</template>
