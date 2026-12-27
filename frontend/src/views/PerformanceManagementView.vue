<template>
  <div class="space-y-6">
    <!-- Header with KPI Bar and Action Trigger -->
    <div class="bg-white p-6 rounded-2xl border border-gray-200/80 shadow-xs flex flex-col md:flex-row md:items-center justify-between gap-4">
      <div>
        <div class="flex items-center gap-2">
          <span class="p-2 rounded-xl bg-indigo-50 text-[#365895]">
            <TrendingUp class="w-6 h-6" />
          </span>
          <div>
            <h1 class="text-2xl font-bold text-gray-900 tracking-tight">{{ $t('performanceManagement.title') }}</h1>
            <p class="text-sm text-gray-500 mt-0.5">
              {{ $t('performanceManagement.subtitle') }}
            </p>
          </div>
        </div>
      </div>

      <div class="flex items-center gap-3">
        <button
          v-if="canManageTemplates"
          @click="showTemplateModal = true"
          class="px-4 py-2.5 rounded-xl border border-gray-300 bg-white hover:bg-gray-50 text-gray-700 text-sm font-semibold transition cursor-pointer flex items-center gap-2"
        >
          <FileText class="w-4 h-4 text-[#365895]" />
          <span>{{ $t('performanceManagement.configureTemplate') }}</span>
        </button>

        <button
          @click="fetchEvaluations"
          class="p-2.5 rounded-xl border border-gray-300 text-gray-700 hover:bg-gray-50 transition cursor-pointer"
          :title="$t('performanceManagement.refresh')"
        >
          <RotateCcw class="w-4 h-4" :class="{ 'animate-spin': loading }" />
        </button>
      </div>
    </div>

    <!-- Active Review Cycle Alert / Action Banner -->
    <div
      v-if="myPendingEvaluation"
      class="bg-gradient-to-r from-blue-900 via-indigo-900 to-[#365895] text-white p-6 rounded-3xl shadow-md relative overflow-hidden flex flex-col md:flex-row items-start md:items-center justify-between gap-6"
    >
      <div class="relative z-10 space-y-1">
        <span class="px-3 py-1 rounded-full bg-white/20 text-xs font-bold tracking-wider uppercase border border-white/30">
          {{ $t('performanceManagement.cycleCurrent', { cycle: myPendingEvaluation.cycle_name }) }}
        </span>
        <h2 class="text-xl font-black mt-2">
          {{ myPendingEvaluation.status === 'self_review' ? $t('performanceManagement.timeForSelfReview') : $t('performanceManagement.underReview') }}
        </h2>
        <p class="text-blue-100 text-xs max-w-xl leading-relaxed">
          {{ $t('performanceManagement.selfReviewDesc') }}
        </p>
      </div>

      <div class="relative z-10 flex items-center gap-3">
        <button
          v-if="myPendingEvaluation.status === 'self_review'"
          @click="openEvaluationModal(myPendingEvaluation, 'self')"
          class="px-5 py-3 rounded-xl bg-amber-400 hover:bg-amber-500 text-slate-900 font-bold text-sm shadow-md transition cursor-pointer flex items-center gap-2"
        >
          <CheckCircle2 class="w-4 h-4" />
          <span>{{ $t('performanceManagement.startSelfReview') }}</span>
        </button>
      </div>
    </div>

    <!-- Evaluations List / Table -->
    <div class="bg-white rounded-2xl border border-gray-200/80 shadow-xs overflow-hidden">
      <!-- Tabs (My Evaluations / Team Calibration / HR Master) -->
      <div class="p-4 border-b border-gray-200 bg-gray-50/60 flex items-center justify-between gap-4 flex-wrap">
        <div class="flex items-center gap-2">
          <button
            @click="activeTab = 'self'; fetchEvaluations()"
            :class="activeTab === 'self' ? 'bg-[#365895] text-white shadow-xs' : 'bg-white text-gray-700 hover:bg-gray-100'"
            class="px-4 py-2 rounded-xl text-xs font-bold transition cursor-pointer flex items-center gap-1.5"
          >
            <User class="w-4 h-4" />
            <span>{{ $t('performanceManagement.myReviewsTab') }}</span>
          </button>

          <button
            v-if="isManagerOrHr"
            @click="activeTab = 'team'; fetchEvaluations()"
            :class="activeTab === 'team' ? 'bg-[#365895] text-white shadow-xs' : 'bg-white text-gray-700 hover:bg-gray-100'"
            class="px-4 py-2 rounded-xl text-xs font-bold transition cursor-pointer flex items-center gap-1.5"
          >
            <Users class="w-4 h-4" />
            <span>{{ $t('performanceManagement.teamReviewsTab') }}</span>
          </button>

          <button
            v-if="isHrAdmin"
            @click="activeTab = 'all'; fetchEvaluations()"
            :class="activeTab === 'all' ? 'bg-[#365895] text-white shadow-xs' : 'bg-white text-gray-700 hover:bg-gray-100'"
            class="px-4 py-2 rounded-xl text-xs font-bold transition cursor-pointer flex items-center gap-1.5"
          >
            <ShieldCheck class="w-4 h-4" />
            <span>{{ $t('performanceManagement.hrCalibrationTab') }}</span>
          </button>
        </div>

        <span class="text-xs text-gray-500 font-medium">
          إجمالي السجلات: <strong>{{ evaluationsList.length }}</strong>
        </span>
      </div>

      <!-- Table Content -->
      <div class="overflow-x-auto">
        <table class="w-full text-start text-xs">
          <thead class="bg-gray-50 border-b border-gray-200 text-gray-500 font-bold">
            <tr>
              <th class="p-3.5 text-start">الموظف</th>
              <th class="p-3.5 text-start">المسمى الوظيفي</th>
              <th class="p-3.5 text-start">دورة التقييم</th>
              <th class="p-3.5 text-center">التقييم الذاتي</th>
              <th class="p-3.5 text-center">تقييم المدير</th>
              <th class="p-3.5 text-center">التحليل السلوكي الذكي</th>
              <th class="p-3.5 text-center">السكور النهائي</th>
              <th class="p-3.5 text-center">الحالة</th>
              <th class="p-3.5 text-end">الإجراءات</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-gray-100">
            <tr v-if="loading" class="text-center">
              <td colspan="9" class="p-8 text-gray-400">جاري تحميل سجلات التقييم...</td>
            </tr>
            <tr v-else-if="!evaluationsList.length" class="text-center">
              <td colspan="9" class="p-8 text-gray-400">لا توجد تقييمات مسجلة حالياً ضمن هذه الفئة.</td>
            </tr>
            <tr v-for="ev in evaluationsList" :key="ev.id" class="hover:bg-slate-50/70 transition">
              <td class="p-3.5 font-bold text-gray-900 flex items-center gap-2">
                <div class="w-8 h-8 rounded-xl bg-[#365895] text-white font-bold flex items-center justify-center text-xs">
                  {{ ev.user?.name?.charAt(0) || 'U' }}
                </div>
                <div>
                  <div>{{ ev.user?.name }}</div>
                  <div class="text-[10px] text-gray-400 font-mono">{{ ev.user?.employee_id }}</div>
                </div>
              </td>
              <td class="p-3.5 text-gray-700 font-medium">
                {{ ev.user?.position?.title || '—' }}
              </td>
              <td class="p-3.5 text-gray-600 font-bold">
                {{ ev.cycle_name }}
              </td>
              <td class="p-3.5 text-center font-bold text-slate-700">
                <span v-if="ev.self_scores_json" class="px-2 py-0.5 rounded-md bg-blue-50 text-blue-800 border border-blue-200">
                  {{ calculateAverage(ev.self_scores_json) }} / 5
                </span>
                <span v-else class="text-gray-400">—</span>
              </td>
              <td class="p-3.5 text-center font-bold text-slate-700">
                <span v-if="ev.manager_scores_json" class="px-2 py-0.5 rounded-md bg-indigo-50 text-indigo-800 border border-indigo-200">
                  {{ calculateAverage(ev.manager_scores_json) }} / 5
                </span>
                <span v-else class="text-gray-400">—</span>
              </td>
              <td class="p-3.5 text-center font-bold">
                <span v-if="ev.algorithm_score" class="px-2.5 py-1 rounded-md bg-purple-50 text-purple-700 border border-purple-200 flex items-center justify-center gap-1">
                  <Sparkles class="w-3 h-3 text-purple-600" />
                  <span>{{ ev.algorithm_score }} / 5</span>
                </span>
                <span v-else class="text-gray-400">—</span>
              </td>
              <td class="p-3.5 text-center">
                <span v-if="ev.final_score" class="px-3 py-1 rounded-full text-xs font-black bg-emerald-100 text-emerald-900 border border-emerald-300">
                  {{ ev.final_score }} / 5 ({{ ev.final_grade || 'معتمد' }})
                </span>
                <span v-else class="text-gray-400">—</span>
              </td>
              <td class="p-3.5 text-center">
                <span :class="statusBadge(ev.status)" class="px-2.5 py-1 rounded-full font-bold text-[11px]">
                  {{ formatStatus(ev.status) }}
                </span>
              </td>
              <td class="p-3.5 text-end">
                <button
                  @click="openEvaluationModal(ev, determineActionRole(ev))"
                  class="px-3 py-1.5 bg-[#365895] hover:bg-blue-800 text-white rounded-lg font-bold text-xs shadow-xs transition cursor-pointer"
                >
                  فتح بطاقة التقييم
                </button>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>

    <!-- Evaluation Modal (Self / Manager / HR Calibration) -->
    <div v-if="showEvalModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs overflow-y-auto">
      <div class="bg-white rounded-3xl max-w-3xl w-full p-6 shadow-2xl space-y-6 my-8 max-h-[90vh] overflow-y-auto">
        <!-- Modal Header -->
        <div class="flex items-center justify-between pb-4 border-b border-gray-100">
          <div class="flex items-center gap-3">
            <div class="w-10 h-10 rounded-2xl bg-indigo-50 text-[#365895] flex items-center justify-center font-bold">
              <Award class="w-5 h-5" />
            </div>
            <div>
              <h3 class="text-base font-bold text-gray-900">
                بطاقة تقييم الأداء: {{ currentEval?.user?.name }} ({{ currentEval?.cycle_name }})
              </h3>
              <p class="text-xs text-gray-500 font-medium">
                {{ currentEval?.user?.position?.title }} &bull; المدير المباشر: {{ currentEval?.direct_manager?.name || '—' }}
              </p>
            </div>
          </div>
          <button @click="showEvalModal = false" class="text-gray-400 hover:text-gray-600 p-1 rounded-lg">
            <X class="w-5 h-5" />
          </button>
        </div>

        <!-- Evaluation Criteria Rating Items -->
        <div class="space-y-4">
          <h4 class="text-xs font-bold text-gray-800 uppercase tracking-wider flex items-center gap-2">
            <span>📊</span> بنود وجدارات التقييم المعتمدة
          </h4>

          <div
            v-for="(item, idx) in activeCriteriaList"
            :key="item.id || idx"
            class="p-4 rounded-2xl border border-gray-200/80 bg-gray-50/50 space-y-3"
          >
            <div class="flex items-start justify-between gap-4">
              <div>
                <h5 class="text-xs font-bold text-gray-900">{{ item.title }}</h5>
                <p class="text-[11px] text-gray-500 mt-0.5">{{ item.description }}</p>
              </div>
              <span class="text-[11px] font-bold text-indigo-700 bg-indigo-50 px-2 py-0.5 rounded-md border border-indigo-200">
                الوزن: {{ item.weight || '15%' }}
              </span>
            </div>

            <!-- 5-Star / Number Rating Control -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-2 border-t border-gray-200/60">
              <!-- Self Score -->
              <div>
                <span class="block text-[11px] font-bold text-gray-700 mb-1">التقييم الذاتي للموظف (من 5):</span>
                <select
                  v-model.number="evalForm.self_scores[item.id || idx]"
                  :disabled="modalMode !== 'self'"
                  class="w-full rounded-xl border border-gray-300 px-3 py-1.5 text-xs bg-white focus:ring-2 focus:ring-[#365895] disabled:bg-gray-100 disabled:text-gray-600"
                >
                  <option :value="5">⭐⭐⭐⭐⭐ 5 - ممتاز / تجاوز التوقعات بشكل استثنائي</option>
                  <option :value="4">⭐⭐⭐⭐ 4 - جيد جداً / حقق كافة المتطلبات بكفاءة</option>
                  <option :value="3">⭐⭐⭐ 3 - جيد / يلبي التوقعات القياسية</option>
                  <option :value="2">⭐⭐ 2 - يحتاج تحسين وتطوير</option>
                  <option :value="1">⭐ 1 - غير مرضي</option>
                </select>
              </div>

              <!-- Manager Score -->
              <div v-if="modalMode === 'manager' || modalMode === 'hr' || currentEval?.manager_scores_json">
                <span class="block text-[11px] font-bold text-indigo-900 mb-1">تقييم المدير المباشر (من 5):</span>
                <select
                  v-model.number="evalForm.manager_scores[item.id || idx]"
                  :disabled="modalMode !== 'manager'"
                  class="w-full rounded-xl border border-gray-300 px-3 py-1.5 text-xs bg-white focus:ring-2 focus:ring-[#365895] disabled:bg-gray-100 disabled:text-gray-600 font-bold"
                >
                  <option :value="5">5 - ممتاز</option>
                  <option :value="4">4 - جيد جداً</option>
                  <option :value="3">3 - جيد</option>
                  <option :value="2">2 - يحتاج تحسين</option>
                  <option :value="1">1 - غير مرضي</option>
                </select>
              </div>
            </div>
          </div>
        </div>

        <!-- Notes Section -->
        <div class="space-y-3">
          <div v-if="modalMode === 'self'">
            <label class="block text-xs font-bold text-gray-700 mb-1">تعليقات وإنجازات الموظف الذاتية</label>
            <textarea
              v-model="evalForm.self_comments"
              rows="3"
              placeholder="اكتب أبرز إنجازاتك والمبادرات التي قمت بها خلال دورة التقييم..."
              class="w-full rounded-xl border border-gray-300 p-3 text-xs focus:ring-2 focus:ring-[#365895] focus:outline-none"
            ></textarea>
          </div>

          <div v-if="modalMode === 'manager'">
            <label class="block text-xs font-bold text-gray-700 mb-1">ملاحظات ومخرجات جلسة مناقشة الأداء مع الموظف</label>
            <textarea
              v-model="evalForm.manager_notes"
              rows="3"
              placeholder="اكتب خلاصة جلسة التقييم ونقاط القوة وفرص التحسين المتفق عليها..."
              class="w-full rounded-xl border border-gray-300 p-3 text-xs focus:ring-2 focus:ring-[#365895] focus:outline-none"
            ></textarea>
          </div>

          <!-- HR Final Calibration Section -->
          <div v-if="modalMode === 'hr'" class="bg-indigo-50/60 p-4 rounded-2xl border border-indigo-200 space-y-3">
            <h5 class="text-xs font-black text-indigo-900 flex items-center gap-1.5">
              <ShieldCheck class="w-4 h-4 text-[#365895]" />
              <span>معايرة واعتماد إدارة الموارد البشرية النهائي</span>
            </h5>
            <div class="grid grid-cols-2 gap-3">
              <div>
                <label class="block text-[11px] font-bold text-gray-700 mb-1">السكور النهائي (1 - 5)</label>
                <input
                  v-model.number="evalForm.final_score"
                  type="number"
                  min="1"
                  max="5"
                  step="0.1"
                  class="w-full rounded-xl border border-gray-300 p-2 text-xs font-bold bg-white"
                />
              </div>
              <div>
                <label class="block text-[11px] font-bold text-gray-700 mb-1">التصنيف الوظيفي النهائي</label>
                <select v-model="evalForm.final_grade" class="w-full rounded-xl border border-gray-300 p-2 text-xs font-bold bg-white">
                  <option value="ممتاز (Excellent)">ممتاز (Excellent)</option>
                  <option value="جيد جداً (Exceeds Expectations)">جيد جداً (Exceeds Expectations)</option>
                  <option value="جيد (Meets Expectations)">جيد (Meets Expectations)</option>
                  <option value="يحتاج تحسين (Needs Improvement)">يحتاج تحسين (Needs Improvement)</option>
                </select>
              </div>
            </div>
            <div>
              <label class="block text-[11px] font-bold text-gray-700 mb-1">قرار وتوجيه الموارد البشرية</label>
              <textarea
                v-model="evalForm.hr_final_notes"
                rows="2"
                placeholder="توصيات المكافأة، الترقية، أو خطة التحسين..."
                class="w-full rounded-xl border border-gray-300 p-2 text-xs bg-white"
              ></textarea>
            </div>
          </div>
        </div>

        <!-- Actions -->
        <div class="flex items-center justify-end gap-3 pt-3 border-t border-gray-100">
          <button
            @click="showEvalModal = false"
            class="px-4 py-2 rounded-xl border border-gray-300 text-xs font-bold text-gray-700 hover:bg-gray-50 cursor-pointer"
          >
            إلغاء
          </button>

          <button
            v-if="modalMode === 'self'"
            @click="submitSelfEvaluation"
            :disabled="submitting"
            class="px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow-xs cursor-pointer disabled:opacity-50 flex items-center gap-1.5"
          >
            <span>{{ submitting ? 'جاري الإرسال...' : 'تأكيد وإرسال التقييم الذاتي للمدير' }}</span>
          </button>

          <button
            v-if="modalMode === 'manager'"
            @click="submitManagerEvaluation"
            :disabled="submitting"
            class="px-5 py-2.5 rounded-xl bg-[#365895] hover:bg-blue-800 text-white text-xs font-bold shadow-xs cursor-pointer disabled:opacity-50 flex items-center gap-1.5"
          >
            <span>{{ submitting ? 'جاري الرفع...' : 'رفع تقييم المدير واعتماد السكور' }}</span>
          </button>

          <button
            v-if="modalMode === 'hr'"
            @click="submitHrFinalCalibration"
            :disabled="submitting"
            class="px-5 py-2.5 rounded-xl bg-emerald-700 hover:bg-emerald-800 text-white text-xs font-bold shadow-xs cursor-pointer disabled:opacity-50 flex items-center gap-1.5"
          >
            <span>{{ submitting ? 'جاري الاعتماد...' : 'اعتماد التقييم النهائي وإغلاق الدورة' }}</span>
          </button>
        </div>
      </div>
    </div>

    <!-- Configure Appraisal Template Modal -->
    <div v-if="showTemplateModal" class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4">
      <div class="bg-white rounded-3xl max-w-xl w-full shadow-2xl border border-gray-200 overflow-hidden">
        <div class="p-5 bg-gradient-to-r from-[#365895] to-indigo-800 text-white flex justify-between items-center">
          <div>
            <h3 class="font-bold text-base">Configure Appraisal Template / إعداد نموذج التقييم</h3>
            <p class="text-xs text-blue-100 mt-0.5">حدد اسم النموذج، دورة التقييم، ومعايير التقييم مع الأوزان</p>
          </div>
          <button @click="showTemplateModal = false" class="text-white/80 hover:text-white cursor-pointer text-xl font-bold">&times;</button>
        </div>

        <form @submit.prevent="submitTemplateForm" class="p-6 space-y-4 max-h-[75vh] overflow-y-auto">
          <div>
            <label class="block text-xs font-bold text-gray-700 mb-1">اسم النموذج (Template Title) *</label>
            <input v-model="templateForm.title" type="text" required placeholder="مثال: نموذج التقييم السنوي 2026" class="w-full rounded-xl border border-gray-300 px-3 py-2 text-sm" />
          </div>

          <div>
            <label class="block text-xs font-bold text-gray-700 mb-1">دورة التقييم (Cycle Type) *</label>
            <select v-model="templateForm.cycle_type" class="w-full rounded-xl border border-gray-300 px-3 py-2 text-sm bg-white">
              <option value="annual">سنوي (Annual)</option>
              <option value="semi_annual">نصف سنوي (Semi-Annual)</option>
              <option value="quarterly">ربع سنوي (Quarterly)</option>
              <option value="probation">فترة تجربة (Probation)</option>
            </select>
          </div>

          <div class="space-y-2">
            <div class="flex items-center justify-between">
              <label class="text-xs font-bold text-gray-700">معايير التقييم (Criteria)</label>
              <button type="button" @click="addTemplateCriterion" class="text-xs font-bold text-[#365895] hover:underline cursor-pointer">+ إضافة معيار</button>
            </div>
            <div v-for="(c, idx) in templateForm.criteria" :key="idx" class="flex items-center gap-2">
              <input v-model="c.name" type="text" required placeholder="اسم المعيار (مثال: جودة العمل)" class="flex-1 rounded-xl border border-gray-300 px-3 py-1.5 text-xs" />
              <input v-model.number="c.weight" type="number" min="1" max="100" required class="w-20 rounded-xl border border-gray-300 px-2 py-1.5 text-xs text-center" />
              <span class="text-xs text-gray-400">%</span>
              <button v-if="templateForm.criteria.length > 1" type="button" @click="templateForm.criteria.splice(idx, 1)" class="text-rose-500 hover:text-rose-700 text-xs font-bold cursor-pointer">&times;</button>
            </div>
          </div>

          <div class="pt-3 border-t border-gray-100 flex justify-end gap-2">
            <button type="button" @click="showTemplateModal = false" class="px-4 py-2 rounded-xl border border-gray-300 text-gray-700 text-xs font-bold cursor-pointer">إلغاء</button>
            <button type="submit" :disabled="submitting" class="px-5 py-2 rounded-xl bg-[#365895] hover:bg-blue-800 text-white text-xs font-bold cursor-pointer disabled:opacity-50">
              {{ submitting ? 'جاري الحفظ...' : 'حفظ النموذج' }}
            </button>
          </div>
        </form>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, reactive, computed, onMounted } from 'vue'
