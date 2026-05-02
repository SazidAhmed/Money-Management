import { describe, it, expect, vi, beforeEach, afterEach } from 'vitest'
import { setActivePinia, createPinia } from 'pinia'

// Mock $fetch
const mockFetch = vi.fn()
vi.mock('ofetch', () => ({
  $fetch: mockFetch,
}))

// Mock useRuntimeConfig
vi.mock('#app', () => ({
  useRuntimeConfig: () => ({
    public: {
      apiBaseUrl: 'http://localhost:8000',
    },
  }),
  useRouter: () => ({
    push: vi.fn(),
  }),
}))

// Mock localStorage
const localStorageMock = {
  getItem: vi.fn(),
  setItem: vi.fn(),
  removeItem: vi.fn(),
}
Object.defineProperty(window, 'localStorage', {
  value: localStorageMock,
})

describe('Auth Store', () => {
  beforeEach(() => {
    setActivePinia(createPinia())
    vi.clearAllMocks()
  })

  afterEach(() => {
    vi.resetAllMocks()
  })

  describe('State', () => {
    it('should initialize with null user and token', async () => {
      const { useAuthStore } = await import('../../../app/stores/auth')
      const store = useAuthStore()

      expect(store.user).toBeNull()
      expect(store.token).toBeNull()
      expect(store.isAuthenticated).toBe(false)
      expect(store.isAdmin).toBe(false)
    })

    it('should initialize from localStorage if available', async () => {
      const mockUser = { id: 1, name: 'Test User', email: 'test@example.com', is_admin: false, is_active: true }
      localStorageMock.getItem.mockImplementation((key: string) => {
        if (key === 'auth_token') return 'test-token'
        if (key === 'auth_user') return JSON.stringify(mockUser)
        return null
      })

      const { useAuthStore } = await import('../../../app/stores/auth')
      const store = useAuthStore()

      expect(store.token).toBe('test-token')
      expect(store.user).toEqual(mockUser)
      expect(store.isAuthenticated).toBe(true)
    })
  })

  describe('Login', () => {
    it('should login successfully', async () => {
      const mockUser = { id: 1, name: 'Test User', email: 'test@example.com', is_admin: false, is_active: true }
      mockFetch.mockResolvedValueOnce({})
      mockFetch.mockResolvedValueOnce({
        user: mockUser,
        token: 'new-token',
      })

      const { useAuthStore } = await import('../../../app/stores/auth')
      const store = useAuthStore()

      await store.login({ email: 'test@example.com', password: 'password' })

      expect(mockFetch).toHaveBeenCalledTimes(2)
      expect(store.user).toEqual(mockUser)
      expect(store.token).toBe('new-token')
      expect(store.isAuthenticated).toBe(true)
    })

    it('should throw error on failed login', async () => {
      mockFetch.mockResolvedValueOnce({})
      mockFetch.mockRejectedValueOnce({
        data: { message: 'Invalid credentials' },
      })

      const { useAuthStore } = await import('../../../app/stores/auth')
      const store = useAuthStore()

      await expect(store.login({ email: 'test@example.com', password: 'wrong' }))
        .rejects.toThrow('Invalid credentials')
    })
  })

  describe('Logout', () => {
    it('should clear auth state on logout', async () => {
      mockFetch.mockResolvedValueOnce({})

      const { useAuthStore } = await import('../../../app/stores/auth')
      const store = useAuthStore()

      // Set initial state
      store.user = { id: 1, name: 'Test', email: 'test@example.com', is_admin: false, is_active: true }
      store.token = 'token'

      await store.logout()

      expect(store.user).toBeNull()
      expect(store.token).toBeNull()
      expect(store.isAuthenticated).toBe(false)
    })
  })

  describe('Fetch User', () => {
    it('should fetch current user', async () => {
      const mockUser = { id: 1, name: 'Test User', email: 'test@example.com', is_admin: false, is_active: true }
      mockFetch.mockResolvedValueOnce({ user: mockUser })

      const { useAuthStore } = await import('../../../app/stores/auth')
      const store = useAuthStore()
      store.token = 'test-token'

      await store.fetchUser()

      expect(store.user).toEqual(mockUser)
    })

    it('should clear auth on fetch error', async () => {
      mockFetch.mockRejectedValueOnce(new Error('Unauthorized'))

      const { useAuthStore } = await import('../../../app/stores/auth')
      const store = useAuthStore()

      // Set initial state
      store.user = { id: 1, name: 'Test', email: 'test@example.com', is_admin: false, is_active: true }
      store.token = 'token'

      await store.fetchUser()

      expect(store.user).toBeNull()
      expect(store.token).toBeNull()
    })
  })

  describe('Clear Auth', () => {
    it('should clear all auth state', async () => {
      const { useAuthStore } = await import('../../../app/stores/auth')
      const store = useAuthStore()

      // Set initial state
      store.user = { id: 1, name: 'Test', email: 'test@example.com', is_admin: false, is_active: true }
      store.token = 'token'

      store.clearAuth()

      expect(store.user).toBeNull()
      expect(store.token).toBeNull()
      expect(store.isAuthenticated).toBe(false)
    })
  })
})
