<template>
  <div class="p-6 max-w-5xl mx-auto space-y-8">
    <!-- Header -->
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
      <div>
        <h1 class="text-2xl font-bold text-slate-900 tracking-tight flex items-center gap-2">
          <span>🔗</span> مركز الربط المؤسساتي / Institutional Integrations Hub
        </h1>
        <p class="text-sm text-slate-500 mt-1">
          Connect the HR portal to external systems (Odoo, ERP, Webhooks) and on-premise biometric devices on your local network.
        </p>
      </div>
      <div class="flex items-center gap-2">
        <button
          @click="showAddModal = true"
          class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-[#365895] hover:bg-blue-800 text-white text-xs font-semibold shadow-xs cursor-pointer transition"
        >
          <span>➕</span> إضافة نظام خارجي / Add External System
        </button>
      </div>
    </div>

    <!-- Loading Skeleton -->
    <div v-if="loading" class="space-y-6">
      <div class="bg-white rounded-2xl p-6 border border-slate-200/80 shadow-xs animate-pulse h-64" />
      <div class="bg-white rounded-2xl p-6 border border-slate-200/80 shadow-xs animate-pulse h-64" />
    </div>

    <!-- Integrations Grid -->
    <div v-else class="space-y-6">

      <!-- Quick 1-Click Biometric LAN Connection Bar -->
      <div class="bg-linear-to-r from-blue-900 to-indigo-950 text-white rounded-2xl p-5 shadow-md flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div class="space-y-1">
          <div class="flex items-center gap-2">
            <span class="px-2 py-0.5 rounded-md bg-emerald-500/20 text-emerald-300 text-xs font-bold uppercase tracking-wider">
              Fast Connect / ربط سريع
            </span>
            <h3 class="font-bold text-sm">أجهزة البصمة الإلكترونية على الشبكة المحلية (Same Network / LAN)</h3>
          </div>
          <p class="text-xs text-blue-200">
            Easily connect standalone fingerprint/facial terminals (ZKTeco, Hikvision) residing on your office subnet.
          </p>
        </div>
        <div class="flex items-center gap-2 shrink-0">
          <input
            v-model="lanScanIp"
            type="text"
            placeholder="Device IP (e.g. 192.168.1.201)"
            class="px-3 py-1.5 rounded-xl border border-white/20 bg-white/10 text-white placeholder-blue-300 text-xs focus:ring-2 focus:ring-white outline-hidden w-48 font-mono"
          />
          <button
            @click="testLanDevice"
            :disabled="scanningLan"
            class="px-3.5 py-1.5 rounded-xl bg-emerald-500 hover:bg-emerald-600 text-white text-xs font-semibold transition cursor-pointer disabled:opacity-50 flex items-center gap-1.5"
          >
            <span v-if="scanningLan" class="w-3.5 h-3.5 border-2 border-white border-t-transparent rounded-full animate-spin"></span>
            <span>{{ scanningLan ? 'جاري الفحص...' : '⚡ فحص وربط الجهاز' }}</span>
          </button>
        </div>
      </div>

      <!-- LAN Scan Result Banner -->
      <div v-if="lanScanResult" class="p-3.5 rounded-xl text-xs font-medium flex items-center justify-between"
           :class="lanScanResult.is_online ? 'bg-emerald-50 text-emerald-800 border border-emerald-200' : 'bg-rose-50 text-rose-800 border border-rose-200'">
        <div class="flex items-center gap-2">
          <span>{{ lanScanResult.is_online ? '🟢' : '🔴' }}</span>
          <span>IP <strong>{{ lanScanResult.target_ip }}:{{ lanScanResult.port }}</strong> &bull; Status: <strong>{{ lanScanResult.device_type }}</strong></span>
        </div>
        <button
          v-if="lanScanResult.is_online"
          @click="applyLanDeviceToConfig"
          class="text-xs font-bold text-[#365895] hover:underline cursor-pointer"
        >
          حفظ كجهاز بصمة افتراضي &rarr;
        </button>
      </div>

      <!-- 1. Odoo Financial ERP Card -->
      <div class="bg-white rounded-2xl shadow-xs border border-slate-200/80 p-6 transition-all hover:shadow-md">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
          <div class="flex items-center gap-3">
            <div class="w-12 h-12 bg-purple-50 rounded-2xl flex items-center justify-center text-2xl border border-purple-100">
              🏢
            </div>
            <div>
              <h2 class="font-semibold text-slate-900 text-lg">{{ $t('integrations.odooTitle') }}</h2>
              <p class="text-xs text-slate-500">{{ $t('integrations.odooSubtitle') }}</p>
            </div>
          </div>
          <div class="flex items-center gap-3">
            <span :class="statusBadgeClass(odoo?.status)" class="text-xs font-semibold px-3 py-1 rounded-full uppercase tracking-wider">
              {{ odoo?.status ?? 'inactive' }}
            </span>
            <span v-if="odoo?.last_tested_at" class="text-xs text-slate-400">
              Tested {{ formatDate(odoo.last_tested_at) }}
            </span>
          </div>
        </div>

        <!-- Last Test Result Banner -->
        <div v-if="odoo?.last_test_result" class="mb-5 p-3 rounded-xl text-xs font-medium"
             :class="odoo.status === 'active' ? 'bg-emerald-50 text-emerald-800 border border-emerald-200' : 'bg-rose-50 text-rose-800 border border-rose-200'">
          <span class="font-bold">Result:</span> {{ odoo.last_test_result }}
        </div>

        <!-- Form Fields -->
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
          <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1">{{ $t('integrations.apiUrl') }}</label>
            <input v-model="odooForm.api_url" type="url" placeholder="https://odoo.thebridgeco.com"
                   class="w-full px-3 py-2 border border-slate-300 rounded-xl text-sm focus:ring-2 focus:ring-[#365895] focus:border-transparent outline-hidden" />
          </div>
          <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1">{{ $t('integrations.dbName') }}</label>
            <input v-model="odooForm.database_name" type="text" placeholder="thebridge_finance_prod"
                   class="w-full px-3 py-2 border border-slate-300 rounded-xl text-sm focus:ring-2 focus:ring-[#365895] focus:border-transparent outline-hidden" />
          </div>
          <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1">{{ $t('integrations.apiKey') }}</label>
            <input v-model="odooForm.api_key" type="password" placeholder="••••••••••••"
                   class="w-full px-3 py-2 border border-slate-300 rounded-xl text-sm focus:ring-2 focus:ring-[#365895] focus:border-transparent outline-hidden" />
          </div>
          <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1">{{ $t('integrations.apiSecret') }}</label>
            <input v-model="odooForm.api_secret" type="password" placeholder="••••••••••••"
                   class="w-full px-3 py-2 border border-slate-300 rounded-xl text-sm focus:ring-2 focus:ring-[#365895] focus:border-transparent outline-hidden" />
          </div>
        </div>

        <!-- Action Buttons -->
        <div class="flex items-center gap-3 mt-6 pt-4 border-t border-slate-100">
          <button @click="saveConfig('odoo', odooForm)" :disabled="saving === 'odoo'"
                  class="px-4 py-2 bg-[#365895] hover:bg-[#2b4170] text-white text-xs font-semibold rounded-xl shadow-xs transition-colors disabled:opacity-50 cursor-pointer">
            {{ saving === 'odoo' ? 'Saving...' : $t('integrations.saveConfig') }}
          </button>
          <button @click="testConnection('odoo')" :disabled="testing === 'odoo'"
                  class="px-4 py-2 bg-purple-600 hover:bg-purple-700 text-white text-xs font-semibold rounded-xl shadow-xs transition-colors disabled:opacity-50 cursor-pointer">
            {{ testing === 'odoo' ? '⏳ Testing Connection...' : $t('integrations.testConnection') }}
          </button>
        </div>
      </div>

      <!-- 2. Biometric Hardware Card -->
      <div class="bg-white rounded-2xl shadow-xs border border-slate-200/80 p-6 transition-all hover:shadow-md">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
          <div class="flex items-center gap-3">
            <div class="w-12 h-12 bg-emerald-50 rounded-2xl flex items-center justify-center text-2xl border border-emerald-100">
              👆
            </div>
            <div>
              <h2 class="font-semibold text-slate-900 text-lg">{{ $t('integrations.biometricTitle') }}</h2>
              <p class="text-xs text-slate-500">{{ $t('integrations.biometricSubtitle') }}</p>
            </div>
          </div>
          <div class="flex items-center gap-3">
            <span :class="statusBadgeClass(biometric?.status)" class="text-xs font-semibold px-3 py-1 rounded-full uppercase tracking-wider">
              {{ biometric?.status ?? 'inactive' }}
            </span>
            <span v-if="biometric?.last_tested_at" class="text-xs text-slate-400">
              Tested {{ formatDate(biometric.last_tested_at) }}
            </span>
          </div>
        </div>

        <!-- Last Test Result Banner -->
        <div v-if="biometric?.last_test_result" class="mb-5 p-3 rounded-xl text-xs font-medium"
             :class="biometric.status === 'active' ? 'bg-emerald-50 text-emerald-800 border border-emerald-200' : 'bg-rose-50 text-rose-800 border border-rose-200'">
          <span class="font-bold">Result:</span> {{ biometric.last_test_result }}
        </div>

        <!-- Form Fields -->
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
          <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1">{{ $t('integrations.providerName') }}</label>
            <select v-model="biometricForm.provider_name"
                    class="w-full px-3 py-2 border border-slate-300 rounded-xl text-sm focus:ring-2 focus:ring-[#365895] outline-hidden">
              <option value="ZKTeco">ZKTeco BioStation / SilkBio (LAN & Webhook)</option>
              <option value="Hikvision">Hikvision Face/Fingerprint Terminal</option>
              <option value="Suprema">Suprema BioEntry / FaceStation</option>
              <option value="Generic">Generic / HTTP Ingress Standard</option>
            </select>
          </div>

          <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1">Local Network IP & Port (عنوان الجهاز على الشبكة)</label>
            <div class="flex gap-2">
              <input v-model="biometricForm.device_ip" type="text" placeholder="192.168.1.201"
                     class="flex-1 px-3 py-2 border border-slate-300 rounded-xl text-sm focus:ring-2 focus:ring-[#365895] font-mono outline-hidden" />
              <input v-model="biometricForm.device_port" type="number" placeholder="4370"
                     class="w-24 px-3 py-2 border border-slate-300 rounded-xl text-sm focus:ring-2 focus:ring-[#365895] font-mono outline-hidden" />
            </div>
          </div>

          <div class="md:col-span-2">
            <label class="block text-xs font-semibold text-slate-700 mb-1">{{ $t('integrations.productKey') }}</label>
            <div class="flex gap-2">
              <input :value="biometricForm.product_key" readonly
                     class="flex-1 px-3 py-2 border border-slate-200 rounded-xl text-sm bg-slate-50 font-mono text-slate-800 font-semibold" />
              <button @click="generateProductKey" :disabled="generatingKey"
                      class="px-4 py-2 bg-amber-500 hover:bg-amber-600 text-white text-xs font-semibold rounded-xl transition-colors whitespace-nowrap cursor-pointer">
                {{ generatingKey ? '...' : '🔑 ' + $t('integrations.generateKey') }}
              </button>
              <button @click="copyToClipboard(biometricForm.product_key)"
                      class="px-3 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs rounded-xl font-medium transition-colors cursor-pointer"
                      title="Copy">
                📋
              </button>
            </div>
            <p class="text-[11px] text-slate-400 mt-1">This token must be sent in header <code class="bg-slate-100 px-1 py-0.5 rounded text-slate-600 font-mono">X-Biometric-Product-Key</code></p>
          </div>

          <div class="md:col-span-2">
            <label class="block text-xs font-semibold text-slate-700 mb-1">{{ $t('integrations.webhookUrl') }}</label>
            <div class="flex gap-2">
              <input :value="webhookUrl" readonly
                     class="flex-1 px-3 py-2 border border-slate-200 rounded-xl text-sm bg-slate-50 text-slate-600 font-mono text-xs" />
              <button @click="copyToClipboard(webhookUrl)"
                      class="px-3 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs rounded-xl font-medium transition-colors cursor-pointer"
                      title="Copy">
                📋
              </button>
            </div>
          </div>
        </div>

        <!-- Action Buttons -->
        <div class="flex items-center gap-3 mt-6 pt-4 border-t border-slate-100">
          <button @click="saveConfig('biometric', biometricForm)" :disabled="saving === 'biometric'"
                  class="px-4 py-2 bg-[#365895] hover:bg-[#2b4170] text-white text-xs font-semibold rounded-xl shadow-xs transition-colors disabled:opacity-50 cursor-pointer">
            {{ saving === 'biometric' ? 'Saving...' : $t('integrations.saveConfig') }}
          </button>
          <button @click="testConnection('biometric')" :disabled="testing === 'biometric'"
                  class="px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold rounded-xl shadow-xs transition-colors disabled:opacity-50 cursor-pointer">
            {{ testing === 'biometric' ? '⏳ Validating Gateway...' : 'فحص الاتصال / Validate Gateway' }}
          </button>
        </div>
      </div>

      <!-- 3. Additional Custom External Systems -->
      <div v-for="custom in customIntegrations" :key="custom.id" class="bg-white rounded-2xl shadow-xs border border-slate-200/80 p-6 transition-all hover:shadow-md">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-4">
          <div class="flex items-center gap-3">
            <div class="w-10 h-10 bg-slate-100 rounded-xl flex items-center justify-center text-xl">
              🌐
            </div>
            <div>
              <h2 class="font-semibold text-slate-900 text-base">{{ custom.label }}</h2>
              <p class="text-xs text-slate-400">Provider: {{ custom.provider }}</p>
            </div>
          </div>
          <div class="flex items-center gap-2">
            <span :class="statusBadgeClass(custom.status)" class="text-xs font-semibold px-2.5 py-0.5 rounded-full uppercase">
              {{ custom.status }}
            </span>
            <button @click="deleteIntegration(custom.provider)" class="text-xs text-rose-500 hover:underline cursor-pointer">
              حذف / Delete
            </button>
          </div>
        </div>
        <div class="bg-slate-50 p-3 rounded-xl text-xs font-mono text-slate-600 mb-3 overflow-x-auto">
          {{ JSON.stringify(custom.config_json, null, 2) }}
        </div>
        <button @click="testConnection(custom.provider)" class="px-3 py-1.5 bg-slate-800 text-white text-xs font-semibold rounded-lg hover:bg-slate-900 cursor-pointer">
          Test Connection Handshake
        </button>
      </div>

    </div>

    <!-- Modal: Add New External System -->
    <div v-if="showAddModal" class="fixed inset-0 bg-slate-900/50 backdrop-blur-xs flex items-center justify-center z-50 p-4">
      <div class="bg-white rounded-2xl w-full max-w-md shadow-xl border border-slate-200 p-6 space-y-4">
        <div class="flex items-center justify-between border-b border-slate-100 pb-3">
          <h3 class="font-bold text-slate-900 text-base">إضافة نظام خارجي جديد / Add External System</h3>
          <button @click="showAddModal = false" class="text-slate-400 hover:text-slate-600 cursor-pointer">✕</button>
        </div>
        <form @submit.prevent="submitAddIntegration" class="space-y-3.5">
          <div>
            <label class="block text-xs font-bold text-slate-700 mb-1">System Label (اسم النظام)</label>
            <input v-model="newSys.label" required type="text" placeholder="e.g. Oracle ERP / Zapier / Slack"
                   class="w-full px-3 py-2 border border-slate-300 rounded-xl text-sm focus:ring-2 focus:ring-[#365895] outline-hidden" />
          </div>
          <div>
            <label class="block text-xs font-bold text-slate-700 mb-1">Provider Slug (المعرّف)</label>
            <input v-model="newSys.provider" required type="text" placeholder="e.g. oracle_fin"
                   class="w-full px-3 py-2 border border-slate-300 rounded-xl text-sm focus:ring-2 focus:ring-[#365895] font-mono outline-hidden" />
          </div>
          <div>
            <label class="block text-xs font-bold text-slate-700 mb-1">API Endpoint / Webhook URL</label>
            <input v-model="newSys.endpoint" required type="url" placeholder="https://api.system.com/webhook"
                   class="w-full px-3 py-2 border border-slate-300 rounded-xl text-sm focus:ring-2 focus:ring-[#365895] outline-hidden" />
          </div>
          <div class="flex items-center justify-end gap-2 pt-2">
            <button type="button" @click="showAddModal = false" class="px-4 py-2 border border-slate-300 rounded-xl text-xs font-semibold text-slate-600">Cancel</button>
            <button type="submit" class="px-4 py-2 bg-[#365895] text-white rounded-xl text-xs font-semibold hover:bg-blue-800">Add Integration</button>
          </div>
        </form>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, reactive, computed, onMounted } from 'vue'
