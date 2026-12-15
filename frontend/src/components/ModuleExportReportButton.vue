<template>
  <div class="relative inline-block text-left" ref="dropdownRef">
    <button
      type="button"
      @click="isOpen = !isOpen"
      :disabled="loading"
      class="inline-flex items-center gap-2 px-3 py-1.5 text-xs font-bold rounded-xl transition shadow-xs border cursor-pointer"
      :class="customClass || 'bg-white hover:bg-slate-50 text-slate-700 border-slate-300'"
    >
      <FileSpreadsheet class="w-3.5 h-3.5 text-emerald-600" />
      <span>{{ buttonLabel || $t('reports.exportReport') }}</span>
      <ChevronDown class="w-3 h-3 text-slate-400" />
    </button>

    <div
      v-if="isOpen"
      class="absolute left-0 rtl:left-auto rtl:right-0 mt-2 w-56 rounded-2xl bg-white shadow-xl ring-1 ring-black/5 border border-slate-100 z-50 py-1.5 focus:outline-hidden"
    >
      <div class="px-3 py-1.5 border-b border-slate-100">
        <p class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">{{ $t('reports.selectFormat') }}</p>
      </div>

      <button
        @click="triggerExport('excel')"
        class="w-full text-start flex items-center gap-2.5 px-3 py-2 text-xs font-medium text-slate-700 hover:bg-emerald-50 hover:text-emerald-800 transition cursor-pointer"
      >
        <FileSpreadsheet class="w-4 h-4 text-emerald-600 shrink-0" />
        <div>
          <p class="font-bold">{{ $t('reports.excelFormat') }}</p>
          <p class="text-[10px] text-slate-400">{{ $t('reports.excelFormatDesc') }}</p>
        </div>
      </button>

      <button
        @click="triggerExport('power_bi_json')"
        class="w-full text-start flex items-center gap-2.5 px-3 py-2 text-xs font-medium text-slate-700 hover:bg-amber-50 hover:text-amber-800 transition cursor-pointer"
      >
        <Database class="w-4 h-4 text-amber-600 shrink-0" />
        <div>
          <p class="font-bold">{{ $t('reports.powerBiFormat') }}</p>
          <p class="text-[10px] text-slate-400">{{ $t('reports.powerBiFormatDesc') }}</p>
        </div>
      </button>
    </div>
  </div>
</template>

<script setup>
import { ref, onMounted, onUnmounted } from 'vue'
import { useI18n } from 'vue-i18n'
import { useToast } from '@/composables/useToast'
import apiClient from '@/services/api'
import { FileSpreadsheet, Database, ChevronDown } from 'lucide-vue-next'

const props = defineProps({
  module: {
    type: String,
    required: true,
  },
  buttonLabel: {
    type: String,
    default: '',
  },
  customClass: {
    type: String,
    default: '',
  }
})

const { t } = useI18n()
const { showSuccess, showError } = useToast()
const isOpen = ref(false)
const loading = ref(false)
const dropdownRef = ref(null)

const triggerExport = async (format) => {
  isOpen.value = false
  loading.value = true

  try {
    const token = localStorage.getItem('thebridge_token')
    const response = await apiClient.get(`/reports/export?module=${props.module}&format=${format}`, {
      responseType: format === 'power_bi_json' ? 'json' : 'blob',
    })

    if (format === 'power_bi_json') {
      const dataStr = 'data:text/json;charset=utf-8,' + encodeURIComponent(JSON.stringify(response.data, null, 2))
      const downloadAnchor = document.createElement('a')
      downloadAnchor.setAttribute('href', dataStr)
      downloadAnchor.setAttribute('download', `TheBridge_${props.module}_dataset.json`)
      document.body.appendChild(downloadAnchor)
      downloadAnchor.click()
      downloadAnchor.remove()
    } else {
      const blob = new Blob([response.data], { type: 'text/csv;charset=utf-8;' })
      const url = window.URL.createObjectURL(blob)
      const link = document.createElement('a')
      link.href = url
      link.setAttribute('download', `TheBridge_${props.module}_${new Date().toISOString().slice(0, 10)}.csv`)
      document.body.appendChild(link)
      link.click()
      link.remove()
      window.URL.revokeObjectURL(url)
    }

    showSuccess(t('reports.exportSuccess', { module: props.module }))
  } catch (err) {
    console.error('Export error:', err)
    showError(t('reports.exportError'))
  } finally {
    loading.value = false
  }
}

const handleClickOutside = (e) => {
  if (dropdownRef.value && !dropdownRef.value.contains(e.target)) {
    isOpen.value = false
  }
}

onMounted(() => {
  document.addEventListener('click', handleClickOutside)
})

onUnmounted(() => {
  document.removeEventListener('click', handleClickOutside)
})
</script>
