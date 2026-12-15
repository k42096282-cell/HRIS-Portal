import axios from 'axios'

// In-flight requests cache to deduplicate simultaneous identical GET calls
const inFlightRequests = new Map()

const apiClient = axios.create({
  baseURL: import.meta.env.VITE_API_URL || '/api/v1',
  timeout: 10000, // 10s strict timeout to prevent hung external or internal calls
  headers: {
    'Accept': 'application/json',
    'Content-Type': 'application/json',
  },
})

// Generate unique hash key for request
function getRequestKey(config) {
  return `${config.method?.toUpperCase() || 'GET'}:${config.url}:${JSON.stringify(config.params || {})}`
}

// Request interceptor: Attach Auth token + Deduplicate GETs
apiClient.interceptors.request.use((config) => {
  const token = localStorage.getItem('thebridge_token')
  if (token) {
    config.headers.Authorization = `Bearer ${token}`
  }

  // Deduplicate only for GET requests
  if (config.method?.toLowerCase() === 'get') {
    const key = getRequestKey(config)
    if (inFlightRequests.has(key)) {
      config.adapter = () => inFlightRequests.get(key)
    }
  }

  return config
}, (error) => {
  return Promise.reject(error)
})

// Response interceptor: Clear in-flight cache & Handle 401
apiClient.interceptors.response.use(
  (response) => {
    if (response.config.method?.toLowerCase() === 'get') {
      const key = getRequestKey(response.config)
      inFlightRequests.delete(key)
    }
    return response
  },
  (error) => {
    if (error.config && error.config.method?.toLowerCase() === 'get') {
      const key = getRequestKey(error.config)
      inFlightRequests.delete(key)
    }

    if (error.response && error.response.status === 401) {
      localStorage.removeItem('thebridge_token')
      localStorage.removeItem('thebridge_user')
      if (window.location.pathname !== '/login') {
        window.location.href = '/login'
      }
    }
    return Promise.reject(error)
  }
)

export default apiClient
