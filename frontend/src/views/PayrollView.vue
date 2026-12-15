<template>
  <div class="space-y-6">
    <!-- Header with Syrian Labor Law & Corporate Compliance Context -->
    <div class="bg-white rounded-2xl border border-gray-200/80 shadow-xs p-6 flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
      <div>
        <div class="flex items-center gap-2 flex-wrap">
          <h1 class="text-2xl font-bold text-gray-900">{{ $t('payroll.title') }}</h1>
          <span class="text-xs px-2.5 py-0.5 rounded-full font-bold bg-blue-100 text-[#365895]">
            {{ $t('payroll.corporateComplianceBadge') }}
          </span>
        </div>
        <p class="text-gray-500 mt-1 text-xs">
          {{ $t('payroll.detailedCalculationDesc') }}
        </p>
      </div>

      <div class="flex items-center gap-2.5">
        <!-- Contextual Export Report for Payroll Managers / Super Admin -->
        <ModuleExportReportButton
          v-if="authStore.isSuperAdmin || authStore.hasPermission('payroll.process') || authStore.hasPermission('payroll.run')"
          module="payroll"
          :button-label="$t('payroll.exportReport')"
          custom-class="bg-emerald-50 hover:bg-emerald-100 text-emerald-800 border-emerald-300"
        />

        <button
          @click="openSalaryCertModal"
          class="px-4 py-2 bg-[#365895] hover:bg-blue-800 text-white rounded-xl text-xs font-bold shadow-xs transition flex items-center gap-1.5 cursor-pointer"
        >
          <Award class="w-4 h-4" />
          <span>{{ $t('payroll.salaryCertBtn') }}</span>
        </button>

        <button
          @click="openDisputeModal"
          class="px-4 py-2 border border-gray-300 hover:bg-gray-50 text-gray-700 rounded-xl text-xs font-bold transition flex items-center gap-1.5 cursor-pointer"
        >
          <HelpCircle class="w-4 h-4 text-amber-500" />
          <span>{{ $t('payroll.disputeBtn') }}</span>
        </button>
      </div>
    </div>

    <!-- HR Payroll Run (Admin / HR only) -->
    <div v-if="authStore.hasPermission('payroll.run') || authStore.hasPermission('payroll.process')" class="bg-white rounded-2xl border border-gray-200/80 shadow-xs p-6">
      <h2 class="text-base font-bold text-gray-900 mb-4">{{ $t('payroll.runPayroll') }}</h2>
      <form @submit.prevent="runPayroll" class="flex flex-col md:flex-row gap-4 items-end">
        <div class="flex-1 w-full">
          <label class="block text-xs font-bold text-gray-700 mb-1.5">{{ $t('payroll.selectMonth') }}</label>
          <input type="month" v-model="runForm.month" required class="w-full rounded-xl border border-gray-300 focus:ring-2 focus:ring-[#365895] text-sm px-3.5 py-2">
        </div>
        <div class="flex-1 w-full">
          <label class="block text-xs font-bold text-gray-700 mb-1.5">{{ $t('payroll.selectCompany') }}</label>
          <select v-model="runForm.company_id" class="w-full rounded-xl border border-gray-300 focus:ring-2 focus:ring-[#365895] text-sm px-3.5 py-2 bg-white">
            <option v-for="c in companies" :key="c.id" :value="c.id">{{ c.name }}</option>
          </select>
        </div>
        <button type="submit" :disabled="running" class="px-6 py-2.5 bg-[#365895] hover:bg-blue-800 text-white rounded-xl font-bold text-xs shadow-xs transition cursor-pointer disabled:opacity-50">
          <span v-if="running" class="inline-block w-4 h-4 border-2 border-white border-t-transparent rounded-full animate-spin"></span>
          <span v-else>{{ $t('payroll.runPayrollBtn') }}</span>
        </button>
      </form>
    </div>

    <!-- My Payslips List -->
    <div class="bg-white rounded-2xl border border-gray-200/80 shadow-xs p-6 overflow-hidden">
      <div class="flex justify-between items-center mb-4">
        <div>
          <h2 class="text-base font-bold text-gray-900">{{ $t('payroll.myPayslips') }}</h2>
          <span class="text-xs text-slate-500">{{ $t('payroll.payslipsHistoryDesc') }}</span>
        </div>
      </div>

      <!-- Payslips Table with Skeleton Loading -->
      <div v-if="loading" class="p-6">
        <SkeletonTable :rows="4" :cols="6" />
      </div>

      <div v-else class="overflow-x-auto">
        <table class="w-full text-left text-sm whitespace-nowrap rtl:text-right">
          <thead class="text-xs text-gray-500 uppercase bg-gray-50/75 rounded-t-xl border-b border-gray-200">
            <tr>
              <th class="px-5 py-3.5 font-bold">{{ $t('payroll.monthCol') }}</th>
              <th class="px-5 py-3.5 font-bold">{{ $t('payroll.basicSalaryCol') }}</th>
              <th class="px-5 py-3.5 font-bold">{{ $t('payroll.overtimeAllowancesCol') }}</th>
              <th class="px-5 py-3.5 font-bold">{{ $t('payroll.deductionsCol') }}</th>
              <th class="px-5 py-3.5 font-bold">{{ $t('payroll.netSalaryCol') }}</th>
              <th class="px-5 py-3.5 text-right font-bold">{{ $t('common.actions') }}</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-gray-100">
            <tr v-for="slip in payslips" :key="slip.id" class="hover:bg-gray-50/50 cursor-pointer transition" @click="viewPayslip(slip)">
              <td class="px-5 py-3.5 font-extrabold font-mono text-slate-900">{{ slip.payroll_month || slip.month }}</td>
              <td class="px-5 py-3.5 text-gray-700 font-mono">
                {{ formatCurrency(slip.basic_salary, slip.currency) }}
              </td>
              <td class="px-5 py-3.5 text-emerald-600 font-bold font-mono">
                +{{ formatCurrency((slip.overtime || 0) + (slip.allowances || 0), slip.currency) }}
              </td>
              <td class="px-5 py-3.5 text-rose-600 font-bold font-mono">
                -{{ formatCurrency(slip.deductions, slip.currency) }}
              </td>
              <td class="px-5 py-3.5 text-[#365895] font-black text-base font-mono">
                {{ formatCurrency(slip.net_salary, slip.currency) }}
              </td>
              <td class="px-5 py-3.5 text-right">
                <button class="px-3.5 py-1.5 bg-blue-50 text-[#365895] hover:bg-blue-100 rounded-xl font-bold text-xs transition cursor-pointer flex items-center gap-1.5 inline-flex">
                  <FileText class="w-3.5 h-3.5" />
                  <span>{{ $t('payroll.viewDetailsAction') }}</span>
                </button>
              </td>
            </tr>
            <tr v-if="!payslips.length">
              <td colspan="6" class="px-5 py-10 text-center text-gray-400">
                {{ $t('payroll.noPayslipsMsg') }}
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>

    <!-- Detailed Payslip Modal -->
    <div v-if="selectedSlip" class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs flex items-center justify-center z-50 p-4">
      <div class="bg-white rounded-3xl w-full max-w-xl shadow-2xl overflow-hidden flex flex-col max-h-[90vh] border border-slate-200">
        <div class="p-6 border-b border-gray-100 flex justify-between items-center bg-gradient-to-r from-blue-50 to-indigo-50">
          <div class="flex items-center gap-3">
            <div class="w-10 h-10 rounded-xl bg-[#365895] text-white flex items-center justify-center font-bold">
              <Receipt class="w-5 h-5" />
            </div>
            <div>
              <h3 class="text-base font-bold text-slate-900">{{ $t('payroll.payslipDetails') }}</h3>
              <p class="text-xs text-slate-500 font-mono">{{ $t('payroll.periodLabel') }}: {{ selectedSlip.payroll_month || selectedSlip.month }} &bull; {{ selectedSlip.user?.name || authStore.user?.name }}</p>
            </div>
          </div>
          <button @click="selectedSlip = null" class="text-gray-400 hover:text-gray-600 cursor-pointer">✕</button>
        </div>

        <div class="p-6 overflow-y-auto space-y-4 flex-1 text-sm">
          <!-- Employee Details Header -->
          <div class="grid grid-cols-2 gap-3 p-3.5 bg-slate-50 rounded-2xl border border-slate-200/80 text-xs">
            <div>
              <span class="text-slate-400 block">{{ $t('payroll.employeeNameLabel') }}</span>
              <strong class="text-slate-900">{{ selectedSlip.user?.name || authStore.user?.name }}</strong>
            </div>
            <div>
              <span class="text-slate-400 block">{{ $t('payroll.employeeIdLabel') }}</span>
              <strong class="text-slate-900 font-mono">{{ selectedSlip.user?.employee_id || authStore.user?.employee_id }}</strong>
            </div>
          </div>

          <!-- Basic Salary -->
          <div class="flex justify-between py-2 border-b border-gray-100">
            <span class="text-gray-700 font-semibold">{{ $t('payroll.basicSalary') }}</span>
            <span class="font-extrabold text-slate-900 font-mono">{{ formatCurrency(selectedSlip.basic_salary, selectedSlip.currency) }}</span>
          </div>

          <!-- Allowances -->
          <div class="flex justify-between py-2 border-b border-gray-100">
            <span class="text-gray-700 font-semibold">{{ $t('payroll.allowances') }}</span>
            <span class="font-bold text-emerald-600 font-mono">+{{ formatCurrency(selectedSlip.allowances || 0, selectedSlip.currency) }}</span>
          </div>

          <!-- Overtime Breakdown -->
          <div class="bg-emerald-50/70 p-3.5 rounded-2xl border border-emerald-100 space-y-1.5">
            <div class="flex justify-between text-xs">
              <span class="text-emerald-950 font-bold">{{ $t('payroll.approvedOvertimeTitle') }}</span>
              <span class="font-extrabold text-emerald-700 font-mono">+{{ formatCurrency(selectedSlip.overtime || 0, selectedSlip.currency) }}</span>
            </div>
            <div v-if="selectedSlip.holiday_overtime_pay > 0" class="flex justify-between text-[11px] text-emerald-800">
              <span>{{ $t('payroll.holidayOvertimeNote') }}</span>
              <span class="font-bold font-mono">+{{ formatCurrency(selectedSlip.holiday_overtime_pay, selectedSlip.currency) }}</span>
            </div>
          </div>

          <!-- Deductions Breakdown -->
          <div class="bg-rose-50/70 p-3.5 rounded-2xl border border-rose-100 space-y-1.5">
            <div class="flex justify-between text-xs">
              <span class="text-rose-950 font-bold">{{ $t('payroll.deductionsBreakdownTitle') }}</span>
              <span class="font-extrabold text-rose-700 font-mono">-{{ formatCurrency(selectedSlip.deductions || 0, selectedSlip.currency) }}</span>
            </div>
            <div v-if="selectedSlip.delay_deductions > 0" class="flex justify-between text-[11px] text-rose-800">
              <span>{{ $t('payroll.delayDeductionsNote') }}</span>
              <span class="font-bold font-mono">-{{ formatCurrency(selectedSlip.delay_deductions, selectedSlip.currency) }}</span>
            </div>
            <div v-if="selectedSlip.sick_leave_discount > 0" class="flex justify-between text-[11px] text-rose-800">
              <span>{{ $t('payroll.sickLeaveNote') }}</span>
              <span class="font-bold font-mono">-{{ formatCurrency(selectedSlip.sick_leave_discount, selectedSlip.currency) }}</span>
            </div>
            <div v-if="selectedSlip.financial_advance_deduction > 0" class="flex justify-between text-[11px] text-rose-800">
              <span>{{ $t('payroll.advanceInstallmentNote') }}</span>
              <span class="font-bold font-mono">-{{ formatCurrency(selectedSlip.financial_advance_deduction, selectedSlip.currency) }}</span>
            </div>
          </div>

          <!-- Net Salary Highlight -->
          <div class="flex justify-between py-4 bg-gradient-to-r from-blue-50 to-indigo-50 px-5 rounded-2xl border border-blue-200/80 items-center">
            <div>
              <span class="font-extrabold text-slate-800 block text-base">{{ $t('payroll.netSalary') }}</span>
              <span class="text-[11px] text-slate-500 font-mono">{{ $t('payroll.currencyLabel') }}: {{ selectedSlip.currency || 'SYP' }}</span>
            </div>
            <span class="font-black text-2xl text-[#365895] font-mono">
              {{ formatCurrency(selectedSlip.net_salary, selectedSlip.currency) }}
            </span>
          </div>
        </div>

        <div class="p-5 border-t border-gray-100 flex justify-end gap-3 bg-gray-50 rounded-b-3xl">
          <button class="px-5 py-2.5 bg-white border border-gray-200 text-gray-700 rounded-xl font-bold text-xs hover:bg-gray-50 cursor-pointer" @click="selectedSlip = null">
            {{ $t('common.close') }}
          </button>
          <button class="px-5 py-2.5 bg-[#365895] hover:bg-blue-800 text-white rounded-xl font-bold text-xs transition cursor-pointer flex items-center gap-2" @click="printPayslip">
            <Printer class="w-4 h-4" />
            <span>{{ $t('payroll.printPdfBtn') }}</span>
          </button>
        </div>
      </div>
    </div>

    <!-- Salary Certificate Request Modal -->
    <div v-if="showSalaryCertModal" class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4">
      <div class="bg-white rounded-3xl max-w-lg w-full shadow-2xl border border-gray-200 overflow-hidden animate-in fade-in zoom-in-95 duration-200">
        <div class="p-6 bg-gradient-to-r from-blue-900 to-indigo-900 text-white flex justify-between items-center">
          <div class="flex items-center gap-3">
            <div class="w-10 h-10 rounded-xl bg-white/10 flex items-center justify-center">
              <Award class="w-5 h-5 text-amber-400" />
            </div>
            <div>
              <h3 class="font-bold text-base">{{ $t('payroll.salaryCertModalTitle') }}</h3>
              <p class="text-xs text-blue-200">{{ $t('payroll.salaryCertModalSubtitle') }}</p>
            </div>
          </div>
          <button @click="showSalaryCertModal = false" class="text-white/70 hover:text-white cursor-pointer text-xl font-bold">&times;</button>
        </div>

        <form @submit.prevent="submitSalaryCertRequest" class="p-6 space-y-4">
          <div>
            <label class="block text-xs font-bold text-slate-700 mb-1.5">{{ $t('payroll.directedToLabel') }} <span class="text-rose-500">*</span></label>
            <input
              v-model="salaryCertForm.directed_to"
              required
              type="text"
              :placeholder="$t('payroll.directedToPlaceholder')"
              class="w-full rounded-xl border border-gray-300 px-3.5 py-2.5 text-sm focus:ring-2 focus:ring-[#365895] focus:border-[#365895] focus:outline-none"
            />
          </div>

          <div>
            <label class="block text-xs font-bold text-slate-700 mb-1.5">{{ $t('payroll.purposeLabel') }} <span class="text-rose-500">*</span></label>
            <textarea
              v-model="salaryCertForm.purpose"
              required
              rows="3"
              :placeholder="$t('payroll.purposePlaceholder')"
              class="w-full rounded-xl border border-gray-300 p-3 text-sm focus:ring-2 focus:ring-[#365895] focus:border-[#365895] focus:outline-none"
            ></textarea>
          </div>

          <div class="bg-blue-50 border border-blue-200 rounded-xl p-3 text-xs text-[#365895]">
            {{ $t('payroll.certNote') }}
          </div>

          <div class="flex items-center justify-end gap-3 pt-3">
            <button
              type="button"
              @click="showSalaryCertModal = false"
              class="px-4 py-2 border border-gray-300 text-slate-700 rounded-xl text-xs font-bold hover:bg-slate-50 cursor-pointer"
            >
              {{ $t('payroll.cancelBtn') }}
            </button>
            <button
              type="submit"
              :disabled="submittingCert"
              class="px-5 py-2 bg-[#365895] hover:bg-blue-800 text-white rounded-xl text-xs font-bold shadow-xs transition flex items-center gap-2 cursor-pointer disabled:opacity-50"
            >
              <span v-if="submittingCert" class="w-4 h-4 border-2 border-white border-t-transparent rounded-full animate-spin"></span>
              <span v-else>{{ $t('payroll.sendCertRequestBtn') }}</span>
            </button>
          </div>
        </form>
      </div>
    </div>

    <!-- Financial Dispute / Correction Ticket Modal -->
    <div v-if="showDisputeModal" class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4">
      <div class="bg-white rounded-3xl max-w-lg w-full shadow-2xl border border-gray-200 overflow-hidden animate-in fade-in zoom-in-95 duration-200">
        <div class="p-6 bg-gradient-to-r from-amber-600 to-orange-700 text-white flex justify-between items-center">
          <div class="flex items-center gap-3">
            <div class="w-10 h-10 rounded-xl bg-white/10 flex items-center justify-center">
              <HelpCircle class="w-5 h-5 text-amber-200" />
            </div>
            <div>
              <h3 class="font-bold text-base">{{ $t('payroll.disputeModalTitle') }}</h3>
              <p class="text-xs text-amber-100">{{ $t('payroll.disputeModalSubtitle') }}</p>
            </div>
          </div>
          <button @click="showDisputeModal = false" class="text-white/70 hover:text-white cursor-pointer text-xl font-bold">&times;</button>
        </div>

        <form @submit.prevent="submitDisputeTicket" class="p-6 space-y-4">
          <div>
            <label class="block text-xs font-bold text-slate-700 mb-1.5">{{ $t('payroll.disputeMonthLabel') }} <span class="text-rose-500">*</span></label>
            <input
              v-model="disputeForm.month"
              required
              type="month"
              class="w-full rounded-xl border border-gray-300 px-3.5 py-2 text-sm focus:ring-2 focus:ring-[#365895] focus:border-[#365895] focus:outline-none"
            />
          </div>

          <div>
            <label class="block text-xs font-bold text-slate-700 mb-1.5">{{ $t('payroll.disputeTypeLabel') }} <span class="text-rose-500">*</span></label>
            <select
              v-model="disputeForm.dispute_type"
              required
              class="w-full rounded-xl border border-gray-300 px-3 py-2 text-sm focus:ring-2 focus:ring-[#365895] bg-white focus:outline-none"
            >
              <option value="deduction_dispute">{{ $t('payroll.disputeTypeDeduction') }}</option>
              <option value="overtime_missing">{{ $t('payroll.disputeTypeOvertime') }}</option>
              <option value="allowance_missing">{{ $t('payroll.disputeTypeAllowance') }}</option>
              <option value="advance_deduction_error">{{ $t('payroll.disputeTypeAdvance') }}</option>
              <option value="other">{{ $t('payroll.disputeTypeOther') }}</option>
            </select>
          </div>

          <div>
            <label class="block text-xs font-bold text-slate-700 mb-1.5">{{ $t('payroll.disputeDetailsLabel') }} <span class="text-rose-500">*</span></label>
            <textarea
              v-model="disputeForm.description"
              required
              rows="4"
              :placeholder="$t('payroll.disputeDetailsPlaceholder')"
              class="w-full rounded-xl border border-gray-300 p-3 text-sm focus:ring-2 focus:ring-[#365895] focus:border-[#365895] focus:outline-none"
            ></textarea>
          </div>

          <div class="flex items-center justify-end gap-3 pt-3">
            <button
              type="button"
              @click="showDisputeModal = false"
              class="px-4 py-2 border border-gray-300 text-slate-700 rounded-xl text-xs font-bold hover:bg-slate-50 cursor-pointer"
            >
              {{ $t('payroll.cancelBtn') }}
            </button>
            <button
              type="submit"
              :disabled="submittingDispute"
              class="px-5 py-2 bg-amber-600 hover:bg-amber-700 text-white rounded-xl text-xs font-bold shadow-xs transition flex items-center gap-2 cursor-pointer disabled:opacity-50"
            >
              <span v-if="submittingDispute" class="w-4 h-4 border-2 border-white border-t-transparent rounded-full animate-spin"></span>
              <span v-else>{{ $t('payroll.sendDisputeBtn') }}</span>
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
import { useI18n } from 'vue-i18n'
import { useAuthStore } from '@/stores/auth'
import { Receipt, FileText, Printer, Award, HelpCircle } from 'lucide-vue-next'
import SkeletonTable from '@/components/common/SkeletonTable.vue'
import ModuleExportReportButton from '@/components/ModuleExportReportButton.vue'

