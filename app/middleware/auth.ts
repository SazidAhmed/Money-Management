export default defineNuxtRouteMiddleware(async (to) => {
  const authStore = useAuthStore()

  // Skip auth check for login page
  if (to.path === '/login') {
    return
  }

  // If not authenticated, try to fetch user
  if (!authStore.isAuthenticated) {
    await authStore.fetchUser()
  }

  // If still not authenticated, redirect to login
  if (!authStore.isAuthenticated) {
    return navigateTo('/login')
  }
})
