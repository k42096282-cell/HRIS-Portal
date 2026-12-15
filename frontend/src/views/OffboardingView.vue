<template>
  <div class="space-y-6">
    <!-- Header with Syrian Labor Law End of Service Gratuity Context -->
    <div class="bg-white rounded-2xl border border-gray-200/80 shadow-xs p-6 flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
      <div>
        <div class="flex items-center gap-2 flex-wrap">
          <h1 class="text-2xl font-bold text-slate-900">{{ $t('offboarding.title') }}</h1>
          <span class="text-xs px-2.5 py-0.5 rounded-full font-bold bg-purple-100 text-purple-800 border border-purple-200">
            إجراءات الاستقالة وبراءة الذمة ومكافأة نهاية الخدمة
          </span>
        </div>
        <p class="text-slate-500 mt-1 text-xs">
          تقديم طلب الاستقالة الرسمي، إثبات تسليم العهد والممتلكات العينية، استكمال تواقيع براءة الذمة، واحتساب مستحقات نهاية الخدمة (EOSG)
        </p>
      </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
      <!-- Resignation Form (if not submitted) -->
      <div v-if="!activeResignation" class="bg-white rounded-2xl border border-slate-200/80 shadow-xs p-6 hover:shadow-md transition-all">
        <h2 class="text-base font-bold text-slate-900 mb-4">{{ $t('offboarding.fileResignation') }}</h2>
        <form @submit.prevent="submitResignation" class="space-y-4">
          <div>
            <label class="block text-xs font-bold text-slate-700 mb-1.5">{{ $t('offboarding.lastWorkingDay') }} *</label>
            <input 
              type="date" 
              v-model="form.requested_last_working_day" 
              required 
              class="w-full rounded-xl border border-gray-300 focus:ring-2 focus:ring-[#365895] text-sm px-3.5 py-2"
            >
            <p class="text-[11px] text-slate-400 mt-1">يُشترط مراعاة فترة الإخطار القانونية (شهر واحد كحد أدنى) وفق أحكام قانون العمل.</p>
          </div>

          <div>
            <label class="block text-xs font-bold text-slate-700 mb-1.5">{{ $t('offboarding.reason') }} *</label>
            <textarea 
              v-model="form.reason" 
              rows="3" 
              required 
              class="w-full rounded-xl border border-gray-300 focus:ring-2 focus:ring-[#365895] text-sm px-3.5 py-2"
              placeholder="بيان أسباب الاستقالة وتأكيد الالتزام بإجراءات التسليم والتسلم..."
            ></textarea>
          </div>

          <!-- Mandatory Asset Confirmation Check before filing -->
          <div class="p-4 rounded-xl bg-amber-50 border border-amber-200 text-xs text-amber-900 space-y-2">
            <label class="flex items-start gap-2.5 cursor-pointer font-bold">
              <input type="checkbox" v-model="form.confirm_assets_pledge" required class="rounded border-amber-300 text-[#365895] w-4 h-4 mt-0.5">
              <span>إقرار وتعهد بإعادة وتسليم كافة العهد والأصول والمعدات وأجهزة الحاسوب والبطاقات المسلمة إلي قبل مغادرة العمل.</span>
            </label>
          </div>

          <button 
            type="submit" 
            :disabled="loading || !form.confirm_assets_pledge" 
            class="w-full py-2.5 bg-[#365895] hover:bg-blue-800 text-white rounded-xl font-bold text-sm shadow-xs transition disabled:opacity-50 cursor-pointer flex items-center justify-center gap-2"
          >
            <span v-if="loading" class="inline-block w-4 h-4 border-2 border-white border-t-transparent rounded-full animate-spin"></span>
            <span v-else>تقديم طلب الاستقالة وبدء براءة الذمة</span>
          </button>
        </form>
      </div>

      <!-- Active Resignation Status & Clearance Tracking -->
      <div v-else class="bg-white rounded-2xl border border-slate-200/80 shadow-xs p-6 space-y-5">
        <div class="flex items-center justify-between border-b border-gray-100 pb-3">
          <h2 class="text-base font-bold text-slate-900">{{ $t('offboarding.resignationStatus') }}</h2>
          <span class="px-3 py-1 rounded-full text-xs font-bold" :class="statusBadgeClass(activeResignation.status)">
            {{ formatStatus(activeResignation.status) }}
          </span>
        </div>

        <div class="grid grid-cols-2 gap-3 p-4 bg-slate-50 rounded-2xl border border-slate-200/80 text-xs">
          <div>
            <span class="text-slate-400 block">تاريخ تقديم الإشعار</span>
            <strong class="text-slate-800 font-mono">{{ activeResignation.notice_date }}</strong>
          </div>
          <div>
            <span class="text-slate-400 block">آخر يوم عمل مطلوب</span>
            <strong class="text-slate-800 font-mono">{{ activeResignation.requested_last_working_day }}</strong>
          </div>
        </div>

        <!-- Section 1: Asset Return Confirmation Checklist -->
        <div class="p-4 rounded-2xl bg-blue-50/70 border border-blue-200 space-y-3">
          <div class="flex items-center justify-between">
            <span class="text-xs font-bold text-blue-950 flex items-center gap-1.5">
              <PackageCheck class="w-4 h-4 text-[#365895]" />
              تسليم العهد والأجهزة والمعدات للشركة (Asset Return)
            </span>
            <span v-if="activeResignation.assets_confirmed_at" class="text-[11px] font-bold text-emerald-700 bg-emerald-100 px-2 py-0.5 rounded-full">
              ✓ تم إقرار التسليم
            </span>
            <span v-else class="text-[11px] font-bold text-amber-700 bg-amber-100 px-2 py-0.5 rounded-full">
              بانتظار تأكيد التسليم
            </span>
          </div>

          <div v-if="!activeResignation.assets_confirmed_at" class="space-y-2 text-xs">
            <label v-for="(item, idx) in assetChecklist" :key="idx" class="flex items-center gap-2 cursor-pointer text-slate-700">
              <input type="checkbox" v-model="item.returned" class="rounded text-[#365895] w-4 h-4">
              <span>{{ item.label }}</span>
            </label>
            <button 
              @click="confirmAssetReturn" 
              class="mt-2 px-4 py-2 bg-[#365895] hover:bg-blue-800 text-white rounded-xl text-xs font-bold transition cursor-pointer"
            >
              تأكيد تسليم العهد رسمياً
            </button>
          </div>
          <div v-else class="text-[11px] text-slate-600">
            تم تسجيل تسليم العهد رسمياً بتاريخ: <strong class="text-slate-900 font-mono">{{ formatDate(activeResignation.assets_confirmed_at) }}</strong>
          </div>
        </div>
        
        <!-- Section 2: Department Clearance Matrix -->
        <div>
          <h3 class="text-xs font-bold text-slate-800 mb-2.5 uppercase tracking-wider">{{ $t('offboarding.clearanceProgress') }}</h3>
          <div class="space-y-2">
            <div v-for="(cleared, dept) in activeResignation.clearance_checklist_json" :key="dept" class="flex items-center justify-between p-3 rounded-xl border" :class="cleared ? 'bg-emerald-50/60 border-emerald-200' : 'bg-slate-50 border-slate-200'">
              <div class="flex items-center gap-2">
                <CheckCircle2 v-if="cleared" class="w-4 h-4 text-emerald-600" />
                <Clock v-else class="w-4 h-4 text-slate-400" />
                <span class="text-xs font-bold text-slate-800">{{ formatDeptName(dept) }}</span>
              </div>
              <span v-if="cleared" class="px-2.5 py-0.5 bg-emerald-100 text-emerald-800 rounded-full text-[11px] font-bold">
                تمت التبرئة ✓
              </span>
              <span v-else class="px-2.5 py-0.5 bg-amber-100 text-amber-800 rounded-full text-[11px] font-bold">
                قيد المراجعة
              </span>
            </div>
          </div>
        </div>
        
        <!-- HR Admin Clearance Toggle Controls -->
        <div v-if="authStore.isHrAdmin" class="pt-4 border-t border-gray-100 space-y-2">
          <span class="text-xs font-bold text-slate-700 block">إجراءات الموارد البشرية (Super Admin / HR):</span>
          <div class="flex flex-wrap gap-1.5">
            <button 
              v-for="dept in ['it', 'finance', 'hr', 'assets', 'operations']" 
              :key="dept"
              @click="toggleClearance(dept)" 
              class="text-xs bg-slate-900 hover:bg-slate-800 text-white px-3 py-1.5 rounded-xl font-bold cursor-pointer transition"
            >
              تعديل براءة: {{ formatDeptName(dept) }}
            </button>
          </div>
        </div>
      </div>

      <!-- EOSG Calculator (End of Service Gratuity) -->
      <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs p-6 flex flex-col justify-between">
        <div>
          <div class="flex items-center gap-2 mb-2">
            <Award class="w-5 h-5 text-amber-600" />
            <h2 class="text-base font-bold text-slate-900">{{ $t('offboarding.eosgCalculator') }}</h2>
          </div>
          <p class="text-xs text-slate-400">
            احتساب مستحقات ومكافأة نهاية الخدمة وفق المادة 87 و 88 من قانون العمل السوري رقم 17 لعام 2010
          </p>
        </div>
        
        <div class="my-6 space-y-4">
          <div class="flex justify-between items-center border-b border-gray-100 pb-3 text-xs">
            <span class="text-slate-600 font-bold">{{ $t('offboarding.yearsOfService') }}</span>
            <span class="text-base font-black text-slate-900 font-mono">{{ eosg.years || 0 }} سنة</span>
          </div>

          <div class="flex justify-between items-center border-b border-gray-100 pb-3 text-xs">
            <span class="text-slate-600 font-bold">الراتب الشهري الأساسي المعتمد</span>
            <span class="text-sm font-bold text-slate-800 font-mono">{{ (authStore.user?.basic_salary || 0).toLocaleString() }}</span>
          </div>
          
          <div class="bg-gradient-to-r from-blue-50 to-indigo-50 p-6 rounded-3xl border border-blue-200 text-center space-y-1">
            <span class="block text-xs text-slate-500 font-bold uppercase tracking-wider">{{ $t('offboarding.estimatedEosg') }}</span>
            <span class="block text-3xl font-black text-[#365895] font-mono">
              {{ (eosg.amount || eosg.eosg_amount || 0).toLocaleString() }}
            </span>
            <span class="text-[10px] text-slate-400 block pt-1">يخضع للتدقيق المالي النهائي مع تصفية الإجازات غير المستهلكة</span>
          </div>
        </div>

        <div class="p-3 bg-slate-50 rounded-xl border border-slate-200/80 text-[11px] text-slate-500 space-y-1">
          <p><strong>طريقة الاحتساب القانونية:</strong> أجر شهر كامل عن كل سنة من السنوات الخمس الأولى، وأجر شهر ونصف عن كل سنة تالية، وفق آخر أجر أساسي تقاضاه العامل.</p>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, reactive, onMounted } from 'vue'
