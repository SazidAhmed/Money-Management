import type { FetchOptions, FetchError } from 'ofetch'

interface ApiError {
  message: string
  errors?: Record<string, string[]>
}

export function useApi() {
  const config = useRuntimeConfig()
  const authStore = useAuthStore()

  const apiBaseUrl = config.public.apiBaseUrl

  const $api = $fetch.create({
    baseURL: `${apiBaseUrl}/api`,
    credentials: 'include',
    headers: {
      Accept: 'application/json',
      'X-Requested-With': 'XMLHttpRequest',
    },
    async onRequest({ options }) {
      // Get CSRF cookie for Sanctum if not already set
      if (!document.cookie.includes('XSRF-TOKEN')) {
        await $fetch(`${apiBaseUrl}/sanctum/csrf-cookie`, {
          credentials: 'include',
        })
      }

      // Add auth token if available
      if (authStore.token) {
        options.headers = {
          ...options.headers,
          Authorization: `Bearer ${authStore.token}`,
        }
      }
    },
    async onResponseError({ response }) {
      if (response.status === 401) {
        authStore.clearAuth()
        await navigateTo('/login')
      }
    },
  })

  async function apiFetch<T>(
    endpoint: string,
    options: FetchOptions = {}
  ): Promise<T> {
    try {
      return await $api<T>(endpoint, options)
    }
    catch (error) {
      const fetchError = error as FetchError<ApiError>
      const apiError: ApiError = {
        message: fetchError.data?.message || fetchError.message || 'An error occurred',
        errors: fetchError.data?.errors,
      }
      throw apiError
    }
  }

  return {
    $api,
    apiFetch,
    apiBaseUrl,
  }
}
