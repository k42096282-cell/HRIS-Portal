<template>
  <div class="space-y-6">
    <!-- Header -->
    <div class="bg-white rounded-2xl border border-gray-200/80 shadow-xs overflow-hidden">
      <div class="p-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div class="flex items-center gap-3">
          <div class="w-11 h-11 rounded-xl bg-gradient-to-br from-slate-700 to-slate-900 flex items-center justify-center shadow-sm">
            <ScrollText class="w-6 h-6 text-white" />
          </div>
          <div>
            <h1 class="text-xl font-bold text-slate-900">
              {{ activeTab === 'audit' ? $t('audit.title') : $t('sessions.title') }}
            </h1>
            <p class="text-slate-500 text-sm mt-0.5">
              {{ activeTab === 'audit' ? $t('audit.subtitle') : $t('sessions.subtitle') }}
            </p>
          </div>
        </div>

        <!-- Tab Switcher (Super Admin) -->
        <div v-if="authStore.isSuperAdmin" class="flex p-1 bg-slate-100 rounded-xl border border-slate-200/80">
          <button
            @click="activeTab = 'audit'"
            :class="activeTab === 'audit' ? 'bg-white text-[#365895] shadow-xs font-semibold' : 'text-slate-600 hover:text-slate-900'"
            class="px-4 py-2 text-xs rounded-lg transition-all cursor-pointer flex items-center gap-1.5"
          >
            <ClipboardList class="w-3.5 h-3.5" />
            {{ $t('audit.title') }}
          </button>
          <button
            @click="activeTab = 'sessions'"
            :class="activeTab === 'sessions' ? 'bg-white text-[#365895] shadow-xs font-semibold' : 'text-slate-600 hover:text-slate-900'"
            class="px-4 py-2 text-xs rounded-lg transition-all cursor-pointer flex items-center gap-1.5"
          >
            <Monitor class="w-3.5 h-3.5" />
            {{ $t('sessions.title') }}
            <span v-if="sessions.length" class="px-1.5 py-0.5 rounded-full text-[10px] bg-blue-100 text-[#365895] font-bold leading-none">
              {{ sessions.length }}
            </span>
          </button>
        </div>
      </div>
    </div>

    <!-- TAB 1: AUDIT LOGS -->
    <div v-if="activeTab === 'audit'" class="bg-white rounded-2xl border border-gray-200/80 shadow-xs overflow-hidden">
      <!-- Toolbar -->
      <div class="p-4 border-b border-gray-200/80 flex flex-col sm:flex-row items-center justify-between gap-3">
        <div class="relative flex-1 min-w-60">
          <Search class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" />
          <input
            v-model="searchQuery"
            type="text"
            :placeholder="$t('audit.filterEvents')"
            class="w-full pl-10 pr-4 py-2 text-sm rounded-xl border border-gray-200 focus:ring-2 focus:ring-[#365895] focus:outline-none"
          />
        </div>
        <div class="flex items-center gap-2">
          <button
            @click="exportLogsPdf"
            class="inline-flex items-center gap-1.5 px-3.5 py-2 bg-rose-600 hover:bg-rose-700 text-white text-xs font-bold rounded-xl transition-colors cursor-pointer"
          >
            <Download class="w-3.5 h-3.5" />
            تصدير السجل كـ PDF
          </button>
          <button
            @click="fetchLogs"
            :disabled="isLoading"
            class="inline-flex items-center gap-1.5 px-3.5 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold rounded-xl transition-colors cursor-pointer disabled:opacity-50"
          >
            <RefreshCw class="w-3.5 h-3.5" :class="isLoading ? 'animate-spin' : ''" />
            Refresh
          </button>
        </div>
      </div>

      <!-- Table -->
      <div class="overflow-x-auto">
        <table class="w-full text-left text-sm">
          <thead class="bg-slate-50/75 text-xs uppercase text-slate-500 border-b border-gray-200/80">
            <tr>
              <th class="px-6 py-4 font-semibold">{{ $t('audit.dateCol') }}</th>
              <th class="px-6 py-4 font-semibold">{{ $t('audit.userCol') }}</th>
              <th class="px-6 py-4 font-semibold">{{ $t('audit.actionCol') }}</th>
              <th class="px-6 py-4 font-semibold">{{ $t('audit.ipCol') }}</th>
              <th class="px-6 py-4 text-right font-semibold">Details</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-gray-100">
            <tr v-if="filteredLogs.length === 0">
              <td colspan="5" class="px-6 py-12 text-center">
                <ScrollText class="w-10 h-10 mx-auto text-slate-300 mb-2" />
                <p class="text-sm text-slate-400 font-medium">No audit events recorded matching criteria.</p>
              </td>
            </tr>
            <tr v-for="log in filteredLogs" :key="log.id" class="hover:bg-slate-50/60 transition-colors group">
              <td class="px-6 py-3.5 whitespace-nowrap text-xs text-slate-500 font-medium">{{ formatDate(log.created_at) }}</td>
              <td class="px-6 py-3.5">
                <div class="flex items-center gap-2.5">
                  <div class="w-7 h-7 rounded-lg bg-gradient-to-br from-slate-600 to-slate-800 text-white flex items-center justify-center text-[10px] font-bold flex-shrink-0">
                    {{ (log.user?.name || 'S').charAt(0) }}
                  </div>
                  <div>
                    <div class="font-semibold text-slate-800 text-xs">{{ log.user?.name ?? 'System' }}</div>
                    <div class="text-[11px] text-slate-400">{{ log.user?.email ?? 'system@internal' }}</div>
                  </div>
                </div>
              </td>
              <td class="px-6 py-3.5">
                <span 
                  class="inline-flex items-center px-2.5 py-0.5 rounded-md text-xs font-bold font-mono"
                  :class="getEventClass(log.event_type)"
                >
                  {{ log.event_type }}
                </span>
              </td>
              <td class="px-6 py-3.5 font-mono text-xs text-slate-400">{{ log.ip_address ?? '127.0.0.1' }}</td>
              <td class="px-6 py-3.5 text-right">
                <button
                  @click="openPayload(log)"
                  class="inline-flex items-center gap-1 text-[#365895] hover:text-[#2b4170] text-xs font-bold transition-colors cursor-pointer opacity-0 group-hover:opacity-100"
                >
                  <Eye class="w-3.5 h-3.5" />
                  {{ $t('audit.viewPayload') }}
                </button>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>

    <!-- TAB 2: ACTIVE SESSIONS (Super Admin) -->
    <div v-else-if="activeTab === 'sessions'" class="bg-white rounded-2xl border border-gray-200/80 shadow-xs overflow-hidden">
      <div class="p-4 border-b border-gray-200/80 flex items-center justify-between">
        <div class="flex items-center gap-2.5">
          <div class="w-7 h-7 rounded-lg bg-emerald-50 flex items-center justify-center">
            <Wifi class="w-4 h-4 text-emerald-600" />
          </div>
          <div>
            <h2 class="text-sm font-bold text-slate-800">{{ $t('sessions.title') }}</h2>
            <p class="text-xs text-slate-400">Connected devices with authorized bearer tokens</p>
          </div>
        </div>
        <button
          @click="fetchSessions"
          :disabled="loadingSessions"
          class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold rounded-xl transition-colors cursor-pointer disabled:opacity-50"
        >
          <RefreshCw class="w-3.5 h-3.5" :class="loadingSessions ? 'animate-spin' : ''" />
          Refresh
        </button>
      </div>

      <div class="overflow-x-auto">
        <table class="w-full text-left text-sm">
          <thead class="bg-slate-50/75 text-xs uppercase text-slate-500 border-b border-gray-200/80">
            <tr>
              <th class="px-6 py-4 font-semibold">{{ $t('sessions.user') }}</th>
              <th class="px-6 py-4 font-semibold">{{ $t('sessions.device') }}</th>
              <th class="px-6 py-4 font-semibold">{{ $t('sessions.createdAt') }}</th>
              <th class="px-6 py-4 font-semibold">{{ $t('sessions.lastActive') }}</th>
              <th class="px-6 py-4 text-right font-semibold">Actions</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-gray-100">
            <tr v-if="sessions.length === 0">
              <td colspan="5" class="px-6 py-12 text-center">
                <Monitor class="w-10 h-10 mx-auto text-slate-300 mb-2" />
                <p class="text-sm text-slate-400 font-medium">No active user sessions found.</p>
              </td>
            </tr>
            <tr v-for="sess in sessions" :key="sess.id" class="hover:bg-slate-50/60 transition-colors">
              <td class="px-6 py-3.5">
                <div class="flex items-center gap-2.5">
                  <div class="w-7 h-7 rounded-lg bg-gradient-to-br from-[#365895] to-blue-600 text-white flex items-center justify-center text-[10px] font-bold flex-shrink-0">
                    {{ (sess.user_name || 'U').charAt(0) }}
                  </div>
                  <div>
                    <div class="font-semibold text-slate-800 text-xs">{{ sess.user_name }}</div>
                    <div class="text-[11px] text-slate-400 font-mono">{{ sess.employee_id || sess.user_email }}</div>
                  </div>
                </div>
              </td>
              <td class="px-6 py-3.5">
                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-slate-100 text-slate-700 text-xs font-medium font-mono">
                  <Key class="w-3 h-3 text-slate-400" />
                  {{ sess.token_name || 'SanctumToken' }}
                </span>
              </td>
              <td class="px-6 py-3.5 text-xs text-slate-500 whitespace-nowrap font-medium">{{ formatDate(sess.created_at) }}</td>
              <td class="px-6 py-3.5 text-xs whitespace-nowrap">
                <span class="font-semibold text-slate-700">{{ sess.last_used_at_human }}</span>
              </td>
              <td class="px-6 py-3.5 text-right whitespace-nowrap">
                <span v-if="sess.is_current_session" class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-semibold bg-emerald-100 text-emerald-800">
                  <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span>
                  {{ $t('sessions.currentSession') }}
                </span>
                <div v-else class="flex items-center justify-end gap-2">
                  <button
                    @click="revokeSession(sess.id)"
                    class="px-2.5 py-1 bg-rose-50 hover:bg-rose-100 text-rose-700 text-xs font-semibold rounded-lg transition-colors cursor-pointer"
                  >
                    {{ $t('sessions.revoke') }}
                  </button>
                  <button
                    @click="revokeAllForUser(sess.user_id)"
                    class="px-2.5 py-1 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold rounded-lg transition-colors cursor-pointer"
                    title="Revoke all sessions for this employee"
                  >
                    {{ $t('sessions.revokeAll') }}
                  </button>
                </div>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>

    <!-- Payload Modal -->
    <div v-if="selectedLog" class="fixed inset-0 bg-slate-900/50 backdrop-blur-xs flex items-center justify-center p-4 z-50">
      <div class="bg-white rounded-2xl max-w-lg w-full shadow-xl border border-slate-200 overflow-hidden">
        <div class="p-5 border-b border-slate-100 flex items-center justify-between bg-gradient-to-r from-slate-50 to-transparent">
          <div class="flex items-center gap-3">
            <div class="w-8 h-8 rounded-lg bg-slate-100 flex items-center justify-center">
              <FileCode class="w-4 h-4 text-slate-600" />
            </div>
            <h3 class="font-bold text-slate-900 text-sm">Audit Event Details</h3>
          </div>
          <button @click="selectedLog = null" class="p-1.5 text-slate-400 hover:text-slate-600 hover:bg-slate-100 rounded-lg cursor-pointer transition">
            <X class="w-5 h-5" />
          </button>
        </div>
        <div class="p-5 space-y-4 max-h-[60vh] overflow-y-auto">
          <div class="flex items-center gap-3">
            <span class="text-xs font-bold text-slate-500 w-20 flex-shrink-0">Event</span>
            <span 
              class="inline-flex items-center px-2.5 py-0.5 rounded-md text-xs font-bold font-mono"
              :class="getEventClass(selectedLog.event_type)"
            >
              {{ selectedLog.event_type }}
            </span>
          </div>
          <div>
            <span class="text-xs font-bold text-slate-500 block mb-1.5">Details</span>
            <p class="text-xs text-slate-700 bg-slate-50 p-3 rounded-xl border border-slate-200">{{ selectedLog.details || 'No additional details provided.' }}</p>
          </div>
          <div v-if="selectedLog.old_values">
            <span class="text-xs font-bold text-slate-500 block mb-1.5">{{ $t('audit.oldValues') }}</span>
            <pre class="bg-rose-50 p-3 rounded-xl text-[11px] overflow-x-auto text-rose-800 font-mono border border-rose-100">{{ JSON.stringify(selectedLog.old_values, null, 2) }}</pre>
          </div>
          <div v-if="selectedLog.new_values">
            <span class="text-xs font-bold text-slate-500 block mb-1.5">{{ $t('audit.newValues') }}</span>
            <pre class="bg-emerald-50 p-3 rounded-xl text-[11px] overflow-x-auto text-emerald-800 font-mono border border-emerald-100">{{ JSON.stringify(selectedLog.new_values, null, 2) }}</pre>
          </div>
        </div>
        <div class="p-4 border-t border-slate-100 bg-slate-50/50 flex justify-end">
          <button @click="selectedLog = null" class="px-4 py-2 bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold rounded-xl border border-slate-200 cursor-pointer transition">
            Close
          </button>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue'
