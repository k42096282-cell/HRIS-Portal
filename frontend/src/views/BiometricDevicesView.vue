<template>
  <div class="space-y-6">
    <!-- Header -->
    <div class="bg-white rounded-3xl border border-slate-200/80 shadow-xs p-6 flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
      <div class="flex items-center gap-3.5">
        <div class="w-12 h-12 rounded-2xl bg-[#365895] text-white flex items-center justify-center shadow-xs">
          <Fingerprint class="w-6 h-6" />
        </div>
        <div>
          <h1 class="text-xl font-bold text-slate-900">أجهزة البصامة الإلكترونية (ZKTeco ADMS)</h1>
          <p class="text-xs text-slate-500 mt-1">
            تسجيل الأرقام التسلسلية (Serial Numbers) المصرح لها حصرياً بإرسال البصمات للبورتال — لوحة السوبر أدمن فقط.
          </p>
        </div>
      </div>

      <button
        @click="openModal()"
        class="px-4 py-2.5 bg-[#365895] hover:bg-[#2b406e] text-white text-xs font-bold rounded-xl shadow-xs transition cursor-pointer flex items-center gap-1.5"
      >
        <Plus class="w-4 h-4" />
        <span>إضافة جهاز بصامة</span>
      </button>
    </div>

    <!-- Setup Guide -->
    <div class="bg-blue-50/70 border border-blue-200/80 rounded-2xl p-4 text-xs text-slate-700 space-y-1">
      <p class="font-bold text-[#365895]">كيف تحصل على الرقم التسلسلي (Serial Number) من جهاز ZKTeco UA300 Pro؟</p>
      <p>من شاشة الجهاز: <strong>Menu → System Info → Device Info → Serial Number</strong> (أو من الملصق خلف الجهاز).</p>
      <p>إعداد الربط على الجهاز: <strong>Menu → Comm. → Cloud Server Setting</strong> → <code>Mode: ADMS</code> | <code>Port: 80</code> | <code>Server Address:</code> دومين أو IP السيرفر.</p>
    </div>

    <!-- Devices Table -->
    <div class="bg-white rounded-3xl border border-slate-200/80 shadow-xs overflow-hidden">
      <div class="overflow-x-auto">
        <table class="w-full text-start text-xs">
          <thead class="bg-slate-50 border-b border-slate-200 text-slate-500 font-bold">
            <tr>
              <th class="p-3.5 text-start">الاسم</th>
              <th class="p-3.5 text-start">الرقم التسلسلي (SN)</th>
              <th class="p-3.5 text-start">الموقع / المكتب</th>
              <th class="p-3.5 text-center">الحالة</th>
              <th class="p-3.5 text-center">آخر اتصال</th>
              <th class="p-3.5 text-center">عدد البصمات</th>
              <th class="p-3.5 text-end">إجراءات</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-100">
            <tr v-if="!loading && !devices.length">
              <td colspan="7" class="p-10 text-center text-slate-400">
                لا توجد أجهزة بصامة مسجلة بعد. أي جهاز غير مسجل هنا سيتم رفض بصماته تلقائياً.
              </td>
            </tr>
            <tr v-for="d in devices" :key="d.id" class="hover:bg-slate-50/70">
              <td class="p-3.5 font-bold text-slate-800">{{ d.name }}</td>
              <td class="p-3.5 font-mono font-bold text-[#365895]">{{ d.serial_number }}</td>
              <td class="p-3.5 text-slate-600">{{ d.location || '-' }}</td>
              <td class="p-3.5 text-center">
                <button
                  @click="toggleActive(d)"
                  class="px-2.5 py-0.5 rounded-full text-[10px] font-bold cursor-pointer"
                  :class="d.is_active ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-rose-50 text-rose-700 border border-rose-200'"
                >
                  {{ d.is_active ? 'مفعّل' : 'موقوف' }}
                </button>
              </td>
              <td class="p-3.5 text-center font-mono text-[11px] text-slate-500">
                {{ d.last_seen_at ? new Date(d.last_seen_at).toLocaleString('en-GB') : 'لم يتصل بعد' }}
                <div v-if="d.last_ip" class="text-[10px] text-slate-400">{{ d.last_ip }}</div>
              </td>
              <td class="p-3.5 text-center font-mono font-bold text-slate-700">{{ d.raw_logs_count ?? 0 }}</td>
              <td class="p-3.5 text-end whitespace-nowrap space-x-2 space-x-reverse">
                <button @click="openModal(d)" class="text-[#365895] hover:underline font-bold cursor-pointer">تعديل</button>
                <button @click="removeDevice(d)" class="text-rose-600 hover:underline font-bold cursor-pointer">حذف</button>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>

    <!-- Add / Edit Modal -->
    <div v-if="showModal" class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4">
      <div class="bg-white rounded-3xl max-w-md w-full shadow-2xl border border-slate-200 overflow-hidden">
        <div class="p-5 bg-[#365895] text-white flex justify-between items-center">
          <h3 class="font-bold text-sm">{{ editingId ? 'تعديل جهاز بصامة' : 'إضافة جهاز بصامة جديد' }}</h3>
          <button @click="showModal = false" class="text-white/80 hover:text-white text-xl font-bold cursor-pointer">&times;</button>
        </div>

        <form @submit.prevent="saveDevice" class="p-6 space-y-4 text-xs">
          <div>
            <label class="block font-bold text-slate-700 mb-1">اسم الجهاز *</label>
            <input v-model="form.name" required placeholder="مثال: بصامة المكتب الرئيسي" class="w-full rounded-xl border border-slate-300 px-3 py-2" />
          </div>
          <div>
            <label class="block font-bold text-slate-700 mb-1">الرقم التسلسلي (Serial Number) *</label>
            <input v-model="form.serial_number" required placeholder="مثال: CKPG214560123" class="w-full rounded-xl border border-slate-300 px-3 py-2 font-mono" />
          </div>
          <div>
            <label class="block font-bold text-slate-700 mb-1">الموقع / الفرع</label>
            <input v-model="form.location" placeholder="مثال: دمشق - المكتب 1" class="w-full rounded-xl border border-slate-300 px-3 py-2" />
          </div>
          <label class="flex items-center gap-2 font-bold text-slate-700 cursor-pointer">
            <input v-model="form.is_active" type="checkbox" class="rounded border-slate-300" />
            <span>الجهاز مفعّل ومصرح له بإرسال البصمات</span>
          </label>

          <div class="pt-3 border-t border-slate-100 flex justify-end gap-2">
            <button type="button" @click="showModal = false" class="px-4 py-2 rounded-xl border border-slate-300 text-slate-700 font-bold cursor-pointer">إلغاء</button>
            <button type="submit" :disabled="saving" class="px-5 py-2 rounded-xl bg-[#365895] hover:bg-[#2b406e] text-white font-bold cursor-pointer disabled:opacity-50">
              {{ saving ? 'جاري الحفظ...' : 'حفظ' }}
            </button>
          </div>
        </form>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, reactive, onMounted } from 'vue'
