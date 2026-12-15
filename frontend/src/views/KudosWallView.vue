<template>
  <div class="space-y-6">
    <!-- Taqdeer Hero Header with Points Balance & Badges -->
    <div class="bg-gradient-to-r from-amber-500 via-yellow-500 to-amber-600 rounded-3xl p-6 sm:p-8 text-white shadow-lg relative overflow-hidden">
      <!-- Decorative background circles -->
      <div class="absolute -right-10 -bottom-10 w-64 h-64 bg-white/10 rounded-full blur-2xl pointer-events-none"></div>
      <div class="absolute left-1/3 -top-10 w-48 h-48 bg-yellow-300/20 rounded-full blur-xl pointer-events-none"></div>

      <div class="relative z-10 flex flex-col lg:flex-row justify-between items-start lg:items-center gap-6">
        <div>
          <div class="flex items-center gap-3">
            <span class="px-3 py-1 rounded-full bg-white/20 backdrop-blur-md text-xs font-black tracking-widest uppercase border border-white/30">
              Recognition Platform
            </span>
            <span class="text-xs bg-amber-900/30 px-2.5 py-1 rounded-full font-bold">
              نظام تقدير
            </span>
          </div>
          <h1 class="text-3xl sm:text-4xl font-black mt-2 tracking-tight">
            {{ $t('kudos.title') }}
          </h1>
          <p class="text-amber-100 text-sm mt-1 max-w-xl leading-relaxed">
            {{ $t('kudos.subtitle') }}
          </p>
        </div>

        <!-- Points Wallet & Quick Actions -->
        <div class="flex items-center gap-4 flex-wrap sm:flex-nowrap">
          <div class="bg-white/20 backdrop-blur-md border border-white/30 rounded-2xl p-4 text-center min-w-36">
            <span class="text-[11px] uppercase tracking-wider font-bold text-amber-100 block">
              {{ $t('kudos.pointsBalance') }}
            </span>
            <div class="text-3xl font-black mt-0.5 font-mono text-white flex items-center justify-center gap-1">
              <span>{{ userStats.current_points_balance || 0 }}</span>
              <span class="text-sm font-normal text-amber-200">pts</span>
            </div>
          </div>

          <div class="flex flex-col gap-2">
            <button
              @click="showSendModal = true"
              class="px-5 py-2.5 rounded-xl bg-slate-900 hover:bg-slate-800 text-white font-bold text-sm shadow-md transition cursor-pointer flex items-center justify-center gap-2"
            >
              <Send class="w-4 h-4 text-amber-400" />
              <span>{{ $t('kudos.sendKudos') }}</span>
            </button>
            <button
              @click="showRedeemModal = true"
              class="px-5 py-2.5 rounded-xl bg-white text-amber-900 hover:bg-amber-50 font-bold text-sm shadow-md transition cursor-pointer flex items-center justify-center gap-2"
            >
              <Award class="w-4 h-4 text-amber-600" />
              <span>{{ $t('kudos.redeemPoints') }}</span>
            </button>
          </div>
        </div>
      </div>

      <!-- Quick category filter pills -->
      <div class="mt-6 pt-5 border-t border-white/20 flex items-center gap-2 overflow-x-auto pb-1 text-xs font-bold">
        <button
          v-for="cat in categoryFilters"
          :key="cat.key"
          @click="selectCategory(cat.key)"
          :class="selectedCategory === cat.key ? 'bg-white text-slate-900 shadow-xs' : 'bg-white/15 text-white hover:bg-white/25'"
          class="px-3.5 py-1.5 rounded-full transition cursor-pointer whitespace-nowrap flex items-center gap-1.5"
        >
          <span>{{ cat.icon }}</span>
          <span>{{ cat.label }}</span>
        </button>
      </div>
    </div>

    <!-- Main Content Grid -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
      <!-- Feed Section (2 cols) -->
      <div class="lg:col-span-2 space-y-5">
        <!-- Skeleton Loading Feed -->
        <div v-if="loadingFeed" class="space-y-4">
          <div v-for="n in 3" :key="n" class="bg-white rounded-3xl border border-gray-200/80 p-6 space-y-4 shadow-xs">
            <div class="flex items-center gap-3">
              <SkeletonLoader width="40px" height="40px" radius="12px" />
              <div class="space-y-2 flex-1">
                <SkeletonLoader width="140px" height="14px" />
                <SkeletonLoader width="90px" height="10px" />
              </div>
            </div>
            <SkeletonLoader width="100%" height="45px" />
            <div class="flex gap-4 pt-2">
              <SkeletonLoader width="80px" height="26px" radius="8px" />
              <SkeletonLoader width="80px" height="26px" radius="8px" />
            </div>
          </div>
        </div>

        <div v-else-if="!kudosFeed.length" class="p-12 text-center bg-white rounded-2xl border border-dashed border-gray-300">
          <Award class="w-12 h-12 text-amber-400 mx-auto mb-3 opacity-60" />
          <h3 class="text-base font-bold text-slate-700">لا توجد منشورات تقدير حالياً في هذه الفئة</h3>
          <p class="text-xs text-slate-400 mt-1">كن أول من يقدر جهود زميل اليوم واكسبه نقاطاً وجوائز نقدية!</p>
        </div>

        <!-- Feed Post Cards styled after Taqdeer PPT -->
        <div
          v-for="post in kudosFeed"
          :key="post.id"
          class="bg-white rounded-3xl border border-gray-200/80 shadow-xs hover:shadow-md transition-all overflow-hidden"
        >
          <!-- Top Badge Ribbon -->
          <div class="px-6 pt-5 pb-3 flex items-center justify-between border-b border-gray-100 flex-wrap gap-2">
            <div class="flex items-center gap-2">
              <span :class="categoryBadgeStyle(post.category)" class="px-3 py-1 rounded-full text-xs font-extrabold flex items-center gap-1.5">
                <span>{{ categoryIcon(post.category) }}</span>
                <span>{{ formatCategoryName(post.category) }}</span>
              </span>
              <span v-if="post.badge_type" class="px-2.5 py-0.5 rounded-lg bg-blue-50 text-blue-700 border border-blue-200 text-xs font-bold">
                {{ post.badge_type }}
              </span>
            </div>

            <!-- Points value tag -->
            <div class="flex items-center gap-1 text-xs font-extrabold px-3 py-1 rounded-full bg-amber-50 text-amber-700 border border-amber-200">
              <Sparkles class="w-3.5 h-3.5 text-amber-500" />
              <span>+{{ post.points }} {{ $t('kudos.points') }}</span>
            </div>
          </div>

          <div class="p-6 space-y-4">
            <!-- Author -> Recipient Header -->
            <div class="flex items-center justify-between">
              <div class="flex items-center gap-3">
                <div class="w-11 h-11 rounded-2xl bg-gradient-to-tr from-amber-500 to-yellow-400 text-white font-bold flex items-center justify-center text-sm shadow-xs">
                  {{ post.sender?.name?.charAt(0) || 'U' }}
                </div>
                <div>
                  <div class="text-sm font-bold text-slate-900 flex items-center gap-1.5 flex-wrap">
                    <span>{{ post.sender?.name }}</span>
                    <span class="text-slate-400 font-normal text-xs">كـرّم 🌟</span>
                    <span class="text-[#365895] underline decoration-blue-200 underline-offset-2">{{ post.receiver?.name }}</span>
                  </div>
                  <div class="text-xs text-slate-400 mt-0.5">
                    {{ post.receiver?.position?.title || 'Team Member' }} &bull; {{ formatDate(post.created_at) }}
                  </div>
                </div>
              </div>
            </div>

            <!-- Team Members Mention (if team award) -->
            <div v-if="post.team_members_json && post.team_members_json.length" class="p-3 bg-amber-50/60 rounded-xl border border-amber-200/60 text-xs text-amber-900">
              <strong class="font-bold">فريق العمل المرشح:</strong>
              <div class="flex flex-wrap gap-1.5 mt-1.5">
                <span v-for="m in post.team_members_json" :key="m" class="px-2 py-0.5 rounded-md bg-white border border-amber-200 text-slate-700 font-medium">
                  {{ m }}
                </span>
              </div>
            </div>

            <!-- Story / Recognition Message -->
            <p class="text-slate-700 text-sm leading-relaxed whitespace-pre-wrap">
              {{ post.message }}
            </p>

            <!-- Hashtags / Core Values -->
            <div v-if="post.core_value" class="flex flex-wrap gap-1.5 pt-1">
              <span
                v-for="tag in post.core_value.split(',')"
                :key="tag"
                class="px-2.5 py-0.5 rounded-md text-[11px] font-bold bg-slate-100 text-slate-600 hover:bg-slate-200 transition"
              >
                #{{ tag.trim() }}
              </span>
            </div>

            <!-- Optional Image (Lazy loaded) -->
            <div v-if="post.image_url" class="rounded-2xl overflow-hidden border border-slate-200 max-h-72">
              <img :src="post.image_url" alt="Recognition Attachment" loading="lazy" decoding="async" class="w-full h-full object-cover" />
            </div>

            <!-- Footer: Like & Comment Controls -->
            <div class="pt-3 border-t border-gray-100 flex items-center justify-between text-xs">
              <div class="flex items-center gap-4">
                <button
                  @click="toggleLike(post)"
                  class="flex items-center gap-1.5 px-3 py-1.5 rounded-xl font-bold transition cursor-pointer"
                  :class="post.user_has_liked ? 'bg-amber-100 text-amber-900' : 'bg-gray-100 text-gray-700 hover:bg-gray-200'"
                >
                  <ThumbsUp class="w-3.5 h-3.5" :class="post.user_has_liked ? 'fill-current text-amber-600' : ''" />
                  <span>{{ post.likes_count || 0 }} {{ $t('kudos.like') }}</span>
                </button>

                <button
                  @click="post.showComments = !post.showComments"
                  class="flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-gray-100 text-gray-700 hover:bg-gray-200 font-bold transition cursor-pointer"
                >
                  <MessageSquare class="w-3.5 h-3.5 text-gray-500" />
                  <span>{{ post.comments?.length || 0 }} {{ $t('kudos.comments') }}</span>
                </button>
              </div>
            </div>

            <!-- Comments Thread -->
            <div v-if="post.showComments" class="space-y-3 pt-3 border-t border-gray-100 bg-slate-50/50 p-4 rounded-2xl">
              <div v-for="c in post.comments" :key="c.id" class="text-xs space-y-1">
                <div class="flex items-center gap-2">
                  <span class="font-bold text-slate-800">{{ c.user?.name }}</span>
                  <span class="text-[10px] text-slate-400">{{ formatDate(c.created_at) }}</span>
                </div>
                <p class="text-slate-600 bg-white p-2.5 rounded-xl border border-gray-200/60">{{ c.comment }}</p>
              </div>

              <!-- Comment Input Form -->
              <div class="flex gap-2 pt-2">
                <input
                  v-model="post.newComment"
                  @keyup.enter="submitComment(post)"
                  type="text"
                  :placeholder="$t('kudos.comment')"
                  class="flex-1 px-3 py-2 rounded-xl border border-gray-300 text-xs focus:ring-2 focus:ring-amber-500 focus:outline-none bg-white"
                />
                <button
                  @click="submitComment(post)"
                  class="px-3.5 py-2 bg-amber-500 hover:bg-amber-600 text-white rounded-xl text-xs font-bold cursor-pointer transition"
                >
                  <Send class="w-3.5 h-3.5" />
                </button>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- Right Column: Cash Rewards Package + Leaderboard (1 col) -->
      <div class="space-y-6">
        <!-- Cash Rewards Catalogue Card (Directly from Taqdeer PPT) -->
        <div class="bg-white rounded-3xl border border-gray-200/80 shadow-xs p-6 space-y-4">
          <div class="flex items-center gap-2.5">
            <div class="w-9 h-9 rounded-xl bg-amber-100 text-amber-700 flex items-center justify-center font-bold">
              <Coins class="w-5 h-5" />
            </div>
            <div>
              <h3 class="font-extrabold text-slate-900 text-sm">{{ $t('kudos.cashRewards') }}</h3>
              <p class="text-[11px] text-slate-400">صرف النقاط لمكافآت نقدية في الراتب</p>
            </div>
          </div>

          <div class="space-y-2.5">
            <div
              v-for="pkg in cashTiers"
              :key="pkg.tier"
              class="p-3.5 rounded-2xl border transition-all flex items-center justify-between"
              :class="userStats.current_points_balance >= pkg.points ? 'bg-gradient-to-r from-amber-50 to-yellow-50/50 border-amber-200' : 'bg-slate-50 border-slate-200/80 opacity-75'"
            >
              <div class="flex items-center gap-3">
                <span class="text-2xl">{{ pkg.badgeEmoji }}</span>
                <div>
                  <h4 class="font-bold text-xs text-slate-900">{{ pkg.title }}</h4>
                  <span class="text-[11px] font-mono font-bold text-amber-700">{{ pkg.cash }} SYP</span>
                </div>
              </div>

              <button
                @click="quickRedeem(pkg.tier)"
                :disabled="userStats.current_points_balance < pkg.points || redeeming"
                class="px-3 py-1.5 rounded-xl text-xs font-bold transition cursor-pointer disabled:opacity-40 disabled:cursor-not-allowed"
                :class="userStats.current_points_balance >= pkg.points ? 'bg-amber-500 hover:bg-amber-600 text-white shadow-xs' : 'bg-slate-200 text-slate-500'"
              >
                {{ pkg.points }} pts
              </button>
            </div>
          </div>

          <div class="p-3 rounded-xl bg-blue-50 border border-blue-200/60 text-[11px] text-blue-900 space-y-1">
            <p><strong>قواعد الصرف:</strong> تجمع الطلبات بالأسبوع الأول من كل شهر ويحول المبلغ للحساب المصرفي بعد اقتطاع ضريبة الدخل.</p>
            <p class="text-blue-700 font-semibold">الحد الأقصى للاستبدال: 2500 نقطة لكل ربع سنة.</p>
          </div>
        </div>

        <!-- Leaderboard (Top Recognized Ambassadors) -->
        <div class="bg-white rounded-3xl border border-gray-200/80 shadow-xs p-6 space-y-4">
          <div class="flex items-center gap-2.5">
            <div class="w-9 h-9 rounded-xl bg-purple-100 text-purple-700 flex items-center justify-center font-bold">
              <Trophy class="w-5 h-5" />
            </div>
            <div>
              <h3 class="font-extrabold text-slate-900 text-sm">{{ $t('kudos.leaderboard') }}</h3>
              <p class="text-[11px] text-slate-400">سفراء التقدير الأكثر تميزاً</p>
            </div>
          </div>

          <div class="divide-y divide-gray-100">
            <div
              v-for="(leader, idx) in leaderboard"
              :key="leader.receiver_id"
              class="py-3 flex items-center justify-between gap-3"
            >
              <div class="flex items-center gap-3 min-w-0">
                <span
                  class="w-6 h-6 rounded-full flex items-center justify-center font-black text-xs shrink-0"
                  :class="idx === 0 ? 'bg-amber-400 text-slate-900' : (idx === 1 ? 'bg-slate-300 text-slate-900' : (idx === 2 ? 'bg-amber-600 text-white' : 'bg-slate-100 text-slate-600'))"
                >
                  {{ idx + 1 }}
                </span>

                <div class="truncate">
                  <p class="font-bold text-xs text-slate-900 truncate">{{ leader.receiver?.name }}</p>
                  <p class="text-[11px] text-slate-400 truncate">{{ leader.receiver?.position?.title || 'Colleague' }}</p>
                </div>
              </div>

              <div class="text-right shrink-0">
                <span class="text-xs font-black font-mono text-amber-600">{{ leader.total_points || 0 }}</span>
                <span class="text-[10px] text-slate-400 block">pts</span>
              </div>
            </div>

            <div v-if="!leaderboard.length" class="py-6 text-center text-xs text-slate-400">
              لوحة المتصدرين قيد التحديث...
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Modal: Send Recognition -->
    <div v-if="showSendModal" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 backdrop-blur-xs p-4">
      <div class="bg-white rounded-3xl shadow-xl border border-slate-200 max-w-lg w-full p-6 space-y-4">
        <div class="flex items-center justify-between pb-3 border-b border-gray-100">
          <div class="flex items-center gap-2.5">
            <div class="w-8 h-8 rounded-xl bg-amber-100 text-amber-700 flex items-center justify-center font-bold">
              <Send class="w-4 h-4" />
            </div>
            <h3 class="font-bold text-slate-900 text-base">{{ $t('kudos.sendKudos') }}</h3>
          </div>
          <button @click="showSendModal = false" class="text-slate-400 hover:text-slate-600 cursor-pointer">✕</button>
        </div>

        <form @submit.prevent="submitSendKudos" class="space-y-4">
          <!-- Colleague select & multi-tagging -->
          <div>
            <label class="block text-xs font-bold text-slate-700 mb-1.5">الزميل المكرم الأساسي *</label>
            <select v-model="sendForm.receiver_id" required class="w-full px-3.5 py-2.5 rounded-xl border border-gray-300 text-sm focus:ring-2 focus:ring-amber-500 bg-white font-medium">
              <option value="" disabled>اختر الزميل المراد تقديره</option>
              <option v-for="u in colleagueOptions" :key="u.id" :value="u.id">
                {{ u.name }} ({{ u.employee_id }})
              </option>
            </select>
          </div>

          <!-- Multi-tag teammates -->
          <div>
            <label class="block text-xs font-bold text-slate-700 mb-1.5">الإشارة لزملاء آخرين بفريق العمل (تاغ جماعي - اختياري)</label>
            <div class="flex flex-wrap gap-1.5 max-h-32 overflow-y-auto p-2.5 rounded-xl border border-gray-200 bg-slate-50">
              <label
                v-for="u in colleagueOptions.filter(col => col.id !== sendForm.receiver_id)"
                :key="u.id"
                class="flex items-center gap-1.5 text-xs bg-white px-2.5 py-1 rounded-lg border border-gray-200 cursor-pointer hover:bg-amber-50 transition"
              >
                <input
                  type="checkbox"
                  :value="u.name"
                  v-model="sendForm.team_members"
                  class="rounded text-amber-600 focus:ring-amber-500"
                />
                <span class="text-slate-800 font-medium">{{ u.name }}</span>
              </label>
            </div>
          </div>

          <!-- Post Category (Thank You, Good Job, Impressive, Employee of Month, Badge) -->
          <div>
            <label class="block text-xs font-bold text-slate-700 mb-1.5">{{ $t('kudos.postCategory') }} *</label>
            <select v-model="sendForm.category" required class="w-full px-3.5 py-2.5 rounded-xl border border-gray-300 text-sm focus:ring-2 focus:ring-amber-500 bg-white font-medium">
              <option value="thank_you">{{ $t('kudos.thankYou') }}</option>
              <option value="good_job">{{ $t('kudos.goodJob') }}</option>
              <option value="impressive">{{ $t('kudos.impressive') }}</option>
              <option value="employee_of_month">{{ $t('kudos.employeeOfTheMonth') }}</option>
              <option value="badge">{{ $t('kudos.quarterlyBadge') }}</option>
            </select>
          </div>

          <!-- Badge title (if badge category) -->
          <div v-if="sendForm.category === 'badge'">
            <label class="block text-xs font-bold text-slate-700 mb-1.5">{{ $t('kudos.badgeType') }}</label>
            <select v-model="sendForm.badge_type" class="w-full px-3.5 py-2.5 rounded-xl border border-gray-300 text-sm focus:ring-2 focus:ring-amber-500 bg-white">
              <option value="Efficiency Driver">Efficiency Driver (محرك الكفاءة)</option>
              <option value="Achiever">Achiever (المنجز المتميز)</option>
              <option value="Team Player">Team Player (روح الفريق والتعاون)</option>
            </select>
          </div>

          <!-- Core Value / Hashtags -->
          <div>
            <label class="block text-xs font-bold text-slate-700 mb-1.5">{{ $t('kudos.coreValue') }}</label>
            <input
              v-model="sendForm.core_value"
              type="text"
              placeholder="Innovation, Can_do, Getting_it_done, Active_Collaborating"
              class="w-full px-3.5 py-2.5 rounded-xl border border-gray-300 text-sm focus:ring-2 focus:ring-amber-500"
            />
          </div>

          <!-- Message -->
          <div>
            <label class="block text-xs font-bold text-slate-700 mb-1.5">{{ $t('kudos.message') }} *</label>
            <textarea
              v-model="sendForm.message"
              rows="4"
              required
              placeholder="اكتب تفاصيل الإنجاز أو الموقف المميز الذي يستحق التقدير بكل وضوح..."
              class="w-full px-3.5 py-2.5 rounded-xl border border-gray-300 text-sm focus:ring-2 focus:ring-amber-500"
            ></textarea>
          </div>

          <div class="flex justify-end gap-2.5 pt-2">
            <button type="button" @click="showSendModal = false" class="px-4 py-2 rounded-xl border border-gray-300 text-xs font-bold text-slate-700">إلغاء</button>
            <button type="submit" :disabled="sendingKudos" class="px-5 py-2 rounded-xl bg-amber-500 hover:bg-amber-600 text-white text-xs font-bold shadow-xs">
              {{ sendingKudos ? 'جاري الإرسال...' : 'نشر التقدير الآن' }}
            </button>
          </div>
        </form>
      </div>
    </div>

    <!-- Modal: Redeem Points for Cash -->
    <div v-if="showRedeemModal" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 backdrop-blur-xs p-4">
      <div class="bg-white rounded-3xl shadow-xl border border-slate-200 max-w-md w-full p-6 space-y-4">
        <div class="flex items-center justify-between pb-3 border-b border-gray-100">
          <div class="flex items-center gap-2.5">
            <div class="w-8 h-8 rounded-xl bg-amber-100 text-amber-700 flex items-center justify-center font-bold">
              <Coins class="w-4 h-4" />
            </div>
            <h3 class="font-bold text-slate-900 text-base">{{ $t('kudos.redeemPoints') }}</h3>
          </div>
          <button @click="showRedeemModal = false" class="text-slate-400 hover:text-slate-600 cursor-pointer">✕</button>
        </div>

        <p class="text-xs text-slate-600">
          رصيدك الحالي: <strong class="text-amber-600 font-mono text-sm">{{ userStats.current_points_balance || 0 }} نقطة</strong>. اختر باقة الجائزة النقدية المطلوبة ليتم تحويلها لراتبك.
        </p>

        <div class="space-y-2">
          <button
            v-for="pkg in cashTiers"
            :key="pkg.tier"
            @click="quickRedeem(pkg.tier)"
            :disabled="userStats.current_points_balance < pkg.points || redeeming"
            class="w-full p-3 rounded-2xl border text-left flex items-center justify-between transition cursor-pointer disabled:opacity-40"
            :class="userStats.current_points_balance >= pkg.points ? 'border-amber-300 hover:bg-amber-50' : 'border-slate-200 bg-slate-50'"
          >
            <div>
              <p class="font-bold text-xs text-slate-900">{{ pkg.title }}</p>
              <p class="text-[11px] text-amber-600 font-mono font-bold">{{ pkg.cash }} ليرة سورية</p>
            </div>
            <span class="text-xs font-mono font-bold px-2.5 py-1 rounded-lg bg-amber-100 text-amber-900">
              {{ pkg.points }} pts
            </span>
          </button>
        </div>

        <div class="flex justify-end pt-2">
          <button type="button" @click="showRedeemModal = false" class="px-4 py-2 rounded-xl border border-gray-300 text-xs font-bold text-slate-700">إغلاق</button>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, reactive, onMounted } from 'vue'