import apiClient from '@/services/api'
import { useToast } from '@/composables/useToast'

const { showSuccess, showError, showInfo } = useToast()

const loading = ref(true)
const saving = ref(null)
const testing = ref(null)
const generatingKey = ref(false)
const scanningLan = ref(false)
const lanScanIp = ref('192.168.1.201')
const lanScanResult = ref(null)
const showAddModal = ref(false)

const allIntegrations = ref([])
const odoo = ref(null)
const biometric = ref(null)

const odooForm = reactive({
  api_url: '',
  database_name: '',
  api_key: '',
  api_secret: '',
})

const biometricForm = reactive({
  provider_name: 'ZKTeco',
  product_key: '',
  device_ip: '192.168.1.201',
  device_port: 4370,
  api_token: '',
  webhook_url: '/api/v1/integrations/biometric/sync',
})

const newSys = reactive({
  label: '',
  provider: '',
  endpoint: '',
})

const webhookUrl = computed(() => {
  const origin = window.location.origin.replace(':3000', ':8000')
  return `${origin}/api/v1/integrations/biometric/sync`
})

const customIntegrations = computed(() => {
  return allIntegrations.value.filter(i => i.provider !== 'odoo' && i.provider !== 'biometric')
})

function statusBadgeClass(status) {
  const map = {
    active: 'bg-emerald-100 text-emerald-800 border border-emerald-200',
    inactive: 'bg-slate-100 text-slate-600 border border-slate-200',
    error: 'bg-rose-100 text-rose-800 border border-rose-200',
  }
  return map[status] ?? map.inactive
}