import apiClient from '@/services/api'
import { useAuthStore } from '@/stores/auth'
import { useToast } from '@/composables/useToast'
import { CheckCircle2, Clock, PackageCheck, Award } from 'lucide-vue-next'

const authStore = useAuthStore()
const { showSuccess, showError } = useToast()

const form = reactive({ 
  requested_last_working_day: '', 
  reason: '', 
  confirm_assets_pledge: false 
})

const activeResignation = ref(null)
const eosg = ref({ years: 0, amount: 0 })
const loading = ref(false)

const assetChecklist = ref([
  { label: 'جهاز الحاسوب المحمول والملحقات والشاحن (Laptop & Charger)', returned: true },
  { label: 'بطاقة الدخول الإلكترونية ومفاتيح المكاتب (Access Cards & Keys)', returned: true },
  { label: 'شريحة الاتصال أو الهاتف المؤسسي (Corporate SIM / Phone)', returned: true },
  { label: 'الوثائق والملفات والعهد الورقية والمادية (Documents & Assets)', returned: true },
])

const formatDeptName = (dept) => {
  const map = {
    it: 'تقنية المعلومات (IT & Systems)',
    finance: 'الإدارة المالية والخزينة (Finance)',
    hr: 'الموارد البشرية والشؤون الإدارية (HR)',
    assets: 'مستودع العهد والممتلكات (Assets)',
    operations: 'العمليات واللوجستيات (Operations)',
  }
  return map[dept] || dept
}

