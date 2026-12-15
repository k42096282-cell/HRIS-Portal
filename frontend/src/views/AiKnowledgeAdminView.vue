<template>
  <div class="space-y-6">
    <!-- Header -->
    <div class="bg-white rounded-3xl border border-slate-200/80 shadow-xs p-6 flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
      <div class="flex items-center gap-3.5">
        <div class="w-12 h-12 rounded-2xl bg-gradient-to-tr from-purple-700 to-indigo-600 text-white flex items-center justify-center font-bold shadow-xs">
          <BrainCircuit class="w-6 h-6" />
        </div>
        <div>
          <div class="flex items-center gap-2 flex-wrap">
            <h1 class="text-xl font-bold text-slate-900">{{ locale === 'ar' ? 'إدارة وتغذية عقل الذكاء الاصطناعي (AI Knowledge Base)' : 'AI Knowledge Base & Policy Engine' }}</h1>
            <span class="text-[10px] px-2.5 py-0.5 rounded-full font-bold bg-purple-50 text-purple-800 border border-purple-200">
              RAG Engine v2.0
            </span>
          </div>
          <p class="text-slate-500 text-xs mt-1">
            {{ locale === 'ar' ? 'تغذية المساعد الذكي بلوائح الشركة، سياسات الدوام، الإجازات، وقانون العمل ليحللها ويجيب الموظفين عليها بدقة' : 'Feed AI with official policies, labor laws, and rules to answer employee inquiries accurately' }}
          </p>
        </div>
      </div>

      <button
        @click="openCreateModal"
        class="px-4 py-2.5 bg-purple-700 hover:bg-purple-800 text-white rounded-xl text-xs font-bold shadow-xs transition cursor-pointer flex items-center gap-1.5"
      >
        <Plus class="w-4 h-4" />
        <span>{{ locale === 'ar' ? 'إضافة سياسة / معرفة جديدة' : 'Add Knowledge Document' }}</span>
      </button>
    </div>

    <!-- Stats Overview -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
      <div class="bg-white rounded-3xl border border-slate-200/80 p-5 shadow-xs flex items-center gap-4">
        <div class="w-12 h-12 rounded-2xl bg-purple-50 text-purple-700 flex items-center justify-center font-bold">
          <BookOpen class="w-6 h-6" />
        </div>
        <div>
          <span class="text-xs text-slate-400 font-medium block">{{ locale === 'ar' ? 'السياسات واللوائح المعتمدة' : 'Total Knowledge Documents' }}</span>
          <strong class="text-2xl font-black text-slate-900">{{ stats.total_documents || 0 }}</strong>
        </div>
      </div>

      <div class="bg-white rounded-3xl border border-slate-200/80 p-5 shadow-xs flex items-center gap-4">
        <div class="w-12 h-12 rounded-2xl bg-emerald-50 text-emerald-700 flex items-center justify-center font-bold">
          <CheckCircle2 class="w-6 h-6" />
        </div>
        <div>
          <span class="text-xs text-slate-400 font-medium block">{{ locale === 'ar' ? 'السياسات النشطة حالياً' : 'Active Policies' }}</span>
          <strong class="text-2xl font-black text-slate-900">{{ stats.active_documents || 0 }}</strong>
        </div>
      </div>

      <div class="bg-white rounded-3xl border border-slate-200/80 p-5 shadow-xs flex items-center gap-4">
        <div class="w-12 h-12 rounded-2xl bg-blue-50 text-blue-700 flex items-center justify-center font-bold">
          <MessageSquare class="w-6 h-6" />
        </div>
        <div>
          <span class="text-xs text-slate-400 font-medium block">{{ locale === 'ar' ? 'استفسارات تمت الإجابة عليها' : 'AI Inquiries Answered' }}</span>
          <strong class="text-2xl font-black text-slate-900">{{ stats.total_queries_answered || 0 }}</strong>
        </div>
      </div>
    </div>

    <!-- Documents Table -->
    <div class="bg-white rounded-3xl border border-slate-200/80 shadow-xs overflow-hidden">
      <div class="p-5 border-b border-slate-100 flex flex-col md:flex-row justify-between items-start md:items-center gap-3">
        <h3 class="text-xs font-bold text-slate-700">{{ locale === 'ar' ? 'سجل وثائق المعرفة والسياسات المغذية للنموذج' : 'Knowledge Repository' }}</h3>
        <input
          v-model="searchQuery"
          @input="fetchDocuments"
          type="text"
          :placeholder="locale === 'ar' ? 'بحث في السياسات أو المراجع...' : 'Search policies or references...'"
          class="rounded-xl border border-gray-300 px-3.5 py-1.5 text-xs focus:ring-2 focus:ring-purple-600 focus:outline-none w-full md:w-64"
        />
      </div>

      <div v-if="loading" class="p-8 text-center text-slate-400">
        <span class="inline-block w-8 h-8 border-2 border-purple-700 border-t-transparent rounded-full animate-spin"></span>
      </div>

      <div v-else class="overflow-x-auto">
        <table class="w-full text-left text-xs whitespace-nowrap rtl:text-right">
          <thead class="text-[11px] text-slate-500 uppercase bg-slate-50 border-b border-slate-200">
            <tr>
              <th class="px-5 py-3.5 font-bold">{{ locale === 'ar' ? 'عنوان السياسة' : 'Title' }}</th>
              <th class="px-5 py-3.5 font-bold">{{ locale === 'ar' ? 'التصنيف' : 'Category' }}</th>
              <th class="px-5 py-3.5 font-bold">{{ locale === 'ar' ? 'المرجع الرسمي' : 'Reference' }}</th>
              <th class="px-5 py-3.5 font-bold">{{ locale === 'ar' ? 'الكلمات المفتاحية' : 'Keywords' }}</th>
              <th class="px-5 py-3.5 font-bold">{{ locale === 'ar' ? 'الحالة' : 'Status' }}</th>
              <th class="px-5 py-3.5 font-bold text-right">{{ $t('common.actions') }}</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-100">
            <tr v-for="doc in documents" :key="doc.id" class="hover:bg-slate-50/50 transition">
              <td class="px-5 py-3.5 font-bold text-slate-900 max-w-xs truncate">{{ doc.title }}</td>
              <td class="px-5 py-3.5">
                <span class="px-2.5 py-0.5 rounded-full font-bold text-[10px] bg-purple-50 text-purple-800 border border-purple-200">
                  {{ doc.category }}
                </span>
              </td>
              <td class="px-5 py-3.5 text-slate-600 max-w-xs truncate">{{ doc.source_reference || '—' }}</td>
              <td class="px-5 py-3.5 text-slate-500">
                <span v-for="k in (doc.keywords_json || []).slice(0, 3)" :key="k" class="me-1 px-1.5 py-0.5 bg-slate-100 rounded text-[10px]">
                  #{{ k }}
                </span>
              </td>
              <td class="px-5 py-3.5">
                <span :class="doc.is_active ? 'bg-emerald-50 text-emerald-800 border-emerald-200' : 'bg-slate-100 text-slate-600 border-slate-200'" class="px-2 py-0.5 rounded-full text-[10px] font-bold border">
                  {{ doc.is_active ? (locale === 'ar' ? 'نشط ومفعّل' : 'Active') : (locale === 'ar' ? 'معطّل' : 'Disabled') }}
                </span>
              </td>
              <td class="px-5 py-3.5 text-right space-x-2 rtl:space-x-reverse">
                <button @click="editDocument(doc)" class="px-2.5 py-1 text-blue-600 hover:bg-blue-50 rounded-lg font-bold transition cursor-pointer">
                  {{ locale === 'ar' ? 'تعديل' : 'Edit' }}
                </button>
                <button @click="deleteDoc(doc)" class="px-2.5 py-1 text-rose-600 hover:bg-rose-50 rounded-lg font-bold transition cursor-pointer">
                  {{ locale === 'ar' ? 'حذف' : 'Delete' }}
                </button>
              </td>
            </tr>
            <tr v-if="!documents.length">
              <td colspan="6" class="px-5 py-8 text-center text-slate-400">{{ locale === 'ar' ? 'لا توجد وثائق مطابقة' : 'No documents found' }}</td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>

    <!-- Modal Form -->
    <div v-if="showModal" class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4">
      <div class="bg-white rounded-3xl max-w-2xl w-full shadow-2xl border border-gray-200 overflow-hidden animate-in fade-in zoom-in-95 duration-200">
        <div class="p-6 bg-gradient-to-r from-purple-800 to-indigo-900 text-white flex justify-between items-center">
          <h3 class="font-bold text-base">{{ editingId ? (locale === 'ar' ? 'تعديل وثيقة معرفية' : 'Edit Knowledge Document') : (locale === 'ar' ? 'إضافة وثيقة معرفية جديدة' : 'Add New Knowledge Document') }}</h3>
          <button @click="showModal = false" class="text-white/70 hover:text-white cursor-pointer text-xl font-bold">&times;</button>
        </div>

        <form @submit.prevent="saveDocument" class="p-6 space-y-4">
          <div>
            <label class="block text-xs font-bold text-slate-700 mb-1.5">{{ locale === 'ar' ? 'عنوان السياسة أو اللائحة' : 'Document Title' }} <span class="text-rose-500">*</span></label>
            <input v-model="form.title" required type="text" class="w-full rounded-xl border border-gray-300 px-3.5 py-2 text-sm focus:ring-2 focus:ring-purple-600 focus:outline-none" />
          </div>

          <div class="grid grid-cols-2 gap-3">
            <div>
              <label class="block text-xs font-bold text-slate-700 mb-1.5">{{ locale === 'ar' ? 'التصنيف' : 'Category' }} <span class="text-rose-500">*</span></label>
              <select v-model="form.category" required class="w-full rounded-xl border border-gray-300 px-3 py-2 text-sm bg-white focus:ring-2 focus:ring-purple-600 focus:outline-none">
                <option value="attendance">{{ locale === 'ar' ? 'الدوام والبصمة' : 'Attendance & Shifts' }}</option>
                <option value="leaves">{{ locale === 'ar' ? 'الإجازات والغياب' : 'Leaves & Vacations' }}</option>
                <option value="advances">{{ locale === 'ar' ? 'السلف والقروض' : 'Financial Advances' }}</option>
                <option value="custodies">{{ locale === 'ar' ? 'العهد النقدية' : 'Petty Cash' }}</option>
                <option value="travel">{{ locale === 'ar' ? 'السفر والمهمات' : 'Travel & Fleet' }}</option>
                <option value="labor_law">{{ locale === 'ar' ? 'قانون العمل ونهاية الخدمة' : 'Labor Law & EOSG' }}</option>
                <option value="general_policy">{{ locale === 'ar' ? 'سياسات عامة وحوكمة' : 'General Governance' }}</option>
              </select>
            </div>
            <div>
              <label class="block text-xs font-bold text-slate-700 mb-1.5">{{ locale === 'ar' ? 'المرجع القانوني أو الإداري' : 'Source Reference' }}</label>
              <input v-model="form.source_reference" type="text" :placeholder="locale === 'ar' ? 'مثال: المادة 152 / تعميم رقم 4' : 'e.g. Article 152 / Circular 4'" class="w-full rounded-xl border border-gray-300 px-3.5 py-2 text-sm focus:ring-2 focus:ring-purple-600 focus:outline-none" />
            </div>
          </div>

          <div>
            <label class="block text-xs font-bold text-slate-700 mb-1.5">{{ locale === 'ar' ? 'الكلمات المفتاحية (مفصولة بفواصل)' : 'Keywords (Comma separated)' }}</label>
            <input v-model="form.keywords" type="text" :placeholder="locale === 'ar' ? 'مثال: إجازة, رصيد, خصم, استحقاق' : 'e.g. leave, balance, salary'" class="w-full rounded-xl border border-gray-300 px-3.5 py-2 text-sm focus:ring-2 focus:ring-purple-600 focus:outline-none" />
          </div>

          <div>
            <label class="block text-xs font-bold text-slate-700 mb-1.5">{{ locale === 'ar' ? 'نص السياسة / القواعد الدقيقة' : 'Policy Content / Detailed Rules' }} <span class="text-rose-500">*</span></label>
            <textarea v-model="form.content" required rows="6" :placeholder="locale === 'ar' ? 'اكتب تفاصيل السياسة وشروطها وأرقام النسب والخصومات بدقة ليحللها الذكاء الاصطناعي ويجيب الموظفين بناءً عليها...' : 'Full text of the policy for AI retrieval...'" class="w-full rounded-xl border border-gray-300 p-3 text-sm focus:ring-2 focus:ring-purple-600 focus:outline-none"></textarea>
          </div>

          <div class="flex items-center gap-2">
            <input type="checkbox" id="isActive" v-model="form.is_active" class="rounded text-purple-600 focus:ring-purple-500" />
            <label for="isActive" class="text-xs font-bold text-slate-700">{{ locale === 'ar' ? 'تفعيل الوثيقة وجعلها متاحة فوراً لإجابات الذكاء الاصطناعي' : 'Make active for AI RAG queries' }}</label>
          </div>

          <div class="flex items-center justify-end gap-3 pt-3">
            <button type="button" @click="showModal = false" class="px-4 py-2 border border-gray-300 text-slate-700 rounded-xl text-xs font-bold hover:bg-slate-50 cursor-pointer">
              {{ $t('common.cancel') }}
            </button>
            <button type="submit" :disabled="submitting" class="px-5 py-2 bg-purple-700 hover:bg-purple-800 text-white rounded-xl text-xs font-bold shadow-xs transition flex items-center gap-2 cursor-pointer disabled:opacity-50">
              <span v-if="submitting" class="w-4 h-4 border-2 border-white border-t-transparent rounded-full animate-spin"></span>
              <span v-else>{{ locale === 'ar' ? 'حفظ وتحديث العقل المعرفي' : 'Save to Knowledge Engine' }}</span>
            </button>
          </div>
        </form>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, reactive, onMounted } from 'vue'
