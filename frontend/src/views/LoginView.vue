<template>
  <div class="min-h-screen bg-[#F8FAFC] flex flex-col justify-center py-12 sm:px-6 lg:px-8">
    <!-- Header Language Switcher -->
    <div class="absolute top-6 end-6">
      <button
        @click="appStore.toggleLocale()"
        class="inline-flex items-center gap-2 px-3 py-1.5 rounded-lg border border-gray-200 bg-white text-sm font-semibold text-gray-700 hover:bg-gray-50 shadow-xs transition cursor-pointer"
      >
        <span class="text-base">🌐</span>
        <span>{{ $t('common.languageToggle') }}</span>
      </button>
    </div>

    <div class="sm:mx-auto sm:w-full sm:max-w-md text-center">
      <div class="flex flex-col items-center justify-center mb-6">
        <div class="w-72 sm:w-80 h-20 sm:h-24 flex items-center justify-center transition-transform hover:scale-105">
          <img src="/the-bridge-logo.svg" alt="The Bridge Co." class="w-full h-full object-contain filter drop-shadow-xs" />
        </div>
      </div>
      <div v-if="isSuperAdminRoute" class="mb-2">
        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-black tracking-wider uppercase bg-rose-100 text-rose-800 border border-rose-300">
          🔒 منصة الحوكمة السيادية / Super Admin Isolated Portal
        </span>
      </div>
      <h2 class="text-2xl font-bold tracking-tight text-[#1E293B]">
        {{ isSuperAdminRoute ? 'تسجيل دخول السوبر أدمن' : $t('auth.loginTitle') }}
      </h2>
      <p class="mt-2 text-sm text-gray-600">
        {{ isSuperAdminRoute ? 'بوابة الإدارة المركزية وحوكمة النظام المعزولة' : $t('auth.loginSubtitle') }}
      </p>
    </div>

    <div class="mt-8 sm:mx-auto sm:w-full sm:max-w-md px-4 sm:px-0">
      <div class="bg-white/90 backdrop-blur-md py-8 px-6 shadow-sm border border-slate-200/80 rounded-2xl sm:px-10">
        
        <!-- Error Banner -->
        <div v-if="authStore.error" class="mb-5 p-4 rounded-xl bg-red-50 border border-red-200 text-red-700 text-sm flex items-start gap-3">
          <span class="text-lg">⚠️</span>
          <div class="flex-1">{{ authStore.error }}</div>
        </div>

        <form class="space-y-6" @submit.prevent="handleLogin">
          <div>
            <label class="block text-sm font-semibold text-gray-700 mb-1">
              {{ $t('auth.identifierLabel') }}
            </label>
            <input
              v-model="identifier"
              type="text"
              required
              :placeholder="$t('auth.identifierPlaceholder')"
              class="w-full px-3.5 py-2.5 rounded-xl border border-gray-300 text-sm focus:outline-none focus:ring-2 focus:ring-[#365895] focus:border-transparent transition bg-gray-50/50"
            />
          </div>

          <div>
            <label class="block text-sm font-semibold text-gray-700 mb-1">
              {{ $t('auth.passwordLabel') }}
            </label>
            <input
              v-model="password"
              type="password"
              required
              :placeholder="$t('auth.passwordPlaceholder')"
              class="w-full px-3.5 py-2.5 rounded-xl border border-gray-300 text-sm focus:outline-none focus:ring-2 focus:ring-[#365895] focus:border-transparent transition bg-gray-50/50"
            />
          </div>

          <div class="flex items-center justify-between">
            <div class="flex items-center">
              <input
                id="remember-me"
                type="checkbox"
                class="h-4 w-4 rounded border-gray-300 text-[#365895] focus:ring-[#365895]"
              />
              <label for="remember-me" class="ms-2 block text-sm text-gray-700">
                {{ $t('auth.rememberMe') }}
              </label>
            </div>
            <div>
              <button
                type="button"
                @click="openForgotPassword"
                class="text-sm font-semibold text-[#365895] hover:underline cursor-pointer"
              >
                {{ $t('forgotPassword.link') }}
              </button>
            </div>
          </div>

          <div>
            <button
              type="submit"
              :disabled="authStore.loading"
              class="w-full flex justify-center py-2.5 px-4 border border-transparent rounded-xl shadow-sm text-sm font-semibold text-white bg-[#365895] hover:bg-[#365895]/90 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-[#365895] disabled:opacity-50 transition cursor-pointer"
            >
              <span v-if="authStore.loading">{{ $t('auth.signingIn') }}</span>
              <span v-else>{{ $t('auth.signInBtn') }}</span>
            </button>
          </div>
        </form>

        <!-- Official Command Center Credentials -->
        <div class="mt-6 pt-6 border-t border-gray-100">
          <p class="text-xs font-semibold text-gray-500 uppercase tracking-wider mb-2">Command Center Credentials:</p>
          <div class="space-y-1 text-xs text-gray-600">
            <div @click="fillCreds('super@thebridgeco.com', 'TheBridgeCo.1122')" class="cursor-pointer hover:text-[#365895] hover:underline p-1.5 rounded-lg bg-blue-50/50 border border-blue-100">
              👑 <strong>Master Super Admin</strong>: super@thebridgeco.com / TheBridgeCo.1122
            </div>
            <div @click="fillCreds('sarah.hr@thebridgeholding.com', 'Secret123!')" class="cursor-pointer hover:text-[#365895] hover:underline p-1">
              • <strong>HR Admin</strong>: sarah.hr@thebridgeholding.com (TBH-0100)
            </div>
            <div @click="fillCreds('TBL-0205', 'Secret123!')" class="cursor-pointer hover:text-[#365895] hover:underline p-1">
              • <strong>Employee (SYP)</strong>: TBL-0205 / Secret123!
            </div>
          </div>
        </div>

      </div>
    </div>

    <!-- Forgot Password OTP Modal -->
    <div v-if="showForgotPassword" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 backdrop-blur-xs p-4">
      <div class="bg-white rounded-2xl shadow-xl border border-slate-200 max-w-md w-full p-6 relative">
        <button
          @click="closeForgotPassword"
          type="button"
          class="absolute top-4 end-4 text-slate-400 hover:text-slate-600 cursor-pointer"
        >
          ✕
        </button>

        <!-- Modal Header -->
        <div class="text-center mb-6">
          <div class="w-12 h-12 bg-blue-50 text-[#365895] rounded-2xl flex items-center justify-center mx-auto mb-3 text-2xl">
            🔑
          </div>
          <h3 class="text-lg font-bold text-slate-900">
            {{ fpStep === 1 ? $t('forgotPassword.title') : $t('forgotPassword.step2Title') }}
          </h3>
          <p class="text-xs text-slate-500 mt-1">
            {{ fpStep === 1 ? $t('forgotPassword.subtitle') : $t('forgotPassword.step2Subtitle') }}
          </p>
        </div>

        <!-- Success Screen -->
        <div v-if="fpSuccess" class="text-center py-4 space-y-4">
          <div class="text-4xl text-emerald-500">✓</div>
          <p class="text-sm text-emerald-700 font-semibold">{{ $t('forgotPassword.successMessage') }}</p>
          <button
            @click="closeForgotPassword"
            type="button"
            class="w-full py-2.5 px-4 rounded-xl bg-[#365895] text-white text-sm font-semibold hover:bg-[#365895]/90 cursor-pointer"
          >
            {{ $t('forgotPassword.backToLogin') }}
          </button>
        </div>

        <!-- Step 1: Request Admin Reset Form -->
        <form v-else-if="fpStep === 1" @submit.prevent="requestAdminReset" class="space-y-4">
          <div v-if="fpError" class="p-3 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 text-xs">
            {{ fpError }}
          </div>

          <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1">
              اسم المستخدم، البريد الإلكتروني، أو الرقم الوظيفي *
            </label>
            <input
              v-model="fpEmail"
              type="text"
              required
              placeholder="مثال: TBH-0100 أو username أو البريد"
              class="w-full px-3 py-2 rounded-xl border border-slate-300 text-sm focus:ring-2 focus:ring-[#365895] focus:border-transparent"
            />
          </div>

          <div class="p-3 bg-blue-50 border border-blue-200 rounded-xl text-xs text-[#365895] leading-relaxed">
            ℹ️ <strong>ملاحظة الأمان:</strong> بالضغط على الزر أدناه، سيتم إرسال إشعار فوري مباشر إلى لوحة تحكم السوبر أدمن (Super Admin) لطلب إعادة تعيين وتوليد كلمة مرور مؤقتة لحسابك والتواصل معك فورياً.
          </div>

          <button
            type="submit"
            :disabled="fpLoading"
            class="w-full py-2.5 px-4 rounded-xl bg-[#365895] text-white text-sm font-semibold hover:bg-[#365895]/90 disabled:opacity-50 cursor-pointer shadow-xs"
          >
            <span v-if="fpLoading">{{ $t('forgotPassword.sending') }}</span>
            <span v-else>إرسال طلب استعادة كلمة المرور للسوبر أدمن</span>
          </button>
        </form>

        <!-- Step 2: OTP + New Password Form -->
        <form v-else-if="fpStep === 2" @submit.prevent="resetWithOtp" class="space-y-4">
          <div v-if="fpError" class="p-3 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 text-xs">
            {{ fpError }}
          </div>

          <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1">
              {{ $t('forgotPassword.otpLabel') }}
            </label>
            <input
              v-model="fpOtp"
              type="text"
              maxlength="6"
              required
              :placeholder="$t('forgotPassword.otpPlaceholder')"
              class="w-full px-3 py-2 rounded-xl border border-slate-300 text-sm text-center font-mono tracking-widest text-lg font-bold focus:ring-2 focus:ring-[#365895]"
            />
          </div>

          <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1">
              {{ $t('forgotPassword.newPassword') }}
            </label>
            <input
              v-model="fpPassword"
              type="password"
              required
              class="w-full px-3 py-2 rounded-xl border border-slate-300 text-sm focus:ring-2 focus:ring-[#365895]"
            />
          </div>

          <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1">
              {{ $t('forgotPassword.confirmPassword') }}
            </label>
            <input
              v-model="fpConfirm"
              type="password"
              required
              class="w-full px-3 py-2 rounded-xl border border-slate-300 text-sm focus:ring-2 focus:ring-[#365895]"
            />
          </div>

          <button
            type="submit"
            :disabled="fpLoading"
            class="w-full py-2.5 px-4 rounded-xl bg-[#365895] text-white text-sm font-semibold hover:bg-[#365895]/90 disabled:opacity-50 cursor-pointer"
          >
            <span v-if="fpLoading">{{ $t('forgotPassword.resetting') }}</span>
            <span v-else>{{ $t('forgotPassword.resetBtn') }}</span>
          </button>
        </form>

      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, computed } from 'vue'
