<template>
  <Toast />
  <router-view />
  <!-- Floating AI Employee Assistant (shown for logged-in non-super-admin) -->
  <FloatingAiBot v-if="authStore.isAuthenticated && !authStore.isSuperAdmin" />
  <!-- Android / Browser PWA Install Prompt -->
  <InstallPwaPrompt />
</template>

<script setup>
import { onMounted } from 'vue'
import Toast from 'primevue/toast'
import { useAppStore } from '@/stores/app'
import { useAuthStore } from '@/stores/auth'
import FloatingAiBot from '@/components/FloatingAiBot.vue'
import InstallPwaPrompt from '@/components/InstallPwaPrompt.vue'

const appStore = useAppStore()
const authStore = useAuthStore()

onMounted(() => {
  appStore.initLocale()
})
</script>