import { useI18n } from 'vue-i18n'
import apiClient from '@/services/api'
import { useToast } from '@/composables/useToast'
import { BrainCircuit, BookOpen, CheckCircle2, MessageSquare, Plus } from 'lucide-vue-next'

const { locale } = useI18n()
const { showSuccess, showError } = useToast()

const documents = ref([])
const stats = ref({})
const loading = ref(false)
const submitting = ref(false)
const showModal = ref(false)
const editingId = ref(null)
const searchQuery = ref('')

const form = reactive({
  title: '',
  category: 'general_policy',
  source_reference: '',
  keywords: '',
  content: '',
  is_active: true
})

const fetchDocuments = async () => {
  loading.value = true
  try {
    const res = await apiClient.get('/ai/admin/knowledge', {
      params: { search: searchQuery.value }
    })
    documents.value = res.data.documents?.data || []
    stats.value = res.data.stats || {}
  } catch (err) {
    console.error(err)
  } finally {
    loading.value = false
  }
}

const openCreateModal = () => {
  editingId.value = null
  form.title = ''
  form.category = 'general_policy'
  form.source_reference = ''
  form.keywords = ''
  form.content = ''
  form.is_active = true
  showModal.value = true
}

const editDocument = (doc) => {
  editingId.value = doc.id
  form.title = doc.title
  form.category = doc.category
  form.source_reference = doc.source_reference || ''
  form.keywords = (doc.keywords_json || []).join(', ')
  form.content = doc.content
  form.is_active = doc.is_active
  showModal.value = true
}

