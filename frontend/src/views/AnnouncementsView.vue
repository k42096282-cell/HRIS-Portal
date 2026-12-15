<template>
  <div class="space-y-6">
    <!-- Header with Super Admin Actions & Ticker -->
    <div class="bg-white rounded-2xl border border-gray-200/80 shadow-xs p-6 flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
      <div class="flex items-center gap-3.5">
        <div class="w-12 h-12 rounded-2xl bg-gradient-to-tr from-[#365895] to-indigo-600 text-white flex items-center justify-center font-bold shadow-xs">
          <BookOpen class="w-6 h-6" />
        </div>
        <div>
          <h1 class="text-xl font-bold text-slate-900">{{ $t('announcements.title') }}</h1>
          <p class="text-slate-500 text-xs mt-1">
            مكتبة السياسات، التعاميم الإدارية، المقالات، النشرات الدورية والأخبار المعتمدة لشركة ذا بريدج
          </p>
        </div>
      </div>

      <div class="flex items-center gap-2.5">
        <button
          v-if="canManage"
          @click="openCreateModal"
          class="px-4 py-2.5 bg-[#365895] hover:bg-blue-800 text-white rounded-xl font-bold text-xs shadow-xs transition cursor-pointer flex items-center gap-2"
        >
          <Plus class="w-4 h-4" />
          <span>إضافة تعميم / سياسة / خبر</span>
        </button>
      </div>
    </div>

    <!-- Live Scrolling Feed / News Ticker of Circulars and Latest Updates -->
    <div v-if="tickerItems.length" class="bg-slate-900 text-white rounded-2xl px-5 py-3 shadow-md flex items-center gap-3 overflow-hidden">
      <span class="flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-rose-600 text-[11px] font-black uppercase tracking-wider shrink-0 animate-pulse">
        <Megaphone class="w-3.5 h-3.5" />
        شريط التعاميم العاجلة
      </span>
      <div class="overflow-hidden whitespace-nowrap w-full">
        <div class="inline-block animate-marquee text-xs font-medium text-slate-200">
          <span v-for="(item, idx) in tickerItems" :key="idx" class="mx-6">
            &bull; <strong class="text-amber-300 font-bold">[{{ formatCategory(item.category) }}]</strong> {{ item.title }}: {{ item.summary || item.content?.substring(0, 90) }}...
          </span>
        </div>
      </div>
    </div>

    <!-- Category Tabs Navigation -->
    <div class="flex items-center gap-2 overflow-x-auto pb-1 text-xs font-bold">
      <button
        v-for="tab in categoryTabs"
        :key="tab.key"
        @click="filterCategory = tab.key; fetchAnnouncements()"
        :class="filterCategory === tab.key ? 'bg-[#365895] text-white shadow-xs' : 'bg-white text-slate-700 hover:bg-slate-100 border border-slate-200'"
        class="px-4 py-2 rounded-xl transition cursor-pointer whitespace-nowrap flex items-center gap-2"
      >
        <span>{{ tab.icon }}</span>
        <span>{{ tab.label }}</span>
      </button>
    </div>

    <!-- Announcements Cards Grid -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
      <div
        v-for="ann in announcements"
        :key="ann.id"
        class="bg-white rounded-3xl border border-gray-200/80 shadow-xs hover:shadow-md transition-all flex flex-col overflow-hidden group"
      >
        <!-- Card Top Cover Image (if present with lazy loading) -->
        <div v-if="ann.image_url" class="h-44 w-full overflow-hidden bg-slate-100 relative">
          <img :src="ann.image_url" :alt="ann.title" loading="lazy" decoding="async" class="w-full h-full object-cover group-hover:scale-105 transition duration-500" />
          <span :class="priorityBadgeClass(ann.priority)" class="absolute top-3 end-3 px-2.5 py-0.5 rounded-md text-[10px] font-bold uppercase shadow-xs">
            {{ ann.priority }}
          </span>
        </div>

        <div class="p-6 flex-1 flex flex-col">
          <div class="flex items-center justify-between gap-2 mb-3">
            <span class="px-2.5 py-1 rounded-lg text-xs font-bold bg-slate-100 text-slate-700 flex items-center gap-1.5">
              <span>{{ getCategoryIcon(ann.category) }}</span>
              <span>{{ formatCategory(ann.category) }}</span>
            </span>
            <span class="text-xs text-slate-400 font-medium">{{ ann.date || formatDate(ann.published_at) }}</span>
          </div>

          <h3 class="text-base font-bold text-slate-900 mb-2 leading-snug group-hover:text-[#365895] transition">
            {{ ann.title }}
          </h3>

          <p class="text-slate-600 text-xs leading-relaxed line-clamp-3 mb-4 flex-1">
            {{ ann.summary || ann.content }}
          </p>

          <!-- PDF Document Badge -->
          <div v-if="ann.pdf_file_url" class="mb-4 p-2.5 rounded-xl bg-rose-50 border border-rose-200/60 flex items-center justify-between">
            <div class="flex items-center gap-2 text-xs font-semibold text-rose-800">
              <FileText class="w-4 h-4 text-rose-600" />
              <span class="truncate max-w-[160px]">{{ ann.pdf_file_name || 'Official Policy Document.pdf' }}</span>
            </div>
            <a
              :href="ann.pdf_file_url"
              target="_blank"
              class="text-xs text-[#365895] font-bold hover:underline"
              @click.stop
            >
              تحميل PDF
            </a>
          </div>

          <!-- Bottom Footer: Read Receipt & Actions -->
          <div class="pt-4 border-t border-gray-100 flex items-center justify-between text-xs mt-auto">
            <div class="flex items-center gap-2">
              <span v-if="ann.requires_acknowledgement" :class="ann.is_read_by_current_user ? 'text-emerald-600 font-bold flex items-center gap-1' : 'text-amber-600 font-bold'">
                <CheckCircle2 v-if="ann.is_read_by_current_user" class="w-3.5 h-3.5" />
                {{ ann.is_read_by_current_user ? 'تم الاطلاع والموافقة' : 'مطلوب إقرار القراءة' }}
              </span>
              <span v-else class="text-slate-400">إشعار عام</span>
            </div>

            <div class="flex items-center gap-2">
              <button
                @click="openViewModal(ann)"
                class="px-3 py-1.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-800 font-bold text-xs cursor-pointer transition"
              >
                عرض التفاصيل
              </button>

              <button
                v-if="canManage"
                @click="openEditModal(ann)"
                class="p-1.5 text-slate-400 hover:text-[#365895] rounded-lg transition cursor-pointer"
                title="تعديل"
              >
                <Edit3 class="w-4 h-4" />
              </button>

              <button
                v-if="canManage"
                @click="deleteAnnouncement(ann)"
                class="p-1.5 text-slate-400 hover:text-rose-600 rounded-lg transition cursor-pointer"
                title="حذف"
              >
                <Trash2 class="w-4 h-4" />
              </button>
            </div>
          </div>
        </div>
      </div>

      <div v-if="!announcements.length" class="col-span-full py-16 text-center text-slate-400 bg-white rounded-3xl border border-dashed border-slate-300">
        <BookOpen class="w-12 h-12 mx-auto text-slate-300 mb-2" />
        <p class="font-bold text-sm text-slate-600">لا توجد منشورات أو سياسات في هذا القسم حالياً.</p>
      </div>
    </div>

    <!-- View & Read Modal -->
    <div v-if="selectedAnn" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 backdrop-blur-xs p-4 overflow-y-auto">
      <div class="bg-white rounded-3xl w-full max-w-3xl shadow-2xl border border-slate-200 max-h-[90vh] flex flex-col overflow-hidden my-6">
        <div class="p-6 border-b border-gray-100 flex justify-between items-center bg-slate-50/70">
          <div class="flex items-center gap-2.5">
            <span class="px-2.5 py-1 rounded-md text-xs font-bold bg-[#365895] text-white">
              {{ formatCategory(selectedAnn.category) }}
            </span>
            <span :class="priorityBadgeClass(selectedAnn.priority)" class="px-2.5 py-0.5 rounded-md text-[10px] font-bold uppercase">
              {{ selectedAnn.priority }}
            </span>
          </div>
          <button @click="selectedAnn = null" class="text-slate-400 hover:text-slate-600 cursor-pointer">✕</button>
        </div>

        <div class="p-6 sm:p-8 overflow-y-auto space-y-4">
          <h2 class="text-2xl font-black text-slate-900 leading-tight">{{ selectedAnn.title }}</h2>
          <div class="text-xs text-slate-400 font-medium">
            تاريخ النشر: {{ selectedAnn.date || formatDate(selectedAnn.published_at) }} &bull; بواسطة: {{ selectedAnn.author?.name || 'إدارة الموارد البشرية' }}
          </div>

          <div v-if="selectedAnn.image_url" class="rounded-2xl overflow-hidden border border-slate-200 max-h-96">
            <img :src="selectedAnn.image_url" :alt="selectedAnn.title" loading="lazy" decoding="async" class="w-full h-full object-cover" />
          </div>

          <div v-if="selectedAnn.summary" class="p-4 rounded-2xl bg-amber-50 border border-amber-200/80 text-xs font-medium text-amber-900">
            <strong>الملخص التنفيذي:</strong> {{ selectedAnn.summary }}
          </div>

          <div class="text-slate-700 text-sm leading-relaxed whitespace-pre-wrap">
            {{ selectedAnn.content }}
          </div>

          <!-- Embedded / Downloadable PDF file & Shareable Link -->
          <div class="space-y-2">
            <div v-if="selectedAnn.pdf_file_url" class="p-4 rounded-2xl bg-slate-50 border border-slate-200 flex items-center justify-between flex-wrap gap-3">
              <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-rose-100 text-rose-700 flex items-center justify-center font-bold">
                  <FileText class="w-5 h-5" />
                </div>
                <div>
                  <h4 class="font-bold text-xs text-slate-900">{{ selectedAnn.pdf_file_name || 'وثيقة السياسة الرسمية (PDF)' }}</h4>
                  <span class="text-[11px] text-slate-400">وثيقة رسمية معتمدة من الإدارة</span>
                </div>
              </div>
              <a
                :href="selectedAnn.pdf_file_url"
                target="_blank"
                class="px-4 py-2 rounded-xl bg-[#365895] hover:bg-blue-800 text-white text-xs font-bold transition flex items-center gap-2"
              >
                <Download class="w-4 h-4" />
                <span>تحميل واستعراض المستند</span>
              </a>
            </div>

            <!-- Copy Shareable Link Button -->
            <div class="p-3 bg-indigo-50/60 rounded-xl border border-indigo-200/80 flex items-center justify-between">
              <span class="text-xs text-indigo-900 font-medium">رابط مشاركة مباشر للسياسة أو التعميم</span>
              <button
                @click="copyShareLink(selectedAnn)"
                class="px-3 py-1.5 bg-white border border-indigo-300 hover:bg-indigo-100 text-[#365895] rounded-lg text-xs font-bold shadow-xs transition flex items-center gap-1.5 cursor-pointer"
              >
                <Copy class="w-3.5 h-3.5" />
                <span>نسخ رابط المشاركة</span>
              </button>
            </div>
          </div>
        </div>

        <div class="p-5 border-t border-gray-100 bg-slate-50 flex justify-end gap-3 rounded-b-3xl">
          <button
            v-if="selectedAnn.requires_acknowledgement && !selectedAnn.is_read_by_current_user"
            @click="acknowledge(selectedAnn.id)"
            class="px-6 py-2.5 bg-[#365895] text-white rounded-xl font-bold text-xs hover:bg-blue-800 shadow-xs transition cursor-pointer flex items-center gap-2"
          >
            <CheckCircle2 class="w-4 h-4" />
            <span>{{ $t('announcements.readReceipt') }}</span>
          </button>
          <span v-else-if="selectedAnn.requires_acknowledgement && selectedAnn.is_read_by_current_user" class="text-emerald-600 font-bold text-xs flex items-center gap-1.5">
            <CheckCircle2 class="w-4 h-4" />
            <span>تم تأكيد الاطلاع والموافقة</span>
          </span>
          <button @click="selectedAnn = null" class="px-5 py-2.5 bg-slate-200 text-slate-700 rounded-xl font-bold text-xs hover:bg-slate-300 cursor-pointer">
            إغلاق
          </button>
        </div>
      </div>
    </div>

    <!-- Super Admin Create / Edit Modal -->
    <div v-if="showAdminModal" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 backdrop-blur-xs p-4 overflow-y-auto">
      <div class="bg-white rounded-3xl w-full max-w-2xl shadow-2xl border border-slate-200 max-h-[90vh] flex flex-col overflow-hidden my-6">
        <div class="p-6 border-b border-gray-100 flex justify-between items-center bg-slate-50">
          <h3 class="text-base font-bold text-slate-900">
            {{ editingAnn ? 'تعديل السياسة / المنشور' : 'نشر سياسة / تعميم / خبر جديد' }}
          </h3>
          <button @click="showAdminModal = false" class="text-slate-400 hover:text-slate-600 cursor-pointer">✕</button>
        </div>

        <form @submit.prevent="submitAnnouncement" class="p-6 overflow-y-auto space-y-4">
          <!-- Title -->
          <div>
            <label class="block text-xs font-bold text-slate-700 mb-1.5">العنوان *</label>
            <input v-model="adminForm.title" type="text" required placeholder="مثال: مدونة السلوك المهني لشركة ذا بريدج 2026" class="w-full px-3.5 py-2 rounded-xl border border-gray-300 text-sm focus:ring-2 focus:ring-[#365895]" />
          </div>

          <!-- Category & Priority -->
          <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
              <label class="block text-xs font-bold text-slate-700 mb-1.5">القسم / التصنيف *</label>
              <select v-model="adminForm.category" required class="w-full px-3.5 py-2 rounded-xl border border-gray-300 text-sm focus:ring-2 focus:ring-[#365895] bg-white">
                <option value="policy">سياسة الشركة (Company Policy)</option>
                <option value="circular">تعميم إداري (Circular)</option>
                <option value="news">أخبار الشركة (Latest News)</option>
                <option value="article">مقال توعوي (Article)</option>
                <option value="newsletter">نشرة دورية (Newsletter)</option>
              </select>
            </div>

            <div>
              <label class="block text-xs font-bold text-slate-700 mb-1.5">الأهمية *</label>
              <select v-model="adminForm.priority" class="w-full px-3.5 py-2 rounded-xl border border-gray-300 text-sm focus:ring-2 focus:ring-[#365895] bg-white">
                <option value="normal">عادي (Normal)</option>
                <option value="important">مهم (Important)</option>
                <option value="critical">عاجل وهام (Critical)</option>
              </select>
            </div>
          </div>

          <!-- Summary -->
          <div>
            <label class="block text-xs font-bold text-slate-700 mb-1.5">الملخص التنفيذي</label>
            <input v-model="adminForm.summary" type="text" placeholder="موجز سريع يظهر في البطاقة وشريط الأخبار..." class="w-full px-3.5 py-2 rounded-xl border border-gray-300 text-sm focus:ring-2 focus:ring-[#365895]" />
          </div>

          <!-- Full Content -->
          <div>
            <label class="block text-xs font-bold text-slate-700 mb-1.5">نص المحتوى والتفاصيل *</label>
            <textarea v-model="adminForm.content" rows="6" required placeholder="اكتب تفاصيل السياسة أو التعميم بالكامل..." class="w-full px-3.5 py-2 rounded-xl border border-gray-300 text-sm focus:ring-2 focus:ring-[#365895]"></textarea>
          </div>

          <!-- Attachments: PDF & Image -->
          <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 p-4 rounded-2xl bg-slate-50 border border-slate-200">
            <div>
              <label class="block text-xs font-bold text-slate-700 mb-1 flex items-center gap-1.5">
                <FileText class="w-4 h-4 text-rose-600" />
                <span>إرفاق وثيقة PDF</span>
              </label>
              <input type="file" accept="application/pdf" @change="handlePdfUpload" class="text-xs text-slate-500 file:mr-2 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-bold file:bg-rose-50 file:text-rose-700 hover:file:bg-rose-100" />
            </div>

            <div>
              <label class="block text-xs font-bold text-slate-700 mb-1 flex items-center gap-1.5">
                <ImageIcon class="w-4 h-4 text-blue-600" />
                <span>صورة المنشور أو الغلاف</span>
              </label>
              <input type="file" accept="image/*" @change="handleImageUpload" class="text-xs text-slate-500 file:mr-2 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-bold file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100" />
            </div>
          </div>

          <!-- Acknowledgement toggle -->
          <div class="flex items-center gap-2">
            <input type="checkbox" id="ack" v-model="adminForm.requires_acknowledgement" class="w-4 h-4 rounded text-[#365895] focus:ring-[#365895]" />
            <label for="ack" class="text-xs font-bold text-slate-700 cursor-pointer">
              طلب إقرار قراءة رسمي من الموظفين (Mandatory Read Receipt)
            </label>
          </div>

          <div class="flex justify-end gap-2.5 pt-3 border-t border-gray-100">
            <button type="button" @click="showAdminModal = false" class="px-4 py-2 rounded-xl border border-gray-300 text-xs font-bold text-slate-700">إلغاء</button>
            <button type="submit" :disabled="saving" class="px-5 py-2 rounded-xl bg-[#365895] hover:bg-blue-800 text-white text-xs font-bold shadow-xs">
              {{ saving ? 'جاري الحفظ...' : 'حفظ ونشر' }}
            </button>
          </div>
        </form>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, reactive, computed, onMounted } from 'vue'
