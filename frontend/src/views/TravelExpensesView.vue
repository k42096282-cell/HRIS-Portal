<template>
  <div class="space-y-6" :dir="locale === 'ar' ? 'rtl' : 'ltr'">
    <!-- Header -->
    <div class="bg-white rounded-2xl border border-gray-200/80 shadow-xs p-6 flex flex-wrap justify-between items-center gap-4">
      <div>
        <h1 class="text-2xl font-bold text-[#1E293B]">{{ $t('travel.title') }}</h1>
        <p class="text-gray-500 mt-1">{{ $t('travel.subtitle') }}</p>
      </div>
      <div class="flex items-center gap-2.5 flex-wrap">
        <!-- Export button for Finance/HR -->
        <ModuleExportReportButton
          v-if="authStore.isSuperAdmin || authStore.hasPermission('travel.manage') || authStore.isHrAdmin"
          module="travel"
          :button-label="$t('travel.exportReport')"
          custom-class="bg-indigo-50 hover:bg-indigo-100 text-indigo-800 border-indigo-300"
        />
        <button
          class="bg-[#365895] text-white px-4 py-2 rounded-xl font-semibold cursor-pointer hover:bg-[#2a4677] transition-colors"
          @click="openNewTripModal"
        >
          {{ $t('travel.newTrip') }}
        </button>
      </div>
    </div>

    <!-- Summary Stats (Finance/Manager view) -->
    <div v-if="authStore.isSuperAdmin || authStore.hasPermission('travel.manage')" class="grid grid-cols-2 md:grid-cols-4 gap-4">
      <div class="bg-white rounded-2xl border border-gray-200/80 shadow-xs p-5 text-center">
        <div class="text-2xl font-bold text-[#365895]">{{ trips.length }}</div>
        <div class="text-sm text-gray-500 mt-1">{{ $t('travel.totalTrips') }}</div>
      </div>
      <div class="bg-white rounded-2xl border border-gray-200/80 shadow-xs p-5 text-center">
        <div class="text-2xl font-bold text-amber-500">{{ pendingTrips.length }}</div>
        <div class="text-sm text-gray-500 mt-1">{{ $t('travel.pendingApproval') }}</div>
      </div>
      <div class="bg-white rounded-2xl border border-gray-200/80 shadow-xs p-5 text-center">
        <div class="text-2xl font-bold text-green-600">{{ approvedTrips.length }}</div>
        <div class="text-sm text-gray-500 mt-1">{{ $t('travel.approved') }}</div>
      </div>
      <div class="bg-white rounded-2xl border border-gray-200/80 shadow-xs p-5 text-center">
        <div class="text-2xl font-bold text-red-500">{{ unsettledAdvances.length }}</div>
        <div class="text-sm text-gray-500 mt-1">{{ $t('travel.unsettled') }}</div>
      </div>
    </div>

    <!-- Loading -->
    <div v-if="isLoading" class="flex justify-center py-16">
      <div class="animate-spin rounded-full h-10 w-10 border-b-2 border-[#365895]"></div>
    </div>

    <!-- Trips List -->
    <div v-else-if="trips.length > 0" class="space-y-4">
      <div
        v-for="trip in trips"
        :key="trip.id"
        class="bg-white rounded-2xl border border-gray-200/80 shadow-xs p-6"
      >
        <div class="flex flex-wrap justify-between items-start gap-4">
          <div class="flex-1 min-w-0">
            <div class="flex items-center gap-3 mb-3">
              <span class="text-xs font-mono bg-gray-100 text-gray-600 px-2 py-1 rounded-lg">
                TR-{{ String(trip.id).padStart(4, '0') }}
              </span>
              <span :class="statusBadge(trip.status)" class="text-xs font-semibold px-2.5 py-1 rounded-full">
                {{ $t('travel.statuses.' + trip.status) || trip.status }}
              </span>
            </div>
            <h3 class="font-bold text-gray-800 text-lg">{{ trip.destination }}</h3>
            <div class="grid grid-cols-2 md:grid-cols-4 gap-3 mt-3 text-sm">
              <div>
                <span class="text-gray-400 block text-xs mb-0.5">{{ $t('travel.startDate') }}</span>
                <span class="font-medium">{{ formatDate(trip.start_date) }}</span>
              </div>
              <div>
                <span class="text-gray-400 block text-xs mb-0.5">{{ $t('travel.endDate') }}</span>
                <span class="font-medium">{{ formatDate(trip.end_date) }}</span>
              </div>
              <div>
                <span class="text-gray-400 block text-xs mb-0.5">{{ $t('travel.estimatedCost') }}</span>
                <span class="font-medium">{{ formatCurrency(trip.estimated_cost, trip.currency) }}</span>
              </div>
              <div v-if="trip.actual_cost > 0">
                <span class="text-gray-400 block text-xs mb-0.5">{{ $t('travel.actualCost') }}</span>
                <span class="font-medium text-green-700">{{ formatCurrency(trip.actual_cost, trip.currency) }}</span>
              </div>
            </div>
            <p class="text-gray-500 text-sm mt-2">{{ trip.business_purpose }}</p>
            <!-- Employee name (for manager/admin view) -->
            <p v-if="trip.user" class="text-xs text-indigo-600 mt-1">
              {{ $t('common.employee') }}: {{ trip.user?.name }}
            </p>
          </div>

          <!-- Action Buttons -->
          <div class="flex flex-col gap-2">
            <!-- Manager Approve -->
            <button
              v-if="canApproveAsManager(trip)"
              @click="approveAsManager(trip.id)"
              class="text-xs bg-green-50 text-green-700 border border-green-200 px-3 py-1.5 rounded-lg hover:bg-green-100 font-semibold transition-colors"
            >
              {{ $t('travel.approveManager') }}
            </button>
            <!-- Finance Approve -->
            <button
              v-if="canApproveAsFinance(trip)"
              @click="approveAsFinance(trip.id)"
              class="text-xs bg-blue-50 text-blue-700 border border-blue-200 px-3 py-1.5 rounded-lg hover:bg-blue-100 font-semibold transition-colors"
            >
              {{ $t('travel.approveFinance') }}
            </button>
            <!-- Submit Settlement -->
            <button
              v-if="canSettle(trip)"
              @click="openSettleModal(trip)"
              class="text-xs bg-amber-50 text-amber-700 border border-amber-200 px-3 py-1.5 rounded-lg hover:bg-amber-100 font-semibold transition-colors"
            >
              {{ $t('travel.submitSettlement') }}
            </button>
          </div>
        </div>
      </div>
    </div>

    <!-- Empty State -->
    <div v-else class="bg-white rounded-2xl border border-dashed border-gray-300 p-16 text-center">
      <div class="text-5xl mb-4">✈️</div>
      <h3 class="font-bold text-gray-700 text-lg">{{ $t('travel.noTrips') }}</h3>
      <p class="text-gray-400 mt-2">{{ $t('travel.noTripsDesc') }}</p>
      <button
        class="mt-6 bg-[#365895] text-white px-6 py-2.5 rounded-xl font-semibold hover:bg-[#2a4677] transition-colors"
        @click="openNewTripModal"
      >
        {{ $t('travel.newTrip') }}
      </button>
    </div>

    <!-- New Trip Modal -->
    <div v-if="showNewTripModal" class="fixed inset-0 bg-black/50 z-50 flex items-center justify-center p-4" @click.self="showNewTripModal = false">
      <div class="bg-white rounded-2xl shadow-2xl w-full max-w-lg" :dir="locale === 'ar' ? 'rtl' : 'ltr'">
        <div class="p-6 border-b border-gray-100">
          <h2 class="text-xl font-bold text-[#1E293B]">{{ $t('travel.newTripRequest') }}</h2>
          <p class="text-sm text-gray-500 mt-1">{{ $t('travel.newTripDesc') }}</p>
        </div>
        <form @submit.prevent="submitNewTrip" class="p-6 space-y-4">
          <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">{{ $t('travel.destination') }} *</label>
            <input
              v-model="tripForm.destination"
              type="text"
              required
              :placeholder="$t('travel.destinationPlaceholder')"
              class="w-full border border-gray-300 rounded-xl px-4 py-2.5 focus:ring-2 focus:ring-[#365895] focus:border-transparent outline-none text-sm"
            />
          </div>
          <div class="grid grid-cols-2 gap-4">
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1">{{ $t('travel.startDate') }} *</label>
              <input v-model="tripForm.start_date" type="date" required class="w-full border border-gray-300 rounded-xl px-4 py-2.5 focus:ring-2 focus:ring-[#365895] outline-none text-sm" />
            </div>
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1">{{ $t('travel.endDate') }} *</label>
              <input v-model="tripForm.end_date" type="date" required :min="tripForm.start_date" class="w-full border border-gray-300 rounded-xl px-4 py-2.5 focus:ring-2 focus:ring-[#365895] outline-none text-sm" />
            </div>
          </div>
          <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">{{ $t('travel.businessPurpose') }} *</label>
            <textarea
              v-model="tripForm.business_purpose"
              required
              rows="3"
              :placeholder="$t('travel.businessPurposePlaceholder')"
              class="w-full border border-gray-300 rounded-xl px-4 py-2.5 focus:ring-2 focus:ring-[#365895] outline-none text-sm resize-none"
            ></textarea>
          </div>
          <div class="grid grid-cols-2 gap-4">
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1">{{ $t('travel.estimatedCost') }}</label>
              <input v-model.number="tripForm.estimated_cost" type="number" min="0" step="0.01" class="w-full border border-gray-300 rounded-xl px-4 py-2.5 focus:ring-2 focus:ring-[#365895] outline-none text-sm" />
            </div>
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1">{{ $t('travel.perDiemRate') }}</label>
              <input v-model.number="tripForm.per_diem_daily_rate" type="number" min="0" step="0.01" class="w-full border border-gray-300 rounded-xl px-4 py-2.5 focus:ring-2 focus:ring-[#365895] outline-none text-sm" />
            </div>
          </div>
          <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">{{ $t('common.currency') }}</label>
            <select v-model="tripForm.currency" class="w-full border border-gray-300 rounded-xl px-4 py-2.5 focus:ring-2 focus:ring-[#365895] outline-none text-sm">
              <option value="USD">USD</option>
              <option value="SYP">SYP</option>
            </select>
          </div>
          <div class="flex gap-3 pt-2">
            <button type="button" @click="showNewTripModal = false" class="flex-1 border border-gray-300 text-gray-700 py-2.5 rounded-xl font-semibold hover:bg-gray-50 transition-colors text-sm">
              {{ $t('common.cancel') }}
            </button>
            <button type="submit" :disabled="submitting" class="flex-1 bg-[#365895] text-white py-2.5 rounded-xl font-semibold hover:bg-[#2a4677] transition-colors disabled:opacity-60 text-sm">
              {{ submitting ? $t('common.submitting') : $t('travel.submitRequest') }}
            </button>
          </div>
        </form>
      </div>
    </div>

    <!-- Settlement Modal -->
    <div v-if="showSettleModal" class="fixed inset-0 bg-black/50 z-50 flex items-center justify-center p-4" @click.self="showSettleModal = false">
      <div class="bg-white rounded-2xl shadow-2xl w-full max-w-md" :dir="locale === 'ar' ? 'rtl' : 'ltr'">
        <div class="p-6 border-b border-gray-100">
          <h2 class="text-xl font-bold text-[#1E293B]">{{ $t('travel.submitSettlement') }}</h2>
          <p class="text-sm text-gray-500 mt-1">{{ selectedTrip?.destination }}</p>
        </div>
        <form @submit.prevent="submitSettlement" class="p-6 space-y-4">
          <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">{{ $t('travel.actualCost') }} *</label>
            <input v-model.number="settleForm.actual_cost" type="number" min="0" step="0.01" required class="w-full border border-gray-300 rounded-xl px-4 py-2.5 focus:ring-2 focus:ring-[#365895] outline-none text-sm" />
          </div>
          <div class="flex gap-3 pt-2">
            <button type="button" @click="showSettleModal = false" class="flex-1 border border-gray-300 text-gray-700 py-2.5 rounded-xl font-semibold hover:bg-gray-50 transition-colors text-sm">
              {{ $t('common.cancel') }}
            </button>
            <button type="submit" :disabled="submitting" class="flex-1 bg-[#365895] text-white py-2.5 rounded-xl font-semibold hover:bg-[#2a4677] transition-colors disabled:opacity-60 text-sm">
              {{ submitting ? $t('common.submitting') : $t('common.submit') }}
            </button>
          </div>
        </form>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue'
