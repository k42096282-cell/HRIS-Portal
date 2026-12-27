<template>
  <div class="space-y-6">
    <!-- Header with 4-Step Approval & Liquidity Rules -->
    <div class="bg-white rounded-3xl border border-slate-200/80 shadow-xs p-6 flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
      <div class="flex items-center gap-3.5">
        <div class="w-12 h-12 rounded-2xl bg-gradient-to-tr from-emerald-600 to-teal-500 text-white flex items-center justify-center font-bold shadow-xs">
          <Wallet class="w-6 h-6" />
        </div>
        <div>
          <div class="flex items-center gap-2 flex-wrap">
            <h1 class="text-xl font-bold text-slate-900">{{ $t('custodies.title') }}</h1>
            <span class="text-[10px] px-2.5 py-0.5 rounded-full font-bold bg-emerald-50 text-emerald-800 border border-emerald-200">
              {{ $t('custodies.policyBadge') }}
            </span>
          </div>
          <p class="text-slate-500 text-xs mt-1">
            {{ $t('custodies.subtitle') }}
          </p>
        </div>
      </div>

      <div class="flex items-center gap-2.5 flex-wrap">
        <!-- Contextual Export Report for Finance Managers & Super Admin -->
        <ModuleExportReportButton
          v-if="authStore.isSuperAdmin || authStore.hasPermission('advances.approve') || authStore.isHrAdmin"
          module="custodies"
          :button-label="$t('custodies.exportReport')"
          custom-class="bg-teal-50 hover:bg-teal-100 text-teal-800 border-teal-300"
        />

        <button
          @click="openNewCustodyModal"
          class="px-4 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl text-xs font-bold shadow-xs transition cursor-pointer flex items-center gap-1.5"
        >
          <Plus class="w-4 h-4" />
          <span>{{ $t('custodies.newCustodyReq') }}</span>
        </button>
      </div>
    </div>

    <!-- Active Custodies Cards Grid -->
    <div v-if="loading" class="p-8 text-center text-slate-400">
      <span class="inline-block w-8 h-8 border-2 border-emerald-600 border-t-transparent rounded-full animate-spin"></span>
    </div>

    <div v-else-if="custodies.length" class="grid grid-cols-1 md:grid-cols-3 gap-5">
      <div
        v-for="c in custodies"
        :key="c.id"
        class="bg-white rounded-3xl border border-slate-200/80 p-5 shadow-xs flex flex-col justify-between hover:shadow-md transition"
      >
        <div>
          <div class="flex items-center justify-between pb-3 border-b border-slate-100">
            <span class="text-xs font-mono font-extrabold text-slate-900">{{ c.custody_number }}</span>
            <span :class="statusBadge(c.status)" class="px-2.5 py-0.5 rounded-full text-[10px] font-bold">
              {{ formatStatus(c.status) }}
            </span>
          </div>

          <div class="py-4 space-y-2">
            <div class="flex justify-between items-baseline">
              <span class="text-xs text-slate-500 font-medium">{{ $t('custodies.ceiling') }}:</span>
              <span class="text-base font-black font-mono text-slate-900">{{ Number(c.total_amount).toLocaleString() }} {{ c.currency }}</span>
            </div>
            <div class="flex justify-between items-baseline">
              <span class="text-xs text-slate-500 font-medium">{{ $t('custodies.remaining') }}:</span>
              <span class="text-sm font-extrabold font-mono text-emerald-600">{{ Number(c.current_balance).toLocaleString() }} {{ c.currency }}</span>
            </div>
            <p class="text-xs text-slate-600 bg-slate-50 p-2.5 rounded-xl border border-slate-100 line-clamp-2">
              <strong>{{ $t('leaves.reason') }}:</strong> {{ c.purpose }}
            </p>
          </div>
        </div>

        <div class="pt-3 border-t border-slate-100 flex items-center gap-2">
          <button
            @click="openOperationModal(c, 'settlement')"
            class="flex-1 py-2 bg-blue-50 text-[#365895] hover:bg-blue-100 rounded-xl text-xs font-bold transition cursor-pointer"
          >
            {{ $t('custodies.operationSettle') }}
          </button>
          <button
            @click="openOperationModal(c, 'refill')"
            class="py-2 px-3 bg-emerald-50 text-emerald-700 hover:bg-emerald-100 rounded-xl text-xs font-bold transition cursor-pointer"
            :title="$t('custodies.operationRefinance')"
          >
            {{ $t('custodies.operationRefinance') }}
          </button>
          <button
            @click="openOperationModal(c, 'closure')"
            class="py-2 px-3 bg-rose-50 text-rose-700 hover:bg-rose-100 rounded-xl text-xs font-bold transition cursor-pointer"
            :title="$t('custodies.operationClose')"
          >
            {{ $t('custodies.operationClose') }}
          </button>
        </div>
      </div>
    </div>

    <!-- Empty State -->
    <div v-else class="bg-white rounded-3xl border border-dashed border-slate-200 p-12 text-center text-slate-400">
      <Wallet class="w-12 h-12 mx-auto text-slate-300 mb-3" />
      <p class="font-bold text-slate-600">{{ locale === 'ar' ? 'لا توجد عهد مالية مسجلة حالياً' : 'No financial custodies found' }}</p>
      <p class="text-xs text-slate-400 mt-1">{{ locale === 'ar' ? 'يمكنك تقديم طلب عهدة نقدية جديدة من الزر أعلاه' : 'You can request a new petty cash custody using the button above' }}</p>
    </div>

    <!-- New Custody Request Modal -->
    <div v-if="showNewModal" class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4">
      <div class="bg-white rounded-3xl max-w-lg w-full shadow-2xl border border-gray-200 overflow-hidden animate-in fade-in zoom-in-95 duration-200">
        <div class="p-6 bg-gradient-to-r from-emerald-800 to-teal-800 text-white flex justify-between items-center">
          <div class="flex items-center gap-3">
            <div class="w-10 h-10 rounded-xl bg-white/10 flex items-center justify-center">
              <Plus class="w-5 h-5 text-emerald-300" />
            </div>
            <div>
              <h3 class="font-bold text-base">{{ locale === 'ar' ? 'طلب عهدة نقدية جديدة' : 'New Financial Custody Request' }}</h3>
              <p class="text-xs text-emerald-200">{{ locale === 'ar' ? 'تمر بسلسلة اعتمادات: المسؤول المباشر -> المدير المالي -> الصرف' : 'Workflow: Direct Manager -> Finance Director -> Disbursement' }}</p>
            </div>
          </div>
          <button @click="showNewModal = false" class="text-white/70 hover:text-white cursor-pointer text-xl font-bold">&times;</button>
        </div>

        <form @submit.prevent="submitNewCustody" class="p-6 space-y-4">
          <div>
            <label class="block text-xs font-bold text-slate-700 mb-1.5">{{ locale === 'ar' ? 'نوع العهدة' : 'Custody Type' }} <span class="text-rose-500">*</span></label>
            <select v-model="newForm.type" required class="w-full rounded-xl border border-gray-300 px-3.5 py-2 text-sm bg-white focus:ring-2 focus:ring-emerald-600 focus:outline-none">
              <option value="temporary">{{ locale === 'ar' ? 'عهدة نقدية مؤقتة (لمهمة أو عملية محددة)' : 'Temporary Custody (For specific task)' }}</option>
              <option value="permanent">{{ locale === 'ar' ? 'عهدة نقدية مستديمة (دورية للأقسام)' : 'Permanent Petty Cash (Department regular)' }}</option>
            </select>
          </div>

          <div class="grid grid-cols-2 gap-3">
            <div>
              <label class="block text-xs font-bold text-slate-700 mb-1.5">{{ locale === 'ar' ? 'مبلغ العهدة المطلوب' : 'Requested Amount' }} <span class="text-rose-500">*</span></label>
              <input v-model.number="newForm.total_amount" type="number" min="1000" step="500" required class="w-full rounded-xl border border-gray-300 px-3.5 py-2 text-sm focus:ring-2 focus:ring-emerald-600 focus:outline-none" />
            </div>
            <div>
              <label class="block text-xs font-bold text-slate-700 mb-1.5">{{ locale === 'ar' ? 'العملة' : 'Currency' }}</label>
              <select v-model="newForm.currency" class="w-full rounded-xl border border-gray-300 px-3.5 py-2 text-sm bg-white focus:ring-2 focus:ring-emerald-600 focus:outline-none">
                <option value="SYP">SYP</option>
                <option value="USD">USD</option>
              </select>
            </div>
          </div>

          <div>
            <label class="block text-xs font-bold text-slate-700 mb-1.5">{{ locale === 'ar' ? 'غرض ومبررات طلب العهدة' : 'Business Purpose' }} <span class="text-rose-500">*</span></label>
            <textarea v-model="newForm.purpose" required rows="3" :placeholder="locale === 'ar' ? 'يرجى كتابة تفاصيل النفقات المتوقعة...' : 'Detailed justification for custody...'" class="w-full rounded-xl border border-gray-300 p-3 text-sm focus:ring-2 focus:ring-emerald-600 focus:outline-none"></textarea>
          </div>

          <div class="flex items-center justify-end gap-3 pt-3">
            <button type="button" @click="showNewModal = false" class="px-4 py-2 border border-gray-300 text-slate-700 rounded-xl text-xs font-bold hover:bg-slate-50 cursor-pointer">
              {{ $t('common.cancel') }}
            </button>
            <button type="submit" :disabled="submitting" class="px-5 py-2 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl text-xs font-bold shadow-xs transition flex items-center gap-2 cursor-pointer disabled:opacity-50">
              <span v-if="submitting" class="w-4 h-4 border-2 border-white border-t-transparent rounded-full animate-spin"></span>
              <span v-else>{{ locale === 'ar' ? 'إرسال طلب العهدة' : 'Submit Request' }}</span>
            </button>
          </div>
        </form>
      </div>
    </div>

    <!-- Custody Operation Modal (Settlement, Refill, Close) -->
    <div v-if="showOpModal" class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4">
      <div class="bg-white rounded-3xl max-w-lg w-full shadow-2xl border border-gray-200 overflow-hidden animate-in fade-in zoom-in-95 duration-200">
        <div class="p-6 bg-gradient-to-r from-blue-900 to-indigo-900 text-white flex justify-between items-center">
          <div>
            <h3 class="font-bold text-base">{{ getOpTitle(selectedOpType) }}</h3>
            <p class="text-xs text-blue-200">{{ locale === 'ar' ? 'عهدة رقم: ' : 'Custody #: ' }} {{ selectedCustody?.custody_number }}</p>
          </div>
          <button @click="showOpModal = false" class="text-white/70 hover:text-white cursor-pointer text-xl font-bold">&times;</button>
        </div>

        <form @submit.prevent="submitOperation" class="p-6 space-y-4">
          <div v-if="selectedOpType !== 'closure'">
            <label class="block text-xs font-bold text-slate-700 mb-1.5">{{ locale === 'ar' ? 'المبلغ' : 'Amount' }} <span class="text-rose-500">*</span></label>
            <input v-model.number="opForm.amount" type="number" min="0" required class="w-full rounded-xl border border-gray-300 px-3.5 py-2 text-sm focus:ring-2 focus:ring-blue-600 focus:outline-none" />
          </div>

          <div>
            <label class="block text-xs font-bold text-slate-700 mb-1.5">{{ locale === 'ar' ? 'البيان / أرقام الفواتير والتفاصيل' : 'Description / Invoices details' }} <span class="text-rose-500">*</span></label>
            <textarea v-model="opForm.description" required rows="3" :placeholder="locale === 'ar' ? 'بيان المشتريات أو مبررات طلب إعادة التمويل / الإغلاق...' : 'Details of expenses or reason...'" class="w-full rounded-xl border border-gray-300 p-3 text-sm focus:ring-2 focus:ring-blue-600 focus:outline-none"></textarea>
          </div>

          <div v-if="selectedOpType === 'settlement'">
            <label class="block text-xs font-bold text-slate-700 mb-1.5">
              {{ locale === 'ar' ? 'إرفاق الفواتير والمستندات أو التقاط صورة' : 'Attach Invoices / Take Photo' }}
            </label>
            <input
              type="file"
              accept="image/*,.pdf"
              capture="environment"
              multiple
              @change="handleInvoiceFiles"
              class="w-full rounded-xl border border-dashed border-slate-300 bg-slate-50 p-2.5 text-xs text-slate-600 file:me-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-bold file:bg-[#365895] file:text-white cursor-pointer"
            />
            <p v-if="opForm.files.length" class="text-[11px] text-emerald-700 font-semibold mt-1">
              {{ locale === 'ar' ? `تم اختيار ${opForm.files.length} ملف/فاتورة` : `${opForm.files.length} file(s) selected` }}
            </p>
            <p class="text-[11px] text-slate-500 mt-1">
              {{ locale === 'ar' ? 'الرصيد المتاح للتسوية:' : 'Available balance:' }}
              <strong class="font-mono text-emerald-700">{{ Number(selectedCustody?.current_balance || 0).toLocaleString() }} {{ selectedCustody?.currency }}</strong>
            </p>
          </div>

          <div class="flex items-center justify-end gap-3 pt-3">
            <button type="button" @click="showOpModal = false" class="px-4 py-2 border border-gray-300 text-slate-700 rounded-xl text-xs font-bold hover:bg-slate-50 cursor-pointer">
              {{ $t('common.cancel') }}
            </button>
            <button type="submit" :disabled="submitting" class="px-5 py-2 bg-[#365895] hover:bg-blue-800 text-white rounded-xl text-xs font-bold shadow-xs transition flex items-center gap-2 cursor-pointer disabled:opacity-50">
              <span v-if="submitting" class="w-4 h-4 border-2 border-white border-t-transparent rounded-full animate-spin"></span>
              <span v-else>{{ locale === 'ar' ? 'تأكيد العملية' : 'Confirm Action' }}</span>
            </button>
          </div>
        </form>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, reactive, onMounted } from 'vue'