function formatDate(dateStr) {
  if (!dateStr) return '—'
  return new Date(dateStr).toLocaleString()
}

async function loadIntegrations() {
  try {
    const res = await apiClient.get('/integrations')
    allIntegrations.value = res.data.data ?? []
    odoo.value = allIntegrations.value.find(i => i.provider === 'odoo') ?? null
    biometric.value = allIntegrations.value.find(i => i.provider === 'biometric') ?? null

    if (odoo.value?.config_json) {
      Object.assign(odooForm, odoo.value.config_json)
    }
    if (biometric.value?.config_json) {
      Object.assign(biometricForm, biometric.value.config_json)
    }
  } catch (e) {
    showError('Failed to load integrations configuration.')
  } finally {
    loading.value = false
  }
}

async function saveConfig(provider, formData) {
  saving.value = provider
  try {
    const res = await apiClient.put(`/integrations/${provider}`, { config_json: formData })
    showSuccess('Integration updated successfully.')
    if (provider === 'odoo') odoo.value = res.data.data
    if (provider === 'biometric') biometric.value = res.data.data
  } catch (e) {
    showError(e.response?.data?.message || 'Failed to save configuration.')
  } finally {
    saving.value = null
  }
}

async function testConnection(provider) {
  testing.value = provider
  try {
    const res = await apiClient.post('/integrations/test', { provider })
    if (res.data.success) {
      showSuccess(res.data.message)
    } else {
      showError(res.data.message)
    }
    await loadIntegrations()
  } catch (e) {
    showError(e.response?.data?.message || 'Connection test failed.')
  } finally {
    testing.value = null
  }
}

