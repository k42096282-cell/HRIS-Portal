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
            التحكم الكامل بالفئات، الجوائز، الصرف، عدد النقاط، والترحيل الشهري لمنصة جدار تقدير.
          </p>
        </div>
      </div>

      <div class="flex items-center gap-2 flex-wrap">
        <button
          @click="saveSettings"
          :disabled="saving"
          class="px-5 py-2.5 rounded-xl bg-white text-amber-800 hover:bg-amber-50 font-bold text-xs shadow-md transition cursor-pointer disabled:opacity-50"
        >
          {{ saving ? $t('adminKudos.saving') : 'حفظ كل التغييرات' }}
        </button>
        <button
          @click="convertMonthlyRoutine"
          :disabled="converting"
          class="px-5 py-2.5 rounded-xl bg-slate-900 hover:bg-slate-800 text-white font-bold text-xs shadow-md transition cursor-pointer flex items-center gap-1.5 disabled:opacity-50"
        >
          <Sparkles class="w-4 h-4 text-amber-400" />
          <span>{{ converting ? $t('adminKudos.executing') : $t('adminKudos.executeRoutine') }}</span>
        </button>
      </div>
    </div>

    <!-- General Config & Points -->
    <div class="bg-white rounded-3xl border border-slate-200/80 p-6 space-y-4 shadow-xs">
      <h3 class="font-bold text-sm text-slate-900 pb-2 border-b border-slate-100 flex items-center gap-2">
        <Sliders class="w-4 h-4 text-amber-600" />
        <span>إعدادات النقاط والصرف العامة</span>
      </h3>

      <div class="grid grid-cols-1 md:grid-cols-4 gap-4 text-xs">
        <div>
          <label class="block font-bold text-slate-700 mb-1">الميزانية الشهرية للموظف (نقاط)</label>
          <input v-model.number="settings.general_config.monthly_engagement_budget" type="number" min="0" class="w-full px-3 py-2 rounded-xl border border-slate-300 font-mono" />
        </div>
        <div>
          <label class="block font-bold text-slate-700 mb-1">نقاط الإعجاب الواحد (Like)</label>
          <input v-model.number="settings.general_config.points_per_like" type="number" min="0" class="w-full px-3 py-2 rounded-xl border border-slate-300 font-mono" />
        </div>
        <div>
          <label class="block font-bold text-slate-700 mb-1">الحد الأدنى للاستبدال / الصرف (نقاط)</label>
          <input v-model.number="settings.general_config.min_redemption_points" type="number" min="0" class="w-full px-3 py-2 rounded-xl border border-slate-300 font-mono" />
        </div>
        <div>
          <label class="block font-bold text-slate-700 mb-1">قيمة النقطة الواحدة عند الصرف</label>
          <input v-model.number="settings.general_config.point_cash_value" type="number" min="0" step="0.01" class="w-full px-3 py-2 rounded-xl border border-slate-300 font-mono" />
        </div>
      </div>
    </div>

    <!-- Categories & Award Tiers -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
      <!-- Categories Management -->
      <div class="bg-white rounded-3xl border border-slate-200/80 p-6 space-y-4 shadow-xs">
        <div class="flex items-center justify-between pb-2 border-b border-slate-100">
          <h3 class="font-bold text-sm text-slate-900 flex items-center gap-2">
            <Shield class="w-4 h-4 text-indigo-600" />
            <span>إدارة الفئات وعدد النقاط</span>
          </h3>
          <button @click="addCategory" class="text-xs font-bold text-indigo-600 hover:underline cursor-pointer">+ إضافة فئة</button>
        </div>

        <div class="space-y-3 max-h-96 overflow-y-auto">
          <div
            v-for="(cat, key) in settings.post_categories"
            :key="key"
            class="p-3 bg-slate-50 rounded-2xl border border-slate-200/70 text-xs space-y-2"
          >
            <div class="flex justify-between items-center">
              <strong class="text-slate-800 font-mono">{{ key }}</strong>
              <button @click="removeCategory(key)" class="text-rose-600 hover:underline text-[11px] font-bold cursor-pointer">حذف</button>
            </div>
            <div class="grid grid-cols-3 gap-2">
              <input v-model="cat.name_ar" placeholder="الاسم بالعربية" class="px-2.5 py-1.5 rounded-lg border border-slate-300 bg-white" />
              <input v-model="cat.name_en" placeholder="English Name" class="px-2.5 py-1.5 rounded-lg border border-slate-300 bg-white" />
              <input v-model.number="cat.points" type="number" min="0" placeholder="النقاط" class="px-2.5 py-1.5 rounded-lg border border-slate-300 bg-white font-mono" />
            </div>
            <div>
              <label class="text-[10px] text-slate-500 font-bold">الأدوار المسموح لها بالنشر (مفصولة بفاصلة: employee, all)</label>
              <input
                :value="(cat.allowed_roles || []).join(', ')"
                @input="cat.allowed_roles = $event.target.value.split(',').map(s => s.trim()).filter(Boolean)"
                class="w-full mt-0.5 px-2.5 py-1 rounded-lg border border-slate-300 bg-white font-mono text-[11px]"
              />
            </div>
          </div>
          <p v-if="!Object.keys(settings.post_categories).length" class="text-xs text-slate-400 text-center py-4">لا توجد فئات بعد.</p>
        </div>
      </div>

      <!-- Award Tiers / Rewards Management -->
      <div class="bg-white rounded-3xl border border-slate-200/80 p-6 space-y-4 shadow-xs">
        <div class="flex items-center justify-between pb-2 border-b border-slate-100">
          <h3 class="font-bold text-sm text-slate-900 flex items-center gap-2">
            <Award class="w-4 h-4 text-amber-600" />
            <span>إدارة الجوائز وقواعد الصرف</span>
          </h3>
          <button @click="addTier" class="text-xs font-bold text-amber-600 hover:underline cursor-pointer">+ إضافة جائزة</button>
        </div>

        <div class="space-y-3 max-h-96 overflow-y-auto">
          <div
            v-for="(tier, key) in settings.award_tiers"
            :key="key"
            class="p-3 bg-slate-50 rounded-2xl border border-slate-200/70 text-xs space-y-2"
          >
            <div class="flex justify-between items-center">
              <strong class="text-slate-800 font-mono">{{ key }}</strong>
              <button @click="removeTier(key)" class="text-rose-600 hover:underline text-[11px] font-bold cursor-pointer">حذف</button>
            </div>
            <div class="grid grid-cols-3 gap-2">
              <input v-model="tier.name_ar" placeholder="اسم الجائزة" class="px-2.5 py-1.5 rounded-lg border border-slate-300 bg-white" />
              <input v-model.number="tier.required_points" type="number" min="0" placeholder="النقاط المطلوبة" class="px-2.5 py-1.5 rounded-lg border border-slate-300 bg-white font-mono" />
              <input v-model.number="tier.reward_value" type="number" min="0" placeholder="قيمة الصرف" class="px-2.5 py-1.5 rounded-lg border border-slate-300 bg-white font-mono" />
            </div>
          </div>
          <p v-if="!Object.keys(settings.award_tiers).length" class="text-xs text-slate-400 text-center py-4">لا توجد جوائز مضافة بعد.</p>
        </div>
      </div>
    </div>

    <!-- Individual Employee Points Control -->
    <div class="bg-white rounded-3xl border border-slate-200/80 p-6 space-y-4 shadow-xs">
      <h3 class="font-bold text-sm text-slate-900 pb-2 border-b border-slate-100">
        التحكم برصيد النقاط والفئات المسموحة لكل موظف على حدة
      </h3>
      <div class="overflow-x-auto">
        <table class="w-full text-xs text-start">
          <thead class="bg-slate-50 text-slate-500 border-b border-slate-200">
            <tr>
              <th class="p-2.5 text-start">الموظف</th>
              <th class="p-2.5 text-start">الرقم الوظيفي</th>
              <th class="p-2.5 text-start">رصيد النقاط</th>
              <th class="p-2.5 text-start">الفئات المسموحة لهذا الموظف</th>
              <th class="p-2.5 text-end">حفظ</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-100">
            <tr v-for="u in users" :key="u.id">
              <td class="p-2.5 font-bold text-slate-800 whitespace-nowrap">{{ u.name }}</td>
              <td class="p-2.5 font-mono text-slate-500 whitespace-nowrap">{{ u.employee_id }}</td>
              <td class="p-2.5">
                <input v-model.number="u.engagement_points_balance" type="number" min="0" class="w-24 px-2 py-1 rounded-lg border border-slate-300 font-mono" />
              </td>
              <td class="p-2.5">
                <div class="flex flex-wrap gap-1.5">
                  <label
                    v-for="(cat, catKey) in settings.post_categories"
                    :key="catKey"
                    class="inline-flex items-center gap-1 px-2 py-1 rounded-lg border text-[11px] cursor-pointer"
                    :class="(u.allowed_categories || []).includes(catKey) ? 'bg-indigo-50 border-indigo-300 text-indigo-800 font-bold' : 'bg-slate-50 border-slate-200 text-slate-600'"
                  >
                    <input
                      type="checkbox"
                      :checked="(u.allowed_categories || []).includes(catKey)"
                      @change="toggleUserCategory(u, catKey)"
                      class="rounded border-slate-300"
                    />
                    <span>{{ cat.name_ar || catKey }}</span>
                  </label>
                </div>
              </td>
              <td class="p-2.5 text-end">
                <button @click="saveUserPoints(u)" class="px-3 py-1 bg-[#365895] hover:bg-blue-800 text-white rounded-lg font-bold cursor-pointer">حفظ</button>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>

    <!-- All Kudos Posts & Operations Log -->
    <div class="bg-white rounded-3xl border border-slate-200/80 p-6 space-y-4 shadow-xs">
      <h3 class="font-bold text-sm text-slate-900 pb-2 border-b border-slate-100">
        سجل جميع المنشورات والعمليات (تعديل / حذف)
      </h3>
      <div class="overflow-x-auto">
        <table class="w-full text-xs text-start">
          <thead class="bg-slate-50 text-slate-500 border-b border-slate-200">
            <tr>
              <th class="p-2.5 text-start">#</th>
              <th class="p-2.5 text-start">المرسل / المستقبل</th>
              <th class="p-2.5 text-start">الفئة</th>
              <th class="p-2.5 text-start">النقاط</th>
              <th class="p-2.5 text-start">الرسالة</th>
              <th class="p-2.5 text-end">إجراءات</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-100">
            <tr v-for="p in posts" :key="p.id">
              <td class="p-2.5 font-mono text-slate-400">#{{ p.id }}</td>
              <td class="p-2.5">
                <div class="font-bold text-slate-800">{{ p.sender?.name || '-' }}</div>
                <div class="text-[10px] text-slate-400">← {{ p.receiver?.name || '-' }}</div>
              </td>
              <td class="p-2.5">
                <input v-model="p.category" class="w-28 px-2 py-1 rounded-lg border border-slate-300 font-mono" />
              </td>
              <td class="p-2.5">
                <input v-model.number="p.points" type="number" min="0" class="w-16 px-2 py-1 rounded-lg border border-slate-300 font-mono" />
              </td>
              <td class="p-2.5">
                <input v-model="p.message" class="w-full min-w-44 px-2 py-1 rounded-lg border border-slate-300" />
              </td>
              <td class="p-2.5 text-end whitespace-nowrap space-x-1 space-x-reverse">
                <button @click="updatePost(p)" class="px-2.5 py-1 bg-emerald-600 hover:bg-emerald-700 text-white rounded-lg font-bold cursor-pointer">حفظ</button>
                <button @click="deletePost(p.id)" class="px-2.5 py-1 bg-rose-600 hover:bg-rose-700 text-white rounded-lg font-bold cursor-pointer">حذف</button>
              </td>
            </tr>
            <tr v-if="!posts.length">
              <td colspan="6" class="p-6 text-center text-slate-400">لا توجد منشورات مسجلة بعد.</td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, reactive, onMounted } from 'vue'
