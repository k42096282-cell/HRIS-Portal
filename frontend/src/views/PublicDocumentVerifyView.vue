<template>
  <div class="min-h-screen bg-gray-50 flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl shadow-xl max-w-md w-full p-8 text-center border-t-4 border-[#365895]">
      <div class="mb-6 flex justify-center">
        <div class="w-16 h-16 bg-emerald-100 text-emerald-600 rounded-full flex items-center justify-center text-3xl">
          ✓
        </div>
      </div>
      <h1 class="text-2xl font-bold text-gray-900 mb-2">{{ $t('documents.validCertificate') }}</h1>
      <p class="text-gray-500 mb-6">{{ $t('documents.verifiedByOfficial') }}</p>
      
      <div class="bg-gray-50 p-4 rounded-xl border border-gray-200 text-left space-y-3">
        <div>
          <div class="text-xs text-gray-500">Token</div>
          <div class="font-mono text-gray-800">{{ $route.params.token }}</div>
        </div>
        <div>
          <div class="text-xs text-gray-500">Document Type</div>
          <div class="font-medium">Salary Certificate</div>
        </div>
        <div>
          <div class="text-xs text-gray-500">Issue Date</div>
          <div class="font-medium">2026-09-01</div>
        </div>
      </div>
    </div>
  </div>
</template>
<script setup>
import { useRoute } from 'vue-router'
const route = useRoute()
</script>