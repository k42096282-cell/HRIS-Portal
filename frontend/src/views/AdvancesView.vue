<template>
  <div class="space-y-6">
    <!-- Header with 50% Rule, 3x Loan, and 18th of Month Policy Banner -->
    <div class="bg-white/90 backdrop-blur-sm rounded-2xl border border-slate-200/80 shadow-xs p-6 flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
      <div>
        <div class="flex items-center gap-2 flex-wrap">
          <h1 class="text-2xl font-bold text-slate-900">{{ $t('nav.advances') }}</h1>
          <span class="text-xs px-2.5 py-0.5 rounded-full font-bold bg-amber-100 text-amber-800 border border-amber-200">
            {{ $t('advances.financePolicy2026') }}
          </span>
        </div>
        <p class="text-slate-500 text-xs mt-1">
          {{ $t('advances.advancesSummaryDesc') }}
        </p>
      </div>

      <div class="flex flex-col sm:flex-row items-center gap-3">
        <!-- Contextual Export Report for Finance / Admin -->
        <ModuleExportReportButton
          v-if="authStore.isSuperAdmin || authStore.hasPermission('advances.approve') || authStore.isHrAdmin"
          module="advances"
          :button-label="$t('advances.exportReport')"
          custom-class="bg-amber-50 hover:bg-amber-100 text-amber-800 border-amber-300"
        />

        <div class="grid grid-cols-2 gap-3 min-w-72">
        <div class="bg-gradient-to-r from-blue-50 to-indigo-50 border border-blue-200 rounded-2xl px-4 py-2.5 text-xs shadow-xs">
          <div class="text-[10px] font-bold text-slate-500 uppercase tracking-wider">{{ $t('advances.advanceCap') }}</div>
          <div class="text-lg font-extrabold text-[#365895] font-mono mt-0.5">
            {{ maxAllowedAdvance.toLocaleString() }}
          </div>
          <div class="text-[10px] text-slate-400">{{ $t('advances.oneMonthPayback') }}</div>
        </div>

        <div class="bg-gradient-to-r from-purple-50 to-fuchsia-50 border border-purple-200 rounded-2xl px-4 py-2.5 text-xs shadow-xs">
          <div class="text-[10px] font-bold text-purple-700 uppercase tracking-wider">{{ $t('advances.loanCap') }}</div>
          <div class="text-lg font-extrabold text-purple-900 font-mono mt-0.5">
            {{ maxAllowedLoan.toLocaleString() }}
          </div>
          <div class="text-[10px] text-purple-500">{{ $t('advances.sixMonthsPayback') }}</div>
        </div>
      </div>
    </div>
  </div>

    <!-- 18th Date Window Notice Alert -->
    <div :class="isWindowClosed ? 'bg-rose-50 border-rose-200 text-rose-800' : 'bg-emerald-50 border-emerald-200 text-emerald-800'" class="p-4 rounded-2xl border flex items-center justify-between text-xs font-bold shadow-xs">
      <div class="flex items-center gap-2.5">
        <span class="text-base">{{ isWindowClosed ? '🚫' : '📅' }}</span>
        <span>
          {{ isWindowClosed 
            ? $t('advances.windowClosedAlert') 
            : $t('advances.windowOpenAlert') }}
        </span>
      </div>
      <span class="text-[11px] font-mono font-normal">
        {{ $t('advances.currentDayOfMonth', { day: currentDay }) }}
      </span>
    </div>

    <!-- Application Form and History Grid -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
      <!-- Application Form -->
      <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs p-6 hover:shadow-md transition-all">
        <div class="flex items-center justify-between mb-4">
          <h2 class="text-base font-bold text-slate-900">{{ $t('advances.newFinancialRequest') }}</h2>
          <!-- Tab switch: Advance vs Loan -->
          <div class="flex rounded-xl bg-slate-100 p-1 text-xs font-bold">
            <button
              type="button"
              @click="form.request_type = 'advance'; form.installments_count = 1"
              :class="form.request_type === 'advance' ? 'bg-[#365895] text-white shadow-xs' : 'text-slate-600 hover:text-slate-900'"
              class="px-3 py-1 rounded-lg transition cursor-pointer"
            >
              {{ $t('advances.advanceTypeSalary') }}
            </button>
            <button
              type="button"
              @click="form.request_type = 'loan'; form.installments_count = 3"
              :class="form.request_type === 'loan' ? 'bg-purple-700 text-white shadow-xs' : 'text-slate-600 hover:text-slate-900'"
              class="px-3 py-1 rounded-lg transition cursor-pointer"
            >
              {{ $t('advances.loanTypePersonal') }}
            </button>
          </div>
        </div>

        <form @submit.prevent="submitRequest" class="space-y-4">
          <div>
            <div class="flex justify-between items-center mb-1">
              <label class="block text-xs font-bold text-slate-700">
                {{ form.request_type === 'loan' ? $t('advances.requestedLoanAmount') : $t('advances.requestedAdvanceAmount') }} *
              </label>
              <span class="text-[11px] font-bold" :class="form.request_type === 'loan' ? 'text-purple-700' : 'text-[#365895]'">
                {{ $t('advances.maxAllowedLimit', { limit: currentLimit.toLocaleString() }) }}
              </span>
            </div>
            <input 
              type="number" 
              v-model.number="form.requested_amount" 
              :max="currentLimit"
              min="500"
              required 
              :disabled="isWindowClosed"
              class="w-full rounded-xl border border-gray-300 focus:ring-2 focus:ring-[#365895] text-sm px-3.5 py-2 font-mono font-bold"
            >
          </div>

          <div class="grid grid-cols-2 gap-4">
            <div>
              <label class="block text-xs font-bold text-slate-700 mb-1">عدد أقساط السداد *</label>
              <select
                v-if="form.request_type === 'loan'"
                v-model.number="form.installments_count"
                required
                :disabled="isWindowClosed"
                class="w-full rounded-xl border border-gray-300 focus:ring-2 focus:ring-[#365895] text-sm px-3.5 py-2 bg-white font-bold"
              >
                <option :value="2">شهرين (قسطين)</option>
                <option :value="3">3 أشهر (3 أقساط)</option>
                <option :value="4">4 أشهر (4 أقساط)</option>
                <option :value="5">5 أشهر (5 أقساط)</option>
                <option :value="6">6 أشهر (أقصى مدة نظامية)</option>
              </select>

              <div v-else class="p-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs font-bold text-slate-700">
                دفعة واحدة (يخصم من راتب نفس الشهر)
              </div>
            </div>

            <div>
              <label class="block text-xs font-bold text-slate-700 mb-1">شهر بدء الاقتطاع *</label>
              <input type="month" v-model="form.start_deduction_month" required :disabled="isWindowClosed" class="w-full rounded-xl border border-gray-300 focus:ring-2 focus:ring-[#365895] text-sm px-3 py-2">
            </div>
          </div>

          <div>
            <label class="block text-xs font-bold text-slate-700 mb-1">مبررات وسبب الطلب *</label>
            <textarea v-model="form.reason" rows="2.5" required :disabled="isWindowClosed" class="w-full rounded-xl border border-gray-300 focus:ring-2 focus:ring-[#365895] text-sm px-3 py-2" placeholder="بيان سبب طلب السلفة أو القرض والالتزام بالسداد..."></textarea>
          </div>
          
          <div class="p-4 bg-slate-50 rounded-xl border border-slate-200/80 flex justify-between items-center">
            <div>
              <span class="text-xs font-bold text-slate-600 block">القسط الشهري التقديري</span>
              <span class="text-[11px] text-slate-400">يقتطع من الراتب شهرياً</span>
            </div>
            <span class="text-lg font-black text-[#365895] font-mono">{{ monthlyPayment.toLocaleString() }}</span>
          </div>

          <!-- Workflow Hint -->
          <div class="text-[11px] p-2.5 rounded-xl bg-blue-50/60 border border-blue-200 text-blue-900">
            <strong>مسار الاعتماد المعتمد:</strong>
            <span v-if="form.request_type === 'loan'"> الموظف &rarr; الموارد البشرية &rarr; المدير المالي &rarr; الرئيس التنفيذي (CEO) &rarr; أمر الصرف للصندوق</span>
            <span v-else> الموظف &rarr; الموارد البشرية &rarr; المدير المالي &rarr; أمر الصرف للصندوق</span>
          </div>

          <button 
            type="submit" 
            :disabled="loading || isWindowClosed || form.requested_amount > currentLimit" 
            class="w-full py-2.5 bg-[#365895] hover:bg-blue-800 text-white rounded-xl font-bold text-sm shadow-xs transition-all disabled:opacity-50 cursor-pointer flex items-center justify-center gap-2"
          >
            <span v-if="loading" class="inline-block w-4 h-4 border-2 border-white border-t-transparent rounded-full animate-spin"></span>
            <span v-else>إرسال الطلب للاعتماد</span>
          </button>
        </form>
      </div>

      <!-- History Table -->
      <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs p-6 hover:shadow-md transition-all overflow-hidden flex flex-col">
        <h2 class="text-base font-bold text-slate-900 mb-4">سجل الطلبات ومسار الموافقات</h2>
        <div class="overflow-x-auto flex-1">
          <table class="w-full text-left text-sm whitespace-nowrap rtl:text-right">
            <thead class="text-xs text-slate-500 uppercase bg-slate-50/75 rounded-t-xl border-b border-gray-200">
              <tr>
                <th class="px-4 py-3 font-bold">النوع</th>
                <th class="px-4 py-3 font-bold">المبلغ المطلوب</th>
                <th class="px-4 py-3 font-bold">الأقساط</th>
                <th class="px-4 py-3 font-bold">مسار الاعتماد</th>
                <th class="px-4 py-3 font-bold">أمر الصرف</th>
                <th class="px-4 py-3 font-bold">الحالة</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
              <tr v-for="req in requests" :key="req.id" class="hover:bg-slate-50/50 transition">
                <td class="px-4 py-3">
                  <span :class="req.request_type === 'loan' ? 'bg-purple-100 text-purple-800' : 'bg-blue-100 text-blue-800'" class="px-2 py-0.5 rounded-md text-[10px] font-bold">
                    {{ req.request_type === 'loan' ? 'قرض' : 'سلفة' }}
                  </span>
                </td>
                <td class="px-4 py-3 font-bold text-slate-800 font-mono">
                  {{ (req.requested_amount || 0).toLocaleString() }}
                </td>
                <td class="px-4 py-3 text-slate-600 text-xs">
                  {{ req.installments_count }} أشهر
                  <div class="text-[11px] text-slate-400 font-mono">({{ (req.monthly_installment || 0).toLocaleString() }}/شهر)</div>
                </td>
                
                <td class="px-4 py-3 text-[11px]">
                  <div class="flex items-center gap-1 font-bold">
                    <span :class="req.hr_approved_at ? 'text-emerald-600' : 'text-slate-400'">HR</span>
                    <span class="text-slate-300">&rarr;</span>
                    <span :class="req.cfo_approved_at ? 'text-emerald-600' : 'text-slate-400'">CFO</span>
                    <template v-if="req.request_type === 'loan'">
                      <span class="text-slate-300">&rarr;</span>
                      <span :class="req.ceo_approved_at ? 'text-emerald-600' : 'text-slate-400'">CEO</span>
                    </template>
                  </div>
                </td>

                <td class="px-4 py-3 font-mono text-xs text-indigo-700 font-bold">
                  {{ req.payment_voucher_no || '—' }}
                </td>

                <td class="px-4 py-3">
                  <span :class="statusBadge(req.status)" class="px-2.5 py-1 rounded-full text-xs font-bold">
                    {{ formatStatus(req.status) }}
                  </span>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue'
