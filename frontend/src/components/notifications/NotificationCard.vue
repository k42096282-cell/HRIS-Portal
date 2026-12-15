<template>
  <div
    class="rounded-2xl border transition-all duration-200 overflow-hidden"
    :class="[
      notification.read_at ? 'bg-white border-slate-200/80 shadow-2xs' : 'bg-blue-50/40 border-blue-200 shadow-xs ring-1 ring-blue-500/10',
      notification.requires_action && notification.action_status === 'pending' ? 'border-amber-300 bg-amber-50/25 ring-1 ring-amber-400/20' : '',
      notification.priority === 'urgent' && notification.action_status === 'pending' ? 'border-rose-300 bg-rose-50/25 ring-1 ring-rose-400/20' : ''
    ]"
  >
    <div class="p-4 sm:p-5">
      <!-- Priority Badge if Urgent / High -->
      <div v-if="notification.priority === 'urgent' || notification.priority === 'high'" class="flex items-center gap-1.5 mb-2.5">
        <span
          class="inline-flex items-center gap-1 text-[10px] font-black px-2 py-0.5 rounded-full"
          :class="notification.priority === 'urgent' ? 'bg-rose-100 text-rose-800 animate-pulse' : 'bg-amber-100 text-amber-800'"
        >
          <AlertTriangle class="w-3 h-3" />
          {{ notification.priority === 'urgent' ? 'إجراء عاجل وفوري' : 'أولوية هامة' }}
        </span>
      </div>

      <!-- Header with Icon & Type -->
      <div class="flex items-start justify-between gap-3 mb-2.5">
        <div class="flex items-center gap-3">
          <div
            class="w-10 h-10 rounded-xl flex items-center justify-center shrink-0 shadow-xs"
            :class="typeColorClass"
          >
            <component :is="typeIcon" class="w-5 h-5" />
          </div>
          <div>
            <div class="flex items-center gap-2 flex-wrap">
              <h4 class="text-sm font-bold text-slate-900 leading-snug">{{ notification.title }}</h4>
              <span
                v-if="!notification.read_at"
                class="w-2 h-2 rounded-full bg-blue-600 shrink-0"
                title="جديد"
              ></span>
              <span
                v-if="notification.requires_action"
                class="text-[10px] font-bold px-2 py-0.5 rounded-full"
                :class="statusBadgeClass"
              >
                {{ statusBadgeText }}
              </span>
            </div>
            <div class="text-[11px] text-slate-400 mt-0.5 flex items-center gap-2">
              <span v-if="notification.sender">{{ notification.sender.name }} ({{ notification.sender.employee_id }})</span>
              <span>&bull;</span>
              <span>{{ formatTime(notification.created_at) }}</span>
            </div>
          </div>
        </div>

        <button
          v-if="!notification.read_at"
          @click="$emit('mark-read', notification.id)"
          class="text-slate-400 hover:text-slate-600 p-1 rounded-lg hover:bg-slate-100 transition cursor-pointer"
          title="تحديد كمقروء"
        >
          <Check class="w-4 h-4" />
        </button>
      </div>

      <!-- Notification Message Body -->
      <p class="text-xs text-slate-700 leading-relaxed ps-13 mb-3">
        {{ notification.message }}
      </p>

      <!-- Action Card Payload (If approval details are attached) -->
      <div
        v-if="notification.metadata && Object.keys(notification.metadata).length > 0"
        class="ms-13 mb-3.5 bg-white/95 border border-slate-200/90 rounded-xl p-3 text-xs grid grid-cols-2 sm:grid-cols-3 gap-2.5 shadow-2xs"
      >
        <div v-if="notification.metadata.leave_type">
          <span class="text-slate-400 text-[10px] block font-medium">نوع الإجازة</span>
          <span class="font-bold text-slate-800">{{ formatLeaveType(notification.metadata.leave_type) }}</span>
        </div>
        <div v-if="notification.metadata.days_count">
          <span class="text-slate-400 text-[10px] block font-medium">المدة</span>
          <span class="font-extrabold text-[#365895]">{{ notification.metadata.days_count }} يوم</span>
        </div>
        <div v-if="notification.metadata.start_date">
          <span class="text-slate-400 text-[10px] block font-medium">الفترة الزمنية</span>
          <span class="font-mono text-slate-700 text-[11px]">{{ notification.metadata.start_date }} &larr; {{ notification.metadata.end_date }}</span>
        </div>
        <div v-if="notification.metadata.amount">
          <span class="text-slate-400 text-[10px] block font-medium">المبلغ المطلوب</span>
          <span class="font-bold text-emerald-700 font-mono">{{ Number(notification.metadata.amount).toLocaleString() }}</span>
        </div>
        <div v-if="notification.metadata.installments">
          <span class="text-slate-400 text-[10px] block font-medium">عدد الأقساط</span>
          <span class="font-bold text-slate-800">{{ notification.metadata.installments }} شهر</span>
        </div>
        <div v-if="notification.metadata.reference_no">
          <span class="text-slate-400 text-[10px] block font-medium">الرقم المرجعي</span>
          <span class="font-mono font-bold text-purple-700">{{ notification.metadata.reference_no }}</span>
        </div>
        <div v-if="notification.metadata.reason" class="col-span-2 sm:col-span-3">
          <span class="text-slate-400 text-[10px] block font-medium">المبررات والملاحظات</span>
          <span class="text-slate-700 italic text-[11px]">{{ notification.metadata.reason }}</span>
        </div>
      </div>

      <!-- Action Buttons Row (Interactive Direct Action) -->
      <div
        v-if="notification.requires_action"
        class="ms-13 pt-3 border-t border-slate-100 flex flex-wrap items-center justify-between gap-2"
      >
        <!-- Pending State: Interactive buttons directly inside the card -->
        <div v-if="notification.action_status === 'pending'" class="flex items-center gap-2 w-full sm:w-auto">
          
          <!-- Case A: Approve / Reject (Manager & HR Approval) -->
          <template v-if="notification.action_type === 'approve_reject'">
            <button
              @click="handleApprove"
              :disabled="loading"
              class="px-4 py-1.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl text-xs font-bold transition shadow-xs flex items-center gap-1.5 cursor-pointer disabled:opacity-50"
            >
              <CheckCircle2 class="w-3.5 h-3.5" />
              <span>{{ $t('notifications.approveBtn') }}</span>
            </button>
            
            <button
              @click="handleReject"
              :disabled="loading"
              class="px-4 py-1.5 bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 rounded-xl text-xs font-bold transition flex items-center gap-1.5 cursor-pointer disabled:opacity-50"
            >
              <XCircle class="w-3.5 h-3.5" />
              <span>{{ $t('notifications.rejectBtn') }}</span>
            </button>
          </template>

          <!-- Case B: Acknowledge & Sign (Memos & Policies) -->
          <template v-else-if="notification.action_type === 'acknowledge'">
            <button
              @click="handleAcknowledge"
              :disabled="loading"
              class="px-4 py-1.5 bg-purple-600 hover:bg-purple-700 text-white rounded-xl text-xs font-bold transition shadow-xs flex items-center gap-1.5 cursor-pointer disabled:opacity-50"
            >
              <FileSignature class="w-3.5 h-3.5" />
              <span>{{ $t('notifications.acknowledgeBtn') }}</span>
            </button>
          </template>
        </div>

        <!-- Completed States -->
        <div v-else class="flex items-center gap-2 text-xs font-bold">
          <span v-if="notification.action_status === 'approved'" class="text-emerald-700 flex items-center gap-1.5">
            <CheckCircle2 class="w-4 h-4 text-emerald-600" />
            {{ $t('notifications.approvedSuccess') }}
          </span>
          <span v-else-if="notification.action_status === 'rejected'" class="text-rose-700 flex items-center gap-1.5">
            <XCircle class="w-4 h-4 text-rose-600" />
            {{ $t('notifications.rejectedSuccess') }}
          </span>
          <span v-else-if="notification.action_status === 'acknowledged'" class="text-purple-700 flex items-center gap-1.5">
            <CheckCircle2 class="w-4 h-4 text-purple-600" />
            {{ $t('notifications.acknowledgedSuccess') }}
          </span>
        </div>

        <router-link
          v-if="notification.action_url"
          :to="notification.action_url"
          class="text-xs font-bold text-[#365895] hover:underline flex items-center gap-1"
        >
          <span>عرض الشاشة الكاملة</span>
          <ExternalLink class="w-3 h-3" />
        </router-link>
      </div>

      <!-- Action Link for non-approval notifications -->
      <div v-else-if="notification.action_url" class="ms-13 pt-2 text-right">
        <router-link
          :to="notification.action_url"
          class="text-xs font-bold text-[#365895] hover:underline inline-flex items-center gap-1"
        >
          <span>الانتقال للمعاينة</span>
          <ArrowLeft class="w-3 h-3" />
        </router-link>
      </div>
    </div>
  </div>
