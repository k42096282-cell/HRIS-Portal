<template>
  <div class="space-y-6">
    <!-- Header -->
    <div class="bg-white rounded-3xl border border-slate-200/80 shadow-xs p-6 flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
      <div class="flex items-center gap-3.5">
        <div class="w-12 h-12 rounded-2xl bg-gradient-to-tr from-purple-600 to-indigo-600 text-white flex items-center justify-center font-bold shadow-xs">
          <FileBarChart class="w-6 h-6" />
        </div>
        <div>
          <div class="flex items-center gap-2 flex-wrap">
            <h1 class="text-xl font-bold text-slate-900">{{ $t('reports.centerTitle') }}</h1>
            <span class="text-[10px] px-2.5 py-0.5 rounded-full font-bold bg-purple-50 text-purple-800 border border-purple-200">
              {{ $t('reports.multiFormatBadge') }}
            </span>
          </div>
          <p class="text-slate-500 text-xs mt-1">
            {{ $t('reports.centerSubtitle') }}
          </p>
        </div>
      </div>
    </div>

    <!-- Modules Grid for Export -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
      <div
        v-for="m in modules"
        :key="m.key"
        class="bg-white rounded-3xl border border-slate-200/80 p-5 shadow-xs hover:shadow-md transition flex flex-col justify-between"
      >
        <div>
          <h3 class="font-bold text-slate-900 text-sm mb-1">{{ locale === 'ar' ? m.name_ar : m.name_en }}</h3>
          <p class="text-[11px] text-slate-500 mb-4">{{ locale === 'ar' ? m.name_en : m.name_ar }}</p>
        </div>

        <div class="space-y-2 pt-3 border-t border-slate-100">
          <button
            @click="exportReport(m.key, 'excel')"
            class="w-full py-2 px-3 bg-emerald-50 hover:bg-emerald-100 text-emerald-800 font-bold rounded-xl text-xs flex items-center justify-center gap-1.5 transition cursor-pointer"
          >
            <FileSpreadsheet class="w-3.5 h-3.5" />
            <span>{{ $t('reports.excelFormat') }}</span>
          </button>
          <button
            @click="exportReport(m.key, 'pdf')"
            class="w-full py-2 px-3 bg-rose-50 hover:bg-rose-100 text-rose-800 font-bold rounded-xl text-xs flex items-center justify-center gap-1.5 transition cursor-pointer"
          >
            <FileBarChart class="w-3.5 h-3.5" />
            <span>Export PDF Report</span>
          </button>
          <button
            @click="exportReport(m.key, 'power_bi_json')"
            class="w-full py-2 px-3 bg-amber-50 hover:bg-amber-100 text-amber-800 font-bold rounded-xl text-xs flex items-center justify-center gap-1.5 transition cursor-pointer"
          >
            <Database class="w-3.5 h-3.5" />
            <span>{{ $t('reports.powerBiFormat') }}</span>
          </button>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import { useI18n } from 'vue-i18n'
import apiClient from '@/services/api'
import { useToast } from '@/composables/useToast'
import { FileBarChart, FileSpreadsheet, Database } from 'lucide-vue-next'

const { t, locale } = useI18n()
const { showSuccess, showError } = useToast()
const modules = ref([])

const fetchModules = async () => {
  try {
    const res = await apiClient.get('/reports')
    modules.value = res.data.modules || []
  } catch (err) {
    console.error(err)
  }
}

const exportReport = async (moduleKey, format) => {
  try {
    if (format === 'pdf') {
      const res = await apiClient.get(`/reports/export?module=${moduleKey}&format=pdf`, { responseType: 'text' })
      const win = window.open('', '_blank')
      if (win) {
        win.document.write(res.data)
        win.document.close()
      }
      showSuccess(t('reports.exportSuccess', { module: moduleKey }))
      return
    }
    const res = await apiClient.get(`/reports/export?module=${moduleKey}&format=${format}`, { responseType: 'blob' })
    const ext = format === 'power_bi_json' ? 'json' : 'csv'
    const blobUrl = window.URL.createObjectURL(new Blob([res.data]))
    const link = document.createElement('a')
    link.href = blobUrl
    link.setAttribute('download', `TheBridge_Report_${moduleKey}.${ext}`)
    document.body.appendChild(link)
    link.click()
    link.remove()
    window.URL.revokeObjectURL(blobUrl)
    showSuccess(t('reports.exportSuccess', { module: moduleKey }))
  } catch (err) {
    showError(err.response?.data?.error || 'فشل تصدير التقرير. تأكد من صلاحياتك.')
  }
}

onMounted(() => fetchModules())
</script>