import { useI18n } from 'vue-i18n'
import apiClient from '@/services/api'
import { useToast } from '@/composables/useToast'
import { useAuthStore } from '@/stores/auth'
import ModuleExportReportButton from '@/components/ModuleExportReportButton.vue'

const { t, locale } = useI18n()
const { showSuccess, showError } = useToast()
const authStore = useAuthStore()

const isLoading = ref(false)
const submitting = ref(false)
const trips = ref([])
const unsettledAdvances = ref([])
const showNewTripModal = ref(false)
const showSettleModal = ref(false)
const selectedTrip = ref(null)

const tripForm = ref({
  destination: '',
  start_date: '',
  end_date: '',
  business_purpose: '',
  estimated_cost: null,
  per_diem_daily_rate: null,
  currency: 'USD',
})

const settleForm = ref({ actual_cost: null })

// Computed
const pendingTrips = computed(() => trips.value.filter(t => t.status === 'submitted'))
const approvedTrips = computed(() => trips.value.filter(t => ['manager_approved', 'finance_approved'].includes(t.status)))

// Status badge styling
const statusBadge = (status) => {
  const map = {
    submitted: 'bg-amber-100 text-amber-700',
    manager_approved: 'bg-blue-100 text-blue-700',
    finance_approved: 'bg-green-100 text-green-700',
    completed: 'bg-gray-100 text-gray-600',
    rejected: 'bg-red-100 text-red-700',
  }
  return map[status] || 'bg-gray-100 text-gray-600'
}

