<template>
  <div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 bg-white p-6 rounded-2xl border border-gray-200/80 shadow-xs">
      <div>
        <div class="flex items-center gap-2.5">
          <div class="w-10 h-10 rounded-xl bg-blue-50 text-[#365895] flex items-center justify-center font-bold">
            <Clock class="w-5 h-5" />
          </div>
          <div>
            <h1 class="text-xl font-bold text-slate-900">ساعات العمل الإضافي (Overtime)</h1>
            <p class="text-slate-500 text-xs mt-0.5">
              إدارة وتقديم طلبات الساعات الإضافية وفق سياسة الدوام والحد الأدنى (ساعتان)، ومسار الموافقات وصولاً للموارد البشرية.
            </p>
          </div>
        </div>
      </div>
      <div class="flex items-center gap-2">
        <button
          @click="openNewModal"
          class="inline-flex items-center gap-1.5 px-4 py-2.5 bg-[#365895] hover:bg-[#2b406e] text-white text-xs font-bold rounded-xl transition shadow-xs cursor-pointer"
        >
          <Plus class="w-4 h-4" />
          <span>طلب ساعات إضافية جديدة</span>
        </button>
      </div>
    </div>

    <!-- Summary KPI Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
      <div class="bg-white rounded-2xl border border-gray-200/80 shadow-xs p-5">
        <span class="text-xs font-bold text-slate-500 uppercase">إجمالي الطلبات</span>
        <div class="text-2xl font-black text-slate-900 font-mono mt-1">
          {{ overtimes.length }}
        </div>
      </div>
      <div class="bg-white rounded-2xl border border-gray-200/80 shadow-xs p-5">
        <span class="text-xs font-bold text-amber-600 uppercase">بانتظار الموافقات</span>
        <div class="text-2xl font-black text-amber-600 font-mono mt-1">
          {{ pendingCount }}
        </div>
      </div>
      <div class="bg-white rounded-2xl border border-gray-200/80 shadow-xs p-5">
        <span class="text-xs font-bold text-emerald-600 uppercase">معتمدة ومسواة</span>
        <div class="text-2xl font-black text-emerald-600 font-mono mt-1">
          {{ approvedCount }}
        </div>
      </div>
      <div class="bg-white rounded-2xl border border-gray-200/80 shadow-xs p-5">
        <span class="text-xs font-bold text-[#365895] uppercase">إجمالي الساعات المسجلة</span>
        <div class="text-2xl font-black text-[#365895] font-mono mt-1">
          {{ totalHours }} <span class="text-xs font-normal text-slate-500">ساعة</span>
        </div>
      </div>
    </div>

    <!-- Filter & Table -->
    <div class="bg-white rounded-2xl border border-gray-200/80 shadow-xs overflow-hidden">
      <div class="p-4 border-b border-gray-200 bg-gray-50/70 flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center gap-2">
          <span class="text-xs font-bold text-slate-700">سجل طلبات العمل الإضافي</span>
        </div>
        <div class="flex items-center gap-2">
          <select
            v-model="filterStatus"
            @change="fetchOvertimes"
            class="rounded-xl border border-gray-300 text-xs px-3 py-1.5 bg-white font-bold text-slate-700"
          >
            <option value="">جميع الحالات</option>
            <option value="pending_manager">بانتظار المسؤول المباشر</option>
            <option value="pending_higher_manager">بانتظار المسؤول الأعلى</option>
            <option value="pending_hr">بانتظار الموارد البشرية</option>
            <option value="approved">معتمد</option>
            <option value="rejected">مرفوض</option>
          </select>
          <button
            @click="fetchOvertimes"
            class="p-2 text-slate-500 hover:text-[#365895] hover:bg-slate-100 border border-gray-200 rounded-xl transition cursor-pointer"
            title="تحديث"
          >
            <RefreshCw :class="['w-4 h-4', loading ? 'animate-spin' : '']" />
          </button>
        </div>
      </div>

      <div class="overflow-x-auto">
        <table class="w-full text-start text-xs">
          <thead>
            <tr class="border-b border-gray-200 bg-gray-50 text-slate-500 text-start uppercase">
              <th class="px-5 py-3.5 font-bold">الموظف</th>
              <th class="px-5 py-3.5 font-bold">تاريخ الإضافي</th>
              <th class="px-5 py-3.5 font-bold">الساعات</th>
              <th class="px-5 py-3.5 font-bold">مُقدم الطلب</th>
              <th class="px-5 py-3.5 font-bold">السبب</th>
              <th class="px-5 py-3.5 font-bold">الحالة</th>
              <th class="px-5 py-3.5 font-bold">التسوية والتعويض</th>
              <th class="px-5 py-3.5 font-bold text-center">الإجراءات</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-gray-100">
            <tr v-if="loading && overtimes.length === 0">
              <td colspan="8" class="text-center py-10 text-slate-400">جاري تحميل البيانات...</td>
            </tr>
            <tr v-else-if="overtimes.length === 0">
              <td colspan="8" class="text-center py-10 text-slate-400">لا توجد طلبات عمل إضافي مسجلة.</td>
            </tr>
            <tr v-for="item in overtimes" :key="item.id" class="hover:bg-slate-50/60 transition">
              <td class="px-5 py-3.5">
                <div class="font-bold text-slate-900">{{ item.user?.name }}</div>
                <div class="text-[11px] text-slate-500 font-mono">{{ item.user?.employee_id }}</div>
              </td>
              <td class="px-5 py-3.5 font-mono text-slate-800">
                {{ item.overtime_date }}
              </td>
              <td class="px-5 py-3.5 font-mono font-bold text-[#365895]">
                {{ item.hours }} ساعة
              </td>
              <td class="px-5 py-3.5 text-slate-600">
                <span v-if="item.submitted_by === item.user_id" class="px-2 py-0.5 rounded-full text-[10px] bg-slate-100 text-slate-700">
                  الموظف نفسه
                </span>
                <span v-else class="px-2 py-0.5 rounded-full text-[10px] bg-purple-50 text-purple-700 border border-purple-200">
                  المسؤول: {{ item.submitter?.name }}
                </span>
              </td>
              <td class="px-5 py-3.5 text-slate-600 max-w-xs truncate" :title="item.reason">
                {{ item.reason }}
              </td>
              <td class="px-5 py-3.5">
                <span :class="['px-2.5 py-1 rounded-full text-[11px] font-bold border inline-block', statusBadgeClass(item.status)]">
                  {{ statusLabel(item.status) }}
                </span>
              </td>
              <td class="px-5 py-3.5">
                <div v-if="item.status === 'approved'">
                  <span v-if="item.compensation_type === 'cash'" class="text-emerald-700 font-bold flex items-center gap-1">
                    <Banknote class="w-3.5 h-3.5" />
                    صرف نقدي: {{ item.cash_amount }}
                  </span>
                  <span v-else-if="item.compensation_type === 'leave_hours'" class="text-blue-700 font-bold flex items-center gap-1">
                    <Calendar class="w-3.5 h-3.5" />
                    إجازة سنوية: +{{ item.leave_days_added }} يوم
                  </span>
                </div>
                <span v-else-if="item.status === 'rejected'" class="text-rose-600 text-[11px]">
                  {{ item.rejection_reason || 'تم الرفض' }}
                </span>
                <span v-else class="text-slate-400">—</span>
              </td>
              <td class="px-5 py-3.5 text-center">
                <div class="flex items-center justify-center gap-1.5">
                  <!-- Actions based on role and stage -->
                  <button
                    v-if="canTakeAction(item)"
                    @click="openApprovalModal(item)"
                    class="px-2.5 py-1 bg-emerald-600 hover:bg-emerald-700 text-white rounded-lg font-bold text-xs transition cursor-pointer"
                  >
                    معالجة الطلب
                  </button>
                  <span v-else class="text-slate-400 text-[11px]">لا يوجد إجراء مطلوب</span>
                </div>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>

    <!-- Modal: Request New Overtime -->
    <div v-if="showNewModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs">
      <div class="bg-white rounded-3xl max-w-lg w-full p-6 shadow-2xl space-y-4">
        <div class="flex items-center justify-between border-b border-gray-100 pb-3">
          <h3 class="font-bold text-slate-900 text-base">تقديم ساعات عمل إضافي جديدة</h3>
          <button @click="showNewModal = false" class="text-slate-400 hover:text-slate-600">
            <X class="w-5 h-5" />
          </button>
        </div>

        <div class="space-y-4 text-xs">
          <!-- Selection of employee (for managers / HR) -->
          <div v-if="subordinatesList.length > 0">
            <label class="block font-bold text-slate-700 mb-1">الموظف المعني</label>
            <select v-model="newForm.user_id" class="w-full rounded-xl border border-gray-300 p-2.5 bg-white">
              <option :value="authStore.user?.id">نفسي ({{ authStore.user?.name }})</option>
              <option v-for="sub in subordinatesList" :key="sub.id" :value="sub.id">
                {{ sub.name }} ({{ sub.employee_id }})
              </option>
            </select>
          </div>

          <div>
            <label class="block font-bold text-slate-700 mb-1">تاريخ العمل الإضافي</label>
            <input v-model="newForm.overtime_date" type="date" class="w-full rounded-xl border border-gray-300 p-2.5 font-mono" />
          </div>

          <div>
            <label class="block font-bold text-slate-700 mb-1">
              عدد الساعات (الحد الأدنى: ساعتان)
            </label>
            <input
              v-model.number="newForm.hours"
              type="number"
              step="0.5"
              min="2"
              class="w-full rounded-xl border border-gray-300 p-2.5 font-mono text-base font-bold text-[#365895]"
              placeholder="2.0"
            />
            <p class="text-[11px] text-amber-600 mt-1">
              * وفق سياسة الشركة المعتمدة، يجب ألا تقل ساعات الإضافي عن ساعتين.
            </p>
          </div>

          <div>
            <label class="block font-bold text-slate-700 mb-1">سبب ومبررات الساعات الإضافية</label>
            <textarea
              v-model="newForm.reason"
              rows="3"
              class="w-full rounded-xl border border-gray-300 p-2.5"
              placeholder="تفاصيل المهام الاستثنائية المنجزة ومبررات التكليف بالإضافي..."
            ></textarea>
          </div>
        </div>

        <div class="flex items-center justify-end gap-2 pt-2 border-t border-gray-100">
          <button
            @click="showNewModal = false"
            class="px-4 py-2 border border-gray-200 text-slate-600 rounded-xl hover:bg-slate-50 transition"
          >
            إلغاء
          </button>
          <button
            @click="submitNewOvertime"
            :disabled="submitting || newForm.hours < 2"
            class="px-5 py-2 bg-[#365895] hover:bg-[#2b406e] text-white font-bold rounded-xl transition shadow-xs disabled:opacity-50"
          >
            {{ submitting ? 'جاري الإرسال...' : 'إرسال الطلب' }}
          </button>
        </div>
      </div>
    </div>

    <!-- Modal: Approval / Settlement -->
    <div v-if="showApprovalModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs">
      <div class="bg-white rounded-3xl max-w-lg w-full p-6 shadow-2xl space-y-4">
        <div class="flex items-center justify-between border-b border-gray-100 pb-3">
          <div>
            <h3 class="font-bold text-slate-900 text-base">معالجة طلب العمل الإضافي</h3>
            <span class="text-xs text-slate-500">للموظف: {{ activeItem?.user?.name }} ({{ activeItem?.hours }} ساعة)</span>
          </div>
          <button @click="showApprovalModal = false" class="text-slate-400 hover:text-slate-600">
            <X class="w-5 h-5" />
          </button>
        </div>

        <div class="space-y-4 text-xs">
          <!-- HR Choice: Cash vs Leave Hours -->
          <div v-if="activeItem?.status === 'pending_hr'" class="p-4 bg-blue-50/60 rounded-2xl border border-blue-200/80 space-y-3">
            <span class="font-bold text-[#365895] text-sm block">قرار الموارد البشرية لتسوية الإضافي:</span>
            <div class="grid grid-cols-2 gap-3">
              <label :class="['p-3 rounded-xl border flex flex-col items-center justify-center gap-1.5 cursor-pointer transition', approvalForm.compensation_type === 'cash' ? 'bg-white border-[#365895] shadow-xs' : 'border-gray-200 bg-gray-50']">
                <input type="radio" v-model="approvalForm.compensation_type" value="cash" class="sr-only" />
                <Banknote class="w-5 h-5 text-emerald-600" />
                <span class="font-bold text-slate-800">صرف نقد</span>
                <span class="text-[10px] text-slate-500 text-center">أجر ساعات إضافية مع الراتب القادم</span>
              </label>

              <label :class="['p-3 rounded-xl border flex flex-col items-center justify-center gap-1.5 cursor-pointer transition', approvalForm.compensation_type === 'leave_hours' ? 'bg-white border-[#365895] shadow-xs' : 'border-gray-200 bg-gray-50']">
                <input type="radio" v-model="approvalForm.compensation_type" value="leave_hours" class="sr-only" />
                <Calendar class="w-5 h-5 text-blue-600" />
                <span class="font-bold text-slate-800">إضافة إلى رصيد الإجازة</span>
                <span class="text-[10px] text-slate-500 text-center">تحويل الساعات إلى رصيد إجازة سنوية</span>
              </label>
            </div>
          </div>

          <div v-if="approvalForm.action === 'reject'">
            <label class="block font-bold text-rose-700 mb-1">سبب الرفض</label>
            <textarea
              v-model="approvalForm.rejection_reason"
              rows="3"
              class="w-full rounded-xl border border-rose-200 p-2.5 focus:border-rose-500 focus:outline-none"
              placeholder="اكتب سبب رفض طلب العمل الإضافي..."
            ></textarea>
          </div>
        </div>

        <div class="flex items-center justify-between pt-2 border-t border-gray-100">
          <div>
            <button
              v-if="approvalForm.action !== 'reject'"
              @click="approvalForm.action = 'reject'"
              class="text-rose-600 hover:text-rose-800 font-bold text-xs"
            >
              رفض الطلب
            </button>
            <button
              v-else
              @click="approvalForm.action = 'approve'"
              class="text-slate-600 hover:text-slate-800 font-bold text-xs"
            >
              العودة للموافقة
            </button>
          </div>

          <div class="flex items-center gap-2">
            <button
              @click="showApprovalModal = false"
              class="px-4 py-2 border border-gray-200 text-slate-600 rounded-xl hover:bg-slate-50 transition"
            >
              إلغاء
            </button>
            <button
              @click="submitApprovalDecision"
              :disabled="submitting"
              :class="['px-5 py-2 text-white font-bold rounded-xl transition shadow-xs', approvalForm.action === 'reject' ? 'bg-rose-600 hover:bg-rose-700' : 'bg-emerald-600 hover:bg-emerald-700']"
            >
              {{ submitting ? 'جاري المعالجة...' : (approvalForm.action === 'reject' ? 'تأكيد الرفض' : 'تأكيد الموافقة') }}
            </button>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue'
