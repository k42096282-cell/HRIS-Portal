<template>
  <div class="relative">
    <!-- Bell Button with Dynamic Badges -->
    <button
      @click="toggleDrawer"
      class="relative p-2 rounded-xl text-slate-500 hover:text-slate-800 hover:bg-slate-100 transition cursor-pointer"
      :class="notificationStore.hasPendingActions ? 'text-amber-600' : ''"
      :title="$t('notifications.centerTitle')"
    >
      <Bell class="w-5 h-5" />

      <!-- Urgent / Action Count Badge -->
      <span
        v-if="notificationStore.pendingActionCount > 0"
        class="absolute -top-1 -right-1 px-1.5 py-0.5 min-w-[18px] text-[10px] font-black bg-rose-600 text-white rounded-full flex items-center justify-center shadow-xs animate-bounce"
      >
        {{ notificationStore.pendingActionCount }}
      </span>

      <!-- Standard Unread Badge (if no pending actions) -->
      <span
        v-else-if="notificationStore.unreadCount > 0"
        class="absolute -top-1 -right-1 w-2.5 h-2.5 bg-blue-600 rounded-full ring-2 ring-white"
      ></span>
    </button>

    <!-- Side Drawer for Notifications -->
    <Teleport to="body">
      <div
        v-if="isOpen"
        class="fixed inset-0 z-50 flex justify-end"
        @click.self="isOpen = false"
      >
        <!-- Overlay -->
        <div class="absolute inset-0 bg-slate-900/40 backdrop-blur-xs transition-opacity" @click="isOpen = false"></div>

        <!-- Panel -->
        <div class="relative w-full max-w-lg h-full bg-slate-50 shadow-2xl border-s border-slate-200 flex flex-col z-10 animate-in slide-in-from-right duration-200">
          
          <!-- Header -->
          <div class="p-4 sm:p-5 bg-white border-b border-slate-200/80 flex items-center justify-between shrink-0">
            <div class="flex items-center gap-2.5">
              <div class="w-9 h-9 rounded-xl bg-[#365895]/10 text-[#365895] flex items-center justify-center font-bold">
                <Bell class="w-5 h-5" />
              </div>
              <div>
                <h3 class="text-sm font-bold text-slate-900">{{ $t('notifications.centerTitle') }}</h3>
                <p class="text-[11px] text-slate-500">
                  <span class="font-bold text-[#365895]">{{ $t('notifications.unreadCount', { count: notificationStore.unreadCount }) }}</span>
                  <span v-if="notificationStore.pendingActionCount > 0" class="text-rose-600 font-bold">
                    &bull; {{ $t('notifications.urgentActionBadge', { count: notificationStore.pendingActionCount }) }}
                  </span>
                </p>
              </div>
            </div>

            <div class="flex items-center gap-1.5">
              <button
                v-if="notificationStore.hasUnread"
                @click="notificationStore.markAllAsRead"
                class="text-[11px] font-semibold text-[#365895] hover:bg-blue-50 px-2 py-1 rounded-lg transition cursor-pointer"
                :title="$t('notifications.markAllRead')"
              >
                {{ $t('notifications.markAllRead') }}
              </button>
              <button
                @click="isOpen = false"
                class="p-1.5 text-slate-400 hover:text-slate-600 rounded-lg hover:bg-slate-100 transition cursor-pointer"
              >
                <X class="w-5 h-5" />
              </button>
            </div>
          </div>

          <!-- Category Chips / Filter Tabs -->
          <div class="bg-white px-4 py-2 border-b border-slate-200/80 flex items-center gap-2 overflow-x-auto text-xs shrink-0 no-scrollbar">
            <button
              @click="setFilter('all')"
              class="px-3 py-1.5 rounded-xl font-bold transition whitespace-nowrap cursor-pointer"
              :class="activeFilter === 'all' ? 'bg-[#365895] text-white shadow-2xs' : 'bg-slate-100 text-slate-600 hover:bg-slate-200'"
            >
              {{ $t('notifications.allTab') }} ({{ notificationStore.notifications.length }})
            </button>

            <button
              @click="setFilter('actions')"
              class="px-3 py-1.5 rounded-xl font-bold transition whitespace-nowrap flex items-center gap-1.5 cursor-pointer"
              :class="activeFilter === 'actions' ? 'bg-amber-600 text-white shadow-2xs' : 'bg-amber-50 text-amber-800 hover:bg-amber-100'"
            >
              <CheckCircle2 class="w-3.5 h-3.5" />
              <span>{{ $t('notifications.approvalsTab') }}</span>
              <span
                v-if="notificationStore.pendingActionCount > 0"
                class="px-1.5 py-0.2 bg-white/30 text-white rounded-full text-[10px] font-black"
              >
                {{ notificationStore.pendingActionCount }}
              </span>
            </button>

            <button
              @click="setFilter('compliance')"
              class="px-3 py-1.5 rounded-xl font-bold transition whitespace-nowrap flex items-center gap-1.5 cursor-pointer"
              :class="activeFilter === 'compliance' ? 'bg-purple-600 text-white shadow-2xs' : 'bg-purple-50 text-purple-800 hover:bg-purple-100'"
            >
              <FileSignature class="w-3.5 h-3.5" />
              <span>{{ $t('employeeRelations.title') }}</span>
            </button>

            <button
              @click="setFilter('informational')"
              class="px-3 py-1.5 rounded-xl font-bold transition whitespace-nowrap cursor-pointer"
              :class="activeFilter === 'informational' ? 'bg-blue-600 text-white shadow-2xs' : 'bg-blue-50 text-blue-800 hover:bg-blue-100'"
            >
              {{ $t('notifications.noticesTab') }}
            </button>
          </div>

          <!-- Notification Cards List -->
          <div class="flex-1 overflow-y-auto p-4 space-y-3">
            <div v-if="notificationStore.loading" class="py-12 text-center text-slate-400">
              <div class="w-8 h-8 rounded-full border-2 border-[#365895] border-t-transparent animate-spin mx-auto mb-2"></div>
              <span class="text-xs">{{ $t('common.loading') }}</span>
            </div>

            <div v-else-if="filteredList.length === 0" class="py-16 text-center text-slate-400">
              <CheckCheck class="w-10 h-10 mx-auto mb-2 opacity-40 text-emerald-500" />
              <p class="text-xs font-bold text-slate-600">{{ $t('notifications.emptyTitle') }}</p>
              <p class="text-[11px] text-slate-400 mt-0.5">{{ $t('notifications.emptySubtitle') }}</p>
            </div>

            <template v-else>
              <NotificationCard
                v-for="item in filteredList"
                :key="item.id"
                :notification="item"
                :loading="notificationStore.actionLoading === item.id"
                @approve="onApprove"
                @reject="onReject"
                @acknowledge="onAcknowledge"
                @mark-read="onMarkRead"
              />
            </template>
          </div>

          <!-- Footer with Auto-poll status and manual refresh -->
          <div class="p-3 bg-white border-t border-slate-200/80 flex items-center justify-between text-xs text-slate-500 shrink-0">
            <span class="flex items-center gap-1.5 text-[11px]">
              <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
              {{ $t('attendance.status') }}: Live
            </span>
            <button
              @click="refresh"
              class="font-bold text-slate-700 hover:text-[#365895] inline-flex items-center gap-1.5 cursor-pointer"
            >
              <RefreshCw class="w-3.5 h-3.5" :class="notificationStore.loading ? 'animate-spin' : ''" />
              <span>{{ $t('common.actions') }}</span>
            </button>
          </div>

        </div>
      </div>
    </Teleport>
  </div>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue'