</template>

<script setup>
import { computed } from 'vue'
import {
  Calendar, CreditCard, Award, FileText, CheckCircle2,
  XCircle, Check, ArrowLeft, ExternalLink, Bell, AlertTriangle,
  FileSignature
} from 'lucide-vue-next'

const props = defineProps({
  notification: {
    type: Object,
    required: true,
  },
  loading: {
    type: Boolean,
    default: false,
  },
})

const emit = defineEmits(['approve', 'reject', 'acknowledge', 'mark-read'])

const typeIcon = computed(() => {
  switch (props.notification.type) {
    case 'leave_request':
    case 'leave_update':
      return Calendar
    case 'advance_request':
    case 'advance_update':
      return CreditCard
    case 'memo_acknowledgment':
    case 'memo_update':
      return FileSignature
    case 'kudos':
      return Award
    default:
      return Bell
  }
})

const typeColorClass = computed(() => {
  switch (props.notification.type) {
    case 'leave_request':
    case 'leave_update':
      return 'bg-blue-100 text-[#365895]'
    case 'advance_request':
    case 'advance_update':
      return 'bg-emerald-100 text-emerald-700'
    case 'memo_acknowledgment':
    case 'memo_update':
      return 'bg-purple-100 text-purple-700'
    case 'kudos':
      return 'bg-amber-100 text-amber-700'
    default:
      return 'bg-slate-100 text-slate-700'
  }
})