import apiClient from '@/services/api'
import { useAuthStore } from '@/stores/auth'
import { useToast } from '@/composables/useToast'
import { BookOpen, Plus, Megaphone, FileText, Image as ImageIcon, Download, CheckCircle2, Edit3, Trash2, Copy } from 'lucide-vue-next'

const authStore = useAuthStore()
const { showSuccess, showError } = useToast()

const announcements = ref([])
const selectedAnn = ref(null)
const filterCategory = ref('all')
const showAdminModal = ref(false)
const editingAnn = ref(null)
const saving = ref(false)

const pdfFile = ref(null)
const imgFile = ref(null)

const canManage = computed(() => {
  return authStore.isSuperAdmin || authStore.hasPermission('announcements.manage') || authStore.hasPermission('announcements.publish')
})

const categoryTabs = [
  { key: 'all', label: 'الكل / All', icon: '📁' },
  { key: 'policy', label: 'سياسات الشركة / Policies', icon: '⚖️' },
  { key: 'circular', label: 'التعاميم / Circulars', icon: '📢' },
  { key: 'news', label: 'أخبار الشركة / News', icon: '📰' },
  { key: 'article', label: 'مقالات / Articles', icon: '✍️' },
  { key: 'newsletter', label: 'نشرات دورية / Newsletters', icon: '📬' },
]

