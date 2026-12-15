<template>
  <div class="space-y-6">
    <!-- Header with Syrian Labor Law Policy Badge -->
    <div class="bg-white/90 backdrop-blur-sm border border-slate-200/70 rounded-2xl shadow-xs p-6 flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
      <div>
        <div class="flex items-center gap-2 flex-wrap">
          <h1 class="text-2xl font-bold text-slate-900">{{ $t('leaves.title') }}</h1>
          <span class="text-xs px-2.5 py-0.5 rounded-full font-bold bg-emerald-100 text-emerald-800">
            {{ $t('leaves.laborLawArticle') }}
          </span>
          <span v-if="authStore.user?.direct_manager_id" class="text-xs px-2.5 py-0.5 rounded-full font-bold bg-blue-50 text-[#365895] border border-blue-200">
            {{ $t('leaves.managerAssigned') }}
          </span>
        </div>
        <p class="text-slate-500 text-xs mt-1">
          {{ $t('leaves.legalTiersDesc') }}
        </p>
      </div>

      <!-- Contextual Reports Export for Authorized Users -->
      <div v-if="authStore.isSuperAdmin || authStore.isHrAdmin || authStore.hasPermission('leaves.approve')">
        <ModuleExportReportButton
          module="leaves"
          :button-label="$t('leaves.exportReport')"
          custom-class="bg-emerald-50 hover:bg-emerald-100 text-emerald-800 border-emerald-300"
        />
      </div>
    </div>

    <!-- Interactive Balances Cards: Annual Leave & Uncertified Sick Leave (4 Days) -->
    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
      <!-- Annual Leave Balance Card -->
      <div class="bg-gradient-to-br from-white to-blue-50/40 border border-blue-200/80 shadow-xs p-6 hover:shadow-md transition-all rounded-2xl relative overflow-hidden">
        <div class="flex justify-between items-start mb-4">
          <div>
            <span class="text-xs font-bold text-blue-600 uppercase tracking-wider block mb-0.5">{{ $t('leaves.annualLeaveBalance') }}</span>
            <h3 class="text-lg font-extrabold text-slate-900">{{ $t('leaves.regularAnnualLeave') }}</h3>
          </div>
          <span class="text-xs font-bold px-3 py-1 rounded-full bg-blue-100 text-[#365895]">
            {{ $t('leaves.yearLabel', { year: currentYear }) }}
          </span>
        </div>

        <div class="grid grid-cols-3 gap-3 mb-4 bg-white/80 p-3.5 rounded-xl border border-blue-100/80">
          <div>
            <span class="text-[11px] text-slate-500 font-medium block">{{ $t('leaves.totalAllocated') }}</span>
            <span class="text-sm font-bold text-slate-800 font-mono">{{ annualBalance.allocated }} {{ $t('leaves.days') }}</span>
          </div>
          <div>
            <span class="text-[11px] text-slate-500 font-medium block">{{ $t('leaves.consumed') }}</span>
            <span class="text-sm font-bold text-slate-800 font-mono">{{ annualBalance.used }} {{ $t('leaves.days') }}</span>
          </div>
          <div>
            <span class="text-[11px] text-slate-500 font-medium block">{{ $t('leaves.underApproval') }}</span>
            <span class="text-sm font-bold text-amber-600 font-mono">{{ annualBalance.pending }} {{ $t('leaves.days') }}</span>
          </div>
        </div>

        <div class="flex justify-between items-center pt-3 border-t border-blue-100">
          <span class="text-sm font-bold text-slate-700">{{ $t('leaves.actualRemainingBalance') }}</span>
          <div class="flex items-baseline gap-1">
            <span class="text-3xl font-black text-[#365895] font-mono tracking-tight">{{ computedAnnualRemaining }}</span>
            <span class="text-xs font-bold text-slate-500">{{ $t('leaves.days') }}</span>
          </div>
        </div>
        
        <!-- Live deduction indicator when user selects days in form -->
        <div v-if="form.leave_type === 'annual' && simulatedDeduction > 0" class="mt-3 bg-blue-100/70 border border-blue-300 rounded-xl p-2.5 text-xs text-blue-900 flex justify-between items-center animate-pulse">
          <span>{{ $t('leaves.estimatedDeductionNotice') }}</span>
          <span class="font-extrabold font-mono text-sm">{{ (computedAnnualRemaining - simulatedDeduction).toFixed(2).replace(/\.00$/, '') }} {{ $t('leaves.days') }} (-{{ simulatedDeduction }} {{ $t('leaves.days') }})</span>
        </div>
      </div>

      <!-- Uncertified Sick Leave Card (4 Days without report) -->
      <div class="bg-gradient-to-br from-white to-amber-50/40 border border-amber-200/80 shadow-xs p-6 hover:shadow-md transition-all rounded-2xl relative overflow-hidden">
        <div class="flex justify-between items-start mb-4">
          <div>
            <span class="text-xs font-bold text-amber-600 uppercase tracking-wider block mb-0.5">{{ $t('leaves.emergencySickBalance') }}</span>
            <h3 class="text-lg font-extrabold text-slate-900">{{ $t('leaves.sickWithoutReport') }}</h3>
          </div>
          <span class="text-xs font-bold px-3 py-1 rounded-full bg-amber-100 text-amber-800">
            {{ $t('leaves.sickMax4Days') }}
          </span>
        </div>

        <div class="grid grid-cols-3 gap-3 mb-4 bg-white/80 p-3.5 rounded-xl border border-amber-100/80">
          <div>
            <span class="text-[11px] text-slate-500 font-medium block">{{ $t('leaves.annualQuota') }}</span>
            <span class="text-sm font-bold text-slate-800 font-mono">4.00 {{ $t('leaves.days') }}</span>
          </div>
          <div>
            <span class="text-[11px] text-slate-500 font-medium block">{{ $t('leaves.consumed') }}</span>
            <span class="text-sm font-bold text-slate-800 font-mono">{{ uncertifiedSickBalance.used }} {{ $t('leaves.days') }}</span>
          </div>
          <div>
            <span class="text-[11px] text-slate-500 font-medium block">{{ $t('leaves.underApproval') }}</span>
            <span class="text-sm font-bold text-amber-600 font-mono">{{ uncertifiedSickBalance.pending }} {{ $t('leaves.days') }}</span>
          </div>
        </div>

        <div class="flex justify-between items-center pt-3 border-t border-amber-100">
          <span class="text-sm font-bold text-slate-700">{{ $t('leaves.actualRemainingBalance') }}</span>
          <div class="flex items-baseline gap-1">
            <span class="text-3xl font-black text-amber-700 font-mono tracking-tight">{{ computedSickRemaining }}</span>
            <span class="text-xs font-bold text-slate-500">{{ $t('leaves.days') }}</span>
          </div>
        </div>

        <!-- Live deduction indicator when user selects sick uncertified -->
        <div v-if="form.leave_type === 'sick_uncertified' && simulatedDeduction > 0" class="mt-3 bg-amber-100/70 border border-amber-300 rounded-xl p-2.5 text-xs text-amber-900 flex justify-between items-center animate-pulse">
          <span>{{ $t('leaves.estimatedDeductionNotice') }}</span>
          <span class="font-extrabold font-mono text-sm">{{ (computedSickRemaining - simulatedDeduction).toFixed(2).replace(/\.00$/, '') }} {{ $t('leaves.days') }} (-{{ simulatedDeduction }} {{ $t('leaves.days') }})</span>
        </div>
      </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
      <!-- Request Form with Approval Routing Hint & File Attachments -->
      <div class="bg-white border border-slate-200/80 rounded-2xl shadow-xs p-6 hover:shadow-md transition-all">
        <div class="flex items-center justify-between mb-4">
          <h2 class="text-base font-bold text-slate-900">{{ $t('leaves.submitRequest') }}</h2>
          <span class="text-[11px] px-2.5 py-0.5 rounded-full font-bold" :class="isSupervisorTier ? 'bg-blue-100 text-[#365895]' : 'bg-purple-100 text-purple-800'">
            {{ isSupervisorTier ? 'موافقة المسؤول المباشر' : 'موافقة إدارة الموارد البشرية (HR)' }}
          </span>
        </div>
        
        <form @submit.prevent="submitRequest" class="space-y-4">
          <!-- Manager submitting on behalf of a team member -->
          <div v-if="teamMembers.length > 0" class="bg-blue-50/70 p-3 rounded-xl border border-blue-200">
            <label class="block text-xs font-bold text-[#365895] mb-1">تقديم الطلب نيابة عن موظف (فريق العمل / الإشراف)</label>
            <select v-model="form.user_id" class="w-full rounded-lg border border-blue-200 focus:ring-2 focus:ring-[#365895] text-xs font-semibold bg-white py-2 px-3 text-slate-800">
              <option :value="null">أنا (تقديم شخصي)</option>
              <option v-for="m in teamMembers" :key="m.id" :value="m.id">
                {{ m.name }} ({{ m.employee_id }})
              </option>
            </select>
          </div>

          <div>
            <label class="block text-xs font-bold text-slate-700 mb-1">نوع الإجازة المطلوبة *</label>
            <select v-model="form.leave_type" required class="w-full rounded-xl border border-gray-300 focus:ring-2 focus:ring-[#365895] text-sm bg-white font-medium py-2.5 px-3">
              <optgroup label="إجازات باعتماد المسؤول المباشر">
                <option value="annual">إجازة سنوية اعتيادية (تُخصم من رصيد الإجازات السنوي)</option>
                <option value="sick_uncertified">إجازة مرضية بدون تقرير طبي (رصيد 4 أيام كحد أقصى سنوياً)</option>
              </optgroup>
              <optgroup label="إجازات خاصة وإدارية باعتماد الموارد البشرية (HR)">
                <option value="sick">إجازة مرضية بتقرير طبي معتمد (تعويض 70% / 80% مع إرفاق التقرير)</option>
                <option value="maternity">إجازة أمومة ورعاية مولود (120 / 90 / 75 يوماً مدفوعة الأجر)</option>
                <option value="paternity">إجازة أبوة (4 أيام عمل مدفوعة الأجر بالكامل)</option>
                <option value="bereavement">إجازة وفاة وحداد (5 أيام للدرجة الأولى/الثانية، 3 أيام للدرجة الثالثة/الرابعة)</option>
                <option value="marriage">إجازة زواج (7 أيام متصلة - تُمنح مرة واحدة طوال مدة الخدمة)</option>
                <option value="hajj">إجازة أداء فريضة الحج أو العمرة (30 يوماً متصلة مدفوعة الأجر)</option>
                <option value="unpaid">إجازة استثنائية بلا أجر (بحد أقصى 30 يوماً سنوياً)</option>
              </optgroup>
            </select>
          </div>

          <!-- Fractional Deductions Selector -->
          <div v-if="form.leave_type === 'annual' || form.leave_type === 'sick_uncertified'">
            <label class="block text-xs font-bold text-slate-700 mb-1">فترة الغياب وحجم الخصم من الرصيد</label>
            <select v-model="form.fraction_type" class="w-full rounded-xl border border-gray-300 focus:ring-2 focus:ring-[#365895] text-sm font-medium bg-white py-2 px-3">
              <option value="full_day">يوم كامل (خصم 1.0 يوم من الرصيد)</option>
              <option value="half_day_start">نصف يوم - بداية الدوام (4 ساعات / خصم 0.5 يوم من الرصيد)</option>
              <option value="half_day_end">نصف يوم - نهاية الدوام (4 ساعات / خصم 0.5 يوم من الرصيد)</option>
              <option value="quarter_day">ربع يوم - مغادرة ساعية (ساعتان / خصم 0.25 يوم من الرصيد)</option>
            </select>
            <p class="text-[11px] text-slate-400 mt-1">تؤخذ أنصاف الأيام في بداية أو نهاية الدوام، والمغادرات الساعية تحسم ربع يوم.</p>
          </div>

          <!-- Supporting Document Upload (Required for HR Tiers and Certified Sick) -->
          <div v-if="!isSupervisorTier" class="bg-purple-50 p-3.5 rounded-xl border border-purple-200">
            <label class="block text-xs font-bold text-purple-900 mb-1 flex items-center gap-1.5">
              <UploadCloud class="w-4 h-4 text-purple-700" />
              <span>المستندات المؤيدة والتقارير الطبية المعتمدة (PDF / صور) *</span>
            </label>
            <input 
              type="file" 
              accept=".pdf,image/*" 
              @change="handleFileUpload" 
              class="w-full text-xs text-slate-600 file:mr-2 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-bold file:bg-purple-100 file:text-purple-800 hover:file:bg-purple-200 cursor-pointer"
            />
            <span v-if="selectedFile" class="text-[11px] text-emerald-600 font-bold block mt-1">
              ✓ تم اختيار: {{ selectedFile.name }}
            </span>
          </div>

          <!-- Special Parameter: Child Birth Order for Maternity -->
          <div v-if="form.leave_type === 'maternity'" class="bg-blue-50 p-3 rounded-xl border border-blue-200">
            <label class="block text-xs font-bold text-blue-900 mb-1">ترتيب المولود</label>
            <select v-model.number="form.child_birth_order" class="w-full rounded-xl border-blue-300 text-sm bg-white py-2 px-3">
              <option :value="1">المولود الأول: 120 يوماً مدفوعة الأجر بالكامل</option>
              <option :value="2">المولود الثاني: 90 يوماً مدفوعة الأجر بالكامل</option>
              <option :value="3">المولود الثالث فأكثر: 75 يوماً مدفوعة الأجر بالكامل</option>
            </select>
          </div>

          <!-- Special Parameter: Kinship Degree for Bereavement -->
          <div v-if="form.leave_type === 'bereavement'" class="bg-slate-50 p-3 rounded-xl border border-slate-200">
            <label class="block text-xs font-bold text-slate-800 mb-1">درجة القرابة</label>
            <select v-model.number="form.kinship_degree" class="w-full rounded-xl border-slate-300 text-sm bg-white py-2 px-3">
              <option :value="1">درجة أولى أو ثانية (الوالدان، الأبناء، الأخوة): 5 أيام</option>
              <option :value="3">درجة ثالثة أو رابعة (الأجداد، الأعمام، الأخوال): 3 أيام</option>
            </select>
          </div>

          <div class="grid grid-cols-2 gap-4">
            <div>
              <label class="block text-xs font-bold text-slate-700 mb-1">{{ $t('leaves.startDate') }} *</label>
              <input type="date" v-model="form.start_date" required class="w-full rounded-xl border border-gray-300 px-3 py-2 text-sm focus:ring-2 focus:ring-[#365895]">
            </div>
            <div>
              <label class="block text-xs font-bold text-slate-700 mb-1">{{ $t('leaves.endDate') }} *</label>
              <input type="date" v-model="form.end_date" required class="w-full rounded-xl border border-gray-300 px-3 py-2 text-sm focus:ring-2 focus:ring-[#365895]">
            </div>
          </div>

          <div>
            <label class="block text-xs font-bold text-slate-700 mb-1">{{ $t('leaves.reason') }}</label>
            <textarea v-model="form.reason" rows="2" class="w-full rounded-xl border border-gray-300 px-3 py-2 text-sm focus:ring-2 focus:ring-[#365895]" placeholder="تفاصيل وسبب الإجازة..."></textarea>
          </div>

          <button type="submit" :disabled="loading" class="w-full py-2.5 bg-[#365895] hover:bg-blue-800 text-white rounded-xl font-bold text-sm shadow-xs transition-all disabled:opacity-50 cursor-pointer flex items-center justify-center gap-2">
            <span v-if="loading" class="inline-block w-4 h-4 border-2 border-white border-t-transparent rounded-full animate-spin"></span>
            <span v-else>{{ $t('leaves.submitLeaveOrder') }}</span>
          </button>
        </form>
      </div>

      <!-- History Table with Skeleton Loading -->
      <div class="lg:col-span-2 bg-white border border-slate-200/80 rounded-2xl shadow-xs p-6 hover:shadow-md transition-all overflow-hidden flex flex-col">
        <h2 class="text-base font-bold text-slate-900 mb-4">{{ $t('leaves.requestHistory') }}</h2>
        
        <div v-if="loading" class="py-2">
          <SkeletonTable :rows="5" :cols="6" />
        </div>

        <div v-else class="overflow-x-auto flex-1">
          <table class="w-full text-left text-sm whitespace-nowrap rtl:text-right">
            <thead class="text-xs text-slate-500 uppercase bg-slate-50/75 rounded-t-xl border-b border-gray-200">
              <tr>
                <th class="px-4 py-3 font-bold">{{ $t('leaves.leaveType') }}</th>
                <th class="px-4 py-3 font-bold">التجزئة والخصم</th>
                <th class="px-4 py-3 font-bold">الفترة</th>
                <th class="px-4 py-3 font-bold">مسار الاعتماد</th>
                <th class="px-4 py-3 font-bold">المرفق</th>
                <th class="px-4 py-3 font-bold">{{ $t('common.status') }}</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
              <tr v-for="req in requests" :key="req.id" class="hover:bg-slate-50/50 transition">
                <td class="px-4 py-3 font-bold text-slate-800">{{ formatLeaveType(req.leave_type) }}</td>
                <td class="px-4 py-3 text-xs">
                  <span class="font-extrabold text-[#365895] font-mono">{{ req.days_count }} يوم</span>
                  <span class="text-slate-400 ms-1">({{ formatFraction(req.fraction_type) }})</span>
                </td>
                <td class="px-4 py-3 text-slate-600 text-xs font-mono">
                  {{ req.start_date }} &larr; {{ req.end_date }}
                </td>
                <td class="px-4 py-3 text-xs">
                  <div class="flex flex-col gap-1">
                    <span v-if="req.approval_tier === 'supervisor' && req.status === 'pending'" class="inline-flex items-center gap-1 text-amber-700 font-semibold bg-amber-50 px-2 py-0.5 rounded-md border border-amber-200">
                      <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span> 1. بانتظار موافقة المدير المباشر
                    </span>
                    <span v-else-if="req.status === 'manager_approved' || (req.approval_tier === 'hr' && req.status === 'pending')" class="inline-flex items-center gap-1 text-purple-700 font-semibold bg-purple-50 px-2 py-0.5 rounded-md border border-purple-200">
                      <span class="w-1.5 h-1.5 rounded-full bg-purple-500 animate-pulse"></span> 2. بانتظار اعتماد الموارد البشرية (HR)
                    </span>
                    <span v-else-if="req.status === 'approved'" class="inline-flex items-center gap-1 text-emerald-700 font-semibold bg-emerald-50 px-2 py-0.5 rounded-md border border-emerald-200">
                      <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span> معتمد ومنعكس على الحضور
                    </span>
                    <span v-else class="text-slate-400">مكتمل</span>
                  </div>
                </td>
                <td class="px-4 py-3 text-xs">
                  <a v-if="req.attachment_url" :href="req.attachment_url" target="_blank" class="text-rose-600 font-bold hover:underline flex items-center gap-1">
                    <FileText class="w-3.5 h-3.5" /> استعراض
                  </a>
                  <span v-else class="text-slate-400">—</span>
                </td>
                <td class="px-4 py-3">
                  <span :class="statusClass(req.status)" class="px-2.5 py-1 rounded-full text-xs font-bold inline-block">
                    {{ formatStatus(req.status) }}
                  </span>
                </td>
              </tr>
              <tr v-if="!requests.length">
                <td colspan="6" class="px-4 py-8 text-center text-slate-400">لا توجد طلبات إجازة مسجلة.</td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <!-- Supervisor & HR Approval Queue -->
    <div v-if="approvalQueue.length" class="bg-white border border-slate-200/80 rounded-2xl shadow-xs p-6 hover:shadow-md transition-all">
      <div class="flex items-center justify-between mb-4">
        <div>
          <h2 class="text-base font-bold text-slate-900">{{ $t('leaves.approvalQueue') }}</h2>
          <span class="text-xs text-slate-500">طلبات الإجازة المعلقة الموجهة لك للاعتماد أو الرفض</span>
        </div>
      </div>

      <div class="overflow-x-auto">
        <table class="w-full text-left text-sm whitespace-nowrap rtl:text-right">
          <thead class="text-xs text-slate-500 uppercase bg-slate-50/75 rounded-t-xl border-b border-gray-200">
            <tr>
              <th class="px-4 py-3 font-bold">الموظف</th>
              <th class="px-4 py-3 font-bold">{{ $t('leaves.leaveType') }}</th>
              <th class="px-4 py-3 font-bold">المدة المقتطعة</th>
              <th class="px-4 py-3 font-bold">التواريخ</th>
              <th class="px-4 py-3 font-bold">المرفق</th>
              <th class="px-4 py-3 font-bold">{{ $t('leaves.reason') }}</th>
              <th class="px-4 py-3 text-right font-bold">{{ $t('common.actions') }}</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-100">
            <tr v-for="req in approvalQueue" :key="req.id" class="hover:bg-slate-50/50">
              <td class="px-4 py-3">
                <div class="font-bold text-slate-900">{{ req.user?.name || 'Employee' }}</div>
                <div class="text-[11px] text-slate-400 font-mono">{{ req.user?.employee_id }}</div>
              </td>
              <td class="px-4 py-3 font-semibold text-slate-800">{{ formatLeaveType(req.leave_type) }}</td>
              <td class="px-4 py-3 font-bold text-[#365895]">{{ req.days_count }} يوم</td>
              <td class="px-4 py-3 text-slate-600 font-mono text-xs">{{ req.start_date }} إلى {{ req.end_date }}</td>
              <td class="px-4 py-3 text-xs">
                <a v-if="req.attachment_url" :href="req.attachment_url" target="_blank" class="text-rose-600 font-bold hover:underline flex items-center gap-1">
                  <FileText class="w-3.5 h-3.5" /> وثيقة مرفقة
                </a>
                <span v-else class="text-slate-400">لا يوجد</span>
              </td>
              <td class="px-4 py-3 text-slate-600 truncate max-w-[180px]">{{ req.reason || '—' }}</td>
              <td class="px-4 py-3 text-right space-x-2 space-x-reverse">
                <button @click="approve(req.id, 'approved')" class="px-3.5 py-1.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl text-xs font-bold transition cursor-pointer">
                  اعتماد وموافقة
                </button>
                <button @click="openReject(req)" class="px-3.5 py-1.5 bg-rose-600 hover:bg-rose-700 text-white rounded-xl text-xs font-bold transition cursor-pointer">
                  رفض
                </button>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue'
