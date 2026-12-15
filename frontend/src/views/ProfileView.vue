<template>
  <div class="space-y-6 max-w-5xl mx-auto">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 bg-white p-6 rounded-2xl border border-gray-200/80 shadow-xs">
      <div>
        <h1 class="text-2xl font-bold text-gray-900 tracking-tight">{{ $t('profile.title') }}</h1>
        <p class="text-sm text-gray-500 mt-1">{{ $t('profile.subtitle') }}</p>
      </div>

      <!-- Action status -->
      <div v-if="successMsg" class="px-4 py-2 bg-emerald-50 border border-emerald-200 text-emerald-700 text-sm font-medium rounded-xl flex items-center gap-2">
        <span>✓</span> {{ successMsg }}
      </div>
    </div>

    <!-- Protected Notice Alert -->
    <div class="p-4 rounded-xl bg-amber-50/80 border border-amber-200/80 text-amber-800 text-sm flex items-start gap-3">
      <span class="text-lg">🔒</span>
      <div class="flex-1 font-medium">
        {{ $t('profile.lockedNotice') }}
      </div>
    </div>

    <form @submit.prevent="saveProfile" class="space-y-6">
      <!-- Section 1: Immutable / Protected Fields (Read-Only) -->
      <div class="bg-white p-6 rounded-2xl border border-gray-200/80 shadow-xs space-y-6">
        <div class="flex items-center justify-between border-b border-gray-100 pb-3">
          <h2 class="text-lg font-bold text-gray-900 flex items-center gap-2">
            <span>🏛️</span> {{ $t('profile.basicInfo') }}
          </h2>
          <span class="text-xs bg-gray-100 text-gray-600 px-2.5 py-1 rounded-full font-semibold">Policy Guarded</span>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
          <!-- Employee ID (Locked) -->
          <div>
            <label class="block text-xs font-bold uppercase tracking-wider text-gray-500 mb-1 flex items-center justify-between">
              <span>{{ $t('profile.employeeId') }}</span>
              <span class="text-xs text-amber-600">🔒 Locked</span>
            </label>
            <input
              type="text"
              :value="user?.employee_id"
              disabled
              class="w-full px-3.5 py-2 rounded-xl bg-gray-100/80 border border-gray-200 text-gray-700 text-sm font-semibold cursor-not-allowed select-none"
            />
          </div>

          <!-- Legal Full Name (Locked) -->
          <div>
            <label class="block text-xs font-bold uppercase tracking-wider text-gray-500 mb-1 flex items-center justify-between">
              <span>{{ $t('profile.fullName') }}</span>
              <span class="text-xs text-amber-600">🔒 Locked</span>
            </label>
            <input
              type="text"
              :value="user?.name"
              disabled
              class="w-full px-3.5 py-2 rounded-xl bg-gray-100/80 border border-gray-200 text-gray-700 text-sm font-semibold cursor-not-allowed select-none"
            />
          </div>

          <!-- Email (Locked) -->
          <div>
            <label class="block text-xs font-bold uppercase tracking-wider text-gray-500 mb-1 flex items-center justify-between">
              <span>{{ $t('profile.email') }}</span>
              <span class="text-xs text-amber-600">🔒 Locked</span>
            </label>
            <input
              type="text"
              :value="user?.email"
              disabled
              class="w-full px-3.5 py-2 rounded-xl bg-gray-100/80 border border-gray-200 text-gray-700 text-sm font-semibold cursor-not-allowed select-none"
            />
          </div>

          <!-- Company (Locked) -->
          <div>
            <label class="block text-xs font-bold uppercase tracking-wider text-gray-500 mb-1 flex items-center justify-between">
              <span>{{ $t('profile.company') }}</span>
              <span class="text-xs text-amber-600">🔒 Locked</span>
            </label>
            <input
              type="text"
              :value="user?.company?.name"
              disabled
              class="w-full px-3.5 py-2 rounded-xl bg-gray-100/80 border border-gray-200 text-gray-700 text-sm font-semibold cursor-not-allowed select-none"
            />
          </div>

          <!-- Department (Locked) -->
          <div>
            <label class="block text-xs font-bold uppercase tracking-wider text-gray-500 mb-1 flex items-center justify-between">
              <span>{{ $t('profile.department') }}</span>
              <span class="text-xs text-amber-600">🔒 Locked</span>
            </label>
            <input
              type="text"
              :value="user?.position?.department?.name || '-'"
              disabled
              class="w-full px-3.5 py-2 rounded-xl bg-gray-100/80 border border-gray-200 text-gray-700 text-sm font-semibold cursor-not-allowed select-none"
            />
          </div>

          <!-- Position (Locked) -->
          <div>
            <label class="block text-xs font-bold uppercase tracking-wider text-gray-500 mb-1 flex items-center justify-between">
              <span>{{ $t('profile.position') }}</span>
              <span class="text-xs text-amber-600">🔒 Locked</span>
            </label>
            <input
              type="text"
              :value="user?.position?.title || '-'"
              disabled
              class="w-full px-3.5 py-2 rounded-xl bg-gray-100/80 border border-gray-200 text-gray-700 text-sm font-semibold cursor-not-allowed select-none"
            />
          </div>

          <!-- Basic Salary (Locked / Visible only to employee/admin) -->
          <div>
            <label class="block text-xs font-bold uppercase tracking-wider text-gray-500 mb-1 flex items-center justify-between">
              <span>{{ $t('profile.basicSalary') }}</span>
              <span class="text-xs text-amber-600">🔒 Locked</span>
            </label>
            <div class="w-full px-3.5 py-2 rounded-xl bg-gray-100/80 border border-gray-200 flex items-center">
              <span class="font-bold text-[#365895] text-lg">
                {{ authStore.currencySymbol }} {{ user?.basic_salary }}
              </span>
              <span class="ml-2 px-2 py-0.5 rounded-full text-xs font-semibold"
                :class="user?.currency === 'SYP' ? 'bg-amber-100 text-amber-700' : 'bg-blue-100 text-blue-700'">
                {{ user?.currency || 'USD' }}
              </span>
            </div>
          </div>

          <!-- Hire Date (Locked) -->
          <div>
            <label class="block text-xs font-bold uppercase tracking-wider text-gray-500 mb-1 flex items-center justify-between">
              <span>{{ $t('profile.hireDate') }}</span>
              <span class="text-xs text-amber-600">🔒 Locked</span>
            </label>
            <input
              type="text"
              :value="user?.hire_date || '-'"
              disabled
              class="w-full px-3.5 py-2 rounded-xl bg-gray-100/80 border border-gray-200 text-gray-700 text-sm font-semibold cursor-not-allowed select-none"
            />
          </div>

          <!-- Role -->
          <div>
            <label class="block text-xs font-bold uppercase tracking-wider text-gray-500 mb-1 flex items-center justify-between">
              <span>{{ $t('profile.role') }}</span>
              <span class="text-xs text-amber-600">🔒 Locked</span>
            </label>
            <input
              type="text"
              :value="user?.role?.name || '-'"
              disabled
              class="w-full px-3.5 py-2 rounded-xl bg-gray-100/80 border border-gray-200 text-gray-700 text-sm font-semibold cursor-not-allowed select-none"
            />
          </div>
        </div>
      </div>

      <!-- Section 2: Self-Service Editable Fields -->
      <div class="bg-white p-6 rounded-2xl border border-gray-200/80 shadow-xs space-y-6">
        <div class="flex items-center justify-between border-b border-gray-100 pb-3">
          <h2 class="text-lg font-bold text-gray-900 flex items-center gap-2">
            <span>✏️</span> {{ $t('profile.personalInfo') }}
          </h2>
          <span class="text-xs bg-emerald-50 text-emerald-700 px-2.5 py-1 rounded-full font-semibold">Self-Service Editable</span>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
          <!-- Mobile Phone -->
          <div>
            <label class="block text-sm font-semibold text-gray-700 mb-1">
              {{ $t('profile.phone') }}
            </label>
            <input
              v-model="form.phone"
              type="text"
              class="w-full px-3.5 py-2.5 rounded-xl border border-gray-300 text-sm focus:outline-none focus:ring-2 focus:ring-[#365895] transition"
              placeholder="+966 50 000 0000"
            />
          </div>

          <!-- Residential Address -->
          <div>
            <label class="block text-sm font-semibold text-gray-700 mb-1">
              {{ $t('profile.address') }}
            </label>
            <input
              v-model="form.address"
              type="text"
              class="w-full px-3.5 py-2.5 rounded-xl border border-gray-300 text-sm focus:outline-none focus:ring-2 focus:ring-[#365895] transition"
              placeholder="Building No, Street, City, KSA"
            />
          </div>

          <!-- Emergency Contact Person -->
          <div>
            <label class="block text-sm font-semibold text-gray-700 mb-1">
              {{ $t('profile.emergencyContact') }}
            </label>
            <input
              v-model="form.emergency_contact.name"
              type="text"
              class="w-full px-3.5 py-2.5 rounded-xl border border-gray-300 text-sm focus:outline-none focus:ring-2 focus:ring-[#365895] transition"
              placeholder="Contact Person Full Name"
            />
          </div>

          <!-- Emergency Relationship -->
          <div>
            <label class="block text-sm font-semibold text-gray-700 mb-1">
              {{ $t('profile.emergencyRelationship') }}
            </label>
            <input
              v-model="form.emergency_contact.relationship"
              type="text"
              class="w-full px-3.5 py-2.5 rounded-xl border border-gray-300 text-sm focus:outline-none focus:ring-2 focus:ring-[#365895] transition"
              placeholder="e.g. Spouse, Brother, Father"
            />
          </div>

          <!-- Emergency Phone -->
          <div>
            <label class="block text-sm font-semibold text-gray-700 mb-1">
              {{ $t('profile.emergencyPhone') }}
            </label>
            <input
              v-model="form.emergency_contact.phone"
              type="text"
              class="w-full px-3.5 py-2.5 rounded-xl border border-gray-300 text-sm focus:outline-none focus:ring-2 focus:ring-[#365895] transition"
              placeholder="+966 55 000 0000"
            />
          </div>
        </div>

        <!-- Password Change (Optional) -->
        <div class="pt-4 border-t border-gray-100">
          <h3 class="text-sm font-bold text-gray-900 mb-3">Security & Password (Optional)</h3>
          <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
            <div>
              <label class="block text-sm font-semibold text-gray-700 mb-1">
                {{ $t('profile.newPassword') }}
              </label>
              <input
                v-model="form.password"
                type="password"
                placeholder="Leave blank to keep existing password"
                class="w-full px-3.5 py-2.5 rounded-xl border border-gray-300 text-sm focus:outline-none focus:ring-2 focus:ring-[#365895] transition"
              />
            </div>

            <div>
              <label class="block text-sm font-semibold text-gray-700 mb-1">
                {{ $t('profile.passwordConfirmation') }}
              </label>
              <input
                v-model="form.password_confirmation"
                type="password"
                placeholder="Repeat new password"
                class="w-full px-3.5 py-2.5 rounded-xl border border-gray-300 text-sm focus:outline-none focus:ring-2 focus:ring-[#365895] transition"
              />
            </div>
          </div>
        </div>

        <!-- Submit Button -->
        <div class="pt-4 flex justify-end">
          <button
            type="submit"
            :disabled="authStore.loading"
            class="px-6 py-2.5 rounded-xl text-white font-semibold text-sm bg-[#365895] hover:bg-[#365895]/90 disabled:opacity-50 transition cursor-pointer shadow-xs"
          >
            <span v-if="authStore.loading">{{ $t('common.saving') }}</span>
            <span v-else>{{ $t('common.save') }}</span>
          </button>
        </div>
      </div>
    </form>
  </div>
