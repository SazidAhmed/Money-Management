<script setup lang="ts">
import { Search, Receipt, Wallet, Tag, X } from 'lucide-vue-next'
import { formatCurrency } from '@/lib/utils'

const router = useRouter()
const accountsStore = useAccountsStore()
const categoriesStore = useCategoriesStore()
const transactionsStore = useTransactionsStore()

const searchQuery = ref('')
const isDropdownOpen = ref(false)
const searchInput = ref<HTMLInputElement | null>(null)

// Search results
const results = computed(() => {
  if (!searchQuery.value.trim() || searchQuery.value.length < 2) return null

  const query = searchQuery.value.toLowerCase()

  const matchedAccounts = accountsStore.accounts
    .filter(a => a.name.toLowerCase().includes(query))
    .slice(0, 3)

  const matchedCategories = categoriesStore.categories
    .filter(c => c.name.toLowerCase().includes(query))
    .slice(0, 3)

  const matchedTransactions = transactionsStore.transactions
    .filter(t => t.purpose.toLowerCase().includes(query) || (t.note?.toLowerCase().includes(query)))
    .slice(0, 5)

  if (matchedAccounts.length === 0 && matchedCategories.length === 0 && matchedTransactions.length === 0) {
    return null
  }

  return {
    accounts: matchedAccounts,
    categories: matchedCategories,
    transactions: matchedTransactions
  }
})

// Watch search query to toggle dropdown
watch(searchQuery, (newVal) => {
  isDropdownOpen.value = newVal.length >= 2
})

function clearSearch() {
  searchQuery.value = ''
  isDropdownOpen.value = false
}

function navigateTo(path: string) {
  router.push(path)
  clearSearch()
}

// Close dropdown on click outside
onMounted(() => {
  document.addEventListener('click', (e) => {
    const target = e.target as HTMLElement
    if (!target.closest('.global-search-container')) {
      isDropdownOpen.value = false
    }
  })
})
</script>

<template>
  <div class="relative w-64 lg:w-96 global-search-container">
    <div class="relative group">
      <Search class="absolute left-3 size-4 text-muted-foreground top-1/2 -translate-y-1/2 transition-colors group-focus-within:text-primary" />
      <Input
        ref="searchInput"
        v-model="searchQuery"
        type="search"
        placeholder="Search everything..."
        class="h-10 w-full bg-muted/40 pl-10 pr-10 focus-visible:bg-background border-none shadow-none transition-all focus-visible:ring-1 focus-visible:ring-primary/20"
        @focus="isDropdownOpen = searchQuery.length >= 2"
      />
      <button 
        v-if="searchQuery" 
        @click="clearSearch"
        class="absolute right-3 top-1/2 -translate-y-1/2 text-muted-foreground hover:text-foreground p-1 rounded-full hover:bg-muted transition-colors"
      >
        <X class="size-3" />
      </button>
    </div>

    <!-- Results Dropdown -->
    <Transition
      enter-active-class="transition duration-100 ease-out"
      enter-from-class="transform scale-95 opacity-0"
      enter-to-class="transform scale-100 opacity-100"
      leave-active-class="transition duration-75 ease-in"
      leave-from-class="transform scale-100 opacity-100"
      leave-to-class="transform scale-95 opacity-0"
    >
      <div v-if="isDropdownOpen && results" class="absolute top-full left-0 right-0 mt-2 bg-popover border rounded-xl shadow-xl z-50 overflow-hidden max-h-[80vh] overflow-y-auto">
        
        <!-- Accounts Section -->
        <div v-if="results.accounts.length > 0" class="p-2">
          <div class="px-3 py-1.5 text-xs font-bold text-muted-foreground uppercase tracking-wider">Accounts</div>
          <div class="space-y-1">
            <button
              v-for="account in results.accounts"
              :key="account.id"
              @click="navigateTo(`/accounts/${account.id}`)"
              class="flex items-center gap-3 w-full p-2.5 rounded-lg hover:bg-accent text-left transition-colors group"
            >
              <div class="size-8 rounded-md flex items-center justify-center text-white text-xs font-bold shadow-sm" :style="{ backgroundColor: account.color }">
                <Wallet class="size-4" />
              </div>
              <div class="flex-1 min-w-0">
                <p class="text-sm font-medium truncate group-hover:text-primary transition-colors">{{ account.name }}</p>
                <p class="text-xs text-muted-foreground">{{ account.type }}</p>
              </div>
            </button>
          </div>
        </div>

        <div v-if="results.accounts.length > 0 && (results.categories.length > 0 || results.transactions.length > 0)" class="h-px bg-border mx-2"></div>

        <!-- Categories Section -->
        <div v-if="results.categories.length > 0" class="p-2">
          <div class="px-3 py-1.5 text-xs font-bold text-muted-foreground uppercase tracking-wider">Categories</div>
          <div class="space-y-1">
            <button
              v-for="category in results.categories"
              :key="category.id"
              @click="navigateTo('/categories')"
              class="flex items-center gap-3 w-full p-2.5 rounded-lg hover:bg-accent text-left transition-colors group"
            >
              <div class="size-8 rounded-md flex items-center justify-center text-white text-xs font-bold shadow-sm" :style="{ backgroundColor: category.color }">
                <Tag class="size-4" />
              </div>
              <div class="flex-1 min-w-0">
                <p class="text-sm font-medium truncate group-hover:text-primary transition-colors">{{ category.name }}</p>
              </div>
            </button>
          </div>
        </div>

        <div v-if="results.categories.length > 0 && results.transactions.length > 0" class="h-px bg-border mx-2"></div>

        <!-- Transactions Section -->
        <div v-if="results.transactions.length > 0" class="p-2">
          <div class="px-3 py-1.5 text-xs font-bold text-muted-foreground uppercase tracking-wider">Recent Transactions</div>
          <div class="space-y-1">
            <button
              v-for="transaction in results.transactions"
              :key="transaction.id"
              @click="navigateTo('/transactions')"
              class="flex items-center gap-3 w-full p-2.5 rounded-lg hover:bg-accent text-left transition-colors group"
            >
              <div class="size-8 rounded-md flex items-center justify-center text-white text-xs font-bold shadow-sm" :class="transaction.type === 'expense' ? 'bg-red-500' : 'bg-green-500'">
                <Receipt class="size-4" />
              </div>
              <div class="flex-1 min-w-0">
                <p class="text-sm font-medium truncate group-hover:text-primary transition-colors">{{ transaction.purpose }}</p>
                <div class="flex items-center gap-2">
                  <p class="text-xs text-muted-foreground">{{ new Date(transaction.date).toLocaleDateString() }}</p>
                </div>
              </div>
            </button>
          </div>
        </div>
      </div>

      <!-- No results state -->
      <div v-else-if="isDropdownOpen && searchQuery.length >= 2" class="absolute top-full left-0 right-0 mt-2 bg-popover border rounded-xl shadow-xl z-50 p-8 text-center">
        <div class="size-12 rounded-full bg-muted flex items-center justify-center mx-auto mb-4">
          <Search class="size-6 text-muted-foreground/50" />
        </div>
        <p class="text-sm font-medium">No matches found</p>
        <p class="text-xs text-muted-foreground mt-1">Try searching for something else</p>
      </div>
    </Transition>
  </div>
</template>