import apiClient from '@/services/api'
import { useAuthStore } from '@/stores/auth'
import { useI18n } from 'vue-i18n'
import { useToast } from '@/composables/useToast'
import { UploadCloud, FileText } from 'lucide-vue-next'
import SkeletonTable from '@/components/common/SkeletonTable.vue'
import ModuleExportReportButton from '@/components/ModuleExportReportButton.vue'

const authStore = useAuthStore()
const { t } = useI18n()
const { showSuccess, showError } = useToast()

const currentYear = new Date().getFullYear()
const balances = ref([])
const requests = ref([])
const approvalQueue = ref([])
const entitlement = ref(null)
const selectedFile = ref(null)
const teamMembers = ref([])

const form = ref({
  user_id: null,
  leave_type: 'annual',
  fraction_type: 'full_day',
  child_birth_order: 1,
  kinship_degree: 1,
  start_date: '',
  end_date: '',
  reason: '',
})

const loading = ref(false)

const annualBalance = computed(() => {
  const b = balances.value.find(item => (item.leave_type || item.type) === 'annual')
  if (b) {
    return {
      allocated: Number(b.allocated_days || b.allocated || 14),
      used: Number(b.used_days || b.used || 0),
      pending: Number(b.pending_days || b.pending || 0),
    }
  }
  return {
    allocated: Number(entitlement.value?.total_allocated || 14),
    used: 0,
    pending: 0,
  }
})

