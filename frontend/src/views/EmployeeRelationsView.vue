<template>
  <div class="space-y-6">
    <!-- Header -->
    <div class="bg-white p-6 rounded-2xl border border-gray-200/80 shadow-xs flex flex-col md:flex-row md:items-center justify-between gap-4">
      <div>
        <div class="flex items-center gap-2">
          <span class="p-2 rounded-xl bg-purple-50 text-purple-700">
            <FolderArchive class="w-6 h-6" />
          </span>
          <div>
            <h1 class="text-2xl font-bold text-gray-900 tracking-tight">{{ $t('employeeRelations.title') }}</h1>
            <p class="text-sm text-gray-500 mt-0.5">
              {{ $t('employeeRelations.subtitle') }}
            </p>
          </div>
        </div>
      </div>

      <div class="flex items-center gap-3">
        <button
          v-if="canIssueMemo"
          @click="openNewMemoModal"
          class="px-4 py-2.5 rounded-xl bg-[#365895] hover:bg-blue-800 text-white text-sm font-semibold shadow-xs transition cursor-pointer flex items-center gap-2"
        >
          <Plus class="w-4 h-4" />
          <span>{{ $t('employeeRelations.issueNewMemo') }}</span>
        </button>

        <button
          @click="fetchMemos"
          class="p-2.5 rounded-xl border border-gray-300 text-gray-700 hover:bg-gray-50 transition cursor-pointer"
          :title="$t('employeeRelations.refresh')"
        >
          <RotateCcw class="w-4 h-4" :class="{ 'animate-spin': loading }" />
        </button>
      </div>
    </div>

    <!-- Memos List Section -->
    <div class="bg-white rounded-2xl border border-gray-200/80 shadow-xs overflow-hidden">
      <div class="p-4 border-b border-gray-200 bg-gray-50/60 flex items-center justify-between gap-4 flex-wrap">
        <div class="flex items-center gap-2">
          <span class="text-xs font-bold text-gray-700">{{ $t('employeeRelations.tableTitle') }}</span>
        </div>
        <span class="text-xs text-gray-500 font-medium">
          {{ $t('employeeRelations.totalMemos') }} <strong>{{ memosList.length }}</strong>
        </span>
      </div>

      <div class="overflow-x-auto">
        <table class="w-full text-start text-xs">
          <thead class="bg-gray-50 border-b border-gray-200 text-gray-500 font-bold">
            <tr>
              <th class="p-3.5 text-start">{{ $t('employeeRelations.refNo') }}</th>
              <th class="p-3.5 text-start">{{ $t('employeeRelations.employee') }}</th>
              <th class="p-3.5 text-start">{{ $t('employeeRelations.memoType') }}</th>
              <th class="p-3.5 text-start">{{ $t('employeeRelations.subject') }}</th>
              <th class="p-3.5 text-center">{{ $t('employeeRelations.severity') }}</th>
              <th class="p-3.5 text-center">{{ $t('employeeRelations.issueDate') }}</th>
              <th class="p-3.5 text-center">{{ $t('employeeRelations.status') }}</th>
              <th class="p-3.5 text-end">{{ $t('employeeRelations.actions') }}</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-gray-100">
            <tr v-if="loading" class="text-center">
              <td colspan="8" class="p-8 text-gray-400">{{ $t('employeeRelations.loading') }}</td>
            </tr>
            <tr v-else-if="!memosList.length" class="text-center">
              <td colspan="8" class="p-8 text-gray-400">{{ $t('employeeRelations.empty') }}</td>
            </tr>
            <tr v-for="m in memosList" :key="m.id" class="hover:bg-slate-50/70 transition">
              <td class="p-3.5 font-mono font-bold text-gray-700">
                {{ m.reference_no }}
              </td>
              <td class="p-3.5 font-bold text-gray-900">
                {{ m.user?.name }} ({{ m.user?.employee_id }})
              </td>
              <td class="p-3.5">
                <span :class="memoTypeBadge(m.memo_type)" class="px-2.5 py-1 rounded-full font-bold text-[11px]">
                  {{ formatMemoType(m.memo_type) }}
                </span>
              </td>
              <td class="p-3.5 text-gray-900 font-bold max-w-xs truncate">
                {{ m.subject }}
              </td>
              <td class="p-3.5 text-center">
                <span :class="severityBadge(m.severity)" class="px-2 py-0.5 rounded-md font-bold text-[10px]">
                  {{ m.severity?.toUpperCase() }}
                </span>
              </td>
              <td class="p-3.5 text-center text-gray-600 font-mono">
                {{ m.issue_date }}
              </td>
              <td class="p-3.5 text-center">
                <span v-if="m.acknowledged_at" class="px-2.5 py-1 rounded-full bg-emerald-50 text-emerald-800 border border-emerald-200 font-bold text-[10px] flex items-center justify-center gap-1">
                  <CheckCircle2 class="w-3 h-3 text-emerald-600" />
                  <span>{{ $t('employeeRelations.acknowledged') }}</span>
                </span>
                <span v-else class="px-2.5 py-1 rounded-full bg-amber-50 text-amber-800 border border-amber-200 font-bold text-[10px]">
                  {{ $t('employeeRelations.pendingAck') }}
                </span>
              </td>
              <td class="p-3.5 text-end">
                <button
                  @click="viewMemoDetails(m)"
                  class="px-3 py-1.5 bg-gray-100 hover:bg-gray-200 text-gray-800 rounded-lg font-bold text-xs transition cursor-pointer"
                >
                  استعراض المذكرة
                </button>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>

    <!-- View Memo Modal / Employee Acknowledgment -->
    <div v-if="showViewModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs">
      <div class="bg-white rounded-3xl max-w-2xl w-full p-6 shadow-2xl space-y-5">
        <div class="flex items-center justify-between pb-3 border-b border-gray-100">
          <div class="flex items-center gap-2.5">
            <span class="p-2 rounded-xl bg-purple-50 text-purple-700">
              <FileText class="w-5 h-5" />
            </span>
            <div>
              <h3 class="text-sm font-bold text-gray-900">مذكرة إدارية رسمية: {{ selectedMemo?.reference_no }}</h3>
              <p class="text-xs text-gray-500">{{ selectedMemo?.user?.name }} &bull; بتاريخ: {{ selectedMemo?.issue_date }}</p>
            </div>
          </div>
          <button @click="showViewModal = false" class="text-gray-400 hover:text-gray-600 p-1">
            <X class="w-5 h-5" />
          </button>
        </div>

        <div class="bg-slate-50 p-4 rounded-2xl border border-slate-200 space-y-2">
          <div class="flex items-center justify-between">
            <span class="text-xs font-bold text-gray-700">الموضوع: {{ selectedMemo?.subject }}</span>
            <span :class="memoTypeBadge(selectedMemo?.memo_type)" class="px-2 py-0.5 rounded-md text-[10px] font-bold">
              {{ formatMemoType(selectedMemo?.memo_type) }}
            </span>
          </div>
          <p class="text-xs text-gray-800 whitespace-pre-wrap leading-relaxed bg-white p-3.5 rounded-xl border border-gray-200">
            {{ selectedMemo?.content }}
          </p>
        </div>

        <!-- Acknowledgment section if viewing own memo -->
        <div v-if="isMyMemo && !selectedMemo?.acknowledged_at" class="p-4 rounded-2xl bg-amber-50 border border-amber-200 space-y-2.5">
          <h4 class="text-xs font-bold text-amber-900 flex items-center gap-1.5">
            <AlertTriangle class="w-4 h-4 text-amber-600" />
            <span>إقرار استلام واطلاع الموظف على المذكرة الإدارية</span>
          </h4>
          <p class="text-[11px] text-amber-800">
            بالنقر على زر الإقرار، فإنك تؤكد رسمياً استلام هذه المذكرة والاطلاع على كامل بنودها وتوجيهاتها.
          </p>
          <textarea
            v-model="acknowledgmentResponse"
            rows="2"
            placeholder="رد أو تعقيب الموظف (اختياري)..."
            class="w-full rounded-xl border border-amber-300 p-2.5 text-xs bg-white focus:outline-none"
          ></textarea>
          <button
            @click="submitAcknowledgment"
            :disabled="submitting"
            class="w-full py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl text-xs font-bold shadow-xs transition cursor-pointer"
          >
            <span>تأكيد الاستلام والتوقيع الإلكتروني</span>
          </button>
        </div>

        <div v-else-if="selectedMemo?.acknowledged_at" class="p-3 bg-emerald-50 rounded-xl border border-emerald-200 text-xs text-emerald-800 flex items-center justify-between">
          <span>تم تأكيد الاستلام والتوقيع الإلكتروني بتاريخ: <strong>{{ formatDate(selectedMemo?.acknowledged_at) }}</strong></span>
        </div>

        <div class="flex justify-end pt-2">
          <button
            @click="showViewModal = false"
            class="px-4 py-2 border border-gray-300 rounded-xl text-xs font-bold text-gray-700 hover:bg-gray-50 cursor-pointer"
          >
            إغلاق
          </button>
        </div>
      </div>
    </div>

    <!-- Create Memo Modal (HR Only) -->
    <div v-if="showCreateModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs">
      <div class="bg-white rounded-3xl max-w-xl w-full p-6 shadow-2xl space-y-4">
        <div class="flex items-center justify-between pb-3 border-b border-gray-100">
          <h3 class="text-sm font-bold text-gray-900">إصدار مذكرة إدارية رسمية جديدة</h3>
          <button @click="showCreateModal = false" class="text-gray-400 hover:text-gray-600 p-1">
            <X class="w-5 h-5" />
          </button>
        </div>

        <div class="space-y-3 text-xs">
          <div>
            <label class="block font-bold text-gray-700 mb-1">الموظف المعني <span class="text-rose-500">*</span></label>
            <select v-model="newMemo.user_id" class="w-full rounded-xl border border-gray-300 p-2.5 bg-white font-medium">
              <option value="" disabled>اختر الموظف...</option>
              <option v-for="u in employeesOptions" :key="u.id" :value="u.id">
                {{ u.name }} ({{ u.employee_id }})
              </option>
            </select>
          </div>

          <div class="grid grid-cols-2 gap-3">
            <div>
              <label class="block font-bold text-gray-700 mb-1">نوع المذكرة</label>
              <select v-model="newMemo.memo_type" class="w-full rounded-xl border border-gray-300 p-2.5 bg-white font-medium">
                <option value="attention_notice">لفت نظر (Attention Notice)</option>
                <option value="warning">إنذار إداري (Warning Notice)</option>
                <option value="directive">توجيه إداري (Administrative Directive)</option>
                <option value="appreciation">شكر وتقدير (Appreciation Letter)</option>
                <option value="inquiry">استفسار وتوضيح (Official Inquiry)</option>
              </select>
            </div>

            <div>
              <label class="block font-bold text-gray-700 mb-1">درجة الأهمية</label>
              <select v-model="newMemo.severity" class="w-full rounded-xl border border-gray-300 p-2.5 bg-white font-medium">
                <option value="info">إعلامي / عادي (Info)</option>
                <option value="low">منخفض (Low)</option>
                <option value="medium">متوسط (Medium)</option>
                <option value="high">مرتفع (High)</option>
                <option value="critical">حرج / عاجل (Critical)</option>
              </select>
            </div>
          </div>

          <div>
            <label class="block font-bold text-gray-700 mb-1">موضوع المذكرة <span class="text-rose-500">*</span></label>
            <input v-model="newMemo.subject" type="text" placeholder="مثال: لفت نظر بشأن الالتزام بمواعيد الدوام الرسمي" class="w-full rounded-xl border border-gray-300 p-2.5 font-medium" />
          </div>

          <div>
            <label class="block font-bold text-gray-700 mb-1">نص المذكرة والقرارات الإدارية <span class="text-rose-500">*</span></label>
            <textarea v-model="newMemo.content" rows="4" placeholder="اكتب نص المذكرة التفصيلي ومبرراتها..." class="w-full rounded-xl border border-gray-300 p-2.5 font-medium"></textarea>
          </div>
        </div>

        <div class="flex items-center justify-end gap-3 pt-3 border-t border-gray-100">
          <button @click="showCreateModal = false" class="px-4 py-2 border border-gray-300 rounded-xl text-xs font-bold text-gray-700 hover:bg-gray-50 cursor-pointer">
            إلغاء
          </button>
          <button
            @click="submitNewMemo"
            :disabled="submitting || !newMemo.user_id || !newMemo.subject || !newMemo.content"
            class="px-5 py-2.5 bg-[#365895] hover:bg-blue-800 text-white rounded-xl text-xs font-bold shadow-xs cursor-pointer disabled:opacity-50"
          >
            <span>{{ submitting ? 'جاري الإصدار...' : 'إصدار وتوجيه المذكرة' }}</span>
          </button>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, reactive, computed, onMounted } from 'vue'