import apiClient from '@/services/api'
import { useToast } from '@/composables/useToast'
import { useAuthStore } from '@/stores/auth'
import { ScrollText, ClipboardList, Monitor, Search, RefreshCw, Eye, Wifi, Key, FileCode, X, Download } from 'lucide-vue-next'

const { showSuccess, showError } = useToast()
const authStore = useAuthStore()

const activeTab = ref('audit')
const logs = ref([])
const sessions = ref([])
const searchQuery = ref('')
const isLoading = ref(false)
const loadingSessions = ref(false)
const selectedLog = ref(null)

const filteredLogs = computed(() => {
  if (!searchQuery.value) return logs.value
  const q = searchQuery.value.toLowerCase()
  return logs.value.filter(l => 
    l.event_type?.toLowerCase().includes(q) ||
    l.user?.name?.toLowerCase().includes(q) ||
    l.user?.email?.toLowerCase().includes(q) ||
    l.details?.toLowerCase().includes(q)
  )
})

function getEventClass(eventType) {
  if (!eventType) return 'bg-slate-100 text-slate-700'
  const et = eventType.toLowerCase()
  if (et.includes('delete') || et.includes('revoke') || et.includes('deactivat') || et.includes('denied')) return 'bg-rose-50 text-rose-700 border border-rose-100'
  if (et.includes('creat') || et.includes('publish') || et.includes('approved') || et.includes('convert')) return 'bg-emerald-50 text-emerald-700 border border-emerald-100'
  if (et.includes('update') || et.includes('reset') || et.includes('sync')) return 'bg-amber-50 text-amber-700 border border-amber-100'
  if (et.includes('login') || et.includes('logout') || et.includes('auth')) return 'bg-blue-50 text-blue-700 border border-blue-100'
  return 'bg-slate-100 text-slate-700 border border-slate-200'
}

