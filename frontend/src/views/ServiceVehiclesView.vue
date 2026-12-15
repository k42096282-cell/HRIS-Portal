<template>
  <div class="space-y-6">
    <!-- Header -->
    <div class="bg-white rounded-3xl border border-slate-200/80 shadow-xs p-6 flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
      <div class="flex items-center gap-3.5">
        <div class="w-12 h-12 rounded-2xl bg-gradient-to-tr from-indigo-600 to-blue-500 text-white flex items-center justify-center font-bold shadow-xs">
          <Car class="w-6 h-6" />
        </div>
        <div>
          <div class="flex items-center gap-2 flex-wrap">
            <h1 class="text-xl font-bold text-slate-900">{{ $t('vehicles.title') }}</h1>
            <span class="text-[10px] px-2.5 py-0.5 rounded-full font-bold bg-indigo-50 text-indigo-800 border border-indigo-200">
              {{ $t('vehicles.dispatchBadge') }}
            </span>
          </div>
          <p class="text-slate-500 text-xs mt-1">
            {{ $t('vehicles.subtitle') }}
          </p>
        </div>
      </div>

      <button
        @click="openNewRequestModal"
        class="px-4 py-2.5 bg-[#365895] hover:bg-blue-800 text-white rounded-xl text-xs font-bold shadow-xs transition cursor-pointer flex items-center gap-1.5"
      >
        <Plus class="w-4 h-4" />
        <span>{{ $t('vehicles.newRequest') }}</span>
      </button>
    </div>

    <!-- Vehicles Requests Table -->
    <div class="bg-white rounded-3xl border border-slate-200/80 shadow-xs overflow-hidden">
      <div class="p-5 border-b border-slate-100 flex justify-between items-center">
        <h3 class="text-xs font-bold text-slate-700">{{ $t('vehicles.requestsLog') }}</h3>
      </div>

      <div v-if="loading" class="p-8 text-center text-slate-400">
        <span class="inline-block w-8 h-8 border-2 border-[#365895] border-t-transparent rounded-full animate-spin"></span>
      </div>

      <div v-else class="overflow-x-auto">
        <table class="w-full text-left text-xs whitespace-nowrap rtl:text-right">
          <thead class="text-[11px] text-slate-500 uppercase bg-slate-50 border-b border-slate-200">
            <tr>
              <th class="px-5 py-3.5 font-bold">{{ $t('vehicles.requestNumber') }}</th>
              <th class="px-5 py-3.5 font-bold">{{ $t('vehicles.employee') }}</th>
              <th class="px-5 py-3.5 font-bold">{{ $t('vehicles.destination') }}</th>
              <th class="px-5 py-3.5 font-bold">{{ $t('vehicles.departureTime') }}</th>
              <th class="px-5 py-3.5 font-bold">{{ $t('vehicles.assignedCarDriver') }}</th>
              <th class="px-5 py-3.5 font-bold">{{ $t('vehicles.status') }}</th>
              <th v-if="canDispatch" class="px-5 py-3.5 font-bold text-right">{{ $t('common.actions') }}</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-100">
            <tr v-for="req in requests" :key="req.id" class="hover:bg-slate-50/50 transition">
              <td class="px-5 py-3.5 font-mono font-bold text-slate-800">{{ req.request_number }}</td>
              <td class="px-5 py-3.5 font-bold text-slate-900">{{ req.user?.name }} ({{ req.user?.employee_id }})</td>
              <td class="px-5 py-3.5 font-medium text-slate-800">{{ req.destination }}</td>
              <td class="px-5 py-3.5 font-mono text-slate-600">{{ formatDate(req.departure_time) }}</td>
              <td class="px-5 py-3.5">
                <span v-if="req.vehicle_assigned" class="font-bold text-[#365895]">
                  {{ req.vehicle_assigned }} &bull; {{ req.driver_assigned }}
                </span>
                <span v-else class="text-slate-400">{{ $t('vehicles.pendingAllocation') }}</span>
              </td>
              <td class="px-5 py-3.5">
                <span :class="statusClass(req.status)" class="px-2.5 py-1 rounded-full font-bold text-[10px]">
                  {{ formatStatus(req.status) }}
                </span>
              </td>
              <td v-if="canDispatch" class="px-5 py-3.5 text-right">
                <button
                  v-if="req.status === 'pending_review' || req.status === 'approved'"
                  @click="openDispatchModal(req)"
                  class="px-3 py-1.5 bg-blue-50 text-[#365895] hover:bg-blue-100 rounded-lg text-xs font-bold transition cursor-pointer"
                >
                  {{ locale === 'ar' ? 'تعيين سيارة وسائق' : 'Assign Fleet' }}
                </button>
              </td>
            </tr>
            <tr v-if="!requests.length">
              <td colspan="7" class="px-5 py-10 text-center text-slate-400">{{ $t('vehicles.noRequests') }}</td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>

    <!-- New Vehicle Request Modal -->
    <div v-if="showRequestModal" class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4">
      <div class="bg-white rounded-3xl max-w-lg w-full shadow-2xl border border-gray-200 overflow-hidden animate-in fade-in zoom-in-95 duration-200">
        <div class="p-6 bg-gradient-to-r from-blue-900 to-indigo-900 text-white flex justify-between items-center">
          <div class="flex items-center gap-3">
            <div class="w-10 h-10 rounded-xl bg-white/10 flex items-center justify-center">
              <Car class="w-5 h-5 text-blue-200" />
            </div>
            <div>
              <h3 class="font-bold text-base">{{ locale === 'ar' ? 'طلب سيارة خدمة لمهمة عمل' : 'Service Vehicle Mission Request' }}</h3>
              <p class="text-xs text-blue-200">{{ locale === 'ar' ? 'تصل إشعارات الطلب لمسؤول الحركة والأسطول' : 'Dispatched to Fleet Management' }}</p>
            </div>
          </div>
          <button @click="showRequestModal = false" class="text-white/70 hover:text-white cursor-pointer text-xl font-bold">&times;</button>
        </div>

        <form @submit.prevent="submitVehicleRequest" class="p-6 space-y-4">
          <div>
            <label class="block text-xs font-bold text-slate-700 mb-1.5">{{ locale === 'ar' ? 'الوجهة / مسار المهمة' : 'Destination / Route' }} <span class="text-rose-500">*</span></label>
            <input v-model="form.destination" required type="text" :placeholder="locale === 'ar' ? 'مثال: جولة على فروع دمشق / مستودعات عدرا...' : 'e.g., Regional Offices / Port Warehouse...'" class="w-full rounded-xl border border-gray-300 px-3.5 py-2 text-sm focus:ring-2 focus:ring-[#365895] focus:outline-none" />
          </div>

          <div class="grid grid-cols-2 gap-3">
            <div>
              <label class="block text-xs font-bold text-slate-700 mb-1.5">{{ locale === 'ar' ? 'وقت الانطلاق' : 'Departure Time' }} <span class="text-rose-500">*</span></label>
              <input v-model="form.departure_time" required type="datetime-local" class="w-full rounded-xl border border-gray-300 px-3 py-2 text-sm focus:ring-2 focus:ring-[#365895] focus:outline-none" />
            </div>
            <div>
              <label class="block text-xs font-bold text-slate-700 mb-1.5">{{ locale === 'ar' ? 'وقت العودة التقديري' : 'Estimated Return' }} <span class="text-rose-500">*</span></label>
              <input v-model="form.estimated_return_time" required type="datetime-local" class="w-full rounded-xl border border-gray-300 px-3 py-2 text-sm focus:ring-2 focus:ring-[#365895] focus:outline-none" />
            </div>
          </div>

          <div class="grid grid-cols-2 gap-3">
            <div>
              <label class="block text-xs font-bold text-slate-700 mb-1.5">{{ locale === 'ar' ? 'عدد الركاب' : 'Passengers' }}</label>
              <input v-model.number="form.passengers_count" type="number" min="1" max="15" class="w-full rounded-xl border border-gray-300 px-3.5 py-2 text-sm focus:ring-2 focus:ring-[#365895] focus:outline-none" />
            </div>
          </div>

          <div>
            <label class="block text-xs font-bold text-slate-700 mb-1.5">{{ locale === 'ar' ? 'الغرض من المهمة والتفاصيل' : 'Business Purpose' }} <span class="text-rose-500">*</span></label>
            <textarea v-model="form.business_purpose" required rows="3" :placeholder="locale === 'ar' ? 'شرح سبب طلب السيارة والمهام المطلوب إنجازها...' : 'Details and purpose of mission...'" class="w-full rounded-xl border border-gray-300 p-3 text-sm focus:ring-2 focus:ring-[#365895] focus:outline-none"></textarea>
          </div>

          <div class="flex items-center justify-end gap-3 pt-3">
            <button type="button" @click="showRequestModal = false" class="px-4 py-2 border border-gray-300 text-slate-700 rounded-xl text-xs font-bold hover:bg-slate-50 cursor-pointer">
              {{ $t('common.cancel') }}
            </button>
            <button type="submit" :disabled="submitting" class="px-5 py-2 bg-[#365895] hover:bg-blue-800 text-white rounded-xl text-xs font-bold shadow-xs transition flex items-center gap-2 cursor-pointer disabled:opacity-50">
              <span v-if="submitting" class="w-4 h-4 border-2 border-white border-t-transparent rounded-full animate-spin"></span>
              <span v-else>{{ locale === 'ar' ? 'إرسال الطلب' : 'Submit Request' }}</span>
            </button>
          </div>
        </form>
      </div>
    </div>

    <!-- Dispatch Fleet Assign Modal (Admin / Fleet Manager) -->
    <div v-if="showDispatchModal" class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4">
      <div class="bg-white rounded-3xl max-w-lg w-full shadow-2xl border border-gray-200 overflow-hidden animate-in fade-in zoom-in-95 duration-200">
        <div class="p-6 bg-gradient-to-r from-emerald-800 to-teal-800 text-white flex justify-between items-center">
          <div>
            <h3 class="font-bold text-base">{{ locale === 'ar' ? 'تعيين السيارة والسائق للطلب' : 'Dispatch Vehicle & Driver' }}</h3>
            <p class="text-xs text-emerald-200">{{ selectedReq?.request_number }} &bull; {{ selectedReq?.user?.name }}</p>
          </div>
          <button @click="showDispatchModal = false" class="text-white/70 hover:text-white cursor-pointer text-xl font-bold">&times;</button>
        </div>

        <form @submit.prevent="submitDispatch" class="p-6 space-y-4">
          <div>
            <label class="block text-xs font-bold text-slate-700 mb-1.5">{{ locale === 'ar' ? 'السيارة المخصصة ورقم اللوحة' : 'Vehicle & Plate #' }} <span class="text-rose-500">*</span></label>
            <input v-model="dispatchForm.vehicle_assigned" required type="text" :placeholder="locale === 'ar' ? 'مثال: تويوتا كورولا - لوحة 849204' : 'e.g. Toyota Hilux (Plate 1234)'" class="w-full rounded-xl border border-gray-300 px-3.5 py-2 text-sm focus:ring-2 focus:ring-emerald-600 focus:outline-none" />
          </div>

          <div>
            <label class="block text-xs font-bold text-slate-700 mb-1.5">{{ locale === 'ar' ? 'اسم السائق ورقم هاتفه' : 'Driver Name & Phone' }} <span class="text-rose-500">*</span></label>
            <input v-model="dispatchForm.driver_assigned" required type="text" :placeholder="locale === 'ar' ? 'مثال: سامر العلي (0944123456)' : 'e.g. John Doe (+963...)'" class="w-full rounded-xl border border-gray-300 px-3.5 py-2 text-sm focus:ring-2 focus:ring-emerald-600 focus:outline-none" />
          </div>

          <div>
            <label class="block text-xs font-bold text-slate-700 mb-1.5">{{ locale === 'ar' ? 'ملاحظات الحركة' : 'Notes' }}</label>
            <input v-model="dispatchForm.notes" type="text" class="w-full rounded-xl border border-gray-300 px-3.5 py-2 text-sm focus:ring-2 focus:ring-emerald-600 focus:outline-none" />
          </div>

          <div class="flex items-center justify-end gap-3 pt-3">
            <button type="button" @click="showDispatchModal = false" class="px-4 py-2 border border-gray-300 text-slate-700 rounded-xl text-xs font-bold hover:bg-slate-50 cursor-pointer">
              {{ $t('common.cancel') }}
            </button>
            <button type="submit" :disabled="submitting" class="px-5 py-2 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl text-xs font-bold shadow-xs transition flex items-center gap-2 cursor-pointer disabled:opacity-50">
              <span v-if="submitting" class="w-4 h-4 border-2 border-white border-t-transparent rounded-full animate-spin"></span>
              <span v-else>{{ locale === 'ar' ? 'تأكيد التعيين والإشعار' : 'Dispatch & Notify' }}</span>
            </button>
          </div>
        </form>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, reactive, computed, onMounted } from 'vue'
