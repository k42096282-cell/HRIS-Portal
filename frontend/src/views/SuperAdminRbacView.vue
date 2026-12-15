<template>
  <div class="space-y-6">
    <!-- Super Admin Header with Status Indicator -->
    <div class="bg-gradient-to-r from-slate-900 via-indigo-950 to-slate-900 border border-slate-800 rounded-3xl p-6 text-white shadow-xl flex flex-col md:flex-row items-start md:items-center justify-between gap-4">
      <div class="flex items-center gap-4">
        <div class="w-12 h-12 rounded-2xl bg-indigo-600/30 border border-indigo-400/30 flex items-center justify-center shadow-inner">
          <ShieldAlert class="w-6 h-6 text-indigo-400" />
        </div>
        <div>
          <div class="flex items-center gap-2 flex-wrap">
            <h1 class="text-xl font-bold tracking-tight text-white">مصفوفة الصلاحيات والحوكمة / RBAC Matrix</h1>
            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold uppercase bg-emerald-500/20 text-emerald-300 border border-emerald-500/30">
              Isolated Super Admin Governance
            </span>
          </div>
          <p class="text-xs text-slate-300 mt-1 max-w-2xl leading-relaxed">
            استعراض الوحدات الوظيفية للنظام، العمليات الدقيقة بداخل كل وحدة، ومنح الصلاحيات والتفويضات الإضافية للموظفين.
          </p>
        </div>
      </div>

      <div class="flex items-center gap-3">
        <button
          @click="showModuleCatalogModal = true"
          class="px-4 py-2 rounded-xl bg-white/10 hover:bg-white/20 border border-white/20 text-xs font-bold transition flex items-center gap-1.5 cursor-pointer"
        >
          <BookOpen class="w-4 h-4 text-indigo-300" />
          <span>دليل وحدات وعمليات النظام</span>
        </button>
      </div>
    </div>

    <!-- Universal Baseline Modules (Granted for ALL Employees by Default) -->
    <div class="bg-white rounded-3xl border border-slate-200/80 shadow-xs p-6 space-y-4">
      <div class="flex items-center justify-between flex-wrap gap-2 pb-3 border-b border-slate-100">
        <div class="flex items-center gap-2.5">
          <div class="w-8 h-8 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center font-bold">
            <Lock class="w-4 h-4" />
          </div>
          <div>
            <h2 class="text-base font-bold text-slate-900">الوحدات الأساسية الموحدة لجميع الموظفين (Universal Baseline)</h2>
            <p class="text-xs text-slate-500">هذه الخدمات الذاتية (8 وحدات) ممنوحة تلقائياً لجميع حسابات الموظفين دون استثناء.</p>
          </div>
        </div>
        <span class="px-3 py-1 rounded-full bg-emerald-100 text-emerald-800 text-xs font-bold font-mono">
          8 وحدات إلزامية مفعلة
        </span>
      </div>

      <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
        <div
          v-for="unit in universalUnits"
          :key="unit.key"
          class="p-3.5 rounded-2xl bg-slate-50 border border-slate-200/70 hover:bg-emerald-50/50 hover:border-emerald-200 transition"
        >
          <div class="flex items-center gap-2 mb-1.5">
            <component :is="unit.icon" class="w-4 h-4 text-emerald-600" />
            <span class="text-xs font-bold text-slate-800">{{ unit.name_ar }}</span>
          </div>
          <p class="text-[11px] text-slate-500 leading-tight">{{ unit.desc_ar }}</p>
        </div>
      </div>
    </div>

    <!-- Delegated Operational Units Matrix -->
    <div class="bg-white rounded-3xl border border-slate-200/80 shadow-xs p-6 space-y-6">
      <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-4 border-b border-slate-100">
        <div>
          <h2 class="text-base font-bold text-slate-900">الوحدات التخصصية وصلاحيات التفويض (Specialized Operational Units)</h2>
          <p class="text-xs text-slate-500 mt-0.5">تفاصيل العمليات المتاحة في كل وحدة وما تتيحه من إجراءات للمفوضين بها.</p>
        </div>

        <!-- Role / Profile Filter -->
        <div class="flex items-center gap-3">
          <label class="text-xs font-bold text-slate-600">الدور التشغيلي المعاين:</label>
          <select
            v-model="selectedRoleId"
            @change="loadRolePermissions"
            class="px-3.5 py-2 rounded-xl border border-slate-200 bg-white text-xs font-bold text-slate-800 focus:ring-2 focus:ring-[#365895] cursor-pointer"
          >
            <option v-for="r in roles" :key="r.id" :value="r.id">{{ r.name }}</option>
          </select>
        </div>
      </div>

      <!-- Modules Accordion Grid -->
      <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <div
          v-for="mod in operationalModules"
          :key="mod.id"
          class="border border-slate-200/90 rounded-2xl p-5 hover:border-[#365895]/40 transition space-y-3 bg-gradient-to-br from-white to-slate-50/40"
        >
          <div class="flex items-start justify-between">
            <div class="flex items-center gap-3">
              <div class="w-10 h-10 rounded-xl bg-blue-50 text-[#365895] flex items-center justify-center">
                <component :is="mod.icon" class="w-5 h-5" />
              </div>
              <div>
                <h3 class="text-sm font-bold text-slate-900">{{ mod.name_ar }}</h3>
                <span class="text-[11px] text-slate-400 font-mono">{{ mod.name_en }}</span>
              </div>
            </div>
            <span class="px-2 py-0.5 rounded-md text-[10px] font-bold bg-slate-100 text-slate-600">
              {{ mod.operations.length }} عمليات
            </span>
          </div>

          <p class="text-xs text-slate-600 leading-relaxed">{{ mod.description_ar }}</p>

          <!-- Operations List -->
          <div class="space-y-1.5 pt-2 border-t border-slate-100">
            <div
              v-for="op in mod.operations"
              :key="op.perm"
              class="flex items-center justify-between text-xs p-2 rounded-xl bg-white border border-slate-100"
            >
              <div class="space-y-0.5">
                <span class="font-bold text-slate-800 block">{{ op.name_ar }}</span>
                <span class="text-[10px] text-slate-400 font-mono">{{ op.perm }}</span>
              </div>

              <!-- Permission toggle -->
              <label class="relative inline-flex items-center cursor-pointer">
                <input
                  type="checkbox"
                  :checked="hasPermission(op.perm)"
                  @change="togglePermission(op.perm, $event.target.checked)"
                  :disabled="selectedRole?.slug === 'super-admin' || updating"
                  class="sr-only peer"
                />
                <div class="w-9 h-5 bg-slate-200 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:start-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-4 after:w-4 after:transition-all peer-checked:bg-[#365895]"></div>
              </label>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Module Catalog & Detailed Specs Modal -->
    <div v-if="showModuleCatalogModal" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 backdrop-blur-xs p-4">
      <div class="bg-white rounded-3xl shadow-2xl border border-slate-200 max-w-3xl w-full p-6 max-h-[85vh] flex flex-col">
        <div class="flex items-center justify-between pb-4 border-b border-slate-100">
          <div>
            <h3 class="text-lg font-bold text-slate-900">دليل الوحدات والعمليات الوظيفية / Operations Directory</h3>
            <p class="text-xs text-slate-500">شرح معماري وتفصيلي لما تقوم به كل عملية داخل النظام</p>
          </div>
          <button @click="showModuleCatalogModal = false" class="p-2 text-slate-400 hover:text-slate-600 rounded-xl cursor-pointer">✕</button>
        </div>

        <div class="flex-1 overflow-y-auto py-4 space-y-4">
          <div v-for="mod in operationalModules" :key="mod.id" class="p-4 rounded-2xl bg-slate-50 border border-slate-200/70 space-y-2">
            <div class="flex items-center gap-2">
              <span class="w-2.5 h-2.5 rounded-full bg-[#365895]"></span>
              <h4 class="font-bold text-sm text-slate-900">{{ mod.name_ar }} ({{ mod.name_en }})</h4>
            </div>
            <p class="text-xs text-slate-600">{{ mod.description_ar }}</p>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 pt-2">
              <div v-for="op in mod.operations" :key="op.perm" class="p-2.5 rounded-xl bg-white border border-slate-100 text-xs">
                <span class="font-bold text-indigo-950 block">{{ op.name_ar }}</span>
                <span class="text-slate-500 text-[11px] block mt-0.5">{{ op.action_summary }}</span>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue'