const uncertifiedSickBalance = computed(() => {
  const b = balances.value.find(item => (item.leave_type || item.type) === 'sick_uncertified')
  if (b) {
    return {
      allocated: Number(b.allocated_days || b.allocated || 4),
      used: Number(b.used_days || b.used || 0),
      pending: Number(b.pending_days || b.pending || 0),
    }
  }
  return {
    allocated: 4,
    used: 0,
    pending: 0,
  }
})

const computedAnnualRemaining = computed(() => {
  const rem = annualBalance.value.allocated - annualBalance.value.used - annualBalance.value.pending
  return Number(rem.toFixed(2).replace(/\.00$/, ''))
})

const computedSickRemaining = computed(() => {
  const rem = uncertifiedSickBalance.value.allocated - uncertifiedSickBalance.value.used - uncertifiedSickBalance.value.pending
  return Number(rem.toFixed(2).replace(/\.00$/, ''))
})

const simulatedDeduction = computed(() => {
  if (!form.value.start_date || !form.value.end_date) return 0
  const start = new Date(form.value.start_date)
  const end = new Date(form.value.end_date)
  if (isNaN(start.getTime()) || isNaN(end.getTime()) || end < start) return 0
  
  const diffDays = Math.round((end - start) / (1000 * 60 * 60 * 24)) + 1
  if (diffDays === 1) {
    if (form.value.fraction_type === 'half_day_start' || form.value.fraction_type === 'half_day_end') return 0.5
    if (form.value.fraction_type === 'quarter_day') return 0.25
    return 1.0
  }
  return diffDays
})