import apiClient from '@/services/api'
import { useToast } from '@/composables/useToast'
import { useAuthStore } from '@/stores/auth'
import { useI18n } from 'vue-i18n'
import { Wallet, Plus } from 'lucide-vue-next'
import ModuleExportReportButton from '@/components/ModuleExportReportButton.vue'

const { showSuccess, showError } = useToast()
const authStore = useAuthStore()
const { t, locale } = useI18n()
const custodies = ref([])
const loading = ref(false)
const submitting = ref(false)

const showNewModal = ref(false)
const showOpModal = ref(false)
const selectedCustody = ref(null)
const selectedOpType = ref('')

const newForm = reactive({
  type: 'temporary',
  total_amount: 50000,
  currency: 'SYP',
  purpose: ''
})

const opForm = reactive({
  amount: 0,
  description: '',
  files: []
})

const handleInvoiceFiles = (e) => {
  opForm.files = Array.from(e.target.files || [])
}

const statusBadge = (s) => {
  const map = {
    active: 'bg-emerald-50 text-emerald-800 border border-emerald-200',
    pending_manager: 'bg-amber-50 text-amber-800 border border-amber-200',
    pending_finance_mgr: 'bg-purple-50 text-purple-800 border border-purple-200',
    pending_disbursement: 'bg-blue-50 text-blue-800 border border-blue-200',
    closed: 'bg-slate-100 text-slate-700 border border-slate-200',
  }
  return map[s] || 'bg-slate-100 text-slate-700'
}

