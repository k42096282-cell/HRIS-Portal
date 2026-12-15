import { defineStore } from 'pinia'
import { ref, computed } from 'vue'
import apiClient from '@/services/api'
import { useToast } from '@/composables/useToast'

export const useNotificationStore = defineStore('notifications', () => {
  const { showSuccess, showError } = useToast()

  const notifications = ref([])
  const unreadCount = ref(0)
  const pendingActionCount = ref(0)
  const approvalsCount = ref(0)
  const complianceCount = ref(0)
  const loading = ref(false)
  const actionLoading = ref(null) // ID of notification currently acting on

  const hasUnread = computed(() => unreadCount.value > 0)
  const hasPendingActions = computed(() => pendingActionCount.value > 0)

  const fetchNotifications = async (filterCategory = null) => {
    loading.value = true
    try {
      const params = { per_page: 30 }
      if (filterCategory && filterCategory !== 'all') {
        if (filterCategory === 'actions') {
          params.filter = 'actions'
        } else {
          params.category = filterCategory
        }
      }

      const res = await apiClient.get('/notifications', { params })
      notifications.value = res.data.data || []
      unreadCount.value = res.data.meta?.unread_count || 0
      pendingActionCount.value = res.data.meta?.pending_action_count || 0
      approvalsCount.value = res.data.meta?.approvals_count || 0
      complianceCount.value = res.data.meta?.compliance_count || 0
    } catch (err) {
      console.error('Failed to load notifications', err)
    } finally {
      loading.value = false
    }
  }

  const markAsRead = async (notificationId) => {
    try {
      await apiClient.patch(`/notifications/${notificationId}/read`)
      const n = notifications.value.find(item => item.id === notificationId)
      if (n && !n.read_at) {
        n.read_at = new Date().toISOString()
        unreadCount.value = Math.max(0, unreadCount.value - 1)
      }
    } catch (err) {
      console.error('Failed to mark notification as read', err)
    }
  }

  const markAllAsRead = async () => {
    try {
      await apiClient.post('/notifications/read-all')
      notifications.value.forEach(n => {
        n.read_at = new Date().toISOString()
      })
      unreadCount.value = 0
      showSuccess('تم تحديد جميع الإشعارات كمقروءة.')
    } catch (err) {
      showError('تعذر تحديد الإشعارات كمقروءة.')
    }
  }

  const respondToAction = async (notificationId, action, notes = null) => {
    actionLoading.value = notificationId
    const n = notifications.value.find(item => item.id === notificationId)
    const prevStatus = n ? n.action_status : null
    const prevActionedAt = n ? n.actioned_at : null
    const prevReadAt = n ? n.read_at : null
    const prevPendingCount = pendingActionCount.value

    // Optimistic UI: update status immediately for snappy UX
    if (n) {
      n.action_status = action
      n.actioned_at = new Date().toISOString()
      n.read_at = new Date().toISOString()
      pendingActionCount.value = Math.max(0, pendingActionCount.value - 1)
    }

    try {
      const res = await apiClient.post(`/notifications/${notificationId}/respond`, {
        action,
        notes,
      })
      showSuccess(res.data?.message || 'تم تنفيذ الإجراء بنجاح.')
      return res.data
    } catch (err) {
      // Rollback on failure
      if (n) {
        n.action_status = prevStatus
        n.actioned_at = prevActionedAt
        n.read_at = prevReadAt
        pendingActionCount.value = prevPendingCount
      }
      showError(err.response?.data?.message || 'فشل اتخاذ الإجراء على الإشعار.')
      throw err
    } finally {
      actionLoading.value = null
    }
  }

  return {
    notifications,
    unreadCount,
    pendingActionCount,
    approvalsCount,
    complianceCount,
    loading,
    actionLoading,
    hasUnread,
    hasPendingActions,
    fetchNotifications,
    markAsRead,
    markAllAsRead,
    respondToAction,
  }
})
