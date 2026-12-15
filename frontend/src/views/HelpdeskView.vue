<template>
  <div class="h-[calc(100vh-8rem)] flex gap-6">
    <div class="w-1/3 bg-white rounded-2xl border border-gray-200/80 shadow-xs flex flex-col overflow-hidden">
      <div class="p-4 border-b border-gray-200 flex justify-between items-center bg-gray-50/50">
        <h3 class="font-bold text-[#1E293B]">{{ $t('helpdesk.title') }}</h3>
        <button class="bg-[#365895] text-white p-1.5 rounded-lg" @click="createTicket" :disabled="isLoading">+</button>
      </div>
      <div class="flex-1 overflow-y-auto p-2 space-y-1">
        <div class="p-3 bg-[#365895]/5 border border-[#365895]/20 rounded-xl cursor-pointer">
          <div class="flex justify-between items-start mb-1">
            <span class="font-bold text-sm text-[#1E293B]">IT Access Issue</span>
            <span class="text-[10px] bg-rose-100 text-rose-700 px-1.5 py-0.5 rounded font-bold">High</span>
          </div>
          <div class="text-xs text-gray-500 truncate">I cannot login to the VPN since yesterday...</div>
        </div>
      </div>
    </div>
    
    <div class="flex-1 bg-white rounded-2xl border border-gray-200/80 shadow-xs flex flex-col overflow-hidden">
      <div class="p-4 border-b border-gray-200 flex justify-between items-center">
        <div>
          <h2 class="font-bold text-lg">IT Access Issue</h2>
          <p class="text-xs text-gray-500">TKT-8902 ? {{ $t('helpdesk.slaRemaining') }}: 2h 15m</p>
        </div>
        <span class="bg-amber-100 text-amber-700 px-3 py-1 rounded-full text-xs font-bold">{{ $t('helpdesk.statusOpen') }}</span>
      </div>
      <div class="flex-1 p-6 overflow-y-auto bg-gray-50/30">
        <div class="bg-white p-4 rounded-xl border border-gray-100 shadow-sm max-w-lg mb-4">
          <div class="text-xs font-bold text-gray-800 mb-1">You</div>
          <div class="text-sm text-gray-600">I cannot login to the VPN since yesterday after the password reset.</div>
        </div>
      </div>
      <div class="p-4 border-t border-gray-200 bg-white">
        <div class="flex gap-2">
          <input type="text" class="flex-1 rounded-xl border-gray-300 focus:ring-[#365895]" placeholder="Type your reply..." />
          <button class="bg-[#365895] text-white px-4 py-2 rounded-xl font-semibold">{{ $t('helpdesk.sendReply') }}</button>
        </div>
      </div>
    </div>
  </div>
</template>
<script setup>


import { ref, onMounted } from 'vue'
import apiClient from '@/services/api'
import { useToast } from '@/composables/useToast'
import { useI18n } from 'vue-i18n'
import { useAuthStore } from '@/stores/auth'

const { showSuccess, showError } = useToast()
const { t } = useI18n()
const authStore = useAuthStore()
const isLoading = ref(false)

const tickets = ref([])
const replyMsg = ref('')

const fetchTickets = async () => {
  try {
    const res = await apiClient.get('/tickets')
    tickets.value = res.data || []
  } catch(e) {}
}

const createTicket = async () => {
  isLoading.value = true
  try {
    await apiClient.post('/tickets', { subject: 'New Issue' })
    showSuccess('Ticket created')
    fetchTickets()
  } catch(e) {
    showError('Failed')
  } finally {
    isLoading.value = false
  }
}

const replyTicket = async (id) => {
  isLoading.value = true
  try {
    await apiClient.post(`/tickets/${id}/reply`, { message: 'Reply' })
    showSuccess('Reply sent')
  } catch(e) {
    showError('Failed')
  } finally {
    isLoading.value = false
  }
}

onMounted(() => fetchTickets())

</script>