<template>
  <div class="space-y-6">
    <!-- Header with Employee Biometric Link & Attendance Context -->
    <div class="bg-white rounded-2xl border border-gray-200/80 shadow-xs p-6 flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
      <div class="flex items-center gap-3.5">
        <div class="w-12 h-12 rounded-xl bg-gradient-to-tr from-[#365895] to-blue-600 text-white flex items-center justify-center font-bold shadow-xs">
          <Fingerprint class="w-6 h-6" />
        </div>
        <div>
          <div class="flex items-center gap-2 flex-wrap">
            <h1 class="text-xl font-bold text-slate-900">{{ $t('nav.attendance') }}</h1>
            <span class="text-[11px] px-2.5 py-0.5 rounded-full font-bold bg-blue-50 text-[#365895] border border-blue-200/60">
              {{ $t('attendance.biometricSystem') }}
            </span>
            <span class="text-[11px] px-2.5 py-0.5 rounded-full font-mono font-bold bg-slate-100 text-slate-700 border border-slate-200 flex items-center gap-1.5">
              <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
              {{ $t('attendance.biometricNumber', { id: authStore.user?.biometric_user_id || authStore.user?.employee_id || 'BIO-LINKED' }) }}
            </span>
          </div>
          <p class="text-slate-500 text-xs mt-1">
            {{ $t('attendance.desc') }}
          </p>
        </div>
      </div>

      <div class="flex items-center gap-3 flex-wrap">
        <!-- Contextual Export Report for Authorized Managers / HR -->
        <ModuleExportReportButton
          v-if="canManageAttendance"
          module="attendance"
          :button-label="$t('attendance.exportReport')"
          custom-class="bg-blue-50 hover:bg-blue-100 text-[#365895] border-blue-200"
        />

        <!-- Bus Delay Waiver Report Trigger (For Bus Supervisors / Super Admin) -->
        <button
          v-if="canReportBusDelay"
          @click="showBusDelayModal = true"
          class="px-4 py-2 bg-amber-600 hover:bg-amber-700 text-white rounded-xl text-xs font-bold shadow-xs transition cursor-pointer flex items-center gap-1.5"
        >
          <Bus class="w-4 h-4" />
          <span>إبلاغ تأخر الحافلة (مشرف الباص)</span>
        </button>

        <!-- HR Manual Entry Trigger -->
        <button
          v-if="canManageAttendance"
          @click="openManualEntryModal"
          class="px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl text-xs font-bold shadow-xs transition cursor-pointer flex items-center gap-1.5"
        >
          <Plus class="w-4 h-4" />
          <span>{{ $t('attendance.manualEntry') }}</span>
        </button>

        <!-- Employee Filter for HR -->
        <select
          v-if="canManageAttendance"
          v-model="selectedUserId"
          @change="fetchData"
          class="rounded-xl border border-gray-300 text-xs px-3 py-2 bg-white font-bold text-slate-700"
        >
          <option value="all">{{ $t('attendance.allEmployees') }}</option>
          <option v-for="u in employeesOptions" :key="u.id" :value="u.id">
            {{ u.name }} ({{ u.employee_id }})
          </option>
        </select>

        <input 
          type="month" 
          v-model="filterMonth" 
          @change="fetchData" 
          class="rounded-xl border border-gray-300 focus:ring-2 focus:ring-[#365895] text-xs px-3 py-2 bg-white shadow-xs font-bold"
        >

        <button
          @click="fetchData"
          class="p-2 text-slate-500 hover:text-[#365895] hover:bg-slate-50 border border-gray-200 rounded-xl transition cursor-pointer"
          :title="$t('attendance.refresh')"
        >
          <RotateCcw class="w-4 h-4" />
        </button>
      </div>
    </div>

    <!-- Summary Metrics Cards -->
    <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
      <div class="bg-white rounded-2xl border border-gray-200/80 shadow-xs p-5">
        <span class="text-xs font-bold text-slate-500 uppercase">{{ $t('attendance.actualPresentDays') }}</span>
        <div class="text-2xl font-black text-slate-900 font-mono mt-1">
          {{ summary.total_present || 0 }} <span class="text-xs font-normal text-slate-500">{{ $t('attendance.dayUnit') }}</span>
        </div>
      </div>

      <div class="bg-white rounded-2xl border border-gray-200/80 shadow-xs p-5">
        <span class="text-xs font-bold text-slate-500 uppercase">{{ $t('attendance.delayIncidents') }}</span>
        <div class="text-2xl font-black text-amber-600 font-mono mt-1">
          {{ summary.total_late || 0 }} <span class="text-xs font-normal text-slate-500">{{ $t('attendance.incidentUnit') }}</span>
        </div>
      </div>

      <div class="bg-white rounded-2xl border border-gray-200/80 shadow-xs p-5">
        <span class="text-xs font-bold text-slate-500 uppercase">{{ $t('attendance.actualWorkHours') }}</span>
        <div class="text-2xl font-black text-[#365895] font-mono mt-1">
          {{ summary.total_work_hours || 0 }} <span class="text-xs font-normal text-slate-500">{{ $t('attendance.hourUnit') }}</span>
        </div>
      </div>

      <div class="bg-white rounded-2xl border border-gray-200/80 shadow-xs p-5">
        <span class="text-xs font-bold text-slate-500 uppercase">{{ $t('attendance.remainingGraceBalance') }}</span>
        <div class="text-2xl font-black text-emerald-600 font-mono mt-1">
          {{ summary.monthly_grace_remaining_minutes || 0 }} <span class="text-xs font-normal text-slate-500">{{ $t('attendance.minuteUnit') }}</span>
        </div>
      </div>
    </div>

    <!-- Attendance Table -->
    <div class="bg-white rounded-2xl border border-gray-200/80 shadow-xs overflow-hidden">
      <div class="p-4 border-b border-gray-200 bg-gray-50/70 flex items-center justify-between">
        <h3 class="text-xs font-bold text-slate-700">{{ $t('attendance.recordedPunches') }}</h3>
        <span class="text-xs text-slate-500 font-mono">{{ $t('attendance.monthLabel', { month: filterMonth }) }}</span>
      </div>

      <!-- Table Container with Skeleton Loading -->
      <div v-if="loading" class="p-6">
        <SkeletonTable :rows="6" :cols="canManageAttendance && selectedUserId === 'all' ? 8 : 7" />
      </div>

      <div v-else class="overflow-x-auto">
        <table class="w-full text-left text-sm whitespace-nowrap rtl:text-right">
          <thead class="text-xs text-slate-500 uppercase bg-slate-50 border-b border-gray-200">
            <tr>
              <th v-if="canManageAttendance && selectedUserId === 'all'" class="px-5 py-3.5 font-bold">{{ $t('attendance.employeeCol') }}</th>
              <th class="px-5 py-3.5 font-bold">{{ $t('attendance.dateTimeCol') }}</th>
              <th class="px-5 py-3.5 font-bold">{{ $t('attendance.clockInCol') }}</th>
              <th class="px-5 py-3.5 font-bold">{{ $t('attendance.clockOutCol') }}</th>
              <th class="px-5 py-3.5 font-bold">{{ $t('attendance.financialDelayCol') }}</th>
              <th class="px-5 py-3.5 font-bold">{{ $t('attendance.netWorkHoursCol') }}</th>
              <th class="px-5 py-3.5 font-bold">{{ $t('attendance.statusCol') }}</th>
              <th v-if="canManageAttendance" class="px-5 py-3.5 font-bold text-end">{{ $t('attendance.hrActionsCol') }}</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-gray-100">
            <tr v-for="log in logs" :key="log.id" class="hover:bg-slate-50/60 transition">
              <td v-if="canManageAttendance && selectedUserId === 'all'" class="px-5 py-3.5 font-bold text-slate-900">
                {{ log.user?.name }} ({{ log.user?.employee_id }})
              </td>
              <td class="px-5 py-3.5 text-xs text-slate-800 font-medium font-mono">
                {{ log.date }}
              </td>
              <td class="px-5 py-3.5 font-mono text-xs font-bold text-emerald-700">
                <span v-if="log.clock_in" class="px-2.5 py-1 rounded-md bg-emerald-50 border border-emerald-200/60 inline-flex items-center gap-1">
                  <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                  {{ log.clock_in }}
                </span>
                <span v-else class="text-slate-400">—</span>
              </td>
              <td class="px-5 py-3.5 font-mono text-xs font-bold text-blue-700">
                <span v-if="log.clock_out" class="px-2.5 py-1 rounded-md bg-blue-50 border border-blue-200/60 inline-flex items-center gap-1">
                  <span class="w-1.5 h-1.5 rounded-full bg-blue-500"></span>
                  {{ log.clock_out }}
                </span>
                <span v-else class="text-slate-400">—</span>
              </td>
              <td class="px-5 py-3.5 text-xs">
                <span v-if="log.delay_minutes > 0" class="text-rose-600 font-bold">
                  +{{ log.delay_minutes }} {{ $t('attendance.minuteUnit') }}
                </span>
                <span v-else class="text-emerald-600 font-medium">{{ $t('attendance.onTime') }}</span>
              </td>
              <td class="px-5 py-3.5 font-semibold text-slate-800 font-mono text-xs">
                {{ log.work_hours || 0 }} {{ $t('attendance.hourUnit') }}
              </td>
              <td class="px-5 py-3.5">
                <span :class="statusClass(log.status)" class="px-2.5 py-1 rounded-full text-xs font-bold">
                  {{ formatStatus(log.status) }}
                </span>
              </td>
              <td v-if="canManageAttendance" class="px-5 py-3.5 text-end">
                <div class="flex items-center justify-end gap-2">
                  <button
                    @click="editLog(log)"
                    class="p-1.5 text-blue-600 hover:bg-blue-50 rounded-lg transition"
                    :title="$t('common.actions')"
                  >
                    <Edit3 class="w-4 h-4" />
                  </button>
                  <button
                    @click="deleteLog(log)"
                    class="p-1.5 text-rose-600 hover:bg-rose-50 rounded-lg transition"
                    :title="$t('common.actions')"
                  >
                    <Trash2 class="w-4 h-4" />
                  </button>
                </div>
              </td>
            </tr>
            <tr v-if="!logs.length">
              <td colspan="8" class="px-5 py-10 text-center text-gray-400 text-xs">
                {{ $t('attendance.noLogsFound') }}
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>

    <!-- Manual Entry Modal (HR Admin) -->
    <div v-if="showManualModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs">
      <div class="bg-white rounded-3xl max-w-lg w-full p-6 shadow-2xl space-y-4">
        <div class="flex items-center justify-between pb-3 border-b border-gray-100">
          <h3 class="text-sm font-bold text-gray-900">{{ $t('attendance.manualModalTitle') }}</h3>
          <button @click="showManualModal = false" class="text-gray-400 hover:text-gray-600 p-1 cursor-pointer">
            <X class="w-5 h-5" />
          </button>
        </div>

        <div class="space-y-3 text-xs">
          <div>
            <label class="block font-bold text-gray-700 mb-1">{{ $t('attendance.employeeCol') }} <span class="text-rose-500">*</span></label>
            <select v-model="manualForm.user_id" class="w-full rounded-xl border border-gray-300 p-2.5 bg-white font-bold">
              <option v-for="u in employeesOptions" :key="u.id" :value="u.id">
                {{ u.name }} ({{ u.employee_id }})
              </option>
            </select>
          </div>

          <div class="grid grid-cols-2 gap-3">
            <div>
              <label class="block font-bold text-gray-700 mb-1">{{ $t('attendance.dateLabel') }}</label>
              <input v-model="manualForm.date" type="date" class="w-full rounded-xl border border-gray-300 p-2.5 font-bold" />
            </div>
            <div>
              <label class="block font-bold text-gray-700 mb-1">{{ $t('attendance.statusCol') }}</label>
              <select v-model="manualForm.status" class="w-full rounded-xl border border-gray-300 p-2.5 bg-white font-bold">
                <option value="present">{{ $t('attendance.present') }}</option>
                <option value="late">{{ $t('attendance.late') }}</option>
                <option value="half_day">{{ $t('attendance.halfDay') }}</option>
                <option value="on_leave">{{ $t('attendance.onLeave') }}</option>
                <option value="absent">{{ $t('attendance.absent') }}</option>
              </select>
            </div>
          </div>

          <div class="grid grid-cols-2 gap-3">
            <div>
              <label class="block font-bold text-gray-700 mb-1">{{ $t('attendance.clockIn') }}</label>
              <input v-model="manualForm.clock_in" type="time" class="w-full rounded-xl border border-gray-300 p-2.5 font-mono" />
            </div>
            <div>
              <label class="block font-bold text-gray-700 mb-1">{{ $t('attendance.clockOut') }}</label>
              <input v-model="manualForm.clock_out" type="time" class="w-full rounded-xl border border-gray-300 p-2.5 font-mono" />
            </div>
          </div>

          <div class="grid grid-cols-2 gap-3">
            <div>
              <label class="block font-bold text-gray-700 mb-1">{{ $t('attendance.delayMinutesLabel') }}</label>
              <input v-model.number="manualForm.delay_minutes" type="number" min="0" class="w-full rounded-xl border border-gray-300 p-2.5 font-mono" />
            </div>
            <div>
              <label class="block font-bold text-gray-700 mb-1">{{ $t('attendance.workHours') }}</label>
              <input v-model.number="manualForm.work_hours" type="number" min="0" step="0.5" class="w-full rounded-xl border border-gray-300 p-2.5 font-mono" />
            </div>
          </div>

          <div>
            <label class="block font-bold text-gray-700 mb-1">{{ $t('attendance.notesLabel') }}</label>
            <input v-model="manualForm.notes" type="text" :placeholder="$t('attendance.notesPlaceholder')" class="w-full rounded-xl border border-gray-300 p-2.5" />
          </div>
        </div>

        <div class="flex items-center justify-end gap-3 pt-3 border-t border-gray-100">
          <button @click="showManualModal = false" class="px-4 py-2 border border-gray-300 rounded-xl text-xs font-bold text-gray-700 hover:bg-gray-50 cursor-pointer">
            {{ $t('common.cancel') }}
          </button>
          <button
            @click="submitManualEntry"
            :disabled="submitting"
            class="px-5 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl text-xs font-bold shadow-xs cursor-pointer disabled:opacity-50"
          >
            <span>{{ submitting ? $t('common.saving') : $t('attendance.saveEntry') }}</span>
          </button>
        </div>
      </div>
    </div>

    <!-- Bus Delay Waiver Modal (Bus Supervisor) -->
    <div v-if="showBusDelayModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs">
      <div class="bg-white rounded-3xl max-w-lg w-full p-6 shadow-2xl space-y-4">
        <div class="flex items-center justify-between border-b border-gray-100 pb-3">
          <div class="flex items-center gap-2">
            <div class="p-2 bg-amber-50 rounded-xl text-amber-700">
              <Bus class="w-5 h-5" />
            </div>
            <div>
              <h3 class="font-bold text-slate-900 text-sm">تقرير تأخر حافلة نقل الموظفين</h3>
              <p class="text-[11px] text-slate-500">تقديم تقرير من قبل مشرف الحافلة لتبرير التأخير للموظفين الراكبين</p>
            </div>
          </div>
          <button @click="showBusDelayModal = false" class="p-1 rounded-lg text-slate-400 hover:text-slate-600 hover:bg-slate-100 transition">
            <X class="w-5 h-5" />
          </button>
        </div>

        <div class="space-y-4 text-xs">
          <div>
            <label class="block font-bold text-gray-700 mb-1">تاريخ الحادثة / التأخر</label>
            <input v-model="busDelayForm.date" type="date" class="w-full rounded-xl border border-gray-300 p-2.5 font-mono" />
          </div>

          <div>
            <label class="block font-bold text-gray-700 mb-1">اسم / مسار الحافلة</label>
            <input v-model="busDelayForm.route_name" type="text" placeholder="مثال: خط المزة - اتوستراد" class="w-full rounded-xl border border-gray-300 p-2.5" />
          </div>

          <div>
            <label class="block font-bold text-gray-700 mb-1">مدة التأخر بالدقائق</label>
            <input v-model.number="busDelayForm.delay_minutes" type="number" min="5" step="5" class="w-full rounded-xl border border-gray-300 p-2.5 font-mono" />
          </div>

          <div>
            <label class="block font-bold text-gray-700 mb-1">سبب التأخر (قوة قاهرة / عطل / ازدحام طارئ)</label>
            <textarea v-model="busDelayForm.reason" rows="3" placeholder="توضيح الحادثة والأسباب وفق الإجراءات المعتمدة..." class="w-full rounded-xl border border-gray-300 p-2.5"></textarea>
          </div>
        </div>

        <div class="flex items-center justify-end gap-2 pt-2 border-t border-gray-100">
          <button
            @click="showBusDelayModal = false"
            class="px-4 py-2 border border-gray-200 text-slate-600 rounded-xl hover:bg-slate-50 transition"
          >
            إلغاء
          </button>
          <button
            @click="submitBusDelay"
            :disabled="busDelaySubmitting"
            class="px-5 py-2.5 bg-amber-600 hover:bg-amber-700 text-white rounded-xl text-xs font-bold shadow-xs cursor-pointer disabled:opacity-50"
          >
            {{ busDelaySubmitting ? 'جاري الإرسال وتبرير التأخير...' : 'إرسال التقرير وتبرير التأخير' }}
          </button>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, reactive, computed, onMounted } from 'vue'
