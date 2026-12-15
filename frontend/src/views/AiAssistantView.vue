<template>
  <div class="h-[calc(100vh-8rem)] bg-white rounded-3xl border border-gray-200/80 shadow-xs flex flex-col overflow-hidden">
    <!-- Header -->
    <div class="p-4 sm:p-5 border-b border-gray-200 bg-gray-50/70 flex justify-between items-center">
      <div class="flex items-center gap-3">
        <div class="w-10 h-10 rounded-2xl bg-gradient-to-tr from-[#365895] to-indigo-600 text-white flex items-center justify-center font-bold shadow-xs">
          <Bot class="w-5 h-5" />
        </div>
        <div>
          <h1 class="font-bold text-base text-gray-900 flex items-center gap-2">
            <span>المساعد الشخصي الذكي للسياسات والأنظمة</span>
            <span class="text-[10px] px-2 py-0.5 rounded-full font-bold bg-emerald-100 text-emerald-800 border border-emerald-200">
              مقيد بالسياسات الرسمية
            </span>
          </h1>
          <p class="text-xs text-gray-500">
            إجابات دقيقة وموثقة باللوائح والتعاميم الداخلية فقط، مع إمكانية تحويل الاستفسار لتذكرة مباشرة لقسم الموارد البشرية
          </p>
        </div>
      </div>

      <button
        @click="openTicketModal"
        class="px-3.5 py-2 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-xs font-bold shadow-xs transition flex items-center gap-1.5 cursor-pointer"
      >
        <Ticket class="w-4 h-4 text-amber-400" />
        <span>فتح تذكرة استفسار للـ HR</span>
      </button>
    </div>
    
    <!-- Chat Log Area -->
    <div ref="chatContainer" class="flex-1 p-6 overflow-y-auto bg-slate-50/40 space-y-4">
      <div v-for="(msg, idx) in messages" :key="idx" class="space-y-1">
        <!-- Assistant Message -->
        <div v-if="msg.sender === 'bot'" class="flex items-start gap-3 max-w-2xl">
          <div class="w-8 h-8 rounded-xl bg-[#365895] text-white flex items-center justify-center text-xs font-bold shrink-0 mt-1 shadow-xs">
            AI
          </div>
          <div class="bg-white p-4 rounded-2xl border border-gray-200/80 shadow-xs text-xs text-slate-800 space-y-2 leading-relaxed">
            <p class="whitespace-pre-wrap">{{ msg.text }}</p>
            
            <!-- Policy Citations -->
            <div v-if="msg.citation" class="mt-2 pt-2 border-t border-gray-100 flex items-center gap-1.5 text-[11px] text-slate-500 font-mono">
              <BookOpen class="w-3.5 h-3.5 text-[#365895]" />
              <span><strong>المرجع المعتمد:</strong> {{ msg.citation }}</span>
            </div>

            <!-- Escalation to HR Ticket Button inside bot answer -->
            <div class="pt-2 border-t border-gray-100 flex items-center justify-between">
              <span class="text-[10px] text-slate-400">هل تحتاج متابعة رسمية أو قرار استثنائي من الموارد البشرية؟</span>
              <button
                @click="escalateToTicket(msg)"
                class="px-2.5 py-1 rounded-lg bg-indigo-50 hover:bg-indigo-100 text-[#365895] border border-indigo-200 text-[11px] font-bold transition cursor-pointer flex items-center gap-1"
              >
                <Send class="w-3 h-3" />
                <span>تحويل لتذكرة رسمية</span>
              </button>
            </div>
          </div>
        </div>

        <!-- User Message -->
        <div v-else class="flex justify-end gap-3 max-w-2xl ms-auto">
          <div class="bg-[#365895] text-white p-3.5 rounded-2xl shadow-xs text-xs font-medium leading-relaxed">
            {{ msg.text }}
          </div>
        </div>
      </div>

      <!-- Thinking Animation -->
      <div v-if="thinking" class="flex items-center gap-2 text-xs text-slate-400 p-2">
        <span class="w-2 h-2 rounded-full bg-[#365895] animate-pulse"></span>
        <span class="w-2 h-2 rounded-full bg-[#365895] animate-pulse delay-75"></span>
        <span class="w-2 h-2 rounded-full bg-[#365895] animate-pulse delay-150"></span>
        <span>جاري البحث ومطابقة السياسات المؤسسية المعتمدة...</span>
      </div>
    </div>
    
    <!-- Footer Controls -->
    <div class="p-4 border-t border-gray-200 bg-white space-y-3">
      <!-- Suggested Prompts -->
      <div class="flex gap-2 overflow-x-auto pb-1 scrollbar-none text-xs">
        <button
          v-for="p in suggestedPrompts"
          :key="p"
          @click="askPrompt(p)"
          class="whitespace-nowrap px-3 py-1.5 bg-slate-100 hover:bg-indigo-50 hover:text-[#365895] text-slate-700 rounded-full transition cursor-pointer font-medium border border-slate-200"
        >
          {{ p }}
        </button>
      </div>

      <!-- Input Form -->
      <form @submit.prevent="sendMessage" class="flex gap-2">
        <input
          v-model="inputQuery"
          type="text"
          :disabled="thinking"
          class="flex-1 rounded-xl border border-gray-300 px-4 py-2.5 text-xs focus:ring-2 focus:ring-[#365895] focus:border-[#365895] bg-white"
          placeholder="اطرح استفسارك هنا حول الإجازات، السلف، الدوام، أو مكافأة نهاية الخدمة..."
        />
        <button
          type="submit"
          :disabled="thinking || !inputQuery.trim()"
          class="bg-[#365895] hover:bg-blue-800 text-white px-5 py-2.5 rounded-xl font-bold text-xs shadow-xs transition disabled:opacity-50 cursor-pointer flex items-center gap-1.5"
        >
          <Send class="w-4 h-4" />
          <span>إرسال</span>
        </button>
      </form>
      <div class="text-center text-[10px] text-slate-400">
        المساعد الشخصي الذكي يجيبك من واقع السياسات واللوائح المعتمدة فقط ولا يقدم استثناءات شخصية.
      </div>
    </div>

    <!-- Ticket Escalation Modal -->
    <div v-if="showTicketModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs">
      <div class="bg-white rounded-3xl max-w-lg w-full p-6 shadow-2xl space-y-4">
        <div class="flex items-center justify-between pb-3 border-b border-gray-100">
          <div class="flex items-center gap-2">
            <Ticket class="w-5 h-5 text-[#365895]" />
            <h3 class="text-sm font-bold text-gray-900">فتح تذكرة استفسار ومتابعة للموارد البشرية</h3>
          </div>
          <button @click="showTicketModal = false" class="text-gray-400 hover:text-gray-600">✕</button>
        </div>

        <form @submit.prevent="submitTicket" class="space-y-3 text-xs">
          <div>
            <label class="block font-bold text-gray-700 mb-1">موضوع التذكرة <span class="text-rose-500">*</span></label>
            <input v-model="ticketForm.subject" required type="text" class="w-full rounded-xl border border-gray-300 p-2.5 font-bold" />
          </div>

          <div class="grid grid-cols-2 gap-3">
            <div>
              <label class="block font-bold text-gray-700 mb-1">القسم المعني</label>
              <select v-model="ticketForm.department" class="w-full rounded-xl border border-gray-300 p-2.5 bg-white font-bold">
                <option value="HR Operations">الموارد البشرية والعمليات</option>
                <option value="Payroll">قسم الرواتب والمالية</option>
                <option value="Legal & OD">الشؤون القانونية والتنظيم</option>
              </select>
            </div>
            <div>
              <label class="block font-bold text-gray-700 mb-1">درجة الأولوية</label>
              <select v-model="ticketForm.priority" class="w-full rounded-xl border border-gray-300 p-2.5 bg-white font-bold">
                <option value="normal">عادي (Normal)</option>
                <option value="high">هام (High)</option>
                <option value="urgent">عاجل جداً (Urgent)</option>
              </select>
            </div>
          </div>

          <div>
            <label class="block font-bold text-gray-700 mb-1">تفاصيل الاستفسار <span class="text-rose-500">*</span></label>
            <textarea v-model="ticketForm.description" rows="4" required class="w-full rounded-xl border border-gray-300 p-2.5 font-medium"></textarea>
          </div>

          <div class="flex items-center justify-end gap-3 pt-3 border-t border-gray-100">
            <button type="button" @click="showTicketModal = false" class="px-4 py-2 border border-gray-300 rounded-xl text-xs font-bold text-gray-700">إلغاء</button>
            <button type="submit" :disabled="submittingTicket" class="px-5 py-2.5 bg-[#365895] hover:bg-blue-800 text-white rounded-xl text-xs font-bold shadow-xs">
              {{ submittingTicket ? 'جاري الإرسال...' : 'إرسال التذكرة للـ HR' }}
            </button>
          </div>
        </form>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, reactive, nextTick, onMounted } from 'vue'
