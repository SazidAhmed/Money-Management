import type { FetchError } from 'ofetch'

interface User {
  id: number
  name: string
  email: string
  is_admin: boolean
  is_active: boolean
}

interface AuthResponse {
  user: User
  token?: string
  message?: string
}

interface LoginCredentials {
  email: string
  password: string
}

export const useAuthStore = defineStore('auth', () => {
  const config = useRuntimeConfig()
  const router = useRouter()

  // State
  const user = ref<User | null>(null)
  const token = ref<string | null>(null)
  const isAuthenticated = computed(() => !!user.value)
  const isAdmin = computed(() => user.value?.is_admin ?? false)

  // Initialize from localStorage on client
  if (import.meta.client) {
    const storedToken = localStorage.getItem('auth_token')
    const storedUser = localStorage.getItem('auth_user')
    if (storedToken) token.value = storedToken
    if (storedUser) {
      try {
        user.value = JSON.parse(storedUser)
      }
      catch {
        user.value = null
      }
    }
  }

  // Watch for changes and persist
  watch(token, (newToken) => {
    if (import.meta.client) {
      if (newToken) localStorage.setItem('auth_token', newToken)
      else localStorage.removeItem('auth_token')
    }
  })

  watch(user, (newUser) => {
    if (import.meta.client) {
      if (newUser) localStorage.setItem('auth_user', JSON.stringify(newUser))
      else localStorage.removeItem('auth_user')
    }
  })

  // Actions
  async function login(credentials: LoginCredentials): Promise<void> {
    const apiBaseUrl = config.public.apiBaseUrl

    try {
      // Get CSRF cookie first
      await $fetch(`${apiBaseUrl}/sanctum/csrf-cookie`, {
        credentials: 'include',
      })

      // Login request
      const response = await $fetch<AuthResponse>(`${apiBaseUrl}/api/login`, {
        method: 'POST',
        body: { ...credentials, device_name: 'web' },
        credentials: 'include',
      })

      if (response.token) {
        token.value = response.token
      }
      user.value = response.user

      await router.push('/')
    }
    catch (error) {
      const fetchError = error as FetchError<{ message?: string }>
      throw new Error(fetchError.data?.message || fetchError.message || 'Login failed')
    }
  }

  async function fetchUser(): Promise<void> {
    const apiBaseUrl = config.public.apiBaseUrl

    try {
      const response = await $fetch<AuthResponse>(`${apiBaseUrl}/api/user`, {
        credentials: 'include',
        headers: token.value ? { Authorization: `Bearer ${token.value}` } : {},
      })
      user.value = response.user
    }
    catch {
      clearAuth()
    }
  }

  async function logout(): Promise<void> {
    const apiBaseUrl = config.public.apiBaseUrl

    try {
      await $fetch(`${apiBaseUrl}/api/logout`, {
        method: 'POST',
        credentials: 'include',
        headers: token.value ? { Authorization: `Bearer ${token.value}` } : {},
      })
    }
    catch {
      // Silent fail - clear auth anyway
    }
    finally {
      clearAuth()
      await router.push('/login')
    }
  }

  function clearAuth(): void {
    user.value = null
    token.value = null
  }

  return {
    user,
    token,
    isAuthenticated,
    isAdmin,
    login,
    logout,
    fetchUser,
    clearAuth,
  }
})
