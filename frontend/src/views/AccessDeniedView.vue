<template>
  <div class="min-h-screen flex items-center justify-center bg-[#F8FAFC] p-4">
    <div class="max-w-md w-full bg-white/80 backdrop-blur-md border border-slate-200/80 shadow-xs rounded-2xl p-8 text-center">
      <div class="mx-auto flex items-center justify-center h-16 w-16 rounded-full bg-rose-100 mb-6">
        <ShieldAlert class="h-8 w-8 text-rose-600" />
      </div>
      <h1 class="text-2xl font-bold text-slate-900 mb-2">403 Access Denied</h1>
      <h2 class="text-xl font-bold text-slate-900 mb-6" dir="rtl">غير مصرح لك بدخول هذه الصفحة</h2>
      <p class="text-slate-500 mb-8">
        You do not have the required permissions to view this page. If you believe this is a mistake, please contact the IT Helpdesk.
      </p>
      <button
        @click="goBack"
        class="inline-flex justify-center items-center gap-2 px-6 py-2.5 bg-[#365895] hover:bg-blue-800 text-white font-medium rounded-xl transition-colors cursor-pointer w-full"
      >
        <ArrowLeft class="w-5 h-5" />
        Return to Dashboard
      </button>
    </div>
  </div>
</template>

<script setup>
import { ShieldAlert, ArrowLeft } from 'lucide-vue-next'
import { useRouter } from 'vue-router'

const router = useRouter()
const goBack = () => {
  router.push('/')
}
</script>