import { Clock, Plus, RefreshCw, X, Banknote, Calendar } from 'lucide-vue-next'
import apiClient from '@/services/api'
import { useAuthStore } from '@/stores/auth'

const authStore = useAuthStore()

const overtimes = ref([])
const subordinatesList = ref([])
const loading = ref(false)
const submitting = ref(false)
const filterStatus = ref('')

const showNewModal = ref(false)
const newForm = ref({
  user_id: null,
  overtime_date: new Date().toISOString().substring(0, 10),
  hours: 2.0,
  reason: '',
})

const showApprovalModal = ref(false)
const activeItem = ref(null)
const approvalForm = ref({
  action: 'approve',
  rejection_reason: '',
  compensation_type: 'cash',
})

const pendingCount = computed(() => overtimes.value.filter(o => o.status.startsWith('pending')).length)
const approvedCount = computed(() => overtimes.value.filter(o => o.status === 'approved').length)
const totalHours = computed(() => overtimes.value.reduce((acc, cur) => acc + (parseFloat(cur.hours) || 0), 0).toFixed(1))

const statusBadgeClass = (status) => {
  const map = {
    pending_manager: 'bg-amber-50 text-amber-800 border-amber-200',
    pending_higher_manager: 'bg-purple-50 text-purple-800 border-purple-200',
    pending_hr: 'bg-blue-50 text-blue-800 border-blue-200',
    approved: 'bg-emerald-50 text-emerald-800 border-emerald-200',
    rejected: 'bg-rose-50 text-rose-800 border-rose-200',
  }
  return map[status] || 'bg-slate-100 text-slate-700 border-slate-200'
}

