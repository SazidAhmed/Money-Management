import type { FetchError } from 'ofetch'

export interface Account {
  id: number
  user_id: number
  name: string
  type: 'cash' | 'mfs' | 'bank'
  color: string
  has_fee: boolean
  fee_percentage: number | null
  is_active: boolean
  sort_order: number
  created_at: string
  updated_at: string
}

interface AccountsResponse {
  accounts: Account[]
}

interface AccountResponse {
  message: string
  account: Account
}

interface CreateAccountData {
  name: string
  type: 'cash' | 'mfs' | 'bank'
  color?: string
  has_fee?: boolean
  fee_percentage?: number | null
}

interface UpdateAccountData {
  name?: string
  type?: 'cash' | 'mfs' | 'bank'
  color?: string
  has_fee?: boolean
  fee_percentage?: number | null
  is_active?: boolean
  sort_order?: number
}

export const useAccountsStore = defineStore('accounts', () => {
  const config = useRuntimeConfig()
  const toast = useToast()

  // State
  const accounts = ref<Account[]>([])
  const isLoading = ref(false)
  const error = ref<string | null>(null)

  // Getters
  const activeAccounts = computed(() => accounts.value.filter(a => a.is_active))
  const accountsByType = computed(() => {
    const grouped: Record<string, Account[]> = {}
    accounts.value.forEach((account) => {
      if (!grouped[account.type]) {
        grouped[account.type] = []
      }
      grouped[account.type].push(account)
    })
    return grouped
  })

  // Actions
  async function fetchAccounts(): Promise<void> {
    isLoading.value = true
    error.value = null

    try {
      const response = await $fetch<AccountsResponse>(`${config.public.apiBaseUrl}/api/accounts`, {
        credentials: 'include',
      })
      accounts.value = response.accounts
    }
    catch (err) {
      const fetchError = err as FetchError<{ message?: string }>
      error.value = fetchError.data?.message || fetchError.message || 'Failed to fetch accounts'
      throw error.value
    }
    finally {
      isLoading.value = false
    }
  }

  async function createAccount(data: CreateAccountData): Promise<Account> {
    isLoading.value = true
    error.value = null

    try {
      const response = await $fetch<AccountResponse>(`${config.public.apiBaseUrl}/api/accounts`, {
        method: 'POST',
        body: data,
        credentials: 'include',
      })
      accounts.value.push(response.account)
      toast.success('Account created successfully')
      return response.account
    }
    catch (err) {
      const fetchError = err as FetchError<{ message?: string }>
      error.value = fetchError.data?.message || fetchError.message || 'Failed to create account'
      toast.error(error.value)
      throw error.value
    }
    finally {
      isLoading.value = false
    }
  }

  async function updateAccount(id: number, data: UpdateAccountData): Promise<Account> {
    isLoading.value = true
    error.value = null

    try {
      const response = await $fetch<AccountResponse>(`${config.public.apiBaseUrl}/api/accounts/${id}`, {
        method: 'PUT',
        body: data,
        credentials: 'include',
      })

      const index = accounts.value.findIndex(a => a.id === id)
      if (index !== -1) {
        accounts.value[index] = response.account
      }

      toast.success('Account updated successfully')
      return response.account
    }
    catch (err) {
      const fetchError = err as FetchError<{ message?: string }>
      error.value = fetchError.data?.message || fetchError.message || 'Failed to update account'
      toast.error(error.value)
      throw error.value
    }
    finally {
      isLoading.value = false
    }
  }

  async function deleteAccount(id: number): Promise<void> {
    isLoading.value = true
    error.value = null

    try {
      await $fetch(`${config.public.apiBaseUrl}/api/accounts/${id}`, {
        method: 'DELETE',
        credentials: 'include',
      })

      accounts.value = accounts.value.filter(a => a.id !== id)
      toast.success('Account deleted successfully')
    }
    catch (err) {
      const fetchError = err as FetchError<{ message?: string }>
      error.value = fetchError.data?.message || fetchError.message || 'Failed to delete account'
      toast.error(error.value)
      throw error.value
    }
    finally {
      isLoading.value = false
    }
  }

  function hasTransactionHistory(id: number): boolean {
    // This would need to check against transactions - for now return false
    // In a real implementation, this would check if the account has any transactions
    return false
  }

  async function toggleAccount(id: number): Promise<Account> {
    error.value = null

    try {
      const response = await $fetch<AccountResponse>(`${config.public.apiBaseUrl}/api/accounts/${id}/toggle`, {
        method: 'PATCH',
        credentials: 'include',
      })

      const index = accounts.value.findIndex(a => a.id === id)
      if (index !== -1) {
        accounts.value[index] = response.account
      }

      return response.account
    }
    catch (err) {
      const fetchError = err as FetchError<{ message?: string }>
      error.value = fetchError.data?.message || fetchError.message || 'Failed to toggle account'
      throw error.value
    }
  }

  async function reorderAccounts(accountIds: number[]): Promise<void> {
    error.value = null

    try {
      await $fetch(`${config.public.apiBaseUrl}/api/accounts/reorder`, {
        method: 'PATCH',
        body: { account_ids: accountIds },
        credentials: 'include',
      })

      // Update local sort order
      accountIds.forEach((id, index) => {
        const account = accounts.value.find(a => a.id === id)
        if (account) {
          account.sort_order = index + 1
        }
      })

      // Re-sort the array
      accounts.value.sort((a, b) => a.sort_order - b.sort_order)
    }
    catch (err) {
      const fetchError = err as FetchError<{ message?: string }>
      error.value = fetchError.data?.message || fetchError.message || 'Failed to reorder accounts'
      throw error.value
    }
  }

  function getAccountById(id: number): Account | undefined {
    return accounts.value.find(a => a.id === id)
  }

  return {
    accounts,
    activeAccounts,
    accountsByType,
    isLoading,
    error,
    fetchAccounts,
    createAccount,
    updateAccount,
    deleteAccount,
    toggleAccount,
    reorderAccounts,
    getAccountById,
    hasTransactionHistory,
  }
})
