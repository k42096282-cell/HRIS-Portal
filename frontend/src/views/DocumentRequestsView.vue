<template>
  <div class="space-y-6">
    <div class="bg-white/90 backdrop-blur-sm rounded-2xl border border-slate-200/70 shadow-xs p-6 flex justify-between items-center hover:shadow-md transition-all">
      <div>
        <h1 class="text-2xl font-bold text-slate-900">{{ $t('documents.title') }}</h1>
        <p class="text-slate-500 mt-1">{{ $t('documents.subtitle') }}</p>
      </div>
      <button class="bg-gradient-to-r from-[#365895] to-blue-700 text-white px-4 py-2 rounded-xl font-semibold hover:from-blue-700 hover:to-blue-800 transition-all" @click="showRequestForm = true">{{ $t('documents.requestCertificate') }}</button>
    </div>
    
    <div class="bg-white/90 backdrop-blur-sm rounded-2xl border border-slate-200/70 shadow-xs p-6 hover:shadow-md transition-all">
      <div v-if="showRequestForm" class="mb-6 p-4 border border-slate-200 rounded-xl bg-slate-50/50">
        <h3 class="font-bold mb-4">{{ $t('documents.requestCertificate') }}</h3>
        <form @submit.prevent="submitRequest">
          <div class="grid grid-cols-2 gap-4">
            <div>
              <label class="block text-sm text-slate-600 mb-1">{{ $t('documents.docType') }}</label>
              <select v-model="form.type" class="w-full rounded-xl border-slate-300 focus:ring-[#365895]" required>
                <option value="salary">{{ $t('documents.salaryCert') }}</option>
                <option value="service">{{ $t('documents.serviceLetter') }}</option>
              </select>
            </div>
            <div>
              <label class="block text-sm text-slate-600 mb-1">{{ $t('documents.purpose') }}</label>
              <input type="text" v-model="form.purpose" class="w-full rounded-xl border-slate-300 focus:ring-[#365895]" required />
            </div>
          </div>
          <div class="mt-4 flex gap-2">
            <button type="submit" class="bg-gradient-to-r from-[#365895] to-blue-700 text-white px-4 py-2 rounded-xl font-semibold text-sm hover:from-blue-700 hover:to-blue-800 transition-all" :disabled="loading">Submit</button>
            <button type="button" @click="showRequestForm = false" class="bg-slate-200 text-slate-700 px-4 py-2 rounded-xl font-semibold text-sm hover:bg-slate-300 transition-all">Cancel</button>
          </div>
        </form>
      </div>
      
      <table class="w-full text-left text-sm text-slate-600">
        <thead class="bg-slate-50/50 text-xs uppercase text-slate-500 border-b border-slate-200/80">
          <tr>
            <th class="px-4 py-3">{{ $t('documents.docType') }}</th>
            <th class="px-4 py-3">Date</th>
            <th class="px-4 py-3">{{ $t('documents.verificationStatus') }}</th>
            <th class="px-4 py-3">{{ $t('documents.verifyToken') }}</th>
            <th class="px-4 py-3 text-right">Actions</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
          <tr v-for="doc in documents" :key="doc.id" class="hover:bg-slate-50/50">
            <td class="px-4 py-3 font-medium">{{ doc.type === 'salary' ? $t('documents.salaryCert') : $t('documents.serviceLetter') }}</td>
            <td class="px-4 py-3">{{ doc.date }}</td>
            <td class="px-4 py-3">
              <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-semibold bg-emerald-100 text-emerald-700">Approved</span>
            </td>
            <td class="px-4 py-3 font-mono text-xs text-slate-500">{{ doc.token }}</td>
            <td class="px-4 py-3 text-right">
              <button @click="openDocument(doc)" class="text-[#365895] font-semibold text-sm hover:underline flex items-center justify-end gap-1 w-full">
                <FileText class="w-4 h-4" /> View / QR
              </button>
            </td>
          </tr>
        </tbody>
      </table>
    </div>

    <!-- View Document Modal -->
    <div v-if="selectedDoc" class="fixed inset-0 bg-slate-900/50 backdrop-blur-sm flex items-center justify-center z-50 p-4">
      <div class="bg-white rounded-2xl w-full max-w-lg shadow-xl flex flex-col border border-slate-200 overflow-hidden">
        <div class="p-6 border-b border-slate-100 flex justify-between items-center bg-slate-50">
          <h3 class="text-xl font-bold flex items-center gap-2">
            <FileCheck class="w-6 h-6 text-[#365895]" />
            Official Document
          </h3>
          <button @click="selectedDoc = null" class="text-slate-400 hover:text-slate-600"><XCircle class="w-6 h-6" /></button>
        </div>
        
        <div class="p-8 text-center space-y-6">
          <div class="mx-auto bg-white border-2 border-slate-100 p-4 rounded-xl shadow-xs inline-block">
            <!-- Simulated QR Code Image using qrserver api for demo or just an svg -->
            <img :src="`https://api.qrserver.com/v1/create-qr-code/?size=150x150&data=${verifyUrl}`" alt="QR Code" class="w-32 h-32 mx-auto" />
          </div>
          
          <div>
            <h4 class="font-bold text-lg text-slate-900 mb-1">{{ selectedDoc.type === 'salary' ? 'Salary Certificate' : 'Service Letter' }}</h4>
            <p class="text-sm text-slate-500">Issued to {{ authStore.user?.name || 'Employee' }}</p>
            <p class="text-xs text-slate-400 mt-1">Date: {{ selectedDoc.date }}</p>
          </div>

          <div class="bg-blue-50 text-blue-800 p-4 rounded-xl text-sm border border-blue-100 flex items-start gap-3">
            <ShieldAlert class="w-5 h-5 shrink-0 mt-0.5" />
            <div class="text-left">
              <p class="font-semibold mb-1">Verification Link</p>
              <a :href="verifyUrl" target="_blank" class="text-blue-600 hover:underline break-all">{{ verifyUrl }}</a>
            </div>
          </div>
        </div>
        
        <div class="p-4 bg-slate-50 border-t border-slate-100 flex justify-end gap-3">
          <button @click="selectedDoc = null" class="px-4 py-2 text-slate-600 bg-white border border-slate-200 rounded-xl font-semibold text-sm hover:bg-slate-50">Close</button>
          <button @click="downloadDoc" class="px-6 py-2 bg-[#365895] text-white rounded-xl font-semibold text-sm hover:bg-blue-800 flex items-center gap-2">
            <Download class="w-4 h-4" /> Download PDF
          </button>
        </div>
      </div>
    </div>
  </div>
