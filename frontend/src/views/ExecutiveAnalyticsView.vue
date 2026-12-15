<template>
  <div class="space-y-6">
    <div class="bg-white rounded-2xl border border-gray-200/80 shadow-xs p-6 flex justify-between items-center">
      <div>
        <h1 class="text-2xl font-bold text-[#1E293B]">{{ $t('analytics.title') }}</h1>
        <p class="text-gray-500 mt-1">{{ $t('analytics.subtitle') }}</p>
      </div>
      <button class="bg-gray-100 text-gray-700 border border-gray-200 px-4 py-2 rounded-xl font-semibold text-sm">{{ $t('analytics.exportReport') }}</button>
    </div>
    
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
      <div class="bg-white p-5 rounded-2xl border border-gray-200 shadow-sm">
        <div class="text-gray-500 text-sm font-medium mb-1">{{ $t('analytics.headcount') }}</div>
        <div class="text-2xl font-bold text-gray-900">1,245</div>
        <div class="text-xs text-emerald-600 font-bold mt-2">↑ +5% YTD</div>
      </div>
      <div class="bg-white p-5 rounded-2xl border border-gray-200 shadow-sm">
        <div class="text-gray-500 text-sm font-medium mb-1">{{ $t('analytics.payrollBurn') }}</div>
        <div class="text-2xl font-bold text-gray-900">14.2M SAR</div>
      </div>
      <div class="bg-white p-5 rounded-2xl border border-gray-200 shadow-sm">
        <div class="text-gray-500 text-sm font-medium mb-1">{{ $t('analytics.turnoverRate') }}</div>
        <div class="text-2xl font-bold text-gray-900">8.4%</div>
        <div class="text-xs text-rose-600 font-bold mt-2">↓ -1.2% YoY</div>
      </div>
      <div class="bg-white p-5 rounded-2xl border border-gray-200 shadow-sm">
        <div class="text-gray-500 text-sm font-medium mb-1">{{ $t('analytics.punctualityScore') }}</div>
        <div class="text-2xl font-bold text-gray-900">94/100</div>
      </div>
    </div>
    
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
      <div class="bg-white rounded-2xl border border-gray-200 p-6 shadow-sm">
        <h3 class="font-bold text-gray-700 mb-6">{{ $t('analytics.subsidiaryBreakdown') }}</h3>
        <!-- Pseudo Chart -->
        <div class="space-y-4">
          <div>
            <div class="flex justify-between text-xs font-bold mb-1">
              <span>Bridge Logistics</span>
              <span>45%</span>
            </div>
            <div class="h-4 bg-gray-100 rounded overflow-hidden"><div class="h-full bg-blue-500 w-[45%]"></div></div>
          </div>
          <div>
            <div class="flex justify-between text-xs font-bold mb-1">
              <span>Bridge Real Estate</span>
              <span>30%</span>
            </div>
            <div class="h-4 bg-gray-100 rounded overflow-hidden"><div class="h-full bg-indigo-500 w-[30%]"></div></div>
          </div>
          <div>
            <div class="flex justify-between text-xs font-bold mb-1">
              <span>Bridge Tech</span>
              <span>25%</span>
            </div>
            <div class="h-4 bg-gray-100 rounded overflow-hidden"><div class="h-full bg-cyan-500 w-[25%]"></div></div>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>
<script setup>


import { ref, onMounted } from 'vue'
import apiClient from '@/services/api'
import { useToast } from '@/composables/useToast'
import { useI18n } from 'vue-i18n'
import { useAuthStore } from '@/stores/auth'

const { showSuccess, showError } = useToast()
const { t } = useI18n()
const authStore = useAuthStore()
const isLoading = ref(false)

const analytics = ref(null)

const fetchAnalytics = async () => {
  try {
    const res = await apiClient.get('/analytics/executive')
    analytics.value = res.data
  } catch(e) {}
}

const exportCSV = () => {
  showSuccess('Exporting CSV...')
  // window.open(...)
}

onMounted(() => fetchAnalytics())

</script>