const { showSuccess, showError } = useToast()
const { t } = useI18n()
const authStore = useAuthStore()

const payslips = ref([])
const companies = ref([])
const selectedSlip = ref(null)
const running = ref(false)
const loading = ref(false)

// Modals for Salary Certificate & Dispute
const showSalaryCertModal = ref(false)
const submittingCert = ref(false)
const salaryCertForm = reactive({
  directed_to: '',
  purpose: '',
})

const showDisputeModal = ref(false)
const submittingDispute = ref(false)
const disputeForm = reactive({
  month: new Date().toISOString().slice(0, 7),
  dispute_type: 'deduction_dispute',
  description: '',
})

const openSalaryCertModal = () => {
  salaryCertForm.directed_to = ''
  salaryCertForm.purpose = ''
  showSalaryCertModal.value = true
}

const submitSalaryCertRequest = async () => {
  submittingCert.value = true
  try {
    await apiClient.post('/documents', {
      document_type: 'salary_certificate',
      purpose: `${salaryCertForm.directed_to} - ${salaryCertForm.purpose}`,
    })
    showSuccess('تم تقديم طلب شهادة الراتب الرسمية بنجاح إلى قسم الموارد البشرية.')
    showSalaryCertModal.value = false
  } catch (err) {
    showError(err.response?.data?.message || 'تعذر تقديم طلب شهادة الراتب.')
  } finally {
    submittingCert.value = false
  }
}

