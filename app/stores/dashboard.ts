import type { FetchError } from 'ofetch'
import type { Transaction } from './transactions'

export interface DashboardSummary {
  account_id: number
  account_name?: string
  starting_balance: number
  total_in: number
  total_out: number
  total_fee: number
  remaining_balance: number
  actual_balance: number | null
  difference: number | null
}

export interface DashboardMonth {
  id: number
  year: number
  month: number
  is_closed: boolean
}

export interface DashboardData {
  month: DashboardMonth | null
  summary: DashboardSummary[]
  recent_transactions: Transaction[]
  today_spending: number
  total_balance: number
}

export const useDashboardStore = defineStore('dashboard', () => {
  const config = useRuntimeConfig()

  // State
  const data = ref<DashboardData>({
    month: null,
    summary: [],
    recent_transactions: [],
    today_spending: 0,
    total_balance: 0,
  })
  const isLoading = ref(false)
  const error = ref<string | null>(null)

  // Getters
  const currentMonthName = computed(() => {
    if (!data.value.month) return ''
    const date = new Date(data.value.month.year, data.value.month.month - 1)
    return date.toLocaleString('default', { month: 'long', year: 'numeric' })
  })

  const monthlyIncome = computed(() => {
    return data.value.summary.reduce((sum, s) => sum + (s.total_in || 0), 0)
  })

  const monthlyExpenses = computed(() => {
    return data.value.summary.reduce((sum, s) => sum + (s.total_out || 0) + (s.total_fee || 0), 0)
  })

  const totalStartingBalance = computed(() => {
    return data.value.summary.reduce((sum, s) => sum + (s.starting_balance || 0), 0)
  })

  // Actions
  async function fetchDashboard(monthId?: number): Promise<void> {
    isLoading.value = true
    error.value = null

    try {
      let url = `${config.public.apiBaseUrl}/api/dashboard`
      if (monthId) {
        url += `?month_id=${monthId}`
      }

      const response = await $fetch<DashboardData>(url, {
        credentials: 'include',
      })

      data.value = response
    }
    catch (err) {
      const fetchError = err as FetchError<{ message?: string }>
      error.value = fetchError.data?.message || fetchError.message || 'Failed to fetch dashboard data'
      throw error.value
    }
    finally {
      isLoading.value = false
    }
  }

  return {
    data,
    isLoading,
    error,
    currentMonthName,
    monthlyIncome,
    monthlyExpenses,
    totalStartingBalance,
    fetchDashboard,
  }
})