const tickerItems = computed(() => {
  return announcements.value.filter(a => a.priority === 'critical' || a.priority === 'important' || a.category === 'circular')
})

const adminForm = reactive({
  title: '',
  summary: '',
  content: '',
  category: 'policy',
  priority: 'normal',
  requires_acknowledgement: false,
})

const formatCategory = (cat) => {
  const map = {
    policy: 'سياسة معتمدة',
    circular: 'تعميم إداري',
    news: 'أخبار',
    article: 'مقال',
    newsletter: 'نشرة دورية',
  }
  return map[cat] || cat
}

const getCategoryIcon = (cat) => {
  const map = {
    policy: '⚖️',
    circular: '📢',
    news: '📰',
    article: '✍️',
    newsletter: '📬',
  }
  return map[cat] || '📄'
}

const priorityBadgeClass = (pri) => {
  if (pri === 'critical') return 'bg-rose-100 text-rose-800 border border-rose-300'
  if (pri === 'important') return 'bg-amber-100 text-amber-800 border border-amber-300'
  return 'bg-slate-100 text-slate-700 border border-slate-200'
}

const formatDate = (dateStr) => {
  if (!dateStr) return ''
  return new Date(dateStr).toLocaleDateString()
}

const fetchAnnouncements = async () => {
  try {
    const params = filterCategory.value !== 'all' ? { category: filterCategory.value } : {}
    const res = await apiClient.get('/announcements', { params })
    announcements.value = res.data?.data || []
  } catch (err) {
    console.error(err)
  }
}