function formatDate(d) {
  if (!d) return '—'
  return new Date(d).toLocaleString()
}

function openPayload(log) {
  selectedLog.value = log
}

async function fetchLogs() {
  isLoading.value = true
  try {
    const res = await apiClient.get('/audit-logs')
    logs.value = res.data.data ?? []
  } catch (e) {
    // If empty or unauthorized
  } finally {
    isLoading.value = false
  }
}

async function fetchSessions() {
  if (!authStore.isSuperAdmin) return
  loadingSessions.value = true
  try {
    const res = await apiClient.get('/admin/sessions')
    sessions.value = res.data.data ?? []
  } catch (e) {
    showError('Failed to fetch active sessions.')
  } finally {
    loadingSessions.value = false
  }
}

async function revokeSession(id) {
  if (!confirm('Are you sure you want to revoke this session? The device will be logged out immediately.')) return
  try {
    const res = await apiClient.post(`/admin/sessions/${id}/revoke`)
    showSuccess(res.data.message)
    await fetchSessions()
  } catch (e) {
    showError(e.response?.data?.error || 'Failed to revoke session.')
  }
}

async function revokeAllForUser(userId) {
  if (!confirm('Revoke all sessions for this user?')) return
  try {
    const res = await apiClient.post(`/admin/sessions/revoke-all/${userId}`)
    showSuccess(res.data.message)
    await fetchSessions()
  } catch (e) {
    showError('Failed to revoke sessions.')
  }
}