import apiClient from '@/services/api'
import { useAuthStore } from '@/stores/auth'
import { useToast } from '@/composables/useToast'
import ModuleExportReportButton from '@/components/ModuleExportReportButton.vue'

const authStore = useAuthStore()
const { showSuccess, showError } = useToast()

const requests = ref([])
const loading = ref(false)

const currentDay = computed(() => new Date().getDate())
const isWindowClosed = computed(() => currentDay.value >= 19)

const userBasicSalary = computed(() => {
  const sal = parseFloat(authStore.user?.basic_salary)
  return (!isNaN(sal) && sal > 0) ? sal : 1500000
})

const maxAllowedAdvance = computed(() => userBasicSalary.value * 0.50)
const maxAllowedLoan = computed(() => userBasicSalary.value * 3.0)

const form = ref({
  request_type: 'advance',
  requested_amount: maxAllowedAdvance.value,
  installments_count: 1,
  start_deduction_month: new Date(new Date().getFullYear(), new Date().getMonth() + 1).toISOString().slice(0, 7),
  reason: '',
})

const currentLimit = computed(() => {
  return form.value.request_type === 'loan' ? maxAllowedLoan.value : maxAllowedAdvance.value
})

const monthlyPayment = computed(() => {
  if (!form.value.requested_amount || !form.value.installments_count) return 0
  return Math.round(form.value.requested_amount / form.value.installments_count)
})

