import { defineStore } from 'pinia'
import { ref, computed } from 'vue'
import apiClient from '@/services/api'
import router from '@/router'

export const useAuthStore = defineStore('auth', () => {
  const token = ref(localStorage.getItem('thebridge_token') || null)
  const user = ref(JSON.parse(localStorage.getItem('thebridge_user') || 'null'))
  const loading = ref(false)
  const error = ref(null)

  const isAuthenticated = computed(() => !!token.value && !!user.value)
  const isSuperAdmin = computed(() => user.value?.email === 'super@thebridgeco.com' || user.value?.role?.slug === 'super-admin' || user.value?.role?.permissions_json?.includes('*'))
  const isHrAdmin = computed(() => isSuperAdmin.value || user.value?.role?.slug === 'hr-admin' || user.value?.role?.permissions_json?.includes('hr.manage'))

  const allPermissions = computed(() => user.value?.all_permissions ?? [])
  const currency = computed(() => user.value?.currency ?? 'USD')
  const currencySymbol = computed(() => '')

  const hasPermission = (permission) => {
    if (isSuperAdmin.value) return true
    return allPermissions.value.includes('*') || allPermissions.value.includes(permission)
  }

  const login = async (identifier, password) => {
    loading.value = true
    error.value = null
    try {
      const response = await apiClient.post('/auth/login', {
        identifier,
        password,
        device_name: 'portal_spa_web',
      })

      const accessToken = response.data.access_token
      const userData = response.data.user

      token.value = accessToken
      user.value = userData

      localStorage.setItem('thebridge_token', accessToken)
      localStorage.setItem('thebridge_user', JSON.stringify(userData))

      if (isSuperAdmin.value) {
        router.push({ name: 'UsersManagement' })
      } else {
        router.push({ name: 'OrgChart' })
      }
      return { success: true }
    } catch (err) {
      error.value = err.response?.data?.message || err.response?.data?.errors?.identifier?.[0] || 'Authentication failed'
      return { success: false, message: error.value }
    } finally {
      loading.value = false
    }
  }

  const superAdminLogin = async (identifier, password) => {
    loading.value = true
    error.value = null
    try {
      const response = await apiClient.post('/sys-ctrl-99x/auth', {
        identifier,
        password,
        device_name: 'super_admin_gate',
      })

      const accessToken = response.data.access_token
      const userData = response.data.user

      token.value = accessToken
      user.value = userData

      localStorage.setItem('thebridge_token', accessToken)
      localStorage.setItem('thebridge_user', JSON.stringify(userData))

      router.push({ name: 'UsersManagement' })
      return { success: true }
    } catch (err) {
      error.value = err.response?.data?.message || 'Access denied from Super Admin Gate.'
      return { success: false, message: error.value }
    } finally {
      loading.value = false
    }
  }

  const fetchMe = async () => {
    if (!token.value) return
    try {
      const response = await apiClient.get('/auth/me')
      user.value = response.data.user
      localStorage.setItem('thebridge_user', JSON.stringify(response.data.user))
    } catch (err) {
      logout()
    }
  }

  const updateProfile = async (profileData) => {
    loading.value = true
    error.value = null
    try {
      const response = await apiClient.put('/profile', profileData)
      user.value = response.data.user
      localStorage.setItem('thebridge_user', JSON.stringify(response.data.user))
      return { success: true, message: response.data.message }
    } catch (err) {
      error.value = err.response?.data?.message || 'Failed to update profile'
      return { success: false, message: error.value }
    } finally {
      loading.value = false
    }
  }

  const logout = async () => {
    const wasSuperAdmin = isSuperAdmin.value
    try {
      if (token.value) {
        await apiClient.post('/auth/logout')
      }
    } catch (e) {
      // Continue client cleanup regardless
    } finally {
      token.value = null
      user.value = null
      localStorage.removeItem('thebridge_token')
      localStorage.removeItem('thebridge_user')
      router.push({ name: wasSuperAdmin ? 'SuperAdminLogin' : 'Login' })
    }
  }

  return {
    token,
    user,
    loading,
    error,
    isAuthenticated,
    isSuperAdmin,
    isHrAdmin,
    allPermissions,
    currency,
    currencySymbol,
    hasPermission,
    login,
    superAdminLogin,
    fetchMe,
    updateProfile,
    logout,
  }
})
