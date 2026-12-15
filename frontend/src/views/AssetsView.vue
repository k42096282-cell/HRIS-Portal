<template>
  <div class="space-y-6">
    <div class="bg-white rounded-2xl border border-gray-200/80 shadow-xs p-6 flex justify-between items-center">
      <div>
        <h1 class="text-2xl font-bold text-[#1E293B]">{{ $t('assets.title') }}</h1>
        <p class="text-gray-500 mt-1">{{ $t('assets.subtitle') }}</p>
      </div>
      <button class="bg-[#365895] text-white px-4 py-2 rounded-xl font-semibold" @click="requestAsset" :disabled="isLoading">{{ $t('assets.requestNew') }}</button>
    </div>
    
    <div class="bg-white rounded-2xl border border-gray-200/80 shadow-xs overflow-hidden">
      <div class="p-4 border-b border-gray-200/80 bg-gray-50/50">
        <h3 class="font-bold text-gray-700">{{ $t('assets.myAssets') }}</h3>
      </div>
      <table class="w-full text-left text-sm text-gray-600">
        <thead class="bg-gray-50 text-xs uppercase text-gray-500 border-b border-gray-200/80">
          <tr>
            <th class="px-6 py-4">{{ $t('assets.assetCode') }}</th>
            <th class="px-6 py-4">{{ $t('assets.category') }}</th>
            <th class="px-6 py-4">{{ $t('assets.serialNumber') }}</th>
            <th class="px-6 py-4">{{ $t('assets.assignedDate') }}</th>
            <th class="px-6 py-4">{{ $t('assets.status') }}</th>
            <th class="px-6 py-4 text-right">{{ $t('assets.returnAsset') }}</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-gray-100">
          <tr>
            <td class="px-6 py-4 font-medium">AST-2026-041</td>
            <td class="px-6 py-4">Laptop</td>
            <td class="px-6 py-4">MBP-14-M2-992</td>
            <td class="px-6 py-4">2026-01-15</td>
            <td class="px-6 py-4">
              <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-semibold bg-emerald-100 text-emerald-700">Assigned</span>
            </td>
            <td class="px-6 py-4 text-right">
              <button @click="returnAsset(1)" :disabled="isLoading" class="text-sm font-semibold text-rose-600 hover:text-rose-700 disabled:opacity-50">
                {{ $t('assets.returnAsset') }}
              </button>
            </td>
          </tr>
        </tbody>
      </table>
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

const assets = ref([])

const fetchAssets = async () => {
  try {
    const res = await apiClient.get('/assets')
    assets.value = res.data || []
  } catch(e) {}
}

const requestAsset = async () => {
  isLoading.value = true
  try {
    await apiClient.post('/assets', { type: 'laptop' })
    showSuccess('Asset requested')
    fetchAssets()
  } catch(e) {
    showError('Error requesting asset')
  } finally {
    isLoading.value = false
  }
}

const returnAsset = async (id) => {
  isLoading.value = true
  try {
    await apiClient.patch(`/assets/${id}`, { status: 'returned' })
    showSuccess('Asset returned')
    fetchAssets()
  } catch(e) {
    showError('Error returning asset')
  } finally {
    isLoading.value = false
  }
}

onMounted(() => fetchAssets())

</script>