import { Bot, Ticket, BookOpen, Send } from 'lucide-vue-next'
import apiClient from '@/services/api'
import { useToast } from '@/composables/useToast'

const { showSuccess, showError } = useToast()

const inputQuery = ref('')
const thinking = ref(false)
const chatContainer = ref(null)
const showTicketModal = ref(false)
const submittingTicket = ref(false)

const messages = ref([
  {
    sender: 'bot',
    text: 'أهلاً بك! أنا مساعدك الشخصي الذكي المدرب على لائحة السياسات الداخلية، قانون العمل، وإجراءات الموارد البشرية لشركة الجسر القابضة. كيف يمكنني إفادتك اليوم؟',
    citation: null,
  }
])

const suggestedPrompts = [
  'ما هي شروط استحقاق سلفة الراتب ومتى يقفل التقديم؟',
  'كم يبلغ رصيد الإجازة السنوية للموظف الجديد؟',
  'كيف يتم احتساب دقائق التأخير وساعات الخصم؟',
  'ما هو الحد الأقصى للقرض الشخصي ومدة سداده؟',
]

const ticketForm = reactive({
  subject: '',
  department: 'HR Operations',
  priority: 'normal',
  description: '',
})

const scrollToBottom = () => {
  nextTick(() => {
    if (chatContainer.value) {
      chatContainer.value.scrollTop = chatContainer.value.scrollHeight
    }
  })
}