import { Fingerprint, RotateCcw, Plus, Edit3, Trash2, X, Bus } from 'lucide-vue-next'
import apiClient from '@/services/api'
import { useAuthStore } from '@/stores/auth'
import { useToast } from '@/composables/useToast'
import SkeletonTable from '@/components/common/SkeletonTable.vue'
import ModuleExportReportButton from '@/components/ModuleExportReportButton.vue'

const authStore = useAuthStore()
const { showSuccess, showError } = useToast()

const filterMonth = ref(new Date().toISOString().slice(0, 7))
const selectedUserId = ref('all')
const logs = ref([])
const summary = ref({})
const employeesOptions = ref([])
const loading = ref(false)

const showManualModal = ref(false)
const submitting = ref(false)

const canManageAttendance = computed(() => {
  return authStore.isSuperAdmin || authStore.isHrAdmin || authStore.hasPermission('attendance.manage')
})

const canReportBusDelay = computed(() => {
  return authStore.isSuperAdmin || authStore.isHrAdmin || Boolean(authStore.user?.is_bus_supervisor)
})

const showBusDelayModal = ref(false)
const busDelaySubmitting = ref(false)
const busDelayForm = reactive({
  date: new Date().toISOString().split('T')[0],
  route_name: authStore.user?.bus_route || '',
  delay_minutes: 30,
  reason: '',
})

