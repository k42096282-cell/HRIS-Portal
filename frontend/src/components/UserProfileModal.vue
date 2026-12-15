<template>
  <div class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs flex items-center justify-center z-[100] p-4" @click.self="$emit('close')">
    <div class="bg-white rounded-3xl w-full max-w-lg shadow-2xl border border-slate-200 overflow-hidden flex flex-col max-h-[90vh]">
      <!-- Header Banner -->
      <div class="h-24 bg-gradient-to-r from-[#365895] via-blue-600 to-indigo-700 relative p-4 flex justify-between items-start">
        <span class="px-3 py-1 rounded-full bg-white/20 text-white text-[11px] font-bold backdrop-blur-xs">
          الملف الشخصي والبيانات الذاتية
        </span>
        <button @click="$emit('close')" class="p-1.5 bg-white/20 hover:bg-white/30 rounded-xl text-white transition cursor-pointer">
          <X class="w-4 h-4" />
        </button>
      </div>

      <!-- Avatar & Basic Identity -->
      <div class="px-6 -mt-12 flex items-end gap-4 pb-3 border-b border-slate-100">
        <div class="w-20 h-20 rounded-2xl bg-gradient-to-tr from-[#365895] to-blue-500 border-4 border-white text-white flex items-center justify-center text-2xl font-black shadow-lg">
          {{ initials }}
        </div>
        <div class="flex-1 pb-1">
          <h2 class="text-lg font-bold text-slate-900 leading-tight">{{ user?.name }}</h2>
          <p class="text-xs text-slate-500 font-medium">{{ user?.position?.title || user?.role?.name }} &bull; <span class="font-mono font-bold text-slate-700">{{ user?.employee_id }}</span></p>
        </div>
      </div>

      <!-- Navigation Tabs inside Profile Modal -->
      <div class="flex border-b border-slate-200 bg-slate-50/80 px-6 gap-4 text-xs font-bold text-slate-600">
        <button
          @click="activeTab = 'info'"
          :class="activeTab === 'info' ? 'border-b-2 border-[#365895] text-[#365895] py-3' : 'py-3 hover:text-slate-900'"
          class="cursor-pointer transition"
        >
          البيانات الشخصية والاتصال
        </button>
        <button
          @click="activeTab = 'emergency'"
          :class="activeTab === 'emergency' ? 'border-b-2 border-[#365895] text-[#365895] py-3' : 'py-3 hover:text-slate-900'"
          class="cursor-pointer transition"
        >
          جهة اتصال الطوارئ
        </button>
        <button
          @click="activeTab = 'security'"
          :class="activeTab === 'security' ? 'border-b-2 border-[#365895] text-[#365895] py-3' : 'py-3 hover:text-slate-900'"
          class="cursor-pointer transition"
        >
          تغيير كلمة المرور
        </button>
      </div>

      <!-- Tab Content Area -->
      <div class="p-6 overflow-y-auto space-y-4 flex-1 text-xs">
        
        <!-- Tab 1: Info & Contact Edit -->
        <div v-if="activeTab === 'info'" class="space-y-4">
          <div class="grid grid-cols-2 gap-3 bg-slate-50 p-3.5 rounded-2xl border border-slate-200/80">
            <div>
              <span class="text-slate-400 block text-[10px] font-bold">اسم المستخدم (Username)</span>
              <strong class="text-slate-800 font-mono">{{ user?.username || user?.employee_id }}</strong>
            </div>
            <div>
              <span class="text-slate-400 block text-[10px] font-bold">الشركة التابعة</span>
              <strong class="text-[#365895]">{{ user?.company?.name || 'The Bridge Co.' }}</strong>
            </div>
          </div>

          <div>
            <label class="block font-bold text-slate-700 mb-1">رقم الهاتف الجوال</label>
            <input
              v-model="editForm.phone"
              type="text"
              placeholder="+963 9XX XXX XXX"
              class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 font-mono text-xs focus:ring-2 focus:ring-[#365895]"
            />
          </div>

          <div>
            <label class="block font-bold text-slate-700 mb-1">العنوان ومكان السكن الحالي</label>
            <input
              v-model="editForm.address"
              type="text"
              placeholder="دمشق - المزة / ريف دمشق..."
              class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-xs focus:ring-2 focus:ring-[#365895]"
            />
          </div>
        </div>

        <!-- Tab 2: Emergency Contact -->
        <div v-else-if="activeTab === 'emergency'" class="space-y-4">
          <div class="p-3 bg-amber-50 rounded-2xl border border-amber-200 text-amber-900 leading-relaxed text-[11px]">
            ⚠️ يُرجى تسجيل بيانات شخص يمكن للشركة والخدمات الطبية التواصل معه فوراً في الحالات الطارئة.
          </div>

          <div>
            <label class="block font-bold text-slate-700 mb-1">اسم الشخص المسؤول في الطوارئ *</label>
            <input
              v-model="editForm.emergency_contact.name"
              type="text"
              placeholder="الاسم الثلاثي"
              class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-xs focus:ring-2 focus:ring-[#365895]"
            />
          </div>

          <div class="grid grid-cols-2 gap-3">
            <div>
              <label class="block font-bold text-slate-700 mb-1">صلة القرابة</label>
              <input
                v-model="editForm.emergency_contact.relationship"
                type="text"
                placeholder="أب / أم / زوجة / أخ"
                class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-xs focus:ring-2 focus:ring-[#365895]"
              />
            </div>
            <div>
              <label class="block font-bold text-slate-700 mb-1">رقم هاتف الطوارئ</label>
              <input
                v-model="editForm.emergency_contact.phone"
                type="text"
                placeholder="+963..."
                class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 font-mono text-xs focus:ring-2 focus:ring-[#365895]"
              />
            </div>
          </div>
        </div>

        <!-- Tab 3: Security & Password Change -->
        <div v-else-if="activeTab === 'security'" class="space-y-4">
          <div>
            <label class="block font-bold text-slate-700 mb-1">كلمة المرور الجديدة *</label>
            <input
              v-model="securityForm.password"
              type="password"
              placeholder="على الأقل 8 أحرف وأرقام"
              class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-xs focus:ring-2 focus:ring-[#365895]"
            />
          </div>

          <div>
            <label class="block font-bold text-slate-700 mb-1">تأكيد كلمة المرور الجديدة *</label>
            <input
              v-model="securityForm.password_confirmation"
              type="password"
              placeholder="أعد إدخال كلمة المرور"
              class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-xs focus:ring-2 focus:ring-[#365895]"
            />
          </div>
        </div>

      </div>

      <!-- Modal Footer -->
      <div class="p-4 bg-slate-50 border-t border-slate-200 flex items-center justify-between gap-3">
        <button
          @click="logout"
          class="px-4 py-2 rounded-xl text-rose-600 hover:bg-rose-50 font-bold text-xs flex items-center gap-1.5 transition cursor-pointer"
        >
          <LogOut class="w-4 h-4" />
          <span>تسجيل الخروج</span>
        </button>

        <div class="flex items-center gap-2">
          <button
            @click="$emit('close')"
            class="px-4 py-2 rounded-xl border border-slate-300 text-slate-700 font-bold text-xs hover:bg-white cursor-pointer"
          >
            إلغاء
          </button>
          <button
            @click="saveChanges"
            :disabled="saving"
            class="px-5 py-2 rounded-xl bg-[#365895] hover:bg-blue-800 text-white font-bold text-xs shadow-xs transition flex items-center gap-1.5 cursor-pointer disabled:opacity-50"
          >
            <Check class="w-4 h-4" />
            <span>{{ saving ? 'جاري الحفظ...' : 'حفظ التعديلات' }}</span>
          </button>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, reactive, computed } from 'vue'
import { useRouter } from 'vue-router'
import { useAuthStore } from '@/stores/auth'
import { useToast } from '@/composables/useToast'
import apiClient from '@/services/api'
import { X, LogOut, Check } from 'lucide-vue-next'

const emit = defineEmits(['close'])

const authStore = useAuthStore()
const router = useRouter()
const { showSuccess, showError } = useToast()

const user = computed(() => authStore.user)
const activeTab = ref('info')
const saving = ref(false)

const editForm = reactive({
  phone: user.value?.phone || '',
  address: user.value?.address || '',
  emergency_contact: {
    name: user.value?.emergency_contact?.name || '',
    relationship: user.value?.emergency_contact?.relationship || '',
    phone: user.value?.emergency_contact?.phone || '',
  }
})

const securityForm = reactive({
  password: '',
  password_confirmation: '',
})

const initials = computed(() => {
  const name = user.value?.name || ''
  return name.split(' ').slice(0, 2).map(n => n.charAt(0).toUpperCase()).join('')
})

const saveChanges = async () => {
  saving.value = true
  try {
    const payload = {
      phone: editForm.phone,
      address: editForm.address,
      emergency_contact: editForm.emergency_contact,
    }

    if (activeTab.value === 'security' && securityForm.password) {
      if (securityForm.password !== securityForm.password_confirmation) {
        showError('كلمات المرور غير متطابقة!')
        saving.value = false
        return
      }
      payload.password = securityForm.password
      payload.password_confirmation = securityForm.password_confirmation
    }

    const res = await apiClient.put('/profile', payload)
    authStore.user = res.data.user
    showSuccess('تم حفظ وتحديث بيانات الملف الشخصي بنجاح!')
    emit('close')
  } catch (err) {
    showError(err.response?.data?.message || 'تعذر تحديث الملف الشخصي.')
  } finally {
    saving.value = false
  }
}

const logout = async () => {
  await authStore.logout()
  router.push('/login')
}
</script>
