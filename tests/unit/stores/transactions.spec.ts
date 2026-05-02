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

describe('Transactions Store', () => {
  beforeEach(() => {
    setActivePinia(createPinia())
    vi.clearAllMocks()
  })

  describe('State', () => {
    it('should initialize with empty transactions', async () => {
      const { useTransactionsStore } = await import('../../../app/stores/transactions')
      const store = useTransactionsStore()

      expect(store.transactions).toEqual([])
      expect(store.recentPurposes).toEqual([])
      expect(store.isLoading).toBe(false)
      expect(store.error).toBeNull()
    })
  })

  describe('Getters', () => {
    it('should group transactions by date', async () => {
      const { useTransactionsStore } = await import('../../../app/stores/transactions')
      const store = useTransactionsStore()

      store.transactions = [
        { id: 1, date: '2024-01-15', purpose: 'Grocery', type: 'expense', month_id: 1, user_id: 1, note: null, created_at: '', updated_at: '', lines: [], categories: [] },
        { id: 2, date: '2024-01-15', purpose: 'Coffee', type: 'expense', month_id: 1, user_id: 1, note: null, created_at: '', updated_at: '', lines: [], categories: [] },
        { id: 3, date: '2024-01-16', purpose: 'Salary', type: 'income', month_id: 1, user_id: 1, note: null, created_at: '', updated_at: '', lines: [], categories: [] },
      ]

      const grouped = store.transactionsByDate
      expect(Object.keys(grouped)).toHaveLength(2)
      expect(grouped['2024-01-15']).toHaveLength(2)
      expect(grouped['2024-01-16']).toHaveLength(1)
    })

    it('should return sorted dates in reverse order', async () => {
      const { useTransactionsStore } = await import('../../../app/stores/transactions')
      const store = useTransactionsStore()

      store.transactions = [
        { id: 1, date: '2024-01-10', purpose: 'Old', type: 'expense', month_id: 1, user_id: 1, note: null, created_at: '', updated_at: '', lines: [], categories: [] },
        { id: 2, date: '2024-01-15', purpose: 'New', type: 'expense', month_id: 1, user_id: 1, note: null, created_at: '', updated_at: '', lines: [], categories: [] },
      ]

      expect(store.sortedDates).toEqual(['2024-01-15', '2024-01-10'])
    })
  })

  describe('Fetch Transactions', () => {
    it('should fetch transactions with month filter', async () => {
      const mockTransactions = [
        { id: 1, date: '2024-01-15', purpose: 'Grocery', type: 'expense', month_id: 1, user_id: 1, note: null, created_at: '', updated_at: '', lines: [], categories: [] },
      ]
      mockFetch.mockResolvedValueOnce({ transactions: mockTransactions })

      const { useTransactionsStore } = await import('../../../app/stores/transactions')
      const store = useTransactionsStore()

      await store.fetchTransactions(1)

      expect(mockFetch).toHaveBeenCalledWith(
        'http://localhost:8000/api/transactions?month_id=1',
        expect.any(Object)
      )
      expect(store.transactions).toEqual(mockTransactions)
      expect(store.isLoading).toBe(false)
    })

    it('should extract unique recent purposes', async () => {
      const mockTransactions = [
        { id: 1, date: '2024-01-15', purpose: 'Grocery', type: 'expense', month_id: 1, user_id: 1, note: null, created_at: '', updated_at: '', lines: [], categories: [] },
        { id: 2, date: '2024-01-16', purpose: 'Grocery', type: 'expense', month_id: 1, user_id: 1, note: null, created_at: '', updated_at: '', lines: [], categories: [] },
        { id: 3, date: '2024-01-17', purpose: 'Coffee', type: 'expense', month_id: 1, user_id: 1, note: null, created_at: '', updated_at: '', lines: [], categories: [] },
      ]
      mockFetch.mockResolvedValueOnce({ transactions: mockTransactions })

      const { useTransactionsStore } = await import('../../../app/stores/transactions')
      const store = useTransactionsStore()

      await store.fetchTransactions(1)

      expect(store.recentPurposes).toEqual(['Grocery', 'Coffee'])
    })

    it('should handle retry on failure and show toast after max retries', async () => {
      mockFetch.mockRejectedValue({
        data: { message: 'Network error' },
      })

      const { useTransactionsStore } = await import('../../../app/stores/transactions')
      const store = useTransactionsStore()

      await expect(store.fetchTransactions(1)).rejects.toThrow('Network error')

      expect(mockToast.error).toHaveBeenCalledWith('Failed to load transactions after 3 attempts')
    })
  })

  describe('Create Transaction', () => {
    it('should create transaction and prepend to list', async () => {
      const newTransaction = { id: 3, date: '2024-01-20', purpose: 'New', type: 'expense', month_id: 1, user_id: 1, note: null, created_at: '', updated_at: '', lines: [], categories: [] }
      mockFetch.mockResolvedValueOnce({ transaction: newTransaction })

      const { useTransactionsStore } = await import('../../../app/stores/transactions')
      const store = useTransactionsStore()

      store.transactions = [
        { id: 1, date: '2024-01-15', purpose: 'Old', type: 'expense', month_id: 1, user_id: 1, note: null, created_at: '', updated_at: '', lines: [], categories: [] },
      ]

      await store.createTransaction({
        month_id: 1,
        date: '2024-01-20',
        purpose: 'New',
        type: 'expense',
        lines: [{ account_id: 1, amount_out: 100 }],
      })

      expect(store.transactions[0].id).toBe(3)
      expect(store.transactions).toHaveLength(2)
      expect(mockToast.success).toHaveBeenCalledWith('Transaction created successfully')
    })

    it('should handle validation errors', async () => {
      mockFetch.mockRejectedValueOnce({
        data: {
          message: 'Validation failed',
          errors: { purpose: ['Purpose is required'] },
        },
      })

      const { useTransactionsStore } = await import('../../../app/stores/transactions')
      const store = useTransactionsStore()

      await expect(store.createTransaction({
        month_id: 1,
        date: '2024-01-20',
        purpose: '',
        type: 'expense',
        lines: [],
      })).rejects.toThrow('Purpose is required')

      expect(mockToast.error).toHaveBeenCalledWith('Purpose is required')
    })
  })

  describe('Update Transaction', () => {
    it('should update transaction in list', async () => {
      const { useTransactionsStore } = await import('../../../app/stores/transactions')
      const store = useTransactionsStore()

      store.transactions = [
        { id: 1, date: '2024-01-15', purpose: 'Old Purpose', type: 'expense', month_id: 1, user_id: 1, note: null, created_at: '', updated_at: '', lines: [], categories: [] },
      ]

      const updatedTransaction = { id: 1, date: '2024-01-15', purpose: 'New Purpose', type: 'expense', month_id: 1, user_id: 1, note: null, created_at: '', updated_at: '', lines: [], categories: [] }
      mockFetch.mockResolvedValueOnce({ transaction: updatedTransaction })

      await store.updateTransaction(1, { purpose: 'New Purpose' })

      expect(store.transactions[0].purpose).toBe('New Purpose')
      expect(mockToast.success).toHaveBeenCalledWith('Transaction updated successfully')
    })
  })

  describe('Delete Transaction', () => {
    it('should remove transaction from list', async () => {
      const { useTransactionsStore } = await import('../../../app/stores/transactions')
      const store = useTransactionsStore()

      store.transactions = [
        { id: 1, date: '2024-01-15', purpose: 'Grocery', type: 'expense', month_id: 1, user_id: 1, note: null, created_at: '', updated_at: '', lines: [], categories: [] },
      ]

      mockFetch.mockResolvedValueOnce({})

      await store.deleteTransaction(1)

      expect(store.transactions).toHaveLength(0)
      expect(mockToast.success).toHaveBeenCalledWith('Transaction deleted successfully')
    })
  })

  describe('Fetch Single Transaction', () => {
    it('should fetch and return single transaction', async () => {
      const transaction = { id: 1, date: '2024-01-15', purpose: 'Grocery', type: 'expense', month_id: 1, user_id: 1, note: null, created_at: '', updated_at: '', lines: [], categories: [] }
      mockFetch.mockResolvedValueOnce({ transaction })

      const { useTransactionsStore } = await import('../../../app/stores/transactions')
      const store = useTransactionsStore()

      const result = await store.fetchTransaction(1)

      expect(result).toEqual(transaction)
    })
  })

  describe('Get Transaction By Id', () => {
    it('should return transaction from cache', async () => {
      const { useTransactionsStore } = await import('../../../app/stores/transactions')
      const store = useTransactionsStore()

      const transaction = { id: 1, date: '2024-01-15', purpose: 'Grocery', type: 'expense', month_id: 1, user_id: 1, note: null, created_at: '', updated_at: '', lines: [], categories: [] }
      store.transactions = [transaction]

      const result = store.getTransactionById(1)

      expect(result).toEqual(transaction)
    })

    it('should return undefined for non-existent id', async () => {
      const { useTransactionsStore } = await import('../../../app/stores/transactions')
      const store = useTransactionsStore()

      const result = store.getTransactionById(999)

      expect(result).toBeUndefined()
    })
  })

  describe('Format Transaction Type', () => {
    it('should format expense type', async () => {
      const { useTransactionsStore } = await import('../../../app/stores/transactions')
      const store = useTransactionsStore()

      expect(store.formatTransactionType('expense')).toBe('Expense')
    })

    it('should format income type', async () => {
      const { useTransactionsStore } = await import('../../../app/stores/transactions')
      const store = useTransactionsStore()

      expect(store.formatTransactionType('income')).toBe('Income')
    })

    it('should format transfer type', async () => {
      const { useTransactionsStore } = await import('../../../app/stores/transactions')
      const store = useTransactionsStore()

      expect(store.formatTransactionType('transfer')).toBe('Transfer')
    })

    it('should return unknown type as-is', async () => {
      const { useTransactionsStore } = await import('../../../app/stores/transactions')
      const store = useTransactionsStore()

      expect(store.formatTransactionType('unknown')).toBe('unknown')
    })
  })
})
