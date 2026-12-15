<template>
  <div class="min-h-screen bg-slate-950 flex items-center justify-center p-4" dir="rtl">
    <div class="w-full max-w-md bg-slate-900 border border-slate-800 rounded-2xl shadow-2xl p-8 space-y-6">
      <div class="text-center space-y-2">
        <div class="w-14 h-14 mx-auto rounded-2xl bg-[#365895]/20 border border-[#365895]/40 flex items-center justify-center text-blue-400">
          <ShieldAlert class="w-7 h-7" />
        </div>
        <h1 class="text-xl font-black text-white tracking-tight">بوابة التحكم السيادي</h1>
        <p class="text-xs text-slate-400">دخول حصري ومعزول لمدير النظام الأعلى (Super Admin)</p>
      </div>

      <div v-if="errorMsg" class="p-3 rounded-xl bg-red-500/10 border border-red-500/30 text-red-400 text-xs font-semibold text-center">
        {{ errorMsg }}
      </div>

      <form @submit.prevent="handleSubmit" class="space-y-4">
        <div>
          <label class="block text-xs font-bold text-slate-300 mb-1.5">المعرف / البريد الإلكتروني</label>
          <input
            v-model="identifier"
            type="text"
            required
            autocomplete="username"
            placeholder="super@thebridgeco.com"
            class="w-full px-3.5 py-2.5 rounded-xl bg-slate-950 border border-slate-800 text-slate-100 text-sm focus:outline-none focus:border-blue-500"
          />
        </div>

        <div>
          <label class="block text-xs font-bold text-slate-300 mb-1.5">كلمة المرور</label>
          <input
            v-model="password"
            type="password"
            required
            autocomplete="current-password"
            placeholder="••••••••••••"
            class="w-full px-3.5 py-2.5 rounded-xl bg-slate-950 border border-slate-800 text-slate-100 text-sm focus:outline-none focus:border-blue-500"
          />
        </div>

        <button
          type="submit"
          :disabled="authStore.loading"
          class="w-full py-2.5 rounded-xl bg-[#365895] hover:bg-[#2b406e] text-white text-sm font-bold transition disabled:opacity-50 cursor-pointer"
        >
          {{ authStore.loading ? 'جاري التحقق الأمني...' : 'دخول مركز التحكم' }}
        </button>
      </form>
    </div>
  </div>
</template>

<script setup>
import { ref } from 'vue'
import { ShieldAlert } from 'lucide-vue-next'
import { useAuthStore } from '@/stores/auth'

const authStore = useAuthStore()
const identifier = ref('')
const password = ref('')
const errorMsg = ref('')

const handleSubmit = async () => {
  errorMsg.value = ''
  const res = await authStore.superAdminLogin(identifier.value, password.value)
  if (!res.success) {
    errorMsg.value = res.message
  }
}
</script>