import { FolderArchive, Plus, RotateCcw, FileText, CheckCircle2, AlertTriangle, X } from 'lucide-vue-next'
import apiClient from '@/services/api'
import { useAuthStore } from '@/stores/auth'
import { useToast } from '@/composables/useToast'

const authStore = useAuthStore()
const { showSuccess, showError } = useToast()

const loading = ref(false)
const submitting = ref(false)
const memosList = ref([])
const employeesOptions = ref([])

const showViewModal = ref(false)
const showCreateModal = ref(false)
const selectedMemo = ref(null)
const acknowledgmentResponse = ref('')

const canIssueMemo = computed(() => authStore.isSuperAdmin || authStore.isHrAdmin || authStore.hasPermission('employee_relations.manage'))
const isMyMemo = computed(() => selectedMemo.value?.user_id === authStore.user?.id)

const newMemo = reactive({
  user_id: '',
  memo_type: 'attention_notice',
  subject: '',
  content: '',
  severity: 'medium',
  issue_date: new Date().toISOString().split('T')[0],
})

const formatMemoType = (type) => {
  const map = {
    attention_notice: 'لفت نظر',
    warning: 'إنذار إداري',
    directive: 'توجيه إداري',
    appreciation: 'شكر وتقدير',
    inquiry: 'استفسار رسمي',
  }
  return map[type] || type
}