const formatStatus = (s) => {
  const map = {
    active: t('custodies.statusActive'),
    pending_manager: t('custodies.statusPendingManager'),
    pending_finance_mgr: t('custodies.statusPendingFinance'),
    pending_disbursement: t('custodies.statusPendingDisburse'),
    closed: t('custodies.statusClosed'),
  }
  return map[s] || s
}

const getOpTitle = (type) => {
  if (locale.value === 'ar') {
    if (type === 'settlement') return 'تقديم تسوية فواتير للعهدة'
    if (type === 'refill') return 'طلب إعادة تمويل العهدة'
    if (type === 'closure') return 'طلب تصفية وإغلاق العهدة نهائياً'
    return 'عملية على العهدة'
  }
  if (type === 'settlement') return 'Submit Expense Settlement'
  if (type === 'refill') return 'Request Custody Refill'
  if (type === 'closure') return 'Request Custody Closure'
  return 'Custody Operation'
}

const fetchCustodies = async () => {
  loading.value = true
  try {
    const res = await apiClient.get('/custodies')
    custodies.value = res.data.custodies?.data || res.data.custodies || []
  } catch (err) {
    console.error(err)
  } finally {
    loading.value = false
  }
}

const openNewCustodyModal = () => {
  newForm.type = 'temporary'
  newForm.total_amount = 50000
  newForm.currency = 'SYP'
  newForm.purpose = ''
  showNewModal.value = true
}