import { useI18n } from 'vue-i18n'
import apiClient from '@/services/api'
import { useToast } from '@/composables/useToast'
import { useAuthStore } from '@/stores/auth'
import { Car, Plus } from 'lucide-vue-next'

const { t, locale } = useI18n()
const { showSuccess, showError } = useToast()
const authStore = useAuthStore()

const requests = ref([])
const loading = ref(false)
const submitting = ref(false)
const showRequestModal = ref(false)
const showDispatchModal = ref(false)
const selectedReq = ref(null)

const canDispatch = computed(() => {
  return authStore.isSuperAdmin || authStore.isHrAdmin || authStore.hasPermission('fleet.manage') || authStore.hasPermission('assets.manage')
})

const form = reactive({
  destination: '',
  departure_time: '',
  estimated_return_time: '',
  passengers_count: 1,
  business_purpose: ''
})

const dispatchForm = reactive({
  vehicle_assigned: '',
  driver_assigned: '',
  notes: ''
})

const formatDate = (d) => {
  if (!d) return '—'
  return new Date(d).toLocaleString(locale.value === 'ar' ? 'ar-SY' : 'en-US', { dateStyle: 'short', timeStyle: 'short' })
}

const statusClass = (s) => {
  const map = {
    pending_review: 'bg-amber-50 text-amber-800 border border-amber-200',
    approved: 'bg-emerald-50 text-emerald-800 border border-emerald-200',
    dispatched: 'bg-blue-50 text-blue-800 border border-blue-200',
    completed: 'bg-slate-100 text-slate-700 border border-slate-200',
  }
  return map[s] || 'bg-slate-100 text-slate-700'
}

