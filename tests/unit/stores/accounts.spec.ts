import { describe, it, expect, vi, beforeEach } from 'vitest'
import { setActivePinia, createPinia } from 'pinia'

const mockFetch = vi.fn()
const mockToast = {
  success: vi.fn(),
  error: vi.fn(),
}

vi.mock('ofetch', () => ({
  $fetch: mockFetch,
}))

vi.mock('#app', () => ({
  useRuntimeConfig: () => ({
    public: {
      apiBaseUrl: 'http://localhost:8000',
    },
  }),
}))

vi.mock('../../../app/composables/useToast', () => ({
  useToast: () => mockToast,
}))

describe('Accounts Store', () => {
  beforeEach(() => {
    setActivePinia(createPinia())
    vi.clearAllMocks()
  })

  describe('State', () => {
    it('should initialize with empty accounts', async () => {
      const { useAccountsStore } = await import('../../../app/stores/accounts')
      const store = useAccountsStore()

      expect(store.accounts).toEqual([])
      expect(store.isLoading).toBe(false)
      expect(store.error).toBeNull()
    })
  })

  describe('Getters', () => {
    it('should return only active accounts', async () => {
      const { useAccountsStore } = await import('../../../app/stores/accounts')
      const store = useAccountsStore()

      store.accounts = [
        { id: 1, name: 'Cash', type: 'cash', is_active: true, sort_order: 1, color: '#000', has_fee: false, fee_percentage: null, user_id: 1, created_at: '', updated_at: '' },
        { id: 2, name: 'Credit Card', type: 'bank', is_active: false, sort_order: 2, color: '#fff', has_fee: true, fee_percentage: 2.5, user_id: 1, created_at: '', updated_at: '' },
      ]

      expect(store.activeAccounts).toHaveLength(1)
      expect(store.activeAccounts[0].name).toBe('Cash')
    })

    it('should group accounts by type', async () => {
      const { useAccountsStore } = await import('../../../app/stores/accounts')
      const store = useAccountsStore()

      store.accounts = [
        { id: 1, name: 'Cash', type: 'cash', is_active: true, sort_order: 1, color: '#000', has_fee: false, fee_percentage: null, user_id: 1, created_at: '', updated_at: '' },
        { id: 2, name: 'Bkash', type: 'mfs', is_active: true, sort_order: 2, color: '#fff', has_fee: true, fee_percentage: 1.5, user_id: 1, created_at: '', updated_at: '' },
        { id: 3, name: 'Bank', type: 'bank', is_active: true, sort_order: 3, color: '#ccc', has_fee: false, fee_percentage: null, user_id: 1, created_at: '', updated_at: '' },
      ]

      const grouped = store.accountsByType
      expect(grouped.cash).toHaveLength(1)
      expect(grouped.mfs).toHaveLength(1)
      expect(grouped.bank).toHaveLength(1)
    })
  })

  describe('Fetch Accounts', () => {
    it('should fetch and set accounts', async () => {
      const mockAccounts = [
        { id: 1, name: 'Cash', type: 'cash', is_active: true, sort_order: 1, color: '#000', has_fee: false, fee_percentage: null, user_id: 1, created_at: '', updated_at: '' },
      ]
      mockFetch.mockResolvedValueOnce({ accounts: mockAccounts })

      const { useAccountsStore } = await import('../../../app/stores/accounts')
      const store = useAccountsStore()

      await store.fetchAccounts()

      expect(store.accounts).toEqual(mockAccounts)
      expect(store.isLoading).toBe(false)
      expect(store.error).toBeNull()
    })

    it('should handle fetch error', async () => {
      mockFetch.mockRejectedValueOnce({
        data: { message: 'Network error' },
      })

      const { useAccountsStore } = await import('../../../app/stores/accounts')
      const store = useAccountsStore()

      await expect(store.fetchAccounts()).rejects.toThrow('Network error')
      expect(store.error).toBe('Network error')
      expect(store.isLoading).toBe(false)
    })
  })

  describe('Create Account', () => {
    it('should create account and add to list', async () => {
      const newAccount = { id: 2, name: 'New Account', type: 'cash', is_active: true, sort_order: 2, color: '#fff', has_fee: false, fee_percentage: null, user_id: 1, created_at: '', updated_at: '' }
      mockFetch.mockResolvedValueOnce({ account: newAccount, message: 'Created' })

      const { useAccountsStore } = await import('../../../app/stores/accounts')
      const store = useAccountsStore()

      const result = await store.createAccount({
        name: 'New Account',
        type: 'cash',
      })

      expect(result).toEqual(newAccount)
      expect(store.accounts).toContainEqual(newAccount)
      expect(mockToast.success).toHaveBeenCalledWith('Account created successfully')
    })

    it('should show error toast on failure', async () => {
      mockFetch.mockRejectedValueOnce({
        data: { message: 'Name already exists' },
      })

      const { useAccountsStore } = await import('../../../app/stores/accounts')
      const store = useAccountsStore()

      await expect(store.createAccount({ name: 'Duplicate', type: 'cash' }))
        .rejects.toThrow('Name already exists')

      expect(mockToast.error).toHaveBeenCalledWith('Name already exists')
    })
  })

  describe('Update Account', () => {
    it('should update account in list', async () => {
      const { useAccountsStore } = await import('../../../app/stores/accounts')
      const store = useAccountsStore()

      store.accounts = [
        { id: 1, name: 'Old Name', type: 'cash', is_active: true, sort_order: 1, color: '#000', has_fee: false, fee_percentage: null, user_id: 1, created_at: '', updated_at: '' },
      ]

      const updatedAccount = { id: 1, name: 'New Name', type: 'cash', is_active: true, sort_order: 1, color: '#000', has_fee: false, fee_percentage: null, user_id: 1, created_at: '', updated_at: '' }
      mockFetch.mockResolvedValueOnce({ account: updatedAccount, message: 'Updated' })

      await store.updateAccount(1, { name: 'New Name' })

      expect(store.accounts[0].name).toBe('New Name')
      expect(mockToast.success).toHaveBeenCalledWith('Account updated successfully')
    })
  })

  describe('Delete Account', () => {
    it('should remove account from list', async () => {
      const { useAccountsStore } = await import('../../../app/stores/accounts')
      const store = useAccountsStore()

      store.accounts = [
        { id: 1, name: 'Cash', type: 'cash', is_active: true, sort_order: 1, color: '#000', has_fee: false, fee_percentage: null, user_id: 1, created_at: '', updated_at: '' },
      ]

      mockFetch.mockResolvedValueOnce({})

      await store.deleteAccount(1)

      expect(store.accounts).toHaveLength(0)
      expect(mockToast.success).toHaveBeenCalledWith('Account deleted successfully')
    })
  })

  describe('Get Account By Id', () => {
    it('should return account by id', async () => {
      const { useAccountsStore } = await import('../../../app/stores/accounts')
      const store = useAccountsStore()

      const account = { id: 1, name: 'Cash', type: 'cash', is_active: true, sort_order: 1, color: '#000', has_fee: false, fee_percentage: null, user_id: 1, created_at: '', updated_at: '' }
      store.accounts = [account]

      const result = store.getAccountById(1)

      expect(result).toEqual(account)
    })

    it('should return undefined for non-existent id', async () => {
      const { useAccountsStore } = await import('../../../app/stores/accounts')
      const store = useAccountsStore()

      const result = store.getAccountById(999)

      expect(result).toBeUndefined()
    })
  })

  describe('Toggle Account', () => {
    it('should toggle account active state', async () => {
      const { useAccountsStore } = await import('../../../app/stores/accounts')
      const store = useAccountsStore()

      store.accounts = [
        { id: 1, name: 'Cash', type: 'cash', is_active: true, sort_order: 1, color: '#000', has_fee: false, fee_percentage: null, user_id: 1, created_at: '', updated_at: '' },
      ]

      const toggledAccount = { id: 1, name: 'Cash', type: 'cash', is_active: false, sort_order: 1, color: '#000', has_fee: false, fee_percentage: null, user_id: 1, created_at: '', updated_at: '' }
      mockFetch.mockResolvedValueOnce({ account: toggledAccount, message: 'Toggled' })

      await store.toggleAccount(1)

      expect(store.accounts[0].is_active).toBe(false)
    })
  })

  describe('Reorder Accounts', () => {
    it('should update sort order', async () => {
      const { useAccountsStore } = await import('../../../app/stores/accounts')
      const store = useAccountsStore()

      store.accounts = [
        { id: 1, name: 'First', type: 'cash', is_active: true, sort_order: 1, color: '#000', has_fee: false, fee_percentage: null, user_id: 1, created_at: '', updated_at: '' },
        { id: 2, name: 'Second', type: 'cash', is_active: true, sort_order: 2, color: '#fff', has_fee: false, fee_percentage: null, user_id: 1, created_at: '', updated_at: '' },
      ]

      mockFetch.mockResolvedValueOnce({})

      await store.reorderAccounts([2, 1])

      expect(store.accounts[0].id).toBe(2)
      expect(store.accounts[0].sort_order).toBe(1)
      expect(store.accounts[1].id).toBe(1)
      expect(store.accounts[1].sort_order).toBe(2)
    })
  })
})