const openOperationModal = (c, type) => {
  selectedCustody.value = c
  selectedOpType.value = type
  opForm.amount = type === 'closure' ? 0 : 1000
  opForm.description = ''
  opForm.files = []
  showOpModal.value = true
}

const submitNewCustody = async () => {
  submitting.value = true
  try {
    await apiClient.post('/custodies', newForm)
    showSuccess(locale.value === 'ar' ? 'تم رفع طلب العهدة النقدية بنجاح إلى مسؤولك المباشر.' : 'Custody request submitted successfully.')
    showNewModal.value = false
    fetchCustodies()
  } catch (err) {
    showError(err.response?.data?.message || (locale.value === 'ar' ? 'فشل إرسال طلب العهدة' : 'Failed to submit request'))
  } finally {
    submitting.value = false
  }
}

const submitOperation = async () => {
  if (!selectedCustody.value) return
  if (selectedOpType.value === 'settlement' && Number(opForm.amount) > Number(selectedCustody.value.current_balance || 0)) {
    showError(locale.value === 'ar'
      ? `مبلغ التسوية يتجاوز الرصيد المتاح (${Number(selectedCustody.value.current_balance || 0).toLocaleString()}).`
      : `Settlement amount exceeds available balance (${Number(selectedCustody.value.current_balance || 0).toLocaleString()}).`)
    return
  }
  submitting.value = true
  try {
    const formData = new FormData()
    formData.append('operation_type', selectedOpType.value)
    formData.append('amount', opForm.amount)
    formData.append('description', opForm.description)
    opForm.files.forEach((f) => formData.append('invoices[]', f))

    await apiClient.post(`/custodies/${selectedCustody.value.id}/operations`, formData, {
      headers: { 'Content-Type': 'multipart/form-data' }
    })
    showSuccess(locale.value === 'ar' ? 'تم تسجيل العملية بنجاح وإحالتها لسلسلة الاعتماد.' : 'Operation submitted successfully.')
    showOpModal.value = false
    fetchCustodies()
  } catch (err) {
    showError(err.response?.data?.message || (locale.value === 'ar' ? 'فشل تنفيذ العملية' : 'Failed to perform operation'))
  } finally {
    submitting.value = false
  }
}

onMounted(() => fetchCustodies())
</script>