import apiClient from '@/services/api'
import { useToast } from '@/composables/useToast'
import { Send, Award, ThumbsUp, MessageSquare, Coins, Trophy, Sparkles } from 'lucide-vue-next'
import SkeletonLoader from '@/components/common/SkeletonLoader.vue'

const { showSuccess, showError } = useToast()

const kudosFeed = ref([])
const leaderboard = ref([])
const userStats = ref({})
const loadingFeed = ref(false)
const selectedCategory = ref('all')

const showSendModal = ref(false)
const showRedeemModal = ref(false)
const sendingKudos = ref(false)
const redeeming = ref(false)
const colleagueOptions = ref([])

const categoryFilters = [
  { key: 'all', label: 'الكل / All', icon: '✨' },
  { key: 'thank_you', label: 'Thank You (8)', icon: '🤝' },
  { key: 'good_job', label: 'Good Job (16)', icon: '👏' },
  { key: 'impressive', label: 'Impressive (32)', icon: '🔥' },
  { key: 'employee_of_month', label: 'Employee of Month (48)', icon: '🏆' },
  { key: 'badge', label: 'Quarterly Badge (60)', icon: '🎖️' },
]

const cashTiers = [
  { tier: 'bronze', title: 'Bronze Award', cash: '25,000', points: 250, badgeEmoji: '🥉' },
  { tier: 'silver', title: 'Silver Award', cash: '50,000', points: 500, badgeEmoji: '🥈' },
  { tier: 'gold', title: 'Gold Award', cash: '100,000', points: 1000, badgeEmoji: '🥇' },
  { tier: 'platinum', title: 'Platinum Award', cash: '250,000', points: 2500, badgeEmoji: '👑' },
  { tier: 'year_end', title: 'Year-End Award', cash: '500,000', points: 5000, badgeEmoji: '🎉' },
]

