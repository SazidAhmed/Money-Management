import type { FetchError } from 'ofetch'
import type { Account } from './accounts'

export interface FixedCost {
  id: number
  user_id: number
  account_id: number
  account?: Account
  name: string
  amount: number
  day_of_month: number
  is_active: boolean
  created_at: string
  updated_at: string
}

interface FixedCostsResponse {
  fixed_costs: FixedCost[]
}

interface FixedCostResponse {
  message: string
  fixed_cost: FixedCost
}

export const useFixedCostsStore = defineStore('fixedCosts', () => {
  const config = useRuntimeConfig()

  // State
  const fixedCosts = ref<FixedCost[]>([])
  const isLoading = ref(false)
  const error = ref<string | null>(null)

  // Getters
  const sortedFixedCosts = computed(() => {
    return [...fixedCosts.value].sort((a, b) => a.day_of_month - b.day_of_month)
  })

  const activeFixedCosts = computed(() => {
    return fixedCosts.value.filter(fc => fc.is_active)
  })

  // Actions
  async function fetchFixedCosts(): Promise<void> {
    isLoading.value = true
    error.value = null

    try {
      const response = await $fetch<FixedCostsResponse>(`${config.public.apiBaseUrl}/api/fixed-costs`, {
        credentials: 'include',
      })
      fixedCosts.value = response.fixed_costs
    }
    catch (err) {
      const fetchError = err as FetchError<{ message?: string }>
      error.value = fetchError.data?.message || fetchError.message || 'Failed to fetch fixed costs'
      throw error.value
    }
    finally {
      isLoading.value = false
    }
  }

  async function createFixedCost(data: {
    account_id: number
    name: string
    amount: number
    day_of_month: number
    is_active?: boolean
  }): Promise<FixedCost> {
    isLoading.value = true
    error.value = null

    try {
      const response = await $fetch<FixedCostResponse>(`${config.public.apiBaseUrl}/api/fixed-costs`, {
        method: 'POST',
        body: data,
        credentials: 'include',
      })
      fixedCosts.value.push(response.fixed_cost)
      return response.fixed_cost
    }
    catch (err) {
      const fetchError = err as FetchError<{ message?: string }>
      error.value = fetchError.data?.message || fetchError.message || 'Failed to create fixed cost'
      throw error.value
    }
    finally {
      isLoading.value = false
    }
  }

  async function updateFixedCost(
    id: number,
    data: {
      account_id?: number
      name?: string
      amount?: number
      day_of_month?: number
      is_active?: boolean
    }
  ): Promise<FixedCost> {
    isLoading.value = true
    error.value = null

    try {
      const response = await $fetch<FixedCostResponse>(`${config.public.apiBaseUrl}/api/fixed-costs/${id}`, {
        method: 'PUT',
        body: data,
        credentials: 'include',
      })

      const index = fixedCosts.value.findIndex(fc => fc.id === id)
      if (index !== -1) {
        fixedCosts.value[index] = response.fixed_cost
      }

      return response.fixed_cost
    }
    catch (err) {
      const fetchError = err as FetchError<{ message?: string }>
      error.value = fetchError.data?.message || fetchError.message || 'Failed to update fixed cost'
      throw error.value
    }
    finally {
      isLoading.value = false
    }
  }

  async function deleteFixedCost(id: number): Promise<void> {
    isLoading.value = true
    error.value = null

    try {
      await $fetch(`${config.public.apiBaseUrl}/api/fixed-costs/${id}`, {
        method: 'DELETE',
        credentials: 'include',
      })

      fixedCosts.value = fixedCosts.value.filter(fc => fc.id !== id)
    }
    catch (err) {
      const fetchError = err as FetchError<{ message?: string }>
      error.value = fetchError.data?.message || fetchError.message || 'Failed to delete fixed cost'
      throw error.value
    }
    finally {
      isLoading.value = false
    }
  }

  return {
    fixedCosts,
    sortedFixedCosts,
    activeFixedCosts,
    isLoading,
    error,
    fetchFixedCosts,
    createFixedCost,
    updateFixedCost,
    deleteFixedCost,
  }
})
