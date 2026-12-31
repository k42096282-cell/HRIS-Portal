<template>
  <div
    v-if="showBanner"
    class="fixed bottom-4 inset-x-4 sm:inset-x-auto sm:start-4 sm:max-w-sm z-50 bg-white border border-slate-200 rounded-2xl shadow-xl p-4 flex items-center gap-3"
  >
    <img src="/pwa-192x192.png" alt="The Bridge HRIS" class="w-11 h-11 rounded-xl border border-slate-100 flex-shrink-0 object-contain bg-white" />
    <div class="flex-1 min-w-0">
      <p class="text-xs font-bold text-slate-900 truncate">
        {{ locale === 'ar' ? 'تثبيت تطبيق The Bridge HRIS' : 'Install The Bridge HRIS' }}
      </p>
      <p class="text-[11px] text-slate-500 mt-0.5 leading-snug">
        {{ locale === 'ar' ? 'أضف التطبيق إلى الشاشة الرئيسية للوصول السريع.' : 'Add to your home screen for quick app access.' }}
      </p>
    </div>
    <div class="flex items-center gap-1.5 flex-shrink-0">
      <button
        @click="installApp"
        class="px-3 py-1.5 bg-[#365895] hover:bg-[#2b406e] text-white text-[11px] font-bold rounded-lg transition cursor-pointer"
      >
        {{ locale === 'ar' ? 'تثبيت' : 'Install' }}
      </button>
      <button
        @click="dismiss"
        class="p-1.5 text-slate-400 hover:text-slate-600 rounded-lg transition cursor-pointer"
        :aria-label="locale === 'ar' ? 'إغلاق' : 'Dismiss'"
      >
        <X class="w-4 h-4" />
      </button>
    </div>
  </div>
</template>

<script setup>
import { ref, onMounted, onUnmounted } from 'vue'
import { useI18n } from 'vue-i18n'
import { X } from 'lucide-vue-next'

const { locale } = useI18n()
const deferredPrompt = ref(null)
const showBanner = ref(false)

const handleBeforeInstall = (e) => {
  e.preventDefault()
  if (localStorage.getItem('thebridge_pwa_dismissed') === '1') return
  deferredPrompt.value = e
  showBanner.value = true
}

const handleAppInstalled = () => {
  showBanner.value = false
  deferredPrompt.value = null
}

const installApp = async () => {
  if (!deferredPrompt.value) return
  deferredPrompt.value.prompt()
  await deferredPrompt.value.userChoice
  deferredPrompt.value = null
  showBanner.value = false
}

const dismiss = () => {
  showBanner.value = false
  localStorage.setItem('thebridge_pwa_dismissed', '1')
}

onMounted(() => {
  window.addEventListener('beforeinstallprompt', handleBeforeInstall)
  window.addEventListener('appinstalled', handleAppInstalled)
})

onUnmounted(() => {
  window.removeEventListener('beforeinstallprompt', handleBeforeInstall)
  window.removeEventListener('appinstalled', handleAppInstalled)
})
</script>
