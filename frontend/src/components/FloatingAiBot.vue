<template>
  <div class="fixed bottom-6 left-6 z-[200] flex flex-col items-start">
    <!-- Chat Panel -->
    <transition name="slide-up">
      <div
        v-if="isOpen"
        class="mb-3 w-80 bg-white rounded-2xl shadow-2xl border border-slate-200 overflow-hidden flex flex-col"
        style="max-height: 440px;"
      >
        <!-- Header -->
        <div class="bg-gradient-to-r from-[#365895] to-blue-500 px-4 py-3 flex items-center justify-between">
          <div class="flex items-center gap-2">
            <div class="w-8 h-8 rounded-full bg-white/20 flex items-center justify-center">
              <Bot class="w-4 h-4 text-white" />
            </div>
            <div>
              <div class="text-white text-sm font-bold">مساعد الموظف الذكي</div>
              <div class="text-blue-100 text-[11px]">Real-time AI Streaming</div>
            </div>
          </div>
          <button @click="isOpen = false" class="text-white/70 hover:text-white cursor-pointer transition">
            <X class="w-4 h-4" />
          </button>
        </div>

        <!-- Messages area -->
        <div ref="messagesEl" class="flex-1 overflow-y-auto p-3 space-y-3 bg-slate-50/50" style="min-height: 200px;">
          <!-- Greeting -->
          <div class="flex items-start gap-2">
            <div class="w-6 h-6 rounded-full bg-[#365895] flex items-center justify-center flex-shrink-0">
              <Bot class="w-3.5 h-3.5 text-white" />
            </div>
            <div class="bg-white rounded-xl rounded-tl-none px-3 py-2 shadow-xs border border-slate-100 text-xs text-slate-700 max-w-[85%]">
              مرحباً! أنا مساعدك الذكي. يمكنني الإجابة على استفساراتك بدقة وبث حي.
              <div class="text-[10px] text-slate-400 mt-1">Hello! I can answer questions about company policies in real time.</div>
            </div>
          </div>

          <!-- Conversation Messages -->
          <div v-for="(msg, i) in messages" :key="i">
            <div v-if="msg.role === 'user'" class="flex justify-end">
              <div class="bg-[#365895] text-white rounded-xl rounded-tr-none px-3 py-2 text-xs max-w-[85%]">
                {{ msg.content }}
              </div>
            </div>
            <div v-else class="flex items-start gap-2">
              <div class="w-6 h-6 rounded-full bg-[#365895] flex items-center justify-center flex-shrink-0">
                <Bot class="w-3.5 h-3.5 text-white" />
              </div>
              <div class="bg-white rounded-xl rounded-tl-none px-3 py-2 shadow-xs border border-slate-100 text-xs text-slate-700 max-w-[85%] leading-relaxed">
                {{ msg.content }}
                <span v-if="msg.isStreaming" class="inline-block w-1.5 h-3.5 bg-[#365895] animate-pulse ms-0.5 align-middle"></span>
              </div>
            </div>
          </div>

          <!-- Thinking indicator -->
          <div v-if="thinking" class="flex items-start gap-2">
            <div class="w-6 h-6 rounded-full bg-[#365895] flex items-center justify-center flex-shrink-0">
              <Bot class="w-3.5 h-3.5 text-white" />
            </div>
            <div class="bg-white rounded-xl rounded-tl-none px-3 py-2 shadow-xs border border-slate-100">
              <div class="flex items-center gap-1">
                <span class="w-1.5 h-1.5 rounded-full bg-slate-400 animate-bounce" style="animation-delay:0ms"></span>
                <span class="w-1.5 h-1.5 rounded-full bg-slate-400 animate-bounce" style="animation-delay:150ms"></span>
                <span class="w-1.5 h-1.5 rounded-full bg-slate-400 animate-bounce" style="animation-delay:300ms"></span>
              </div>
            </div>
          </div>
        </div>

        <!-- Suggested prompts (shown only at start) -->
        <div v-if="messages.length === 0" class="px-3 pb-2 flex flex-wrap gap-1.5">
          <button
            v-for="prompt in suggestedPrompts"
            :key="prompt"
            @click="sendMessage(prompt)"
            class="px-2.5 py-1 rounded-full bg-blue-50 hover:bg-blue-100 text-[#365895] text-[11px] font-medium border border-blue-100 cursor-pointer transition"
          >
            {{ prompt }}
          </button>
        </div>

        <!-- Input -->
        <div class="p-3 border-t border-slate-100 flex items-center gap-2 bg-white">
          <input
            v-model="inputText"
            @keydown.enter.prevent="sendMessage(inputText)"
            type="text"
            placeholder="اسأل عن إجازاتك أو سلفك..."
            class="flex-1 rounded-xl border border-gray-200 px-3 py-2 text-xs focus:ring-2 focus:ring-[#365895] focus:outline-none"
          />
          <button
            @click="sendMessage(inputText)"
            :disabled="!inputText.trim() || thinking"
            class="p-2 rounded-xl bg-[#365895] hover:bg-blue-800 text-white disabled:opacity-40 cursor-pointer transition"
          >
            <Send class="w-3.5 h-3.5" />
          </button>
        </div>
      </div>
    </transition>

    <!-- FAB Button -->
    <button
      @click="isOpen = !isOpen"
      class="w-14 h-14 rounded-full bg-gradient-to-br from-[#365895] to-blue-500 text-white shadow-2xl hover:shadow-blue-500/30 flex items-center justify-center cursor-pointer transition hover:scale-105 active:scale-95"
      :title="isOpen ? 'Close Assistant' : 'Open Employee Assistant'"
    >
      <Bot v-if="!isOpen" class="w-6 h-6" />
      <X v-else class="w-6 h-6" />
    </button>
  </div>