const statusLabel = (status) => {
  const map = {
    pending_manager: 'بانتظار المسؤول المباشر',
    pending_higher_manager: 'بانتظار المسؤول الأعلى',
    pending_hr: 'بانتظار الموارد البشرية',
    approved: 'معتمد ومسوى',
    rejected: 'مرفوض',
  }
  return map[status] || status
}

const canTakeAction = (item) => {
  const user = authStore.user
  if (!user) return false
  if (authStore.isSuperAdmin) return true

  if (item.status === 'pending_manager' && (item.manager_id === user.id || item.user?.direct_manager_id === user.id)) {
    return true
  }
  if (item.status === 'pending_higher_manager' && (item.higher_manager_id === user.id || item.submitter?.direct_manager_id === user.id)) {
    return true
  }
  if (item.status === 'pending_hr' && authStore.isHrAdmin) {
    return true
  }
  return false
}

const fetchOvertimes = async () => {
  loading.value = true
  try {
    const params = {}
    if (filterStatus.value) params.status = filterStatus.value
    const res = await apiClient.get('/overtime', { params })
    overtimes.value = res.data.data || []
  } catch (err) {
    console.error('Failed to fetch overtimes:', err)
  } finally {
    loading.value = false
  }
}

const fetchSubordinates = async () => {
  try {
    const res = await apiClient.get('/overtime/subordinates')
    subordinatesList.value = res.data.data || []
  } catch (err) {
    console.error('Failed to fetch subordinates:', err)
  }
}

