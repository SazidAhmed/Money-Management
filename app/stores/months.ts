import type { FetchError } from 'ofetch'
import type { Account } from './accounts'

export interface Month {
  id: number
  user_id: number
  year: number
  month: number
  is_closed: boolean
  notes: string | null
  created_at: string
  updated_at: string
}

export interface MonthBalance {
  id: number
  month_id: number
  account_id: number
  account?: Account
  starting_balance: number
  actual_balance: number | null
}

interface MonthsResponse {
  months: Month[]
}

interface MonthResponse {
  month: Month
  message?: string
}

interface BalancesResponse {
  balances: MonthBalance[]
}

interface SummaryResponse {
  summary: {
    account_id: number
    starting_balance: number
    total_in: number
    total_out: number
    total_fee: number
    remaining_balance: number
    actual_balance: number | null
    difference: number | null
  }[]
}

export const useMonthsStore = defineStore('months', () => {
  const config = useRuntimeConfig()

  const months = ref<Month[]>([])
  const currentMonth = ref<Month | null>(null)
  const balances = ref<MonthBalance[]>([])
  const summary = ref<SummaryResponse['summary']>([])
  const isLoading = ref(false)
  const error = ref<string | null>(null)

  // Getters
  const currentMonthName = computed(() => {
    if (!currentMonth.value) return ''
    const date = new Date(currentMonth.value.year, currentMonth.value.month - 1)
    return date.toLocaleString('default', { month: 'long', year: 'numeric' })
  })

  const sortedMonths = computed(() => {
    return [...months.value].sort((a, b) => {
      if (a.year !== b.year) return b.year - a.year
      return b.month - a.month
    })
  })

  // Actions
  async function fetchMonths(): Promise<void> {
    isLoading.value = true
    error.value = null

    try {
      const response = await $fetch<MonthsResponse>(`${config.public.apiBaseUrl}/api/months`, {
        credentials: 'include',
      })
      months.value = response.months
    }
    catch (err) {
      const fetchError = err as FetchError<{ message?: string }>
      error.value = fetchError.data?.message || fetchError.message || 'Failed to fetch months'
      throw error.value
    }
    finally {
      isLoading.value = false
    }
  }

  async function createMonth(year: number, month: number): Promise<Month> {
    // Check for duplicate month
    const existingMonth = months.value.find(m => m.year === year && m.month === month)
    if (existingMonth) {
      error.value = `Month for ${year}-${month} already exists`
      throw error.value
    }

    isLoading.value = true
    error.value = null

    try {
      const response = await $fetch<MonthResponse>(`${config.public.apiBaseUrl}/api/months`, {
        method: 'POST',
        body: { year, month },
        credentials: 'include',
      })
      months.value.push(response.month)
      return response.month
    }
    catch (err) {
      const fetchError = err as FetchError<{ message?: string }>
      error.value = fetchError.data?.message || fetchError.message || 'Failed to create month'
      throw error.value
    }
    finally {
      isLoading.value = false
    }
  }

  async function fetchMonth(id: number): Promise<Month> {
    isLoading.value = true
    error.value = null

    try {
      const response = await $fetch<MonthResponse>(`${config.public.apiBaseUrl}/api/months/${id}`, {
        credentials: 'include',
      })
      currentMonth.value = response.month
      return response.month
    }
    catch (err) {
      const fetchError = err as FetchError<{ message?: string }>
      error.value = fetchError.data?.message || fetchError.message || 'Failed to fetch month'
      throw error.value
    }
    finally {
      isLoading.value = false
    }
  }

  async function fetchBalances(monthId: number): Promise<MonthBalance[]> {
    isLoading.value = true
    error.value = null

    try {
      const response = await $fetch<BalancesResponse>(`${config.public.apiBaseUrl}/api/months/${monthId}/balances`, {
        credentials: 'include',
      })
      balances.value = response.balances
      return response.balances
    }
    catch (err) {
      const fetchError = err as FetchError<{ message?: string }>
      error.value = fetchError.data?.message || fetchError.message || 'Failed to fetch balances'
      throw error.value
    }
    finally {
      isLoading.value = false
    }
  }

  async function saveBalances(monthId: number, balanceData: Record<number, number>): Promise<void> {
    isLoading.value = true
    error.value = null

    try {
      const response = await $fetch<BalancesResponse>(`${config.public.apiBaseUrl}/api/months/${monthId}/balances`, {
        method: 'PUT',
        body: { balances: balanceData },
        credentials: 'include',
      })
      balances.value = response.balances
    }
    catch (err) {
      const fetchError = err as FetchError<{ message?: string }>
      error.value = fetchError.data?.message || fetchError.message || 'Failed to save balances'
      throw error.value
    }
    finally {
      isLoading.value = false
    }
  }

  async function reconcileMonth(monthId: number, actualBalances: Record<number, number>): Promise<void> {
    isLoading.value = true
    error.value = null

    try {
      await $fetch(`${config.public.apiBaseUrl}/api/months/${monthId}/reconcile`, {
        method: 'PUT',
        body: { actual_balances: actualBalances },
        credentials: 'include',
      })
    }
    catch (err) {
      const fetchError = err as FetchError<{ message?: string }>
      error.value = fetchError.data?.message || fetchError.message || 'Failed to reconcile month'
      throw error.value
    }
    finally {
      isLoading.value = false
    }
  }

  async function closeMonth(monthId: number): Promise<void> {
    isLoading.value = true
    error.value = null

    try {
      await $fetch(`${config.public.apiBaseUrl}/api/months/${monthId}/close`, {
        method: 'POST',
        credentials: 'include',
      })

      // Update local state
      const month = months.value.find(m => m.id === monthId)
      if (month) {
        month.is_closed = true
      }
      if (currentMonth.value?.id === monthId) {
        currentMonth.value.is_closed = true
      }
    }
    catch (err) {
      const fetchError = err as FetchError<{ message?: string }>
      error.value = fetchError.data?.message || fetchError.message || 'Failed to close month'
      throw error.value
    }
    finally {
      isLoading.value = false
    }
  }

  function checkMonthClosed(monthId: number): boolean {
    const month = months.value.find(m => m.id === monthId)
    return month?.is_closed || false
  }

  async function fetchSummary(monthId: number): Promise<SummaryResponse['summary']> {
    isLoading.value = true
    error.value = null

    try {
      const response = await $fetch<SummaryResponse>(`${config.public.apiBaseUrl}/api/months/${monthId}/summary`, {
        credentials: 'include',
      })
      summary.value = response.summary
      return response.summary
    }
    catch (err) {
      const fetchError = err as FetchError<{ message?: string }>
      error.value = fetchError.data?.message || fetchError.message || 'Failed to fetch summary'
      throw error.value
    }
    finally {
      isLoading.value = false
    }
  }

  function getMonthById(id: number): Month | undefined {
    return months.value.find(m => m.id === id)
  }

  function formatMonthName(year: number, month: number): string {
    const date = new Date(year, month - 1)
    return date.toLocaleString('default', { month: 'long', year: 'numeric' })
  }

  return {
    months,
    currentMonth,
    balances,
    summary,
    isLoading,
    error,
    currentMonthName,
    sortedMonths,
    fetchMonths,
    createMonth,
    fetchMonth,
    fetchBalances,
    saveBalances,
    reconcileMonth,
    closeMonth,
    checkMonthClosed,
    fetchSummary,
    getMonthById,
    formatMonthName,
  }
})
