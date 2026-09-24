import { defineNuxtConfig } from 'nuxt/config'

export default defineNuxtConfig({
  compatibilityDate: '2024-11-01',
  devtools: { enabled: true },
  modules: [
    '@nuxt/ui',
    '@nuxt/icon',
    'nuxt-auth-sanctum',
    'nuxt-highcharts',
  ],
  css: ['~/assets/css/main.css'],
  ui: {
    colorMode: false,
  },
  vite: {
    optimizeDeps: {
      include: ['pusher-js', 'highcharts', '@vue/devtools-core', '@vue/devtools-kit'],
    },
  },

  vue: {  
    compilerOptions: {
      isCustomElement: (tag) => ['Placeholder'].includes(tag),
    },
  },
  sanctum: {
    baseUrl: 'https://api.sp.maylaban.online',
    redirect: {
      onLogin: '/vehiclelogs', 
    },
    mode: 'token',
    userStateKey: 'sanctum.user.identity',
  },

  


  // Exposing runtime config for public environment variables
  runtimeConfig: {
    public: {
      API_URL: process.env.API_URL,
      API_SECRET_KEY: process.env.API_SECRET_KEY,
      REVERB_APP_KEY: process.env.REVERB_APP_KEY,
      REVERB_HOST: process.env.REVERB_HOST,
      REVERB_PORT: process.env.REVERB_PORT,
      REVERB_SCHEME: process.env.REVERB_SCHEME,
    },
  },

  
})