import {
  TrendingUp, RotateCcw, FileText, CheckCircle2, User, Users,
  ShieldCheck, Sparkles, Award, X
} from 'lucide-vue-next'
import apiClient from '@/services/api'
import { useAuthStore } from '@/stores/auth'
import { useToast } from '@/composables/useToast'

const authStore = useAuthStore()
const { showSuccess, showError } = useToast()

const loading = ref(false)
const submitting = ref(false)
const activeTab = ref('self')
const evaluationsList = ref([])

const isHrAdmin = computed(() => authStore.isSuperAdmin || authStore.isHrAdmin)
const isManagerOrHr = computed(() => isHrAdmin.value || (authStore.user?.directReports && authStore.user?.directReports.length > 0))
const canManageTemplates = computed(() => isHrAdmin.value)

const showEvalModal = ref(false)
const showTemplateModal = ref(false)
const currentEval = ref(null)
const modalMode = ref('self') // 'self', 'manager', 'hr', 'view'

const evalForm = reactive({
  self_scores: {},
  self_comments: '',
  manager_scores: {},
  manager_notes: '',
  final_score: 4.0,
  final_grade: 'جيد جداً (Exceeds Expectations)',
  hr_final_notes: '',
})

const defaultCriteria = [
  { id: 1, title: 'تحقيق الأهداف والمخرجات الوظيفية', description: 'مدى إنجاز المهام المطلوبة ضمن الوقت المحدد وبدقة عالية وفق التوصيف الوظيفي', weight: '30%' },
  { id: 2, title: 'الالتزام والمسؤولية والانضباط', description: 'التقيد بأنظمة وسياسات الشركة، الدوام، والموثوقية في تنفيذ الأعمال', weight: '25%' },
  { id: 3, title: 'العمل الجماعي وروح التعاون', description: 'التواصل الفعال مع أعضاء الفريق والأقسام الأخرى وحل المشكلات بروح إيجابية', weight: '20%' },
  { id: 4, title: 'المبادرة والتطوير المستمر', description: 'طرح مقترحات وحلول مبتكرة وتطوير المهارات الشخصية وأداء المهام بمرونة', weight: '25%' },
]