const isSupervisorTier = computed(() => {
  return form.value.leave_type === 'annual' || form.value.leave_type === 'sick_uncertified'
})

const formatLeaveType = (type) => {
  const map = {
    annual: 'إجازة سنوية اعتيادية',
    sick_uncertified: 'إجازة مرضية بلا تقرير',
    sick: 'إجازة مرضية بتقرير طبي',
    maternity: 'إجازة أمومة',
    paternity: 'إجازة أبوة',
    bereavement: 'إجازة وفاة',
    marriage: 'إجازة زواج',
    hajj: 'إجازة حج/عمرة',
    unpaid: 'إجازة بلا أجر',
  }
  return map[type] || type
}

const formatFraction = (fraction) => {
  const map = {
    full_day: 'يوم كامل',
    half_day_start: 'نصف يوم (بداية دوام)',
    half_day_end: 'نصف يوم (نهاية دوام)',
    quarter_day: 'ربع يوم (ساعتان)',
  }
  return map[fraction] || 'يوم كامل'
}

const formatStatus = (status) => {
  const map = {
    pending: 'بانتظار موافقة المدير المباشر',
    manager_approved: 'بانتظار اعتماد الموارد البشرية (HR)',
    approved: 'معتمدة',
    rejected: 'مرفوضة',
  }
  return map[status] || status
}

