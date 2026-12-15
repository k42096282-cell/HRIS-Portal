<template>
  <div class="min-h-screen bg-[#F8FAFC] flex flex-col font-sans selection:bg-[#365895]/15 selection:text-[#365895]">
    <!-- Top Navbar -->
    <header class="backdrop-blur-md bg-white/95 border-b border-slate-200/80 sticky top-0 z-30 shadow-[0_1px_3px_0_rgba(15,23,42,0.03)] transition-all">
      <div class="px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between">
        
        <!-- Left: Logo & Sidebar Toggle -->
        <div class="flex items-center gap-3 sm:gap-4">
          <button
            @click="sidebarOpen = !sidebarOpen"
            class="lg:hidden p-2 rounded-xl text-slate-500 hover:text-slate-800 hover:bg-slate-100 transition cursor-pointer"
            aria-label="Toggle Navigation"
          >
            <Menu class="w-5 h-5" />
          </button>
          
          <BrandLogo />
        </div>

        <!-- Right: Actions, Notifications, Language & User Profile -->
        <div class="flex items-center gap-2 sm:gap-3">
          <!-- Notification Bell & Approvals Center -->
          <NotificationBell />

          <!-- Dynamic Bilingual Switcher -->
          <button
            @click="appStore.toggleLocale()"
            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl border border-slate-200/90 bg-white hover:bg-slate-50 text-xs font-bold text-slate-700 shadow-2xs hover:border-slate-300 transition cursor-pointer"
            :title="$t('common.languageToggle')"
          >
            <Globe class="w-4 h-4 text-slate-500" />
            <span>{{ $t('common.languageToggle') }}</span>
          </button>

          <!-- Current Employee Badge (clickable → Profile Modal) -->
          <div
            class="hidden sm:flex items-center gap-3 ps-3 border-s border-slate-200/80 cursor-pointer group"
            @click="showProfileModal = true"
            :title="$t('profile.title')"
          >
            <div class="text-end">
              <div class="text-xs font-bold text-slate-900 group-hover:text-[#365895] transition-colors leading-tight">
                {{ authStore.user?.name }}
              </div>
              <div class="text-[11px] text-slate-400 font-medium">
                {{ authStore.user?.employee_id }} &bull; 
                <span class="text-slate-600 font-semibold">{{ authStore.user?.role?.name }}</span>
              </div>
            </div>
            
            <div class="h-9 w-9 rounded-xl bg-gradient-to-tr from-[#365895] to-[#4d72b8] text-white flex items-center justify-center font-bold text-sm shadow-xs group-hover:shadow transition-transform group-hover:scale-105">
              {{ authStore.user?.name?.charAt(0) || 'U' }}
            </div>
          </div>

          <!-- Sign Out Button -->
          <button
            @click="authStore.logout()"
            class="p-2 text-slate-400 hover:text-rose-600 hover:bg-rose-50 rounded-xl transition cursor-pointer"
            :title="$t('auth.logout')"
          >
            <LogOut class="w-5 h-5" />
          </button>
        </div>

      </div>
    </header>

    <div class="flex-1 flex overflow-hidden">
      <!-- Sidebar Navigation -->
      <aside
        :class="[
          'w-64 bg-white border-e border-slate-200/80 flex flex-col shrink-0 transition-transform duration-200 ease-in-out z-20',
          sidebarOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0',
          'fixed lg:static inset-y-16'
        ]"
      >
        <nav class="flex-1 overflow-y-auto p-4 space-y-5">
          
          <div v-for="(group, gIdx) in filteredMenuGroups" :key="gIdx" class="space-y-1">
            <h3 class="text-[10px] font-black text-slate-400 uppercase tracking-wider mb-2 px-3">
              {{ group.name }}
            </h3>
            
            <router-link
              v-for="item in group.items"
              :key="item.route"
              :to="item.route"
              :class="[
                'flex items-center justify-between px-3.5 py-2.5 rounded-xl text-xs font-bold transition-all group',
                isCurrentRoute(item.route)
                  ? 'bg-[#365895] text-white shadow-xs font-extrabold'
                  : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900'
              ]"
            >
              <div class="flex items-center gap-3">
                <component
                  :is="item.icon"
                  class="w-4 h-4 transition-colors"
                  :class="isCurrentRoute(item.route) ? 'text-white' : 'text-slate-400 group-hover:text-[#365895]'"
                />
                <span>{{ item.label }}</span>
              </div>
            </router-link>
          </div>

        </nav>

        <!-- Sidebar Footer Status -->
        <div class="p-3.5 bg-slate-50/80 border-t border-slate-200/80 text-[11px] text-slate-500">
          <div class="flex items-center justify-between">
            <span class="font-medium text-slate-400">{{ $t('common.holdingCompany') }}:</span>
            <span class="font-bold text-slate-800 truncate max-w-[125px]">{{ authStore.user?.company?.name || 'The Bridge Co.' }}</span>
          </div>
        </div>
      </aside>

      <!-- Main Page Content Outlet -->
      <main class="flex-1 overflow-y-auto p-4 sm:p-6 lg:p-8">
        <div class="max-w-7xl mx-auto">
          <router-view />
        </div>
      </main>
    </div>

    <!-- User Profile Modal -->
    <UserProfileModal v-if="showProfileModal" @close="showProfileModal = false" />
  </div>