import { Bell, X, CheckCheck, RefreshCw, CheckCircle2, FileSignature } from 'lucide-vue-next'
import { useNotificationStore } from '@/stores/notifications'
import NotificationCard from '@/components/notifications/NotificationCard.vue'

const notificationStore = useNotificationStore()
const isOpen = ref(false)
const activeFilter = ref('all') // 'all', 'actions', 'compliance', 'informational'

const filteredList = computed(() => {
  if (activeFilter.value === 'actions') {
    return notificationStore.notifications.filter(n => n.requires_action && n.action_status === 'pending')
  }
  if (activeFilter.value === 'compliance') {
    return notificationStore.notifications.filter(n => n.category === 'compliance' || n.action_type === 'acknowledge')
  }
  if (activeFilter.value === 'informational') {
    return notificationStore.notifications.filter(n => !n.requires_action)
  }
  return notificationStore.notifications
})

const setFilter = (filterKey) => {
  activeFilter.value = filterKey
  notificationStore.fetchNotifications(filterKey)
}

const toggleDrawer = () => {
  isOpen.value = !isOpen.value
  if (isOpen.value) {
    notificationStore.fetchNotifications(activeFilter.value)
  }
}

const onApprove = async (notification) => {
  await notificationStore.respondToAction(notification.id, 'approved')
}

const onReject = async ({ notification, notes }) => {
  await notificationStore.respondToAction(notification.id, 'rejected', notes)
}

const onAcknowledge = async ({ notification, notes }) => {
  await notificationStore.respondToAction(notification.id, 'acknowledged', notes)
}

const onMarkRead = (id) => {
  notificationStore.markAsRead(id)
}

const refresh = () => {
  notificationStore.fetchNotifications(activeFilter.value)
}

onMounted(() => {
  notificationStore.fetchNotifications()
  // Periodic polling every 30 seconds for live updates
  setInterval(() => {
    notificationStore.fetchNotifications(activeFilter.value)
  }, 30000)
})
</script>