// Permission checks
const canApproveAsManager = (trip) =>
  trip.status === 'submitted' &&
  (authStore.isSuperAdmin || authStore.hasPermission('travel.approve_manager'))

const canApproveAsFinance = (trip) =>
  trip.status === 'manager_approved' &&
  (authStore.isSuperAdmin || authStore.hasPermission('travel.approve_finance') || authStore.hasPermission('travel.manage'))

const canSettle = (trip) =>
  trip.status === 'finance_approved' &&
  trip.user_id === authStore.user?.id

// Fetch trips — uses correct endpoint: /travel
const fetchTrips = async () => {
  isLoading.value = true
  try {
    const res = await apiClient.get('/travel')
    trips.value = res.data?.trips?.data || res.data?.trips || []
    unsettledAdvances.value = res.data?.unsettled_advances || []
  } catch (e) {
    console.error('Travel fetch error:', e)
  } finally {
    isLoading.value = false
  }
}

const openNewTripModal = () => {
  tripForm.value = {
    destination: '',
    start_date: '',
    end_date: '',
    business_purpose: '',
    estimated_cost: null,
    per_diem_daily_rate: null,
    currency: 'USD',
  }
  showNewTripModal.value = true
}

const submitNewTrip = async () => {
  submitting.value = true
  try {
    const payload = {
      destination: tripForm.value.destination,
      start_date: tripForm.value.start_date,
      end_date: tripForm.value.end_date,
      business_purpose: tripForm.value.business_purpose,
      currency: tripForm.value.currency,
    }
    if (tripForm.value.estimated_cost) payload.estimated_cost = tripForm.value.estimated_cost
    if (tripForm.value.per_diem_daily_rate) payload.per_diem_daily_rate = tripForm.value.per_diem_daily_rate

    await apiClient.post('/travel', payload)
    showSuccess(t('travel.requestSubmitted'))
    showNewTripModal.value = false
    await fetchTrips()
  } catch (e) {
    const msg = e.response?.data?.message || t('common.errorOccurred')
    showError(msg)
  } finally {
    submitting.value = false
  }
}