const statusBadge = (st) => {
  const map = {
    pending: 'bg-amber-100 text-amber-800 border border-amber-200',
    approved: 'bg-emerald-100 text-emerald-800 border border-emerald-200',
    rejected: 'bg-rose-100 text-rose-800 border border-rose-200',
  }
  return map[st] || 'bg-slate-100 text-slate-800'
}

const formatStatus = (st) => {
  const map = {
    pending: 'قيد الاعتماد والمراجعة',
    approved: 'معتمد وصادر أمر الصرف',
    rejected: 'مرفوض',
  }
  return map[st] || st
}

const fetchData = async () => {
  try {
    const res = await apiClient.get('/advances').catch(() => ({ data: { data: [] } }))
    requests.value = res.data?.data || res.data || []
  } catch (err) {
    console.error(err)
  }
}

const submitRequest = async () => {
  if (form.value.requested_amount > currentLimit.value) {
    showError(`قيمة الطلب تتجاوز الحد الأقصى المسموح (${currentLimit.value.toLocaleString()})`)
    return
  }

  if (isWindowClosed.value) {
    showError('عذراً، انتهت فترة تقديم السلف والقروض لهذا الشهر (تستقبل حتى يوم 18 كحد أقصى).')
    return
  }

  loading.value = true
  try {
    await apiClient.post('/advances', form.value)
    showSuccess('تم تقديم الطلب بنجاح وتوجيهه إلى سلسلة الاعتماد المعتمدة.')
    form.value.reason = ''
    fetchData()
  } catch (err) {
    const msg = err.response?.data?.message || Object.values(err.response?.data?.errors || {})[0]?.[0] || 'فشل تقديم الطلب'
    showError(msg)
  } finally {
    loading.value = false
  }
}

onMounted(() => {
  fetchData()
})
</script>