const statusClass = (status) => {
  if (status === 'approved') return 'bg-emerald-100 text-emerald-800'
  if (status === 'rejected') return 'bg-rose-100 text-rose-800'
  if (status === 'manager_approved') return 'bg-purple-100 text-purple-800'
  return 'bg-amber-100 text-amber-800'
}

const handleFileUpload = (e) => {
  selectedFile.value = e.target.files[0]
}

const fetchData = async () => {
  loading.value = true
  try {
    const [balRes, reqRes, entRes] = await Promise.all([
      apiClient.get('/leaves/balances').catch(() => ({ data: { data: [] } })),
      apiClient.get('/leaves').catch(() => ({ data: { data: [] } })),
      apiClient.get('/leaves/entitlement').catch(() => ({ data: null })),
    ])
    balances.value = balRes.data?.data || balRes.data || []
    requests.value = reqRes.data?.data || reqRes.data || []
    if (entRes.data?.entitlement) {
      entitlement.value = entRes.data.entitlement
    }

    // Load all leaves for approval queue (managers get supervisor-tier, HR gets all pending+manager_approved)
    const pendingRes = await apiClient.get('/leaves').catch(() => ({ data: { data: [] } }))
    const allLeaves = pendingRes.data?.data || []
    approvalQueue.value = allLeaves.filter(r => {
      if (authStore.isHrAdmin || authStore.user?.hasPermission?.('leaves.approve')) {
        return r.status === 'pending' || r.status === 'manager_approved'
      }
      // Direct Manager sees only supervisor-tier pending ones assigned to them
      return r.status === 'pending' && r.approval_tier === 'supervisor' && (r.supervisor_id === authStore.user?.id || r.user?.direct_manager_id === authStore.user?.id)
    })

    // Load team members for manager on-behalf submission
    const usersRes = await apiClient.get('/users').catch(() => ({ data: [] }))
    const allUsers = usersRes.data?.data || usersRes.data || []
    teamMembers.value = allUsers.filter(u => u.direct_manager_id === authStore.user?.id || (authStore.isHrAdmin && u.id !== authStore.user?.id))
  } catch (err) {
    console.error(err)
  } finally {
    loading.value = false
  }
}