import apiClient from '@/services/api'
import { useToast } from '@/composables/useToast'
import {
  ShieldAlert, Lock, BookOpen, Clock, Calendar, Banknote, FileText,
  DoorOpen, Megaphone, Heart, Building2, Users, Handshake, CheckSquare,
  QrCode, MonitorCheck, HelpCircle, Settings, HardHat, FileSpreadsheet
} from 'lucide-vue-next'

const { showSuccess, showError } = useToast()

const roles = ref([])
const selectedRoleId = ref(null)
const rolePermissions = ref([])
const updating = ref(false)
const showModuleCatalogModal = ref(false)

const selectedRole = computed(() => roles.value.find(r => r.id === selectedRoleId.value))

// Universal 8 Baseline Units (Always available to every employee)
const universalUnits = [
  { key: 'attendance', name_ar: 'الحضور الذكي والبصمة', desc_ar: 'استعراض الحركات اليومية، التوقيت، ورصيد السماحية.', icon: Clock },
  { key: 'leaves', name_ar: 'الإجازات والأرصدة', desc_ar: 'التقديم على الإجازات والاطلاع على رصيد المادة 167.', icon: Calendar },
  { key: 'advances', name_ar: 'السلف المالية', desc_ar: 'طلب سلفة راتب ومتابعة دورة الموافقات وأمر الخزينة.', icon: Banknote },
  { key: 'payslips', name_ar: 'قسائم الرواتب', desc_ar: 'استعراض قسائم الرواتب الشهرية والبدلات والاستقطاعات.', icon: FileText },
  { key: 'offboarding', name_ar: 'براءة الذمة والاستقالة', desc_ar: 'تقديم الاستقالة، قائمة تسليم العهد، وحاسبة EOSG.', icon: DoorOpen },
  { key: 'announcements', name_ar: 'السياسات والتعاميم', desc_ar: 'الاطلاع على القرارات وتأكيد إيصالات القراءة.', icon: Megaphone },
  { key: 'kudos', name_ar: 'منصة تقدير للمكافآت', desc_ar: 'تبادل بطاقات التقدير واستبدال النقاط بالمكافآت.', icon: Heart },
  { key: 'org_chart', name_ar: 'الهيكل والوصف الوظيفي', desc_ar: 'استعراض الهيكل المعتمد وتحميل الوصف الوظيفي الخاص.', icon: Building2 },
]