const sendForm = reactive({
  receiver_id: '',
  team_members: [],
  category: 'thank_you',
  badge_type: 'Efficiency Driver',
  core_value: 'Innovation, Can_do',
  message: '',
})

const formatCategoryName = (cat) => {
  const map = {
    thank_you: 'Thank You',
    good_job: 'Good Job',
    impressive: 'Impressive',
    employee_of_month: 'Employee of the Month',
    badge: 'Quarterly Badge Award',
  }
  return map[cat] || cat
}

const categoryIcon = (cat) => {
  const map = {
    thank_you: '🤝',
    good_job: '👏',
    impressive: '🔥',
    employee_of_month: '🏆',
    badge: '🎖️',
  }
  return map[cat] || '⭐'
}

const categoryBadgeStyle = (cat) => {
  const map = {
    thank_you: 'bg-emerald-50 text-emerald-800 border border-emerald-200',
    good_job: 'bg-blue-50 text-blue-800 border border-blue-200',
    impressive: 'bg-purple-50 text-purple-800 border border-purple-200',
    employee_of_month: 'bg-amber-100 text-amber-900 border border-amber-300',
    badge: 'bg-rose-50 text-rose-800 border border-rose-200',
  }
  return map[cat] || 'bg-slate-100 text-slate-800'
}

