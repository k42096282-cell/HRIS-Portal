<template>
  <div :class="['animate-pulse bg-slate-200/70 dark:bg-slate-700/50 rounded-xl', customClass]"></div>
</template>

<script setup>
defineProps({
  customClass: {
    type: String,
    default: 'h-4 w-full'
  }
})
</script>