</template>
<script setup>
import { ref, computed } from 'vue'
import { useAuthStore } from '@/stores/auth'
import { useToast } from '@/composables/useToast'
import { FileText, FileCheck, XCircle, ShieldAlert, Download } from 'lucide-vue-next'

const authStore = useAuthStore()
const { showSuccess } = useToast()

const showRequestForm = ref(false)
const loading = ref(false)

const form = ref({ type: 'salary', purpose: '' })

const documents = ref([
  { id: 1, type: 'salary', date: '2026-09-01', status: 'approved', token: 'ABC-123-XYZ' }
])

const selectedDoc = ref(null)

const verifyUrl = computed(() => {
  if (!selectedDoc.value) return ''
  return `${window.location.origin}/verify/${selectedDoc.value.token}`
})

const submitRequest = () => {
  loading.value = true
  setTimeout(() => {
    documents.value.unshift({
      id: Date.now(),
      type: form.value.type,
      date: new Date().toISOString().split('T')[0],
      status: 'approved',
      token: `DOC-${Math.random().toString(36).substring(2, 8).toUpperCase()}`
    })
    showSuccess('Document requested and generated successfully')
    showRequestForm.value = false
    form.value = { type: 'salary', purpose: '' }
    loading.value = false
  }, 800)
}

const openDocument = (doc) => {
  selectedDoc.value = doc
}

const downloadDoc = () => {
  showSuccess('Downloading PDF...')
  setTimeout(() => {
    selectedDoc.value = null
  }, 1000)
}
</script>