const activeCriteriaList = computed(() => {
  if (currentEval.value?.template?.criteria_json && Array.isArray(currentEval.value.template.criteria_json)) {
    return currentEval.value.template.criteria_json
  }
  return defaultCriteria
})

const myPendingEvaluation = computed(() => {
  return evaluationsList.value.find(e => e.user_id === authStore.user?.id && e.status === 'self_review')
})

const calculateAverage = (scoresObj) => {
  if (!scoresObj) return '—'
  const vals = Object.values(scoresObj).map(Number).filter(n => !isNaN(n))
  if (!vals.length) return '—'
  const sum = vals.reduce((a, b) => a + b, 0)
  return (sum / vals.length).toFixed(1)
}

const statusBadge = (status) => {
  const map = {
    self_review: 'bg-amber-50 text-amber-800 border border-amber-200',
    manager_review: 'bg-blue-50 text-blue-800 border border-blue-200',
    hr_calibration: 'bg-purple-50 text-purple-800 border border-purple-200',
    completed: 'bg-emerald-50 text-emerald-800 border border-emerald-200',
    rejected: 'bg-rose-50 text-rose-800 border border-rose-200',
  }
  return map[status] || 'bg-gray-100 text-gray-700'
}

const formatStatus = (status) => {
  const map = {
    self_review: 'بانتظار التقييم الذاتي',
    manager_review: 'بانتظار مناقشة المدير',
    hr_calibration: 'بانتظار اعتماد الموارد البشرية',
    completed: 'مكتمل ومعتمد رسمياً',
    rejected: 'مرفوض',
  }
  return map[status] || status
}