import apiClient from '@/services/api'
import { useToast } from '@/composables/useToast'
import { Heart, Sparkles, Sliders, Shield, Award } from 'lucide-vue-next'

const { showSuccess, showError } = useToast()
const saving = ref(false)
const converting = ref(false)
const users = ref([])
const posts = ref([])

const settings = reactive({
  general_config: {
    monthly_engagement_budget: 50,
    points_per_like: 4,
    min_redemption_points: 100,
    point_cash_value: 1,
  },
  post_categories: {},
  award_tiers: {},
})

const fetchSettings = async () => {
  try {
    const [res, overview] = await Promise.all([
      apiClient.get('/kudos/admin/settings'),
      apiClient.get('/kudos/admin/overview'),
    ])
    settings.general_config = { ...settings.general_config, ...(res.data.general_config || {}) }
    settings.post_categories = res.data.post_categories || {}
    settings.award_tiers = res.data.award_tiers || {}
    users.value = overview.data.users || []
    posts.value = overview.data.posts || []
  } catch (err) {
    console.error(err)
  }
}

const toggleUserCategory = (u, catKey) => {
  if (!Array.isArray(u.allowed_categories)) {
    u.allowed_categories = []
  }
  const idx = u.allowed_categories.indexOf(catKey)
  if (idx >= 0) {
    u.allowed_categories.splice(idx, 1)
  } else {
    u.allowed_categories.push(catKey)
  }
}