const formatStatus = (st) => {
  const map = {
    submitted: 'تم تقديم الطلب (Submitted)',
    in_clearance: 'قيد إجراءات براءة الذمة (In Clearance)',
    approved: 'تمت الموافقة (Approved)',
    completed: 'مكتملة ومبرأة الذمة بالكامل (Completed)',
    rejected: 'مرفوضة (Rejected)',
  }
  return map[st] || st
}

const statusBadgeClass = (st) => {
  if (st === 'completed') return 'bg-emerald-100 text-emerald-800'
  if (st === 'in_clearance') return 'bg-blue-100 text-[#365895]'
  if (st === 'rejected') return 'bg-rose-100 text-rose-800'
  return 'bg-amber-100 text-amber-800'
}

const formatDate = (dateStr) => {
  if (!dateStr) return ''
  return new Date(dateStr).toLocaleDateString()
}

const fetchData = async () => {
  try {
    const userId = authStore.user?.id
    if (!userId) return

    const [resigListRes, eosgRes] = await Promise.all([
      apiClient.get('/resignations').catch(() => ({ data: { data: [] } })),
      apiClient.get(`/resignations/eosg/${userId}`).catch(() => ({ data: { years: 0, amount: 0 } }))
    ])
    
    const list = resigListRes.data?.data || resigListRes.data || []
    if (list.length > 0) {
      activeResignation.value = list[0]
    }
    
    eosg.value = eosgRes.data || { years: 0, amount: 0 }
  } catch (err) {
    console.error(err)
  }
}