const askPrompt = (promptText) => {
  inputQuery.value = promptText
  sendMessage()
}

const sendMessage = async () => {
  if (!inputQuery.value.trim() || thinking.value) return
  const query = inputQuery.value.trim()
  messages.value.push({ sender: 'user', text: query })
  inputQuery.value = ''
  thinking.value = true
  scrollToBottom()

  try {
    const res = await apiClient.post('/ai/policy-assistant', { question: query })
    messages.value.push({
      sender: 'bot',
      text: res.data?.answer || 'وفقاً للوائح الشركة، يرجى مراجعة إدارة الموارد البشرية للحصول على تفاصيل دقيقة.',
      citation: res.data?.citations ? res.data.citations.join(', ') : 'لائحة تنظيم العمل وسياسات الموارد البشرية لعام 2026',
    })
  } catch (err) {
    messages.value.push({
      sender: 'bot',
      text: 'عذراً، أواجه صعوبة مؤقتة في الاتصال بنظام السياسات. يمكنك تحويل سؤالك لتذكرة دعم مباشرة لقسم الموارد البشرية.',
      citation: null,
    })
  } finally {
    thinking.value = false
    scrollToBottom()
  }
}

const openTicketModal = () => {
  ticketForm.subject = ''
  ticketForm.department = 'HR Operations'
  ticketForm.priority = 'normal'
  ticketForm.description = ''
  showTicketModal.value = true
}

const escalateToTicket = (msg) => {
  ticketForm.subject = 'استفسار موجه للموارد البشرية عبر المساعد الذكي'
  ticketForm.department = 'HR Operations'
  ticketForm.priority = 'normal'
  ticketForm.description = `استفسار الموظف:\n${messages.value[messages.value.length - 2]?.text || ''}\n\nإجابة النظام:\n${msg.text}`
  showTicketModal.value = true
}

const submitTicket = async () => {
  submittingTicket.value = true
  try {
    await apiClient.post('/tickets', {
      subject: ticketForm.subject,
      category: ticketForm.department,
      priority: ticketForm.priority,
      message: ticketForm.description,
    })
    showSuccess('تم فتح تذكرة الاستفسار بنجاح وتوجيهها لمسؤول الموارد البشرية.')
    showTicketModal.value = false
  } catch (err) {
    showError('فشل فتح التذكرة.')
  } finally {
    submittingTicket.value = false
  }
}

onMounted(() => {
  scrollToBottom()
})
</script>