</template>

<script setup>
import { ref, reactive, onMounted, computed } from 'vue'
import { useAuthStore } from '@/stores/auth'
import { useI18n } from 'vue-i18n'

const authStore = useAuthStore()
const { t } = useI18n()

const user = computed(() => authStore.user)
const successMsg = ref('')

const form = reactive({
  phone: '',
  address: '',
  emergency_contact: {
    name: '',
    relationship: '',
    phone: '',
  },
  password: '',
  password_confirmation: '',
})

onMounted(() => {
  if (user.value) {
    form.phone = user.value.phone || ''
    form.address = user.value.address || ''
    if (user.value.emergency_contact) {
      form.emergency_contact.name = user.value.emergency_contact.name || ''
      form.emergency_contact.relationship = user.value.emergency_contact.relationship || ''
      form.emergency_contact.phone = user.value.emergency_contact.phone || ''
    }
  }
})

const saveProfile = async () => {
  successMsg.value = ''
  const payload = {
    phone: form.phone,
    address: form.address,
    emergency_contact: form.emergency_contact,
  }

  if (form.password) {
    payload.password = form.password
    payload.password_confirmation = form.password_confirmation
  }

  const result = await authStore.updateProfile(payload)
  if (result.success) {
    successMsg.value = t('profile.updateSuccess')
    form.password = ''
    form.password_confirmation = ''
    setTimeout(() => {
      successMsg.value = ''
    }, 4000)
  }
}
</script>