</template>

<script setup>
import { ref, computed } from 'vue'
import { useRoute } from 'vue-router'
import { useAuthStore } from '@/stores/auth'
import { useAppStore } from '@/stores/app'
import { useI18n } from 'vue-i18n'
import BrandLogo from '@/components/BrandLogo.vue'
import UserProfileModal from '@/components/UserProfileModal.vue'
import NotificationBell from '@/components/notifications/NotificationBell.vue'
import {
  Menu, Globe, LogOut,
  Building2, Calendar, Banknote, Clock, Megaphone, FileText, Ticket, Heart, LogOut as DoorOpen, Handshake, ShieldAlert, Settings, Users, CheckSquare, QrCode, MonitorCheck, HelpCircle, Network, Briefcase, TrendingUp, FolderArchive, Wallet, Car, FileBarChart, Sparkles, Plane, BrainCircuit
} from 'lucide-vue-next'

const authStore = useAuthStore()
const appStore = useAppStore()
const route = useRoute()
const { t } = useI18n()

const sidebarOpen = ref(false)
const showProfileModal = ref(false)

const isCurrentRoute = (path) => route.path === path || route.path.startsWith(path + '/')

// Tier 1: Baseline Employee Self-Service (ESS)
const essMenuGroup = computed(() => ({
  name: t('nav.tierEss'),
  items: [
    { route: '/attendance', label: t('nav.attendance'), icon: Clock },
    { route: '/overtime', label: t('nav.overtime'), icon: Clock },
    { route: '/leaves', label: t('nav.leaves'), icon: Calendar },
    { route: '/advances', label: t('nav.advances'), icon: Banknote },
    { route: '/custodies', label: t('nav.custodies'), icon: Wallet },
    { route: '/travel', label: t('nav.travel'), icon: Plane },
    { route: '/vehicles', label: t('nav.vehicles'), icon: Car },
    { route: '/payslips', label: t('nav.payslips'), icon: FileText },
    { route: '/performance', label: t('nav.performance'), icon: TrendingUp },
    { route: '/employee-relations', label: t('nav.employeeRelations'), icon: FolderArchive },
    { route: '/offboarding', label: t('nav.offboarding'), icon: DoorOpen },
    { route: '/announcements', label: t('nav.announcements'), icon: Megaphone },
    { route: '/kudos', label: t('nav.kudos'), icon: Heart },
    { route: '/org-chart', label: t('nav.orgChart'), icon: Building2 },
  ]
}))

// Tier 2: Operations & HR Management Tier
const operationsMenuItems = [
  { route: '/leaves', label: t('nav.approvalsHub'), icon: CheckSquare, permissions: ['leaves.approve', 'advances.approve'] },
  { route: '/overtime', label: t('nav.overtime'), icon: Clock, permissions: ['attendance.manage', 'leaves.approve', 'payroll.process'] },
  { route: '/payroll', label: t('nav.payrollProcess'), icon: FileText, permissions: ['payroll.process'] },
  { route: '/recruitment', label: t('nav.atsRecruitment'), icon: Handshake, permissions: ['ats.manage'] },
  { route: '/documents', label: t('nav.documentsQr'), icon: QrCode, permissions: ['documents.approve'] },
  { route: '/assets', label: t('nav.assetAssignment'), icon: MonitorCheck, permissions: ['assets.manage'] },
  { route: '/announcements', label: t('nav.policyPublishing'), icon: Megaphone, permissions: ['announcements.manage'] },
  { route: '/tickets', label: t('nav.helpdeskManage'), icon: HelpCircle, permissions: ['tickets.manage'] },
]

// Tier 3: Super Admin Command Center Tier
const superAdminMenuGroup = computed(() => ({
  name: t('nav.tierSuperAdmin'),
  items: [
    { route: '/users', label: t('nav.usersManagement'), icon: Users },
    { route: '/overtime', label: t('nav.overtimeManage'), icon: Clock },
    { route: '/ai-knowledge', label: t('nav.aiKnowledge'), icon: BrainCircuit },
    { route: '/job-titles-registry', label: t('nav.jobTitlesRegistry'), icon: Briefcase },
    { route: '/rbac', label: t('nav.rbacMatrix'), icon: Settings },
    { route: '/admin/kudos', label: t('nav.adminKudos'), icon: Sparkles },
    { route: '/reports', label: t('nav.reportsHub'), icon: FileBarChart },
    { route: '/audit', label: t('nav.activeSessions'), icon: ShieldAlert },
    { route: '/integrations', label: t('nav.integrationsHub'), icon: Network },
    { route: '/org-chart', label: t('nav.orgChartJdBuilder'), icon: Building2 },
  ]
}))

const filteredMenuGroups = computed(() => {
  if (authStore.isSuperAdmin) {
    return [superAdminMenuGroup.value]
  }

  const groups = [essMenuGroup.value]

  const opsAllowedItems = operationsMenuItems.filter(item => {
    return item.permissions.some(p => authStore.hasPermission(p))
  })

  if (opsAllowedItems.length > 0) {
    groups.push({
      name: t('nav.tierOperations'),
      items: opsAllowedItems
    })
  }

  return groups
})
</script>
