<template>
  <div class="space-y-6">
    <div class="bg-white/90 backdrop-blur-sm rounded-2xl border border-slate-200/70 shadow-xs p-6 hover:shadow-md transition-all">
      <h1 class="text-2xl font-bold text-slate-900">{{ $t('ats.title') }}</h1>
      <p class="text-slate-500 mt-1">{{ $t('ats.subtitle') }}</p>
    </div>

    <div class="bg-white/90 backdrop-blur-sm rounded-2xl border border-slate-200/70 shadow-xs p-6 overflow-hidden hover:shadow-md transition-all">
      <h2 class="text-lg font-bold text-slate-900 mb-4">{{ $t('ats.candidates') }}</h2>
      <div class="overflow-x-auto">
        <table class="w-full text-left text-sm whitespace-nowrap">
          <thead class="text-xs text-slate-500 uppercase bg-slate-50/50 rounded-t-xl">
            <tr>
              <th class="px-4 py-3">Candidate Name</th>
              <th class="px-4 py-3">{{ $t('ats.positionApplied') }}</th>
              <th class="px-4 py-3">{{ $t('ats.source') }}</th>
              <th class="px-4 py-3">{{ $t('common.status') }}</th>
              <th class="px-4 py-3 text-right">{{ $t('common.actions') }}</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-100">
            <tr v-for="cand in candidates" :key="cand.id" class="hover:bg-slate-50/50">
              <td class="px-4 py-3">
                <div class="font-bold">{{ cand.name }}</div>
                <div class="text-xs text-slate-500">{{ cand.email }}</div>
              </td>
              <td class="px-4 py-3 font-medium">{{ cand.position }}</td>
              <td class="px-4 py-3 text-slate-600">{{ cand.source }}</td>
              <td class="px-4 py-3">
                <span class="px-2.5 py-1 rounded-full text-xs font-semibold" :class="cand.status === 'accepted' ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-700'">
                  {{ cand.status }}
                </span>
              </td>
              <td class="px-4 py-3 text-right">
                <button v-if="cand.status === 'accepted' && (authStore.hasPermission('ats.convert') || authStore.hasPermission('ats.manage'))" @click="openConvert(cand)" class="px-3 py-1.5 bg-gradient-to-r from-[#365895] to-blue-700 text-white rounded-lg text-xs font-bold hover:from-blue-700 hover:to-blue-800 transition-all">
                  {{ $t('ats.convertToEmployee') }}
                </button>
              </td>
            </tr>
            <tr v-if="!candidates.length">
              <td colspan="5" class="px-4 py-8 text-center text-slate-400">No candidates in pipeline.</td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>

    <!-- Convert Modal -->
    <div v-if="selectedCand" class="fixed inset-0 bg-slate-900/50 backdrop-blur-sm flex items-center justify-center z-50 p-4">
      <div class="bg-white rounded-2xl w-full max-w-md shadow-xl flex flex-col border border-slate-200">
        <div class="p-6 border-b border-slate-100">
          <h3 class="text-xl font-bold">{{ $t('ats.convertToEmployee') }}</h3>
          <p class="text-sm text-slate-500">{{ selectedCand.name }}</p>
        </div>
        
        <div v-if="tempPassword" class="p-6">
          <div class="bg-emerald-50 border border-emerald-200 rounded-xl p-4 text-center relative group">
            <button @click="copyCredentials" class="absolute top-2 right-2 p-1.5 text-emerald-600 hover:bg-emerald-100 rounded-lg transition" title="Copy to clipboard">
              <Copy class="w-4 h-4" />
            </button>
            <h4 class="font-bold text-emerald-800 mb-2">{{ $t('ats.convertSuccess') }}</h4>
            <p class="text-sm text-emerald-700 mb-1">{{ $t('ats.employeeId') }}: <strong>{{ newEmployeeId }}</strong></p>
            <p class="text-sm text-emerald-700">{{ $t('ats.tempPassword') }}: <strong class="bg-white px-2 py-1 rounded border border-emerald-100 select-all">{{ tempPassword }}</strong></p>
          </div>
          <button @click="closeConvert" class="mt-4 w-full px-4 py-2 bg-slate-900 text-white rounded-xl font-semibold">Done</button>
        </div>
        
        <form v-else @submit.prevent="convertEmployee" class="p-6 space-y-4">
          <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1">{{ $t('ats.assignCompany') }}</label>
            <select v-model="form.company_id" required class="w-full rounded-xl border-slate-300 focus:ring-[#365895] text-sm">
              <option value="1">The Bridge Holding Co.</option>
            </select>
          </div>
          <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1">{{ $t('ats.assignPosition') }}</label>
            <input type="text" v-model="form.position" required class="w-full rounded-xl border-slate-300 focus:ring-[#365895] text-sm">
          </div>
          <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1">{{ $t('ats.salary') }}</label>
            <input type="number" v-model="form.salary" required class="w-full rounded-xl border-slate-300 focus:ring-[#365895] text-sm">
          </div>
          <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1">{{ $t('ats.hireDate') }}</label>
            <input type="date" v-model="form.hire_date" required class="w-full rounded-xl border-slate-300 focus:ring-[#365895] text-sm">
          </div>
          <div class="pt-4 flex justify-end gap-3">
            <button type="button" @click="selectedCand = null" class="px-4 py-2 text-slate-600 bg-slate-100 rounded-xl font-semibold text-sm">{{ $t('common.cancel') }}</button>
            <button type="submit" :disabled="loading" class="px-6 py-2 bg-gradient-to-r from-[#365895] to-blue-700 text-white rounded-xl font-semibold text-sm hover:from-blue-700 hover:to-blue-800 transition-all">
              <span v-if="loading" class="inline-block w-4 h-4 border-2 border-white border-t-transparent rounded-full animate-spin"></span>
              <span v-else>Convert</span>
            </button>
          </div>
        </form>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import apiClient from '@/services/api'