</template>

<script setup>
import { ref, nextTick } from 'vue'
import { Bot, X, Send } from 'lucide-vue-next'

const isOpen = ref(false)
const messages = ref([])
const inputText = ref('')
const thinking = ref(false)
const messagesEl = ref(null)

const suggestedPrompts = [
  'ما هي سياسة الإجازة السنوية؟',
  'كم يوم إجازتي المتبقية؟',
  'كيف أتقدم بطلب سلفة مالية؟',
  'ما هي سياسة التأخر والخصومات؟',
]

const scrollToBottom = async () => {
  await nextTick()
  if (messagesEl.value) {
    messagesEl.value.scrollTop = messagesEl.value.scrollHeight
  }
}

const sendMessage = async (text) => {
  if (!text || !text.trim() || thinking.value) return
  const question = text.trim()
  inputText.value = ''
  messages.value.push({ role: 'user', content: question })
  thinking.value = true
  await scrollToBottom()

  const token = localStorage.getItem('thebridge_token')
  const botMsgIndex = messages.value.length
  messages.value.push({ role: 'bot', content: '', isStreaming: true })

  try {
    const response = await fetch('/api/v1/ai/policy-assistant/stream', {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'Accept': 'text/event-stream',
        ...(token ? { 'Authorization': `Bearer ${token}` } : {})
      },
      body: JSON.stringify({ question })
    })

    if (!response.ok) {
      throw new Error('Streaming request failed')
    }

    thinking.value = false
    const reader = response.body.getReader()
    const decoder = new TextDecoder()
    let buffer = ''

    while (true) {
      const { done, value } = await reader.read()
      if (done) break

      buffer += decoder.decode(value, { stream: true })
      const lines = buffer.split('\n')
      buffer = lines.pop() // keep trailing incomplete line

      for (const line of lines) {
        if (line.startsWith('data: ')) {
          try {
            const data = JSON.parse(line.substring(6))
            if (data.chunk) {
              messages.value[botMsgIndex].content += data.chunk
              await scrollToBottom()
            }
            if (data.done) {
              messages.value[botMsgIndex].isStreaming = false
            }
          } catch (e) {
            // Ignore parse errors on keep-alives
          }
        }
      }
    }
  } catch (err) {
    // Fallback: standard non-streaming query
    try {
      const fallbackRes = await fetch('/api/v1/ai/policy-assistant', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'Accept': 'application/json',
          ...(token ? { 'Authorization': `Bearer ${token}` } : {})
        },
        body: JSON.stringify({ question })
      })
      const data = await fallbackRes.json()
      messages.value[botMsgIndex].content = data?.answer || 'عذراً، حدث خطأ أثناء المعالجة.'
    } catch {
      messages.value[botMsgIndex].content = 'عذراً، حدث خطأ في الاتصال بالخادم.'
    }
  } finally {
    thinking.value = false
    if (messages.value[botMsgIndex]) {
      messages.value[botMsgIndex].isStreaming = false
    }
    await scrollToBottom()
  }
}
</script>

<style scoped>
.slide-up-enter-active, .slide-up-leave-active { transition: all 0.2s ease; }
.slide-up-enter-from, .slide-up-leave-to { opacity: 0; transform: translateY(10px); }
</style>