const submitRequest = async () => {
  loading.value = true
  try {
    const formData = new FormData()
    formData.append('leave_type', form.value.leave_type)
    formData.append('fraction_type', form.value.fraction_type)
    formData.append('start_date', form.value.start_date)
    formData.append('end_date', form.value.end_date)
    if (form.value.user_id) formData.append('user_id', form.value.user_id)
    if (form.value.leave_type === 'sick') formData.append('certified_medical', '1')
    if (form.value.child_birth_order) formData.append('child_birth_order', form.value.child_birth_order)
    if (form.value.kinship_degree) formData.append('kinship_degree', form.value.kinship_degree)
    if (form.value.reason) formData.append('reason', form.value.reason)
    if (selectedFile.value) formData.append('attachment', selectedFile.value)

    await apiClient.post('/leaves', formData, {
      headers: { 'Content-Type': 'multipart/form-data' },
    })

    showSuccess(t('leaves.submitSuccess') || 'تم تقديم طلب الإجازة بنجاح وتوجيهه للاعتماد.')
    form.value.start_date = ''
    form.value.end_date = ''
    form.value.reason = ''
    form.value.user_id = null
    selectedFile.value = null
    fetchData()
  } catch (err) {
    const msg = err.response?.data?.message || Object.values(err.response?.data?.errors || {})[0]?.[0] || 'خطأ في تقديم طلب الإجازة'
    showError(msg)
  } finally {
    loading.value = false
  }
}

const approve = async (id, status, reason = null) => {
  try {
    await apiClient.patch(`/leaves/${id}/approve`, { status, rejection_reason: reason })
    showSuccess(`تم ${status === 'approved' ? 'اعتماد' : 'رفض'} طلب الإجازة بنجاح.`)
    fetchData()
  } catch (err) {
    showError('حدث خطأ أثناء معالجة الطلب.')
  }
}

const openReject = (req) => {
  const reason = prompt('يرجى ذكر سبب الرفض:')
  if (reason) {
    approve(req.id, 'rejected', reason)
  }
}

onMounted(() => {
  fetchData()
})
</script>