const memoTypeBadge = (type) => {
  const map = {
    attention_notice: 'bg-amber-50 text-amber-800 border border-amber-200',
    warning: 'bg-rose-50 text-rose-800 border border-rose-200',
    directive: 'bg-blue-50 text-blue-800 border border-blue-200',
    appreciation: 'bg-emerald-50 text-emerald-800 border border-emerald-200',
    inquiry: 'bg-purple-50 text-purple-800 border border-purple-200',
  }
  return map[type] || 'bg-gray-100 text-gray-700'
}

const severityBadge = (sev) => {
  const map = {
    info: 'bg-slate-100 text-slate-700',
    low: 'bg-blue-100 text-blue-800',
    medium: 'bg-amber-100 text-amber-800',
    high: 'bg-orange-100 text-orange-800',
    critical: 'bg-rose-100 text-rose-800',
  }
  return map[sev] || 'bg-gray-100 text-gray-700'
}

const formatDate = (dateStr) => {
  if (!dateStr) return '—'
  return new Date(dateStr).toLocaleString()
}

const fetchMemos = async () => {
  loading.value = true
  try {
    const res = await apiClient.get('/employee-relations/memos')
    memosList.value = res.data?.data || []
  } catch (err) {
    console.error('Failed to load memos', err)
  } finally {
    loading.value = false
  }
}

