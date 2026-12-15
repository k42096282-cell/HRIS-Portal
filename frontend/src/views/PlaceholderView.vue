<template>
  <div class="bg-white p-8 rounded-2xl border border-gray-200/80 shadow-xs text-center max-w-xl mx-auto my-12">
    <div class="h-16 w-16 mx-auto rounded-2xl bg-[#365895]/10 text-[#365895] flex items-center justify-center text-3xl mb-4">
      🚧
    </div>
    <h2 class="text-xl font-bold text-gray-900 mb-2">{{ title || 'Operational Module Baseline' }}</h2>
    <p class="text-sm text-gray-500 mb-6">
      This module is scheduled for implementation in Phase 4 of the architectural plan. Database schemas, repositories, and policies are already initialized.
    </p>
    <router-link
      to="/org-chart"
      class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-[#365895] text-white text-sm font-semibold hover:bg-[#365895]/90 transition"
    >
      <span>←</span> Return to Org Chart
    </router-link>
  </div>
</template>

<script setup>
import { computed } from 'vue'
import { useRoute } from 'vue-router'

const route = useRoute()
const title = computed(() => route.meta?.title)
</script>