const statusBadgeClass = computed(() => {
  switch (props.notification.action_status) {
    case 'approved':
      return 'bg-emerald-100 text-emerald-800'
    case 'rejected':
      return 'bg-rose-100 text-rose-800'
    case 'acknowledged':
      return 'bg-purple-100 text-purple-800'
    default:
      return props.notification.priority === 'urgent'
        ? 'bg-rose-100 text-rose-800 border border-rose-300'
        : 'bg-amber-100 text-amber-900 border border-amber-300'
  }
})

const statusBadgeText = computed(() => {
  switch (props.notification.action_status) {
    case 'approved':
      return 'معتمد'
    case 'rejected':
      return 'مرفوض'
    case 'acknowledged':
      return 'موقع ومستلم'
    default:
      return props.notification.action_type === 'acknowledge' ? 'يتطلب توقيعك' : 'يتطلب موافقتك'
  }
})

const formatTime = (iso) => {
  if (!iso) return ''
  const d = new Date(iso)
  return d.toLocaleDateString('ar-SY', {
    month: 'short',
    day: 'numeric',
    hour: '2-digit',
    minute: '2-digit',
  })
}

const formatLeaveType = (type) => {
  const map = {
    annual: 'إجازة سنوية اعتيادية',
    sick_uncertified: 'مرضية بلا تقرير',
    sick: 'مرضية بتقرير طبي',
    maternity: 'إجازة أمومة',
    paternity: 'إجازة أبوة',
    marriage: 'إجازة زواج',
    bereavement: 'إجازة وفاة',
    hajj: 'إجازة حج',
    unpaid: 'إجازة بلا أجر',
  }
  return map[type] || type
}

const handleApprove = () => {
  emit('approve', props.notification)
}

const handleReject = () => {
  const notes = prompt('يرجى ذكر سبب الرفض (اختياري):')
  if (notes !== null) {
    emit('reject', { notification: props.notification, notes })
  }
}

const handleAcknowledge = () => {
  const notes = prompt('هل لديك أي تعليق أو إيضاح على استلام المذكرة (اختياري)؟')
  if (notes !== null) {
    emit('acknowledge', { notification: props.notification, notes })
  }
}
</script>