// Delegated Operational Modules (Can be granted additionally to employees)
const operationalModules = [
  {
    id: 'leaves_admin',
    name_ar: 'إدارة وتدقيق الإجازات',
    name_en: 'Leave Administration',
    icon: Calendar,
    description_ar: 'اعتماد طلبات الإجازات المقدمة من الموظفين ومطابقتها مع التقارير الطبية وقانون العمل.',
    operations: [
      { perm: 'leaves.approve', name_ar: 'اعتماد ورفض طلبات الإجازات', action_summary: 'فحص الطلبات، مراجعة المرفقات الطبية، واتخاذ قرار الاعتماد أو الرفض مع بيان السبب.' },
      { perm: 'leaves.view_all', name_ar: 'استعراض سجل إجازات جميع الموظفين', action_summary: 'متابعة تقويم الإجازات على مستوى الإدارات والأقسام.' },
    ]
  },
  {
    id: 'payroll_admin',
    name_ar: 'معالجة مسيرات الرواتب',
    name_en: 'Payroll Processing Engine',
    icon: Banknote,
    description_ar: 'تشغيل المسير الشهري واحتساب الإضافي والخصومات وإصدار قسائم الرواتب الرسمية.',
    operations: [
      { perm: 'payroll.process', name_ar: 'تشغيل وتوليد المسير الشهري', action_summary: 'تجميع بيانات الحضور والسلف واحتساب المستحقات الإجمالية والصافية.' },
      { perm: 'advances.approve', name_ar: 'اعتماد سلف الموظفين وإصدار أوامر الدفع', action_summary: 'المصادقة النهائية على طلبات السلف وتوجيه أمر الدفع للخزينة.' },
    ]
  },
  {
    id: 'recruitment_ats',
    name_ar: 'التوظيف والاستقطاب (ATS)',
    name_en: 'Talent Acquisition & ATS',
    icon: Handshake,
    description_ar: 'إدارة خط المرشحين وتحويل المقبولين إلى موظفين مسكنين على الهيكل مباشرة.',
    operations: [
      { perm: 'ats.manage', name_ar: 'إدارة خط المرشحين والمقابلات', action_summary: 'استقبال السير الذاتية وتحديث مراحل التقييم والمقابلة.' },
      { perm: 'ats.convert', name_ar: 'تحويل المرشح إلى موظف نشط', action_summary: 'تسكين المرشح على مسمى وظيفي وشركة وتعيين مسؤوله المباشر.' },
    ]
  },
  {
    id: 'assets_custody',
    name_ar: 'العهد والمستودعات الإدارية',
    name_en: 'Asset Custody & Warehouse',
    icon: MonitorCheck,
    description_ar: 'صرف واسترداد العهد والأجهزة ومتابعة الرقم التسلسلي واستلام العهد عند إخلاء الطرف.',
    operations: [
      { perm: 'assets.manage', name_ar: 'تخصيص وتسليم العهد للموظف', action_summary: 'تسجيل الرقم التسلسلي للابتوب، الهاتف، أو السيارة وتوثيق استلام الموظف.' },
      { perm: 'assets.clearance', name_ar: 'مطابقة العهد في براءة الذمة', action_summary: 'فحص الأجهزة والتوقيع على إخلاء الطرف عند استقالة الموظف.' },
    ]
  },
  {
    id: 'policies_publish',
    name_ar: 'نشر التعاميم والسياسات',
    name_en: 'Corporate Policy Publishing',
    icon: Megaphone,
    description_ar: 'إصدار التعاميم الرسمية وتعيين درجة الأهمية وفرض إشعار القراءة وتتبع نسب الاطلاع.',
    operations: [
      { perm: 'announcements.manage', name_ar: 'نشر وتعديل التعاميم واللوائح', action_summary: 'رفع وثائق PDF وكتابة القرارات الإدارية وتحديد المستهدفين.' },
    ]
  },
  {
    id: 'helpdesk_tickets',
    name_ar: 'المكتب الفني وطلبات الموظفين',
    name_en: 'HR Service Desk',
    icon: HelpCircle,
    description_ar: 'استقبال استفسارات وطلبات الموظفين والرد عليها وحلها وفق اتفاقية مستوى الخدمة SLA.',
    operations: [
      { perm: 'tickets.manage', name_ar: 'معالجة تذاكر الدعم والرد عليها', action_summary: 'استقبال طلبات خطابات التعريف والتأمين والرد المباشر عليها.' },
    ]
  },
]

