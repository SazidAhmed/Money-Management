import type { FetchError } from 'ofetch'

export interface Category {
  id: number
  user_id: number
  name: string
  color: string
  created_at: string
  updated_at: string
}

interface CategoriesResponse {
  categories: Category[]
}

interface CategoryResponse {
  message: string
  category: Category
}

export const useCategoriesStore = defineStore('categories', () => {
  const config = useRuntimeConfig()

  // State
  const categories = ref<Category[]>([])
  const isLoading = ref(false)
  const error = ref<string | null>(null)

  // Getters
  const sortedCategories = computed(() => {
    return [...categories.value].sort((a, b) => a.name.localeCompare(b.name))
  })

  // Actions
  async function fetchCategories(): Promise<void> {
    isLoading.value = true
    error.value = null

    try {
      const response = await $fetch<CategoriesResponse>(`${config.public.apiBaseUrl}/api/categories`, {
        credentials: 'include',
      })
      categories.value = response.categories
    }
    catch (err) {
      const fetchError = err as FetchError<{ message?: string }>
      error.value = fetchError.data?.message || fetchError.message || 'Failed to fetch categories'
      throw error.value
    }
    finally {
      isLoading.value = false
    }
  }

  async function createCategory(data: { name: string; color?: string }): Promise<Category> {
    isLoading.value = true
    error.value = null

    try {
      const response = await $fetch<CategoryResponse>(`${config.public.apiBaseUrl}/api/categories`, {
        method: 'POST',
        body: data,
        credentials: 'include',
      })
      categories.value.push(response.category)
      return response.category
    }
    catch (err) {
      const fetchError = err as FetchError<{ message?: string }>
      error.value = fetchError.data?.message || fetchError.message || 'Failed to create category'
      throw error.value
    }
    finally {
      isLoading.value = false
    }
  }

  async function updateCategory(id: number, data: { name?: string; color?: string }): Promise<Category> {
    isLoading.value = true
    error.value = null

    try {
      const response = await $fetch<CategoryResponse>(`${config.public.apiBaseUrl}/api/categories/${id}`, {
        method: 'PUT',
        body: data,
        credentials: 'include',
      })

      const index = categories.value.findIndex(c => c.id === id)
      if (index !== -1) {
        categories.value[index] = response.category
      }

      return response.category
    }
    catch (err) {
      const fetchError = err as FetchError<{ message?: string }>
      error.value = fetchError.data?.message || fetchError.message || 'Failed to update category'
      throw error.value
    }
    finally {
      isLoading.value = false
    }
  }

  async function deleteCategory(id: number): Promise<void> {
    isLoading.value = true
    error.value = null

    try {
      await $fetch(`${config.public.apiBaseUrl}/api/categories/${id}`, {
        method: 'DELETE',
        credentials: 'include',
      })

      categories.value = categories.value.filter(c => c.id !== id)
    }
    catch (err) {
      const fetchError = err as FetchError<{ message?: string }>
      error.value = fetchError.data?.message || fetchError.message || 'Failed to delete category'
      throw error.value
    }
    finally {
      isLoading.value = false
    }
  }

  return {
    categories,
    sortedCategories,
    isLoading,
    error,
    fetchCategories,
    createCategory,
    updateCategory,
    deleteCategory,
  }
})