const openDisputeModal = () => {
  disputeForm.description = ''
  showDisputeModal.value = true
}

const submitDisputeTicket = async () => {
  submittingDispute.value = true
  try {
    await apiClient.post('/tickets', {
      subject: `مراجعة واعتراض مالي لشهر ${disputeForm.month} (${disputeForm.dispute_type})`,
      description: disputeForm.description,
      priority: 'high',
    })
    showSuccess('تم رفع تذكرة الاعتراض المالي لقسم الرواتب والموارد البشرية بنجاح.')
    showDisputeModal.value = false
  } catch (err) {
    showError(err.response?.data?.message || 'تعذر إرسال تذكرة المراجعة المالية.')
  } finally {
    submittingDispute.value = false
  }
}

const runForm = reactive({
  month: new Date().toISOString().slice(0, 7),
  company_id: '',
})

const formatCurrency = (amount, curr = 'SYP') => {
  const val = Number(amount || 0).toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 })
  return `${val}`
}

const fetchData = async () => {
  loading.value = true
  try {
    const [pRes, cRes] = await Promise.all([
      apiClient.get('/payroll').catch(() => ({ data: { data: [] } })),
      apiClient.get('/companies').catch(() => ({ data: [] })),
    ])
    payslips.value = pRes.data?.data || pRes.data || []
    companies.value = cRes.data || []
    if (companies.value.length > 0 && !runForm.company_id) {
      runForm.company_id = companies.value[0].id
    }
  } catch (e) {
    console.error(e)
  } finally {
    loading.value = false
  }
}

const viewPayslip = (slip) => {
  selectedSlip.value = slip
}

const runPayroll = async () => {
  running.value = true
  try {
    const res = await apiClient.post('/payroll/run', {
      payroll_month: runForm.month,
      company_id: runForm.company_id,
    })
    showSuccess(res.data?.message || 'تمت معالجة الرواتب الشهرية بنجاح.')
    fetchData()
  } catch (e) {
    showError(e.response?.data?.message || 'فشلت معالجة الرواتب.')
  } finally {
    running.value = false
  }
}

const printPayslip = () => {
  window.print()
}

onMounted(() => {
  fetchData()
})
</script>