const approveAsManager = async (tripId) => {
  try {
    await apiClient.patch(`/travel/${tripId}/approve-manager`)
    showSuccess(t('travel.approvedManager'))
    await fetchTrips()
  } catch (e) {
    showError(e.response?.data?.message || t('common.errorOccurred'))
  }
}

const approveAsFinance = async (tripId) => {
  try {
    await apiClient.patch(`/travel/${tripId}/approve-finance`)
    showSuccess(t('travel.approvedFinance'))
    await fetchTrips()
  } catch (e) {
    showError(e.response?.data?.message || t('common.errorOccurred'))
  }
}

const openSettleModal = (trip) => {
  selectedTrip.value = trip
  settleForm.value = { actual_cost: null }
  showSettleModal.value = true
}

const submitSettlement = async () => {
  submitting.value = true
  try {
    await apiClient.post(`/travel/${selectedTrip.value.id}/settle`, settleForm.value)
    showSuccess(t('travel.settlementSubmitted'))
    showSettleModal.value = false
    await fetchTrips()
  } catch (e) {
    showError(e.response?.data?.message || t('common.errorOccurred'))
  } finally {
    submitting.value = false
  }
}

const formatDate = (date) => {
  if (!date) return '-'
  return new Date(date).toLocaleDateString(locale.value === 'ar' ? 'ar-SA' : 'en-US', {
    year: 'numeric', month: 'short', day: 'numeric'
  })
}

const formatCurrency = (amount, currency = 'USD') => {
  const val = Number(amount || 0)
  return `${val.toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 })} ${currency}`
}

onMounted(fetchTrips)
</script>
