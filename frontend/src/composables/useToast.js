import { useToast as usePrimeToast } from 'primevue/usetoast'

export function useToast() {
  const toast = usePrimeToast()

  const showSuccess = (msg) => {
    toast.add({ severity: 'success', summary: 'Success', detail: msg, life: 3000 })
  }

  const showError = (msg) => {
    toast.add({ severity: 'error', summary: 'Error', detail: msg, life: 5000 })
  }

  const showWarning = (msg) => {
    toast.add({ severity: 'warn', summary: 'Warning', detail: msg, life: 4000 })
  }

  return { showSuccess, showError, showWarning }
}
