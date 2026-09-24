<script setup lang="ts">
import z from 'zod'

import type { FormSubmitEvent } from '@nuxt/ui'
import { useRouter } from 'vue-router';  // Import the useRouter composable


definePageMeta({
  layout: false, 
  
});


const router = useRouter();  // Initialize the router

const { login } = useSanctumAuth();

const submitting = ref(false);

const runtimeConfig = useRuntimeConfig();


const schema = z.object({
  email: z.string().email('Invalid email'),
  password: z.string().min(8, 'Must be at least 8 characters')
})

type Schema = z.output<typeof schema>

const state = reactive<Partial<Schema>>({
  email: '',
  password: ''
})

const toast = useToast()
async function onSubmit(event: FormSubmitEvent<Schema>) {
  toast.add({ title: 'Success', description: 'The form has been submitted.', color: 'success' })
  submitting.value = true;
  
  // Ensure CSRF token is set first
  // await $fetch(`${runtimeConfig.public.API_URL}/sanctum/csrf-cookie`, {
  //     credentials: 'include' 
  //   });
 
  try {
  // Make request to the diffLogin endpoint
    // const response = await $fetch<{ token?: string }>(`${runtimeConfig.public.API_URL}/api/diff/login`, {
    //   method: 'POST',
    //   body: {
    //     email: event.data.email,
    //     password: event.data.password,
    //     device_name: 'web',
    //   },
    //   credentials: 'include',  // Ensure cookies are sent along for Sanctum
    // });

    const response = await login({
       email: event.data.email,
        password: event.data.password,
        device_name: 'web',
    })

    // If the response contains the token, store it and handle login
     if (response.token) {
      // Store the token in the client's localStorage or state
      localStorage.setItem('sanctum_token', response.token);

      // If you need the user to be logged in, you can fetch their user data and set it in your store
      // const user = await $fetch(`${runtimeConfig.public.API_URL}/api/user`, {
      //   headers: { Authorization: `Bearer ${response.token}` },
      // });

      // After successful login, redirect to the target page
      // router.push('/vehiclelogs');  // Use router.push for navigation
    } else {
      throw new Error('Failed to get token');
    }

  } catch (error) {
    console.error('Login failed:', error);
    toast.add({ title: 'Login failed', description: 'Invalid credentials or server error', color: 'error' });
  } finally {
    submitting.value = false;
  }
}

</script>

<template>
    <div class="flex flex-col justify-center items-center h-screen bg-[url(/assets/sp_bg.jpg)] bg-cover bg-center">
      <div class="bg-[#F4EFEF]/80  rounded-xl w-1/2 h-1/2 p-8 flex flex-col justify-center items-center">
        <UForm :schema="schema" :state="state" class="space-y-4 w-2/3" @submit.prevent="onSubmit">
          <UFormField label="Email" name="email" class="h-18">
            <UInput v-model="state.email" icon="i-lucide-mail" class="bg-white w-full" size="xl" />
          </UFormField>
      
          <UFormField label="Password" name="password" class="h-18">
            <UInput v-model="state.password" type="password" icon="i-lucide-lock" class="bg-white w-full" size="xl" />
          </UFormField>
      
          <UButton type="submit" class="w-full flex justify-center items-center cursor-pointer" size="xl" :disabled="submitting">
            {{ submitting ? "Submitting" : "Submit"  }}
          </UButton>
        </UForm>
      </div>
    </div>
</template>