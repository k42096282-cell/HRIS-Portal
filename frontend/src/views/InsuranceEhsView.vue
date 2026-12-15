<template>
  <div class="space-y-6">
    <div class="bg-white rounded-2xl border border-gray-200/80 shadow-xs p-6">
      <h1 class="text-2xl font-bold text-[#1E293B]">{{ $t('ehsInsurance.title') }}</h1>
      <p class="text-gray-500 mt-1">{{ $t('ehsInsurance.subtitle') }}</p>
    </div>
    
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
      <!-- Health Insurance Card -->
      <div class="bg-gradient-to-br from-[#365895] to-slate-800 rounded-2xl shadow-lg p-6 text-white relative overflow-hidden">
        <div class="absolute top-0 right-0 p-6 opacity-20 text-6xl">🏥</div>
        <h3 class="font-bold text-lg mb-6 opacity-90">{{ $t('ehsInsurance.healthInsurance') }}</h3>
        <div class="space-y-4">
          <div>
            <div class="text-xs opacity-70">{{ $t('ehsInsurance.policyNumber') }}</div>
            <div class="font-mono text-xl tracking-wider">BUPA-882-9910</div>
          </div>
          <div class="grid grid-cols-3 gap-4">
            <div>
              <div class="text-xs opacity-70">{{ $t('ehsInsurance.networkTier') }}</div>
              <div class="font-bold">VIP A+</div>
            </div>
            <div>
              <div class="text-xs opacity-70">{{ $t('ehsInsurance.bloodGroup') }}</div>
              <div class="font-bold">O+</div>
            </div>
            <div>
              <div class="text-xs opacity-70">{{ $t('ehsInsurance.dependents') }}</div>
              <div class="font-bold">2</div>
            </div>
          </div>
        </div>
      </div>
      
      <!-- EHS Reporting -->
      <div class="bg-white rounded-2xl border border-rose-200 shadow-xs p-6">
        <h3 class="font-bold text-rose-700 mb-4">{{ $t('ehsInsurance.reportIncident') }} ({{ $t('ehsInsurance.isoCompliance') }})</h3>
        <div class="space-y-4">
          <div>
            <label class="block text-sm text-gray-600 mb-1">{{ $t('ehsInsurance.incidentType') }}</label>
            <select class="w-full rounded-xl border-gray-300 focus:ring-rose-500">
              <option>{{ $t('ehsInsurance.nearMiss') }}</option>
              <option>{{ $t('ehsInsurance.injury') }}</option>
            </select>
          </div>
          <div>
            <label class="block text-sm text-gray-600 mb-1">{{ $t('ehsInsurance.severity') }}</label>
            <select class="w-full rounded-xl border-gray-300 focus:ring-rose-500">
              <option>Low</option>
              <option>Medium</option>
              <option>High</option>
            </select>
          </div>
          <button class="w-full bg-rose-600 text-white py-2 rounded-xl font-bold hover:bg-rose-700 transition">Submit Report</button>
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

onMounted(async () => {
  try {
    await apiClient.get('/ehs/insurance')
    await apiClient.get('/ehs/incidents')
  } catch(e){}
})

</script>