const submitBusDelay = async () => {
  if (!busDelayForm.route_name) {
    showError('يرجى تحديد مسار الحافلة.')
    return
  }
  if (!busDelayForm.reason) {
    showError('يرجى كتابة سبب التأخر أو الحادثة.')
    return
  }
  busDelaySubmitting.value = true
  try {
    const res = await apiClient.post('/attendance/bus-delay', busDelayForm)
    showSuccess(res.data.message || 'تم تسجيل تأخر الحافلة وتبرير التأخير للموظفين.')
    showBusDelayModal.value = false
    await fetchData()
  } catch (err) {
    showError(err.response?.data?.message || 'فشل إرسال تقرير تأخر الحافلة.')
  } finally {
    busDelaySubmitting.value = false
  }
}

const manualForm = reactive({
  id: null,
  user_id: '',
  date: new Date().toISOString().split('T')[0],
  clock_in: '08:30',
  clock_out: '16:30',
  status: 'present',
  delay_minutes: 0,
  work_hours: 8,
  notes: '',
})

const statusClass = (status) => {
  const map = {
    present: 'bg-emerald-50 text-emerald-800 border border-emerald-200',
    late: 'bg-amber-50 text-amber-800 border border-amber-200',
    half_day: 'bg-blue-50 text-blue-800 border border-blue-200',
    on_leave: 'bg-indigo-50 text-indigo-800 border border-indigo-200',
    absent: 'bg-rose-50 text-rose-800 border border-rose-200',
  }
  return map[status] || 'bg-slate-100 text-slate-800'
}

