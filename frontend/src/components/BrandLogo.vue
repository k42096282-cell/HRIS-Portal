<template>
  <div class="flex items-center gap-3">
    <!-- SVG Vector Logo with Exact Brand Color and No Background -->
    <div
      class="flex items-center justify-center shrink-0 transition-transform duration-200 hover:scale-105"
      :class="containerClass"
    >
      <img
        src="/the-bridge-logo.svg"
        alt="The Bridge Co."
        class="w-full h-full object-contain"
      />
    </div>

    <!-- Optional App Title & Subtitle when expanded -->
    <div v-if="!collapsed" class="flex flex-col text-start">
      <span class="font-extrabold text-base tracking-tight text-[#1E293B] leading-tight">
        {{ $t('common.appName') || 'The Bridge Holding Co.' }}
      </span>
      <span class="text-[11px] text-slate-500 font-medium">
        {{ $t('common.portalSubTitle') || 'بوابة الموارد البشرية والخدمات الذاتية' }}
      </span>
    </div>
  </div>
</template>

<script setup>
import { computed } from 'vue'

const props = defineProps({
  collapsed: {
    type: Boolean,
    default: false
  },
  size: {
    type: String,
    default: 'md' // sm, md, lg, xl
  }
})

const containerClass = computed(() => {
  switch (props.size) {
    case 'sm':
      return 'w-28 h-8'
    case 'lg':
      return 'w-56 h-16'
    case 'xl':
      return 'w-72 h-20'
    default:
      // md default for Navbar: clear and prominent without background
      return 'w-44 h-11'
  }
})
</script>
