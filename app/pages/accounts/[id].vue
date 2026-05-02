<script setup lang="ts">
import {
  ArrowLeft,
  Wallet,
  TrendingUp,
  TrendingDown,
} from 'lucide-vue-next'

definePageMeta({
  middleware: ['auth'],
})

const route = useRoute()
const router = useRouter()
const accountsStore = useAccountsStore()
const transactionsStore = useTransactionsStore()
const monthsStore = useMonthsStore()

const accountId = parseInt(route.params.id as string)

useSeoMeta({
  title: 'Account Details - Expense Tracker',
})

const selectedMonthId = ref<number | null>(null)
const isLoading = ref(false)

// Fetch data on mount
onMounted(async () => {
  await Promise.all([
    accountsStore.fetchAccounts(),
    monthsStore.fetchMonths(),
  ])
  
  // Select most recent month
  if (monthsStore.months.length > 0) {
    selectedMonthId.value = monthsStore.months[0].id
    await loadAccountData()
  }
})

async function loadAccountData() {
  if (!selectedMonthId.value) return
  isLoading.value = true
  try {
    await Promise.all([
      monthsStore.fetchBalances(selectedMonthId.value),
      transactionsStore.fetchTransactions(selectedMonthId.value),
    ])
  }
  finally {
    isLoading.value = false
  }
}

watch(selectedMonthId, async (newId) => {
  if (newId) {
    await loadAccountData()
  }
})

// Filter transactions for this account only
const accountTransactions = computed(() => {
  return transactionsStore.transactions.filter(t =>
    t.lines.some(l => l.account_id === accountId),
  ).sort((a, b) => new Date(a.date).getTime() - new Date(b.date).getTime())
})

// Calculate running balance
const runningBalanceHistory = computed(() => {
  const history: typeof accountTransactions.value = []
  let balance = 0

  // Get starting balance for this account
  const accountBalance = monthsStore.balances.find(b => b.account_id === accountId)
  balance = accountBalance?.starting_balance || 0

  accountTransactions.value.forEach((transaction) => {
    const accountLine = transaction.lines.find(l => l.account_id === accountId)
    if (!accountLine) return

    const amountIn = accountLine.amount_in || 0
    const amountOut = (accountLine.amount_out || 0) + (accountLine.fee || 0)

    balance = balance + amountIn - amountOut

    history.push({
      ...transaction,
      _runningBalance: balance,
    })
  })

  return history
})

const currentAccount = computed(() => accountsStore.getAccountById(accountId))

function formatCurrency(amount: number): string {
  return new Intl.NumberFormat('en-US', {
    style: 'currency',
    currency: 'USD',
  }).format(amount)
}

function formatDate(dateStr: string): string {
  return new Date(dateStr).toLocaleDateString('default', {
    month: 'short',
    day: 'numeric',
    year: 'numeric',
  })
}

function getMonthLabel(month: typeof monthsStore.months[0]): string {
  const date = new Date(month.year, month.month - 1)
  return date.toLocaleString('default', { month: 'long', year: 'numeric' })
}

// Summary stats
const totalIn = computed(() => {
  return accountTransactions.value.reduce((sum, t) => {
    const line = t.lines.find(l => l.account_id === accountId)
    return sum + (line?.amount_in || 0)
  }, 0)
})

const totalOut = computed(() => {
  return accountTransactions.value.reduce((sum, t) => {
    const line = t.lines.find(l => l.account_id === accountId)
    return sum + ((line?.amount_out || 0) + (line?.fee || 0))
  }, 0)
})

const netChange = computed(() => totalIn.value - totalOut.value)
</script>