function exportLogsPdf() {
  const rows = filteredLogs.value.map((log) => {
    const dt = new Date(log.created_at)
    const dateStr = dt.toLocaleDateString('en-GB')
    const timeStr = dt.toLocaleTimeString('en-GB')
    const userName = log.user?.name || 'System'
    const userEmail = log.user?.email || 'system@internal'
    const details = (log.details || '').replace(/</g, '&lt;')
    const oldVal = log.old_values ? JSON.stringify(log.old_values) : '-'
    const newVal = log.new_values ? JSON.stringify(log.new_values) : '-'
    return `<tr>
      <td>#${log.id}</td>
      <td>${userName}<br><small>${userEmail}</small></td>
      <td><strong>${log.event_type || '-'}</strong></td>
      <td>${dateStr}<br><small>${timeStr}</small></td>
      <td>${log.ip_address || '-'}</td>
      <td>${details}<br><small>Old: ${oldVal} | New: ${newVal}</small></td>
    </tr>`
  }).join('')

  const html = `<!DOCTYPE html><html lang="ar" dir="rtl"><head><meta charset="utf-8"><title>System Audit Logs</title><style>body{font-family:Arial,sans-serif;padding:20px;font-size:11px;color:#0f172a}h1{color:#365895;margin:0 0 4px}p{margin:0 0 12px;color:#475569}table{width:100%;border-collapse:collapse}th,td{border:1px solid #cbd5e1;padding:6px;text-align:right;vertical-align:top;word-break:break-word}th{background:#f1f5f9;font-weight:bold}small{color:#64748b}@media print{.no-print{display:none}}</style></head><body><button class="no-print" onclick="window.print()" style="margin-bottom:12px;padding:8px 16px;background:#365895;color:#fff;border:none;border-radius:6px;cursor:pointer;font-weight:bold">طباعة / حفظ كـ PDF</button><h1>The Bridge Holding Co. — سجل العمليات الشامل (Audit Logs)</h1><p>تاريخ الاستخراج: ${new Date().toLocaleString('en-GB')} | إجمالي العمليات: ${filteredLogs.value.length}</p><table><thead><tr><th>معرف العملية</th><th>المستخدم</th><th>نوع العملية</th><th>التاريخ والوقت</th><th>IP</th><th>التفاصيل الكاملة</th></tr></thead><tbody>${rows}</tbody></table></body></html>`

  const win = window.open('', '_blank')
  if (win) {
    win.document.write(html)
    win.document.close()
  }
}

onMounted(async () => {
  await fetchLogs()
  if (authStore.isSuperAdmin) {
    await fetchSessions()
  }
})
</script>