const formatDate = (dateStr) => {
  if (!dateStr) return ''
  const d = new Date(dateStr)
  return d.toLocaleDateString()
}

const fetchFeed = async () => {
  loadingFeed.value = true
  try {
    const params = selectedCategory.value !== 'all' ? { category: selectedCategory.value } : {}
    const res = await apiClient.get('/kudos', { params })
    kudosFeed.value = (res.data?.feed?.data || []).map(p => ({
      ...p,
      showComments: false,
      newComment: '',
    }))
    userStats.value = res.data?.user_stats || {}
  } catch (err) {
    console.error(err)
  } finally {
    loadingFeed.value = false
  }
}

const fetchLeaderboard = async () => {
  try {
    const res = await apiClient.get('/kudos/leaderboard')
    leaderboard.value = res.data || []
  } catch (err) {
    console.error(err)
  }
}

const fetchColleagues = async () => {
  try {
    const res = await apiClient.get('/users?per_page=100').catch(() => ({ data: { data: [] } }))
    colleagueOptions.value = res.data?.data || res.data || []
  } catch (err) {
    console.error(err)
  }
}

const selectCategory = (cat) => {
  selectedCategory.value = cat
  fetchFeed()
}

const toggleLike = async (post) => {
  const prevLiked = post.user_has_liked
  const prevCount = post.likes_count || 0
  // Optimistic update
  post.user_has_liked = !prevLiked
  post.likes_count = prevLiked ? Math.max(0, prevCount - 1) : prevCount + 1
  try {
    const res = await apiClient.post(`/kudos/${post.id}/like`)
    post.user_has_liked = res.data.liked
    post.likes_count = res.data.likes_count
  } catch (err) {
    // Rollback on error
    post.user_has_liked = prevLiked
    post.likes_count = prevCount
    showError('Failed to toggle like.')
  }
}