import { useRoute } from 'vue-router'
import { useAuthStore } from '@/stores/auth'
import { useAppStore } from '@/stores/app'
import BrandLogo from '@/components/BrandLogo.vue'
import apiClient from '@/services/api'

const authStore = useAuthStore()
const appStore = useAppStore()
const route = useRoute()

const isSuperAdminRoute = computed(() => route.path === '/admin/login' || route.meta?.isSuperAdminPortal)

const identifier = ref('')
const password = ref('')

const fillCreds = (id, pass) => {
  identifier.value = id
  password.value = pass
}

const handleLogin = async () => {
  if (!identifier.value || !password.value) return
  await authStore.login(identifier.value, password.value)
}

// Forgot Password Flow
const showForgotPassword = ref(false)
const fpStep = ref(1)
const fpEmail = ref('')
const fpOtp = ref('')
const fpPassword = ref('')
const fpConfirm = ref('')
const fpLoading = ref(false)
const fpError = ref('')
const fpSuccess = ref(false)
const fpDebugOtp = ref(null)

const openForgotPassword = () => {
  showForgotPassword.value = true
  fpStep.value = 1
  fpError.value = ''
  fpSuccess.value = false
  fpDebugOtp.value = null
}

const closeForgotPassword = () => {
  showForgotPassword.value = false
  fpStep.value = 1
  fpEmail.value = ''
  fpOtp.value = ''
  fpPassword.value = ''
  fpConfirm.value = ''
  fpError.value = ''
  fpSuccess.value = false
  fpDebugOtp.value = null
}