import apiClient from '@/services/api'
import { useToast } from '@/composables/useToast'
import { Fingerprint, Plus } from 'lucide-vue-next'

const { showSuccess, showError } = useToast()
const devices = ref([])
const loading = ref(false)
const saving = ref(false)
const showModal = ref(false)
const editingId = ref(null)

const form = reactive({
  name: '',
  serial_number: '',
  location: '',
  is_active: true,
})

const fetchDevices = async () => {
  loading.value = true
  try {
    const res = await apiClient.get('/admin/biometric-devices')
    devices.value = res.data.data || []
  } catch (err) {
    showError('فشل تحميل أجهزة البصامة.')
  } finally {
    loading.value = false
  }
}

const openModal = (d = null) => {
  editingId.value = d?.id || null
  form.name = d?.name || ''
  form.serial_number = d?.serial_number || ''
  form.location = d?.location || ''
  form.is_active = d ? Boolean(d.is_active) : true
  showModal.value = true
}

const saveDevice = async () => {
  saving.value = true
  try {
    if (editingId.value) {
      await apiClient.patch(`/admin/biometric-devices/${editingId.value}`, form)
      showSuccess('تم تحديث بيانات الجهاز بنجاح.')
    } else {
      await apiClient.post('/admin/biometric-devices', form)
      showSuccess('تم تسجيل جهاز البصامة بنجاح.')
    }
    showModal.value = false
    fetchDevices()
  } catch (err) {
    showError(err.response?.data?.message || 'فشل حفظ الجهاز (تأكد أن الرقم التسلسلي غير مكرر).')
  } finally {
    saving.value = false
  }
}

const toggleActive = async (d) => {
  try {
    await apiClient.patch(`/admin/biometric-devices/${d.id}`, { is_active: !d.is_active })
    d.is_active = !d.is_active
    showSuccess(d.is_active ? 'تم تفعيل الجهاز.' : 'تم إيقاف الجهاز.')
  } catch (err) {
    showError('فشل تغيير حالة الجهاز.')
  }
}

const removeDevice = async (d) => {
  if (!confirm(`هل أنت متأكد من حذف الجهاز "${d.name}" (${d.serial_number})؟`)) return
  try {
    await apiClient.delete(`/admin/biometric-devices/${d.id}`)
    devices.value = devices.value.filter(x => x.id !== d.id)
    showSuccess('تم حذف الجهاز بنجاح.')
  } catch (err) {
    showError('فشل حذف الجهاز.')
  }
}

onMounted(() => fetchDevices())
</script>