const saveDocument = async () => {
  submitting.value = true
  try {
    if (editingId.value) {
      await apiClient.put(`/ai/admin/knowledge/${editingId.value}`, form)
      showSuccess(locale.value === 'ar' ? 'تم تحديث الوثيقة المعرفية بنجاح.' : 'Document updated successfully.')
    } else {
      await apiClient.post('/ai/admin/knowledge', form)
      showSuccess(locale.value === 'ar' ? 'تمت إضافة الوثيقة إلى عقل الذكاء الاصطناعي بنجاح.' : 'Document added to AI knowledge base.')
    }
    showModal.value = false
    fetchDocuments()
  } catch (err) {
    showError(err.response?.data?.message || (locale.value === 'ar' ? 'فشل حفظ الوثيقة' : 'Failed to save document'))
  } finally {
    submitting.value = false
  }
}

const deleteDoc = async (doc) => {
  if (!confirm(locale.value === 'ar' ? 'هل أنت متأكد من حذف هذه الوثيقة من عقل الذكاء الاصطناعي؟' : 'Are you sure to delete this document?')) return
  try {
    await apiClient.delete(`/ai/admin/knowledge/${doc.id}`)
    showSuccess(locale.value === 'ar' ? 'تم حذف الوثيقة بنجاح.' : 'Document deleted.')
    fetchDocuments()
  } catch (err) {
    showError(locale.value === 'ar' ? 'فشل الحذف' : 'Failed to delete')
  }
}

onMounted(() => fetchDocuments())
</script>