const openViewModal = (ann) => {
  selectedAnn.value = ann
}

const openCreateModal = () => {
  editingAnn.value = null
  adminForm.title = ''
  adminForm.summary = ''
  adminForm.content = ''
  adminForm.category = 'policy'
  adminForm.priority = 'normal'
  adminForm.requires_acknowledgement = false
  pdfFile.value = null
  imgFile.value = null
  showAdminModal.value = true
}

const openEditModal = (ann) => {
  editingAnn.value = ann
  adminForm.title = ann.title
  adminForm.summary = ann.summary || ''
  adminForm.content = ann.content
  adminForm.category = ann.category || 'policy'
  adminForm.priority = ann.priority || 'normal'
  adminForm.requires_acknowledgement = ann.requires_acknowledgement
  pdfFile.value = null
  imgFile.value = null
  showAdminModal.value = true
}

const handlePdfUpload = (e) => {
  pdfFile.value = e.target.files[0]
}

const handleImageUpload = (e) => {
  imgFile.value = e.target.files[0]
}

const submitAnnouncement = async () => {
  saving.value = true
  try {
    const formData = new FormData()
    formData.append('title', adminForm.title)
    if (adminForm.summary) formData.append('summary', adminForm.summary)
    formData.append('content', adminForm.content)
    formData.append('category', adminForm.category)
    formData.append('priority', adminForm.priority)
    formData.append('requires_acknowledgement', adminForm.requires_acknowledgement ? '1' : '0')
    if (pdfFile.value) formData.append('pdf_file', pdfFile.value)
    if (imgFile.value) formData.append('image', imgFile.value)

    if (editingAnn.value) {
      await apiClient.post(`/announcements/${editingAnn.value.id}`, formData, {
        headers: { 'Content-Type': 'multipart/form-data' },
      })
      showSuccess('تم تحديث السياسة/المنشور بنجاح!')
    } else {
      await apiClient.post('/announcements', formData, {
        headers: { 'Content-Type': 'multipart/form-data' },
      })
      showSuccess('تم نشر السياسة/التعميم بنجاح!')
    }

    showAdminModal.value = false
    fetchAnnouncements()
  } catch (err) {
    showError(err.response?.data?.message || 'فشل حفظ المنشور.')
  } finally {
    saving.value = false
  }
}

