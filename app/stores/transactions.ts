import type { FetchError } from 'ofetch'
import type { Account } from './accounts'

export interface Transaction {
  id: number
  month_id: number
  user_id: number
  date: string
  purpose: string
  note: string | null
  type: 'expense' | 'income' | 'transfer'
  created_at: string
  updated_at: string
  lines: TransactionLine[]
  categories?: { id: number; name: string; color: string }[]
}

export interface TransactionLine {
  id: number
  transaction_id: number
  account_id: number
  account?: Account
  amount_in: number | null
  amount_out: number | null
  fee: number | null
}

export interface CreateTransactionData {
  month_id: number
  date: string
  purpose: string
  note?: string
  type: 'expense' | 'income' | 'transfer'
  lines: {
    account_id: number
    amount_in?: number
    amount_out?: number
    fee?: number
  }[]
  category_ids?: number[]
}

export interface UpdateTransactionData {
  date?: string
  purpose?: string
  note?: string
  type?: 'expense' | 'income' | 'transfer'
  lines?: {
    id?: number
    account_id: number
    amount_in?: number
    amount_out?: number
    fee?: number
  }[]
  category_ids?: number[]
}

interface TransactionsResponse {
  transactions: Transaction[]
}

interface TransactionResponse {
  transaction: Transaction
  message?: string
}

export const useTransactionsStore = defineStore('transactions', () => {
  const config = useRuntimeConfig()
  const toast = useToast()

  // State - using shallowRef for large lists to improve performance
  const transactions = shallowRef<Transaction[]>([])
  const recentPurposes = ref<string[]>([])
  const isLoading = ref(false)
  const error = ref<string | null>(null)
  const retryCount = ref(0)
  const maxRetries = 3

  // Getters
  const transactionsByDate = computed(() => {
    const grouped: Record<string, Transaction[]> = {}
    transactions.value.forEach((transaction) => {
      const date = transaction.date
      if (!grouped[date]) {
        grouped[date] = []
      }
      grouped[date].push(transaction)
    })
    return grouped
  })

  const sortedDates = computed(() => {
    return Object.keys(transactionsByDate.value).sort().reverse()
  })

  // Actions
  async function fetchTransactions(monthId?: number, options: { retry?: boolean } = {}): Promise<void> {
    isLoading.value = true
    error.value = null

    try {
      const url = monthId
        ? `${config.public.apiBaseUrl}/api/transactions?month_id=${monthId}`
        : `${config.public.apiBaseUrl}/api/transactions`

      const response = await $fetch<TransactionsResponse>(url, {
        credentials: 'include',
        retry: options.retry !== false ? 3 : 0,
        retryDelay: 1000,
      })
      transactions.value = response.transactions
      retryCount.value = 0

      // Extract recent purposes - use Set for better performance
      const seen = new Set<string>()
      const purposes: string[] = []
      for (const t of response.transactions) {
        if (!seen.has(t.purpose) && purposes.length < 20) {
          seen.add(t.purpose)
          purposes.push(t.purpose)
        }
      }
      recentPurposes.value = purposes
    }
    catch (err) {
      retryCount.value++
      const fetchError = err as FetchError<{ message?: string }>
      error.value = fetchError.data?.message || fetchError.message || 'Failed to fetch transactions'

      if (retryCount.value >= maxRetries) {
        toast.error(`Failed to load transactions after ${maxRetries} attempts`)
      }
      throw error.value
    }
    finally {
      isLoading.value = false
    }
  }

  async function createTransaction(data: CreateTransactionData): Promise<Transaction> {
    isLoading.value = true
    error.value = null

    try {
      const response = await $fetch<TransactionResponse>(`${config.public.apiBaseUrl}/api/transactions`, {
        method: 'POST',
        body: data,
        credentials: 'include',
      })
      // Create new array reference for shallowRef
      transactions.value = [response.transaction, ...transactions.value]
      toast.success('Transaction created successfully')
      return response.transaction
    }
    catch (err) {
      const fetchError = err as FetchError<{ message?: string; errors?: Record<string, string[]> }>
      const errorMsg = fetchError.data?.message
        || (fetchError.data?.errors ? Object.values(fetchError.data.errors).flat().join(', ') : null)
        || fetchError.message
        || 'Failed to create transaction'
      error.value = errorMsg
      toast.error(errorMsg)
      throw errorMsg
    }
    finally {
      isLoading.value = false
    }
  }

  async function updateTransaction(id: number, data: UpdateTransactionData): Promise<Transaction> {
    isLoading.value = true
    error.value = null

    try {
      const response = await $fetch<TransactionResponse>(`${config.public.apiBaseUrl}/api/transactions/${id}`, {
        method: 'PUT',
        body: data,
        credentials: 'include',
      })

      // Create new array for shallowRef reactivity
      transactions.value = transactions.value.map(t =>
        t.id === id ? response.transaction : t
      )

      toast.success('Transaction updated successfully')
      return response.transaction
    }
    catch (err) {
      const fetchError = err as FetchError<{ message?: string }>
      error.value = fetchError.data?.message || fetchError.message || 'Failed to update transaction'
      toast.error(error.value)
      throw error.value
    }
    finally {
      isLoading.value = false
    }
  }

  async function deleteTransaction(id: number): Promise<void> {
    isLoading.value = true
    error.value = null

    try {
      await $fetch(`${config.public.apiBaseUrl}/api/transactions/${id}`, {
        method: 'DELETE',
        credentials: 'include',
      })

      // Create new array for shallowRef reactivity
      transactions.value = transactions.value.filter(t => t.id !== id)
      toast.success('Transaction deleted successfully')
    }
    catch (err) {
      const fetchError = err as FetchError<{ message?: string }>
      error.value = fetchError.data?.message || fetchError.message || 'Failed to delete transaction'
      toast.error(error.value)
      throw error.value
    }
    finally {
      isLoading.value = false
    }
  }

  async function fetchTransaction(id: number): Promise<Transaction> {
    isLoading.value = true
    error.value = null

    try {
      const response = await $fetch<TransactionResponse>(`${config.public.apiBaseUrl}/api/transactions/${id}`, {
        credentials: 'include',
      })
      return response.transaction
    }
    catch (err) {
      const fetchError = err as FetchError<{ message?: string }>
      error.value = fetchError.data?.message || fetchError.message || 'Failed to fetch transaction'
      throw error.value
    }
    finally {
      isLoading.value = false
    }
  }

  function getTransactionById(id: number): Transaction | undefined {
    return transactions.value.find(t => t.id === id)
  }

  function formatTransactionType(type: string): string {
    const labels: Record<string, string> = {
      expense: 'Expense',
      income: 'Income',
      transfer: 'Transfer',
    }
    return labels[type] || type
  }

  return {
    transactions,
    recentPurposes,
    isLoading,
    error,
    transactionsByDate,
    sortedDates,
    fetchTransactions,
    createTransaction,
    updateTransaction,
    deleteTransaction,
    fetchTransaction,
    getTransactionById,
    formatTransactionType,
  }
})