const submitComment = async (post) => {
  if (!post.newComment || !post.newComment.trim()) return
  try {
    const res = await apiClient.post(`/kudos/${post.id}/comment`, { comment: post.newComment.trim() })
    if (!post.comments) post.comments = []
    post.comments.push(res.data.comment)
    post.newComment = ''
    showSuccess('Comment added!')
  } catch (err) {
    showError('Failed to add comment.')
  }
}

const submitSendKudos = async () => {
  sendingKudos.value = true
  try {
    await apiClient.post('/kudos', {
      ...sendForm,
      team_members_json: sendForm.team_members,
    })
    showSuccess('تم نشر التقدير بنجاح وإضافة النقاط للموظف!')
    showSendModal.value = false
    sendForm.message = ''
    fetchFeed()
    fetchLeaderboard()
  } catch (err) {
    showError(err.response?.data?.message || 'فشل نشر التقدير.')
  } finally {
    sendingKudos.value = false
  }
}

const quickRedeem = async (tier) => {
  redeeming.value = true
  try {
    const res = await apiClient.post('/kudos/redeem', { tier })
    showSuccess(res.data.message || 'تم تقديم طلب الاستبدال بنجاح!')
    showRedeemModal.value = false
    fetchFeed()
  } catch (err) {
    showError(err.response?.data?.message || 'فشل استبدال النقاط.')
  } finally {
    redeeming.value = false
  }
}

onMounted(() => {
  fetchFeed()
  fetchLeaderboard()
  fetchColleagues()
})
</script>
