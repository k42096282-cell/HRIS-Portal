<template>
  <div class="space-y-6">
    <!-- Header -->
    <div class="bg-gradient-to-r from-amber-600 via-amber-700 to-yellow-600 rounded-3xl p-6 text-white shadow-xl flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
      <div class="flex items-center gap-4">
        <div class="w-12 h-12 rounded-2xl bg-white/20 border border-white/30 flex items-center justify-center font-bold">
          <Heart class="w-6 h-6 text-white" />
        </div>
        <div>
          <h1 class="text-xl font-bold tracking-tight">{{ $t('adminKudos.title') }}</h1>
          <p class="text-xs text-amber-100 mt-1">
            {{ $t('adminKudos.subtitle') }}
          </p>
        </div>
      </div>

      <button
        @click="convertMonthlyRoutine"
        :disabled="converting"
        class="px-5 py-2.5 rounded-xl bg-slate-900 hover:bg-slate-800 text-white font-bold text-xs shadow-md transition cursor-pointer flex items-center gap-1.5 disabled:opacity-50"
      >
        <Sparkles class="w-4 h-4 text-amber-400" />
        <span>{{ converting ? $t('adminKudos.executing') : $t('adminKudos.executeRoutine') }}</span>
      </button>
    </div>

    <!-- General Config & Categories Settings -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
      <!-- General Config -->
      <div class="bg-white rounded-3xl border border-slate-200/80 p-6 space-y-4 shadow-xs">
        <h3 class="font-bold text-sm text-slate-900 pb-2 border-b border-slate-100 flex items-center gap-2">
          <Sliders class="w-4 h-4 text-amber-600" />
          <span>{{ $t('adminKudos.generalSettings') }}</span>
        </h3>

        <div class="space-y-3 text-xs">
          <div>
            <label class="block font-bold text-slate-700 mb-1">{{ $t('adminKudos.monthlyBudget') }}</label>
            <input
              v-model.number="settings.general_config.monthly_engagement_budget"
              type="number"
              class="w-full px-3 py-2 rounded-xl border border-slate-300 font-mono"
            />
          </div>
          <div>
            <label class="block font-bold text-slate-700 mb-1">{{ $t('adminKudos.pointsPerLike') }}</label>
            <input
              v-model.number="settings.general_config.points_per_like"
              type="number"
              class="w-full px-3 py-2 rounded-xl border border-slate-300 font-mono"
            />
          </div>
        </div>

        <button
          @click="saveSettings"
          :disabled="saving"
          class="w-full py-2.5 bg-amber-600 hover:bg-amber-700 text-white font-bold text-xs rounded-xl shadow-xs transition cursor-pointer disabled:opacity-50"
        >
          {{ saving ? $t('adminKudos.saving') : $t('adminKudos.saveConfig') }}
        </button>
      </div>

      <!-- Categories & Allowed Roles -->
      <div class="bg-white rounded-3xl border border-slate-200/80 p-6 space-y-4 shadow-xs">
        <h3 class="font-bold text-sm text-slate-900 pb-2 border-b border-slate-100 flex items-center gap-2">
          <Shield class="w-4 h-4 text-indigo-600" />
          <span>{{ $t('adminKudos.cardsManagement') }}</span>
        </h3>

        <div class="space-y-3 max-h-80 overflow-y-auto">
          <div
            v-for="(cat, key) in settings.post_categories"
            :key="key"
            class="p-3 bg-slate-50 rounded-2xl border border-slate-200/70 text-xs flex justify-between items-center"
          >
            <div>
              <strong class="text-slate-800 block">{{ locale === 'ar' ? (cat.name_ar || key) : (cat.name_en || key) }} ({{ key }})</strong>
              <span class="text-slate-400 text-[10px]">Points: {{ cat.points }} pts &bull; RBAC: {{ cat.allowed_roles?.join(', ') }}</span>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, reactive, onMounted } from 'vue'
import { useI18n } from 'vue-i18n'
import apiClient from '@/services/api'
import { useToast } from '@/composables/useToast'
import { Heart, Sparkles, Sliders, Shield } from 'lucide-vue-next'

const { t, locale } = useI18n()
const { showSuccess, showError } = useToast()
const saving = ref(false)
const converting = ref(false)

const settings = reactive({
  general_config: { monthly_engagement_budget: 50, points_per_like: 4 },
  post_categories: {},
  award_tiers: {},
})

const fetchSettings = async () => {
  try {
    const res = await apiClient.get('/kudos/admin/settings')
    settings.general_config = res.data.general_config || settings.general_config
    settings.post_categories = res.data.post_categories || {}
    settings.award_tiers = res.data.award_tiers || {}
  } catch (err) {
    console.error(err)
  }
}

const saveSettings = async () => {
  saving.value = true
  try {
    await apiClient.post('/kudos/admin/settings', settings)
    showSuccess('تم حفظ إعدادات جدار التقدير بنجاح!')
  } catch (err) {
    showError('فشل حفظ الإعدادات.')
  } finally {
    saving.value = false
  }
}

const convertMonthlyRoutine = async () => {
  converting.value = true
  try {
    await apiClient.post('/kudos/admin/convert-engagement')
    showSuccess('تم تنفيذ الترحيل وتجديد أرصدة الشهر الجديد بنجاح!')
  } catch (err) {
    showError('تعذر تنفيذ الترحيل.')
  } finally {
    converting.value = false
  }
}

onMounted(() => fetchSettings())
</script>