const submitResignation = async () => {
  loading.value = true
  try {
    const res = await apiClient.post('/resignations', {
      requested_last_working_day: form.requested_last_working_day,
      reason: form.reason,
    })
    activeResignation.value = res.data?.data || res.data
    showSuccess('تم تقديم طلب الاستقالة وبدء إجراءات براءة الذمة بنجاح.')
    fetchData()
  } catch (err) {
    showError(err.response?.data?.message || 'فشل تقديم طلب الاستقالة.')
  } finally {
    loading.value = false
  }
}

const confirmAssetReturn = async () => {
  if (!activeResignation.value) return
  try {
    const items = assetChecklist.value.map(i => ({ label: i.label, returned: i.returned }))
    const res = await apiClient.post(`/resignations/${activeResignation.value.id}/confirm-assets`, {
      returned_assets: items,
      notes: 'Confirmed by employee during clearance workflow',
    })
    activeResignation.value = res.data?.resignation || activeResignation.value
    showSuccess('تم تأكيد تسليم العهد بنجاح!')
    fetchData()
  } catch (err) {
    showError('فشل تأكيد تسليم العهد.')
  }
}

const toggleClearance = async (dept) => {
  if (!activeResignation.value) return
  const current = activeResignation.value.clearance_checklist_json?.[dept]
  const nextVal = !current
  try {
    const res = await apiClient.patch(`/resignations/${activeResignation.value.id}/clearance`, {
      department: dept,
      cleared: nextVal,
    })
    activeResignation.value = res.data?.data || res.data
    showSuccess(`تم تحديث براءة ذمة قسم ${formatDeptName(dept)} بنجاح.`)
  } catch (err) {
    showError('فشل تحديث براءة الذمة.')
  }
}

onMounted(() => {
  fetchData()
})
</script>