const saveUserPoints = async (u) => {
  try {
    await apiClient.patch(`/kudos/admin/users/${u.id}/points`, {
      engagement_points_balance: u.engagement_points_balance,
      allowed_categories: Array.isArray(u.allowed_categories) ? u.allowed_categories : [],
    })
    showSuccess(`تم تحديث رصيد النقاط والفئات المسموحة للموظف ${u.name} بنجاح!`)
  } catch (err) {
    showError('فشل تحديث بيانات الموظف.')
  }
}

const updatePost = async (p) => {
  try {
    await apiClient.patch(`/kudos/admin/posts/${p.id}`, {
      category: p.category,
      points: p.points,
      message: p.message,
    })
    showSuccess(`تم تحديث المنشور #${p.id} بنجاح!`)
  } catch (err) {
    showError('فشل تحديث المنشور.')
  }
}

const deletePost = async (id) => {
  if (!confirm(`هل أنت متأكد من حذف المنشور #${id}؟`)) return
  try {
    await apiClient.delete(`/kudos/${id}`)
    posts.value = posts.value.filter(p => p.id !== id)
    showSuccess('تم حذف المنشور بنجاح.')
  } catch (err) {
    showError('فشل حذف المنشور.')
  }
}

const addCategory = () => {
  const key = `cat_${Date.now().toString().slice(-4)}`
  settings.post_categories[key] = { name_ar: 'فئة جديدة', name_en: 'New Category', points: 10, allowed_roles: ['employee'] }
}

const removeCategory = (key) => {
  delete settings.post_categories[key]
}

const addTier = () => {
  const key = `reward_${Date.now().toString().slice(-4)}`
  settings.award_tiers[key] = { name_ar: 'جائزة جديدة', required_points: 100, reward_value: 50 }
}

const removeTier = (key) => {
  delete settings.award_tiers[key]
}

const saveSettings = async () => {
  saving.value = true
  try {
    await apiClient.post('/kudos/admin/settings', settings)
    showSuccess('تم حفظ إعدادات جدار التقدير بالكامل بنجاح!')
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
    showSuccess('تم تنفيذ الترحيل وصرف/تجديد أرصدة الشهر الجديد بنجاح!')
  } catch (err) {
    showError('تعذر تنفيذ الترحيل.')
  } finally {
    converting.value = false
  }
}

onMounted(() => fetchSettings())
</script>