const fetchEmployees = async () => {
  if (!canIssueMemo.value) return
  try {
    const res = await apiClient.get('/users?per_page=100').catch(() => ({ data: { data: [] } }))
    employeesOptions.value = res.data?.data || res.data || []
  } catch (err) {
    console.error('Failed to load employees', err)
  }
}

const openNewMemoModal = () => {
  newMemo.user_id = ''
  newMemo.memo_type = 'attention_notice'
  newMemo.subject = ''
  newMemo.content = ''
  newMemo.severity = 'medium'
  newMemo.issue_date = new Date().toISOString().split('T')[0]
  showCreateModal.value = true
}

const viewMemoDetails = (m) => {
  selectedMemo.value = m
  acknowledgmentResponse.value = m.employee_response || ''
  showViewModal.value = true
}

const submitNewMemo = async () => {
  submitting.value = true
  try {
    await apiClient.post('/employee-relations/memos', newMemo)
    showSuccess('تم إصدار المذكرة الإدارية بنجاح وتوجيهها للموظف المعني.')
    showCreateModal.value = false
    fetchMemos()
  } catch (err) {
    showError(err.response?.data?.message || 'فشل إصدار المذكرة.')
  } finally {
    submitting.value = false
  }
}

const submitAcknowledgment = async () => {
  submitting.value = true
  try {
    await apiClient.post(`/employee-relations/memos/${selectedMemo.value.id}/acknowledge`, {
      employee_response: acknowledgmentResponse.value,
    })
    showSuccess('تم تسجيل إقرار الاستلام والاطلاع بنجاح.')
    showViewModal.value = false
    fetchMemos()
  } catch (err) {
    showError(err.response?.data?.message || 'فشل تسجيل الإقرار.')
  } finally {
    submitting.value = false
  }
}

onMounted(() => {
  fetchMemos()
  fetchEmployees()
})
</script>