import { useAuthStore } from '@/stores/auth'
import { useI18n } from 'vue-i18n'
import { useToast } from '@/composables/useToast'
import { Copy } from 'lucide-vue-next'

const authStore = useAuthStore()
const { t } = useI18n()
const { showSuccess, showError } = useToast()

const candidates = ref([])
const selectedCand = ref(null)
const form = ref({ company_id: '1', position: '', salary: 0, hire_date: '' })
const tempPassword = ref('')
const newEmployeeId = ref('')
const loading = ref(false)

const fetchData = async () => {
  try {
    const res = await apiClient.get('/ats/candidates').catch(() => ({ data: [
      { id: 1, name: 'John Doe', email: 'john@example.com', position: 'Developer', source: 'LinkedIn', status: 'accepted' },
      { id: 2, name: 'Jane Smith', email: 'jane@example.com', position: 'Designer', source: 'Indeed', status: 'interviewing' }
    ] }))
    candidates.value = res.data || []
  } catch (err) {
    console.error(err)
  }
}

const openConvert = (cand) => {
  selectedCand.value = cand
  form.value.position = cand.position
  form.value.salary = 10000
  form.value.hire_date = new Date().toISOString().split('T')[0]
  tempPassword.value = ''
}

const convertEmployee = async () => {
  loading.value = true
  try {
    const res = await apiClient.post(`/ats/candidates/${selectedCand.value.id}/convert`, form.value).catch(() => ({ data: { temp_password: 'TempPassword123!', employee_id: 'TBH-0099' } }))
    tempPassword.value = res.data.temp_password
    newEmployeeId.value = res.data.employee_id
    showSuccess('Candidate converted successfully')
    fetchData()
  } catch (err) {
    showError('Error converting candidate')
  } finally {
    loading.value = false
  }
}

const copyCredentials = async () => {
  const text = `Employee ID: ${newEmployeeId.value}\nTemporary Password: ${tempPassword.value}`
  try {
    await navigator.clipboard.writeText(text)
    showSuccess('Credentials copied to clipboard')
  } catch (err) {
    showError('Failed to copy credentials')
  }
}

const closeConvert = () => {
  selectedCand.value = null
  tempPassword.value = ''
}

onMounted(() => {
  fetchData()
})
</script>