const formatStatus = (status) => {
  const map = {
    present: 'حاضر',
    late: 'متأخر',
    half_day: 'نصف يوم',
    on_leave: 'إجازة رسمية',
    absent: 'غائب',
  }
  return map[status] || status
}

const fetchData = async () => {
  loading.value = true
  try {
    const params = { month: filterMonth.value }
    if (canManageAttendance.value && selectedUserId.value !== 'all') {
      params.user_id = selectedUserId.value
    }
    const [logsRes, summaryRes] = await Promise.all([
      apiClient.get('/attendance', { params }),
      apiClient.get('/attendance/summary', { params: { month: filterMonth.value } }).catch(() => ({ data: {} })),
    ])
    logs.value = logsRes.data?.data || logsRes.data || []
    summary.value = summaryRes.data || {}
  } catch (err) {
    console.error(err)
  } finally {
    loading.value = false
  }
}

const fetchEmployees = async () => {
  if (!canManageAttendance.value) return
  try {
    const res = await apiClient.get('/users?per_page=100').catch(() => ({ data: { data: [] } }))
    employeesOptions.value = res.data?.data || res.data || []
  } catch (err) {
    console.error(err)
  }
}

const openManualEntryModal = () => {
  manualForm.id = null
  manualForm.user_id = employeesOptions.value[0]?.id || authStore.user?.id
  manualForm.date = new Date().toISOString().split('T')[0]
  manualForm.clock_in = '08:30'
  manualForm.clock_out = '16:30'
  manualForm.status = 'present'
  manualForm.delay_minutes = 0
  manualForm.work_hours = 8
  manualForm.notes = ''
  showManualModal.value = true
}