const determineActionRole = (ev) => {
  if (ev.status === 'self_review' && ev.user_id === authStore.user?.id) return 'self'
  if (ev.status === 'manager_review' && (ev.direct_manager_id === authStore.user?.id || isHrAdmin.value)) return 'manager'
  if (ev.status === 'hr_calibration' && isHrAdmin.value) return 'hr'
  return 'view'
}

const fetchEvaluations = async () => {
  loading.value = true
  try {
    const params = {}
    if (activeTab.value === 'team') params.team_only = true
    const res = await apiClient.get('/performance/evaluations', { params })
    evaluationsList.value = res.data?.data || []
  } catch (err) {
    console.error('Failed to load evaluations', err)
  } finally {
    loading.value = false
  }
}

const openEvaluationModal = (ev, mode) => {
  currentEval.value = ev
  modalMode.value = mode
  evalForm.self_scores = ev.self_scores_json || { 1: 4, 2: 4, 3: 4, 4: 4 }
  evalForm.self_comments = ev.self_comments || ''
  evalForm.manager_scores = ev.manager_scores_json || { 1: 4, 2: 4, 3: 4, 4: 4 }
  evalForm.manager_notes = ev.manager_notes || ''
  evalForm.final_score = ev.final_score || 4.0
  evalForm.final_grade = ev.final_grade || 'جيد جداً (Exceeds Expectations)'
  evalForm.hr_final_notes = ev.hr_final_notes || ''
  showEvalModal.value = true
}

