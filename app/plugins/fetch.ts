export default defineNuxtPlugin((nuxtApp) => {
  globalThis.$fetch = $fetch.create({
    onRequest({ request, options }) {
      // Ensure headers object exists
      options.headers = options.headers || {}
      
      // Force JSON requests for Laravel
      if (options.headers instanceof Headers) {
        options.headers.set('Accept', 'application/json')
        options.headers.set('X-Requested-With', 'XMLHttpRequest')
      } else if (Array.isArray(options.headers)) {
        options.headers.push(['Accept', 'application/json'])
        options.headers.push(['X-Requested-With', 'XMLHttpRequest'])
      } else {
        (options.headers as Record<string, string>)['Accept'] = 'application/json'
        ;(options.headers as Record<string, string>)['X-Requested-With'] = 'XMLHttpRequest'
      }
      
      // Add Bearer token from localStorage
      if (import.meta.client) {
        const token = localStorage.getItem('auth_token')
        if (token) {
          if (options.headers instanceof Headers) {
            options.headers.set('Authorization', `Bearer ${token}`)
          } else if (Array.isArray(options.headers)) {
            options.headers.push(['Authorization', `Bearer ${token}`])
          } else {
            (options.headers as Record<string, string>)['Authorization'] = `Bearer ${token}`
          }
        }
      }
    }
  })
})
