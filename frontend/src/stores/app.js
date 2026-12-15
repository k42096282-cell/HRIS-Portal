import { defineStore } from 'pinia'
import { ref, computed } from 'vue'
import apiClient from '@/services/api'
import i18n from '@/i18n'

export const useAppStore = defineStore('app', () => {
  const currentLocale = ref(localStorage.getItem('thebridge_locale') || 'en')
  const direction = computed(() => (currentLocale.value === 'ar' ? 'rtl' : 'ltr'))

  const initLocale = () => {
    applyLocale(currentLocale.value)
  }

  const setLocale = (locale) => {
    currentLocale.value = locale
    localStorage.setItem('thebridge_locale', locale)
    applyLocale(locale)
  }

  const toggleLocale = () => {
    const nextLocale = currentLocale.value === 'en' ? 'ar' : 'en'
    setLocale(nextLocale)
  }

  const applyLocale = (locale) => {
    i18n.global.locale.value = locale
    const dir = locale === 'ar' ? 'rtl' : 'ltr'
    document.documentElement.setAttribute('dir', dir)
    document.documentElement.setAttribute('lang', locale)
  }

  return {
    currentLocale,
    direction,
    initLocale,
    setLocale,
    toggleLocale,
  }
})
