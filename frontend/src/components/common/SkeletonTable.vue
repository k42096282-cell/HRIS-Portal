<template>
  <div class="space-y-4">
    <!-- Header skeleton -->
    <div class="flex items-center justify-between pb-2 border-b border-slate-100">
      <SkeletonLoader custom-class="h-6 w-48 rounded-lg" />
      <SkeletonLoader custom-class="h-9 w-32 rounded-xl" />
    </div>

    <!-- Table Rows skeleton -->
    <div class="border border-slate-200/80 rounded-2xl overflow-hidden bg-white shadow-2xs">
      <div class="bg-slate-50/80 p-4 border-b border-slate-200/80 flex items-center justify-between gap-4">
        <SkeletonLoader v-for="i in cols" :key="'th-' + i" custom-class="h-4 w-24 rounded" />
      </div>
      <div class="divide-y divide-slate-100">
        <div v-for="r in rows" :key="'tr-' + r" class="p-4 flex items-center justify-between gap-4">
          <SkeletonLoader v-for="c in cols" :key="'td-' + r + '-' + c" :custom-class="'h-4 rounded ' + (c === 1 ? 'w-32' : 'w-20')" />
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import SkeletonLoader from './SkeletonLoader.vue'

defineProps({
  rows: {
    type: Number,
    default: 5
  },
  cols: {
    type: Number,
    default: 5
  }
})
</script>