const openNewModal = () => {
  newForm.value = {
    user_id: authStore.user?.id,
    overtime_date: new Date().toISOString().substring(0, 10),
    hours: 2.0,
    reason: '',
  }
  showNewModal.value = true
}

const submitNewOvertime = async () => {
  if (newForm.value.hours < 2) {
    alert('الحد الأدنى لطلب ساعات العمل الإضافي هو ساعتان.')
    return
  }
  if (!newForm.value.reason || newForm.value.reason.length < 5) {
    alert('يرجى كتابة سبب ومبررات واضحة للطلب.')
    return
  }

  submitting.value = true
  try {
    await apiClient.post('/overtime', newForm.value)
    showNewModal.value = false
    await fetchOvertimes()
  } catch (err) {
    alert(err.response?.data?.message || 'حدث خطأ أثناء تقديم الطلب.')
  } finally {
    submitting.value = false
  }
}

const openApprovalModal = (item) => {
  activeItem.value = item
  approvalForm.value = {
    action: 'approve',
    rejection_reason: '',
    compensation_type: 'cash',
  }
  showApprovalModal.value = true
}

const submitApprovalDecision = async () => {
  if (!activeItem.value) return
  submitting.value = true
  try {
    await apiClient.post(`/overtime/${activeItem.value.id}/approve`, approvalForm.value)
    showApprovalModal.value = false
    await fetchOvertimes()
  } catch (err) {
    alert(err.response?.data?.message || 'حدث خطأ أثناء معالجة الطلب.')
  } finally {
    submitting.value = false
  }
}

onMounted(() => {
  fetchOvertimes()
  fetchSubordinates()
})
</script>
