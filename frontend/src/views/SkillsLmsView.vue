<template>
  <div class="space-y-6">
    <div class="bg-white rounded-2xl border border-gray-200/80 shadow-xs p-6">
      <h1 class="text-2xl font-bold text-[#1E293B]">{{ $t('skillsLms.title') }}</h1>
      <p class="text-gray-500 mt-1">{{ $t('skillsLms.subtitle') }}</p>
    </div>
    
    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
      <div class="bg-white rounded-2xl border border-gray-200/80 shadow-xs p-6">
        <h3 class="font-bold text-gray-700 mb-4">{{ $t('skillsLms.mySkills') }} & {{ $t('skillsLms.gapAnalysis') }}</h3>
        <div class="space-y-4">
          <div>
            <div class="flex justify-between text-sm mb-1">
              <span class="font-medium">Leadership</span>
              <span class="text-gray-500">Lvl 3 / {{ $t('skillsLms.positionRequired') }}: Lvl 4</span>
            </div>
            <div class="h-2 bg-gray-100 rounded-full overflow-hidden">
              <div class="h-full bg-amber-400 w-3/4"></div>
            </div>
          </div>
          <div>
            <div class="flex justify-between text-sm mb-1">
              <span class="font-medium">Vue.js Framework</span>
              <span class="text-gray-500">Lvl 5 / {{ $t('skillsLms.positionRequired') }}: Lvl 4</span>
            </div>
            <div class="h-2 bg-gray-100 rounded-full overflow-hidden">
              <div class="h-full bg-emerald-500 w-full"></div>
            </div>
          </div>
        </div>
      </div>
      
      <div class="bg-white rounded-2xl border border-gray-200/80 shadow-xs p-6">
        <h3 class="font-bold text-gray-700 mb-4">{{ $t('skillsLms.availableCourses') }}</h3>
        <div class="border border-gray-100 rounded-xl p-4 hover:shadow-md transition">
          <h4 class="font-bold text-[#365895] mb-1">Advanced Team Leadership</h4>
          <p class="text-xs text-gray-500 mb-3">Bridge Academy ? 4 Hours</p>
          <button class="bg-gray-50 border border-gray-200 text-gray-700 px-3 py-1.5 rounded-lg text-xs font-bold hover:bg-gray-100">
            {{ $t('skillsLms.enroll') }}
          </button>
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

const skills = ref([])
const gap = ref([])
const courses = ref([])

const fetchData = async () => {
  try {
    const [s, g] = await Promise.all([
      apiClient.get('/skills/user').catch(()=>({data:[]})),
      apiClient.get('/skills/gap').catch(()=>({data:[]})),
    ])
    skills.value = s.data || []
    gap.value = g.data || []
    courses.value = []
  } catch(e) {}
}

const enrollCourse = async (id) => {
  isLoading.value = true
  try {
    await apiClient.post(`/skills-lms/courses/${id}/enroll`)
    showSuccess('Enrolled successfully')
  } catch(e) {
    showError('Failed to enroll')
  } finally {
    isLoading.value = false
  }
}

onMounted(() => fetchData())

</script>