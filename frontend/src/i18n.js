import { createI18n } from 'vue-i18n'
import en from './locales/en'
import ar from './locales/ar'

const savedLocale = localStorage.getItem('thebridge_locale') || 'en'

const i18n = createI18n({
  legacy: false, // Composition API mode
  locale: savedLocale,
  fallbackLocale: 'en',
  messages: {
    en,
    ar,
  },
})

export default i18n