const formatStatus = (s) => {
  const map = {
    pending_review: t('vehicles.statusPending'),
    approved: t('vehicles.statusApproved'),
    dispatched: t('vehicles.statusDispatched'),
    completed: t('vehicles.statusCompleted'),
  }
  return map[s] || s
}

const fetchRequests = async () => {
  loading.value = true
  try {
    const res = await apiClient.get('/service-vehicles')
    requests.value = res.data.data || res.data || []
  } catch (err) {
    console.error(err)
  } finally {
    loading.value = false
  }
}

const openNewRequestModal = () => {
  const now = new Date()
  const later = new Date(now.getTime() + 4 * 60 * 60 * 1000)
  form.destination = ''
  form.departure_time = now.toISOString().slice(0, 16)
  form.estimated_return_time = later.toISOString().slice(0, 16)
  form.passengers_count = 1
  form.business_purpose = ''
  showRequestModal.value = true
}

const openDispatchModal = (req) => {
  selectedReq.value = req
  dispatchForm.vehicle_assigned = req.vehicle_assigned || ''
  dispatchForm.driver_assigned = req.driver_assigned || ''
  dispatchForm.notes = ''
  showDispatchModal.value = true
}

const submitVehicleRequest = async () => {
  submitting.value = true
  try {
    await apiClient.post('/service-vehicles', form)
    showSuccess(locale.value === 'ar' ? 'تم إرسال طلب سيارة الخدمة بنجاح.' : 'Vehicle request submitted successfully.')
    showRequestModal.value = false
    fetchRequests()
  } catch (err) {
    showError(err.response?.data?.message || (locale.value === 'ar' ? 'فشل تقديم الطلب' : 'Failed to submit request'))
  } finally {
    submitting.value = false
  }
}

const submitDispatch = async () => {
  if (!selectedReq.value) return
  submitting.value = true
  try {
    await apiClient.patch(`/service-vehicles/${selectedReq.value.id}/assign`, dispatchForm)
    showSuccess(locale.value === 'ar' ? 'تم تعيين السيارة والسائق وإشعار الموظف بنجاح.' : 'Fleet assigned and employee notified.')
    showDispatchModal.value = false
    fetchRequests()
  } catch (err) {
    showError(err.response?.data?.message || (locale.value === 'ar' ? 'فشل تعيين السيارة' : 'Failed to assign fleet'))
  } finally {
    submitting.value = false
  }
}

onMounted(() => fetchRequests())
</script>
