import { createRouter, createWebHistory } from 'vue-router'
import { useAuthStore } from '@/stores/auth'

const routes = [
  {
    path: '/login',
    name: 'Login',
    component: () => import('@/views/LoginView.vue'),
    meta: { guestOnly: true }
  },
  {
    path: '/sys-ctrl-99x',
    name: 'SuperAdminLogin',
    component: () => import('@/views/SuperAdminLoginView.vue'),
    meta: { guestOnly: true, isSuperAdminPortal: true }
  },
  {
    path: '/verify/:token',
    name: 'PublicVerify',
    component: () => import('@/views/PublicDocumentVerifyView.vue'),
    meta: { guestOnly: true }
  },
  {
    path: '/access-denied',
    name: 'AccessDenied',
    component: () => import('@/views/AccessDeniedView.vue'),
    meta: { requiresAuth: true }
  },
  {
    path: '/',
    component: () => import('@/layouts/MainLayout.vue'),
    meta: { requiresAuth: true },
    children: [
      {
        path: '',
        redirect: () => {
          const authStore = useAuthStore()
          return authStore.isSuperAdmin ? '/users' : '/org-chart'
        }
      },
      {
        path: 'org-chart',
        name: 'OrgChart',
        component: () => import('@/views/OrgChartView.vue'),
        meta: { requiresAuth: true }
      },
      {
        path: 'profile',
        name: 'Profile',
        component: () => import('@/views/ProfileView.vue'),
        meta: { requiresAuth: true }
      },
      {
        path: 'leaves',
        name: 'Leaves',
        component: () => import('@/views/LeavesView.vue'),
        meta: { requiresAuth: true, permissions: ['leaves.apply'] }
      },
      {
        path: 'advances',
        name: 'Advances',
        component: () => import('@/views/AdvancesView.vue'),
        meta: { requiresAuth: true, permissions: ['advances.apply'] }
      },
      {
        path: 'payroll',
        name: 'Payroll',
        component: () => import('@/views/PayrollView.vue'),
        meta: { requiresAuth: true, permissions: ['payroll.view_self_payslips'] }
      },
      {
        path: 'payslips',
        name: 'Payslips',
        component: () => import('@/views/PayrollView.vue'),
        meta: { requiresAuth: true, permissions: ['payroll.view_self_payslips'] }
      },
      {
        path: 'attendance',
        name: 'Attendance',
        component: () => import('@/views/AttendanceView.vue'),
        meta: { requiresAuth: true, permissions: ['attendance.view_self'] }
      },
      {
        path: 'overtime',
        name: 'Overtime',
        component: () => import('@/views/OvertimeView.vue'),
        meta: { requiresAuth: true }
      },
      {
        path: 'performance',
        name: 'Performance',
        component: () => import('@/views/PerformanceManagementView.vue'),
        meta: { requiresAuth: true }
      },
      {
        path: 'employee-relations',
        name: 'EmployeeRelations',
        component: () => import('@/views/EmployeeRelationsView.vue'),
        meta: { requiresAuth: true }
      },
      {
        path: 'announcements',
        name: 'Announcements',
        component: () => import('@/views/AnnouncementsView.vue'),
        meta: { requiresAuth: true }
      },
      {
        path: 'assets',
        name: 'Assets',
        component: () => import('@/views/AssetsView.vue'),
        meta: { requiresAuth: true }
      },
      {
        path: 'documents',
        name: 'Documents',
        component: () => import('@/views/DocumentRequestsView.vue'),
        meta: { requiresAuth: true }
      },
      {
        path: 'travel',
        name: 'Travel',
        component: () => import('@/views/TravelExpensesView.vue'),
        meta: { requiresAuth: true }
      },
      {
        path: 'skills-lms',
        name: 'SkillsLms',
        component: () => import('@/views/SkillsLmsView.vue'),
        meta: { requiresAuth: true }
      },
      {
        path: 'tickets',
        name: 'Tickets',
        component: () => import('@/views/HelpdeskView.vue'),
        meta: { requiresAuth: true }
      },
      {
        path: 'helpdesk',
        name: 'Helpdesk',
        component: () => import('@/views/HelpdeskView.vue'),
        meta: { requiresAuth: true }
      },
      {
        path: 'insurance-ehs',
        name: 'InsuranceEhs',
        component: () => import('@/views/InsuranceEhsView.vue'),
        meta: { requiresAuth: true }
      },
      {
        path: 'kudos',
        name: 'Kudos',
        component: () => import('@/views/KudosWallView.vue'),
        meta: { requiresAuth: true }
      },
      {
        path: 'ai-assistant',
        name: 'AiAssistant',
        component: () => import('@/views/AiAssistantView.vue'),
        meta: { requiresAuth: true }
      },
      {
        path: 'analytics',
        name: 'Analytics',
        component: () => import('@/views/ExecutiveAnalyticsView.vue'),
        meta: { requiresAuth: true, permissions: ['analytics.view'] }
      },
      {
        path: 'audit-logs',
        name: 'AuditLogs',
        component: () => import('@/views/AuditLogsView.vue'),
        meta: { requiresAuth: true, permissions: ['audit_logs.view'] }
      },
      {
        path: 'audit',
        name: 'Audit',
        component: () => import('@/views/AuditLogsView.vue'),
        meta: { requiresAuth: true, permissions: ['audit_logs.view'] }
      },
      {
        path: 'admin/rbac',
        name: 'Rbac',
        component: () => import('@/views/SuperAdminRbacView.vue'),
        meta: { requiresAuth: true, permissions: ['rbac.manage'] }
      },
      {
        path: 'rbac',
        name: 'RbacDirect',
        component: () => import('@/views/SuperAdminRbacView.vue'),
        meta: { requiresAuth: true, permissions: ['rbac.manage'] }
      },
      {
        path: 'offboarding',
        name: 'Offboarding',
        component: () => import('@/views/OffboardingView.vue'),
        meta: { requiresAuth: true }
      },
      {
        path: 'recruitment',
        name: 'Recruitment',
        component: () => import('@/views/RecruitmentAtsView.vue'),
        meta: { requiresAuth: true, permissions: ['ats.manage'] }
      },
      {
        path: 'users',
        name: 'UsersManagement',
        component: () => import('@/views/UsersManagementView.vue'),
        meta: { requiresAuth: true, permission: 'users.manage' }
      },
      {
        path: 'integrations',
        name: 'Integrations',
        component: () => import('@/views/IntegrationsView.vue'),
        meta: { requiresAuth: true, permission: 'rbac.manage' }
      },
      {
        path: 'ai-knowledge',
        name: 'AiKnowledgeAdmin',
        component: () => import('@/views/AiKnowledgeAdminView.vue'),
        meta: { requiresAuth: true, superAdminOnly: true }
      },
      {
        path: 'job-titles-registry',
        name: 'JobTitlesRegistry',
        component: () => import('@/views/JobTitlesRegistryView.vue'),
        meta: { requiresAuth: true, permission: 'rbac.manage' }
      },
      {
        path: 'custodies',
        name: 'FinancialCustodies',
        component: () => import('@/views/FinancialCustodiesView.vue'),
        meta: { requiresAuth: true }
      },
      {
        path: 'vehicles',
        name: 'ServiceVehicles',
        component: () => import('@/views/ServiceVehiclesView.vue'),
        meta: { requiresAuth: true }
      },
      {
        path: 'reports',
        name: 'ReportsCenter',
        component: () => import('@/views/ReportsCenterView.vue'),
        meta: { requiresAuth: true, permission: 'rbac.manage' }
      },
      {
        path: 'admin/kudos',
        name: 'SuperAdminKudos',
        component: () => import('@/views/SuperAdminKudosView.vue'),
        meta: { requiresAuth: true, permission: 'rbac.manage' }
      },
      {
        path: 'admin/biometric-devices',
        name: 'BiometricDevices',
        component: () => import('@/views/BiometricDevicesView.vue'),
        meta: { requiresAuth: true, requiresSuperAdmin: true }
      },
    ]
  },
  {
    path: '/:pathMatch(.*)*',
    redirect: '/'
  }
]

const router = createRouter({
  history: createWebHistory(),
  routes,
})

router.beforeEach((to, from, next) => {
  const token = localStorage.getItem('thebridge_token')
  const authStore = useAuthStore()
  
  if (to.meta.requiresAuth && !token) {
    next({ name: 'Login' })
  } else if (to.meta.guestOnly && token) {
    next({ name: 'OrgChart' })
  } else {
    let allowed = true
    const allPerms = authStore.allPermissions ?? []
    
    if (to.meta.requiresRole && authStore.user?.role?.name !== to.meta.requiresRole) {
      if (!authStore.isSuperAdmin) {
        allowed = false
      }
    }
    
    if (to.meta.permission && !authStore.isSuperAdmin) {
      if (!allPerms.includes('*') && !allPerms.includes(to.meta.permission)) {
        allowed = false
      }
    }
    
    if (to.meta.permissions && Array.isArray(to.meta.permissions) && !authStore.isSuperAdmin) {
      const hasPerm = to.meta.permissions.some(p => allPerms.includes('*') || allPerms.includes(p))
      if (!hasPerm) {
        allowed = false
      }
    }

    if (!allowed) {
      return next({ name: 'AccessDenied' })
    }
    next()
  }
})

export default router
