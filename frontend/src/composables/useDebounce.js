import { ref, watch } from 'vue'

export function useDebounce(value, delay = 350) {
  const debouncedValue = ref(value.value)
  let timeout = null

  watch(value, (newVal) => {
    if (timeout) clearTimeout(timeout)
    timeout = setTimeout(() => {
      debouncedValue.value = newVal
    }, delay)
  })

  return debouncedValue
}

export function debounce(fn, delay = 350) {
  let timer = null
  return function (...args) {
    if (timer) clearTimeout(timer)
    timer = setTimeout(() => {
      fn.apply(this, args)
    }, delay)
  }
}