<template>
  <div class="space-y-6">
    <div class="flex items-center justify-between">
      <div class="flex items-center gap-4">
        <Button variant="ghost" size="icon" as-child>
          <NuxtLink to="/accounts">
            <ArrowLeft class="size-4" />
          </NuxtLink>
        </Button>
        <div class="flex items-center gap-3">
          <div
            v-if="currentAccount"
            class="size-12 rounded-lg flex items-center justify-center text-white text-xl font-semibold"
            :style="{ backgroundColor: currentAccount.color }"
          >
            {{ currentAccount.name.charAt(0) }}
          </div>
          <div>
            <h1 class="text-3xl font-bold tracking-tight">
              {{ currentAccount?.name || 'Account Details' }}
            </h1>
            <p class="text-muted-foreground capitalize">
              {{ currentAccount?.type }} Account
            </p>
          </div>
        </div>
      </div>

      <div class="flex items-center gap-2">
        <select
          v-model="selectedMonthId"
          class="flex h-10 w-48 rounded-md border border-input bg-background px-3 py-2 text-sm"
          :disabled="isLoading"
        >
          <option :value="null">Select month</option>
          <option
            v-for="month in monthsStore.months"
            :key="month.id"
            :value="month.id"
          >
            {{ getMonthLabel(month) }} {{ month.is_closed ? '(Closed)' : '' }}
          </option>
        </select>
      </div>
    </div>

    <div v-if="!selectedMonthId" class="text-center py-12">
      <p class="text-muted-foreground">Select a month to view account history</p>
    </div>

    <div v-else-if="isLoading" class="text-center py-12">
      <p class="text-muted-foreground">Loading account data...</p>
    </div>

    <div v-else class="space-y-6">
      <!-- Summary Stats -->
      <div class="grid gap-4 md:grid-cols-3">
        <Card>
          <CardHeader class="flex flex-row items-center justify-between space-y-0 pb-2">
            <CardTitle class="text-sm font-medium">
              Money In
            </CardTitle>
            <TrendingUp class="size-4 text-green-600" />
          </CardHeader>
          <CardContent>
            <div class="text-2xl font-bold text-green-600">
              {{ formatCurrency(totalIn) }}
            </div>
          </CardContent>
        </Card>

        <Card>
          <CardHeader class="flex flex-row items-center justify-between space-y-0 pb-2">
            <CardTitle class="text-sm font-medium">
              Money Out
            </CardTitle>
            <TrendingDown class="size-4 text-red-600" />
          </CardHeader>
          <CardContent>
            <div class="text-2xl font-bold text-red-600">
              {{ formatCurrency(totalOut) }}
            </div>
          </CardContent>
        </Card>

        <Card>
          <CardHeader class="flex flex-row items-center justify-between space-y-0 pb-2">
            <CardTitle class="text-sm font-medium">
              Net Change
            </CardTitle>
            <Wallet class="size-4" :class="netChange >= 0 ? 'text-green-600' : 'text-red-600'" />
          </CardHeader>
          <CardContent>
            <div class="text-2xl font-bold" :class="netChange >= 0 ? 'text-green-600' : 'text-red-600'">
              {{ netChange >= 0 ? '+' : '' }}{{ formatCurrency(netChange) }}
            </div>
          </CardContent>
        </Card>
      </div>

      <!-- Running Balance History -->
      <Card>
        <CardHeader>
          <CardTitle>Transaction History</CardTitle>
          <CardDescription>
            Running balance for this account
          </CardDescription>
        </CardHeader>
        <CardContent>
          <div v-if="accountTransactions.length === 0" class="text-center py-12">
            <p class="text-muted-foreground">No transactions for this account in this month</p>
          </div>

          <div v-else class="space-y-2">
            <!-- Starting Balance -->
            <div class="flex items-center justify-between p-3 rounded-lg bg-muted/50">
              <div class="flex items-center gap-3">
                <div
                  v-if="currentAccount"
                  class="size-8 rounded-md flex items-center justify-center text-white text-sm font-semibold"
                  :style="{ backgroundColor: currentAccount.color }"
                >
                  {{ currentAccount.name.charAt(0) }}
                </div>
                <div>
                  <p class="font-medium">Starting Balance</p>
                  <p class="text-xs text-muted-foreground">{{ monthsStore.balances.find(b => b.account_id === accountId)?.starting_balance || 0 }}</p>
                </div>
              </div>
              <span class="font-semibold">{{ formatCurrency(monthsStore.balances.find(b => b.account_id === accountId)?.starting_balance || 0) }}</span>
            </div>

            <!-- Transactions with Running Balance -->
            <div
              v-for="(transaction, index) in runningBalanceHistory"
              :key="transaction.id"
              class="flex items-center justify-between p-3 rounded-lg border hover:bg-accent/50 transition-colors"
            >
              <div class="flex items-center gap-3">
                <div
                  class="size-8 rounded-md flex items-center justify-center text-white text-xs font-semibold"
                  :class="{
                    'bg-red-500': transaction.type === 'expense',
                    'bg-green-500': transaction.type === 'income',
                    'bg-blue-500': transaction.type === 'transfer',
                  }"
                >
                  {{ transaction.type.charAt(0).toUpperCase() }}
                </div>
                <div>
                  <p class="font-medium">{{ transaction.purpose }}</p>
                  <p class="text-xs text-muted-foreground">{{ formatDate(transaction.date) }}</p>
                </div>
              </div>
              <div class="text-right">
                <div class="font-medium">
                  {{ formatCurrency(transaction._runningBalance) }}
                </div>
                <div class="text-xs text-muted-foreground">
                  <span
                    v-if="transaction.lines.find(l => l.account_id === accountId)?.amount_in"
                    class="text-green-600"
                  >
                    +{{ formatCurrency(transaction.lines.find(l => l.account_id === accountId)?.amount_in || 0) }}
                  </span>
                  <span
                    v-else
                    class="text-red-600"
                  >
                    -{{ formatCurrency((transaction.lines.find(l => l.account_id === accountId)?.amount_out || 0) + (transaction.lines.find(l => l.account_id === accountId)?.fee || 0)) }}
                  </span>
                </div>
              </div>
            </div>
          </div>
        </CardContent>
      </Card>
    </div>
  </div>
</template>