const editLog = (log) => {
  manualForm.id = log.id
  manualForm.user_id = log.user_id || log.user?.id
  manualForm.date = log.date
  manualForm.clock_in = log.clock_in || ''
  manualForm.clock_out = log.clock_out || ''
  manualForm.status = log.status || 'present'
  manualForm.delay_minutes = log.delay_minutes || 0
  manualForm.work_hours = log.work_hours || 8
  manualForm.notes = log.notes || ''
  showManualModal.value = true
}

const deleteLog = async (log) => {
  if (!confirm(`تأكيد حذف حركة دوام الموظف بتاريخ ${log.date}؟`)) return
  try {
    await apiClient.delete(`/attendance/${log.id}`)
    showSuccess('تم حذف حركة الدوام بنجاح.')
    fetchData()
  } catch (err) {
    showError('فشل حذف الحركة.')
  }
}

const submitManualEntry = async () => {
  submitting.value = true
  try {
    await apiClient.post('/attendance', manualForm)
    showSuccess('تم حفظ حركة الدوام بنجاح.')
    showManualModal.value = false
    fetchData()
  } catch (err) {
    showError(err.response?.data?.message || 'فشل حفظ حركة الدوام.')
  } finally {
    submitting.value = false
  }
}

onMounted(() => {
  fetchData()
  fetchEmployees()
})
</script>