const fetchRoles = async () => {
  try {
    const res = await apiClient.get('/rbac/roles').catch(() => ({ data: [] }))
    roles.value = res.data || []
    if (roles.value.length > 0) {
      selectedRoleId.value = roles.value[0].id
      loadRolePermissions()
    }
  } catch (err) {
    console.error(err)
  }
}

const loadRolePermissions = () => {
  const role = roles.value.find(r => r.id === selectedRoleId.value)
  if (role) {
    rolePermissions.value = [...(role.permissions_json || [])]
  }
}

const hasPermission = (perm) => {
  return rolePermissions.value.includes(perm) || rolePermissions.value.includes('*')
}

const togglePermission = async (perm, isChecked) => {
  if (updating.value) return
  const role = selectedRole.value
  if (!role || role.slug === 'super-admin') return

  let updated = [...rolePermissions.value]
  if (isChecked) {
    if (!updated.includes(perm)) updated.push(perm)
  } else {
    updated = updated.filter(p => p !== perm)
  }

  updating.value = true
  try {
    await apiClient.put(`/rbac/roles/${role.id}/permissions`, { permissions: updated })
    rolePermissions.value = updated
    role.permissions_json = updated
    showSuccess('تم تحديث صلاحية الوحدة بنجاح.')
  } catch (e) {
    showError('فشل تحديث الصلاحية.')
  } finally {
    updating.value = false
  }
}

onMounted(() => {
  fetchRoles()
})
</script>