const copyShareLink = (ann) => {
  const shareUrl = `${window.location.origin}/announcements?id=${ann.id}`
  navigator.clipboard.writeText(shareUrl)
  showSuccess('تم نسخ رابط مشاركة التعميم/السياسة إلى الحافظة بنجاح!')
}

const deleteAnnouncement = async (ann) => {
  if (!confirm(`هل أنت متأكد من حذف "${ann.title}"؟`)) return
  try {
    await apiClient.delete(`/announcements/${ann.id}`)
    showSuccess('تم الحذف بنجاح.')
    fetchAnnouncements()
  } catch (err) {
    showError('فشل الحذف.')
  }
}

const acknowledge = async (id) => {
  try {
    await apiClient.post(`/announcements/${id}/acknowledge`)
    showSuccess('تم تسجيل إقرار الاطلاع بنجاح!')
    if (selectedAnn.value) selectedAnn.value.is_read_by_current_user = true
    fetchAnnouncements()
  } catch (err) {
    showError('فشل تسجيل الإقرار.')
  }
}

onMounted(() => {
  fetchAnnouncements()
})
</script>

<style scoped>
@keyframes marquee {
  0% { transform: translateX(100%); }
  100% { transform: translateX(-100%); }
}
.animate-marquee {
  display: inline-block;
  animation: marquee 25s linear infinite;
}
</style>