const requestAdminReset = async () => {
  fpLoading.value = true
  fpError.value = ''
  try {
    const res = await apiClient.post('/auth/request-admin-reset', { identifier: fpEmail.value })
    fpSuccess.value = true
  } catch (e) {
    fpError.value = e.response?.data?.message || 'تعذر إرسال الطلب للسوبر أدمن.'
  } finally {
    fpLoading.value = false
  }
}

const sendOtp = async () => {
  fpLoading.value = true
  fpError.value = ''
  try {
    const res = await apiClient.post('/auth/forgot-password', { email: fpEmail.value })
    if (res.data.debug_otp) {
      fpDebugOtp.value = res.data.debug_otp
      fpOtp.value = res.data.debug_otp // Autofill in dev mode
    }
    fpStep.value = 2
  } catch (e) {
    fpError.value = e.response?.data?.message || 'Failed to send OTP.'
  } finally {
    fpLoading.value = false
  }
}

const resetWithOtp = async () => {
  if (fpPassword.value !== fpConfirm.value) {
    fpError.value = 'Passwords do not match.'
    return
  }

  fpLoading.value = true
  fpError.value = ''
  try {
    await apiClient.post('/auth/reset-password-otp', {
      email: fpEmail.value,
      otp: fpOtp.value,
      password: fpPassword.value,
      password_confirmation: fpConfirm.value,
    })
    fpSuccess.value = true
  } catch (e) {
    fpError.value = e.response?.data?.message || 'Failed to reset password.'
  } finally {
    fpLoading.value = false
  }
}
</script>