const submitSelfEvaluation = async () => {
  submitting.value = true
  try {
    await apiClient.post(`/performance/evaluations/${currentEval.value.id}/self-review`, {
      self_scores_json: evalForm.self_scores,
      self_comments: evalForm.self_comments,
    })
    showSuccess('تم تقديم تقييمك الذاتي بنجاح وتوجيهه لمسؤولك المباشر للمناقشة.')
    showEvalModal.value = false
    fetchEvaluations()
  } catch (err) {
    showError(err.response?.data?.message || 'فشل تقديم التقييم الذاتي.')
  } finally {
    submitting.value = false
  }
}

const submitManagerEvaluation = async () => {
  submitting.value = true
  try {
    await apiClient.post(`/performance/evaluations/${currentEval.value.id}/manager-review`, {
      manager_scores_json: evalForm.manager_scores,
      manager_notes: evalForm.manager_notes,
    })
    showSuccess('تم اعتماد مراجعة المدير المباشر وحساب السكور السلوكي الذكي بنجاح.')
    showEvalModal.value = false
    fetchEvaluations()
  } catch (err) {
    showError(err.response?.data?.message || 'فشل رفع مراجعة المدير.')
  } finally {
    submitting.value = false
  }
}

const submitHrFinalCalibration = async () => {
  submitting.value = true
  try {
    await apiClient.post(`/performance/evaluations/${currentEval.value.id}/calibrate`, {
      final_score: evalForm.final_score,
      final_grade: evalForm.final_grade,
      hr_final_notes: evalForm.hr_final_notes,
    })
    showSuccess('تم اعتماد تقييم الأداء النهائي وإصدار بطاقة الأداء المعتمدة بنجاح.')
    showEvalModal.value = false
    fetchEvaluations()
  } catch (err) {
    showError(err.response?.data?.message || 'فشل اعتماد التقييم النهائي.')
  } finally {
    submitting.value = false
  }
}

const templateForm = reactive({
  title: '',
  cycle_type: 'annual',
  criteria: [
    { name: 'جودة ودقة العمل', weight: 40 },
    { name: 'الالتزام والانضباط', weight: 30 },
    { name: 'العمل الجماعي والتواصل', weight: 30 },
  ],
})

const addTemplateCriterion = () => {
  templateForm.criteria.push({ name: '', weight: 10 })
}

const submitTemplateForm = async () => {
  submitting.value = true
  try {
    await apiClient.post('/performance/templates', {
      title: templateForm.title,
      cycle_type: templateForm.cycle_type,
      criteria_json: templateForm.criteria,
    })
    showSuccess('تم إنشاء نموذج معايير التقييم بنجاح.')
    showTemplateModal.value = false
    templateForm.title = ''
  } catch (err) {
    showError(err.response?.data?.message || 'فشل حفظ نموذج التقييم.')
  } finally {
    submitting.value = false
  }
}

onMounted(() => {
  fetchEvaluations()
})
</script>