async function testLanDevice() {
  if (!lanScanIp.value) return
  scanningLan.value = true
  lanScanResult.value = null
  try {
    const res = await apiClient.post('/integrations/discover-lan', { target_ip: lanScanIp.value, port: 4370 })
    lanScanResult.value = res.data
    if (res.data.is_online) {
      showSuccess(`Device online at ${lanScanIp.value}:4370`)
    } else {
      showInfo(`Tested ${lanScanIp.value}:4370 (Device in standby / verify IP on same network)`)
    }
  } catch (e) {
    showError('Failed to scan local device.')
  } finally {
    scanningLan.value = false
  }
}

function applyLanDeviceToConfig() {
  if (lanScanResult.value) {
    biometricForm.device_ip = lanScanResult.value.target_ip
    biometricForm.device_port = lanScanResult.value.port
    saveConfig('biometric', biometricForm)
  }
}

async function generateProductKey() {
  generatingKey.value = true
  try {
    const res = await apiClient.post('/integrations/generate-key')
    biometricForm.product_key = res.data.key
    showSuccess('New Product Key generated. Remember to Save!')
  } catch (e) {
    showError('Failed to generate Product Key.')
  } finally {
    generatingKey.value = false
  }
}

async function submitAddIntegration() {
  try {
    await apiClient.post('/integrations', {
      label: newSys.label,
      provider: newSys.provider,
      config_json: { endpoint: newSys.endpoint },
      status: 'active'
    })
    showSuccess('New integration added.')
    showAddModal.value = false
    newSys.label = ''
    newSys.provider = ''
    newSys.endpoint = ''
    await loadIntegrations()
  } catch (e) {
    showError(e.response?.data?.message || 'Failed to add integration.')
  }
}

async function deleteIntegration(provider) {
  if (!confirm(`Are you sure you want to delete ${provider}?`)) return
  try {
    await apiClient.delete(`/integrations/${provider}`)
    showSuccess('Integration deleted.')
    await loadIntegrations()
  } catch (e) {
    showError('Failed to delete integration.')
  }
}

function copyToClipboard(val) {
  if (!val) return
  navigator.clipboard.writeText(val)
  showSuccess('Copied to clipboard!')
}

onMounted(() => {
  loadIntegrations()
})
</script>
