<script setup lang="ts">
import {
  TrendingUp,
  TrendingDown,
  Wallet,
  PieChart,
  BarChart3,
  LineChart,
} from 'lucide-vue-next'

definePageMeta({
  middleware: ['auth'],
})

useSeoMeta({
  title: 'Reports - Expense Tracker',
})

const monthsStore = useMonthsStore()
const transactionsStore = useTransactionsStore()
const accountsStore = useAccountsStore()
const categoriesStore = useCategoriesStore()

const selectedMonthId = ref<number | null>(null)
const isLoading = ref(false)

// Fetch data on mount
onMounted(async () => {
  await Promise.all([
    monthsStore.fetchMonths(),
    accountsStore.fetchAccounts(),
    categoriesStore.fetchCategories(),
  ])
  // Select most recent month
  if (monthsStore.months.length > 0) {
    selectedMonthId.value = monthsStore.months[0].id
    await loadMonthData()
  }
})

async function loadMonthData() {
  if (!selectedMonthId.value) return
  isLoading.value = true
  try {
    await Promise.all([
      monthsStore.fetchBalances(selectedMonthId.value),
      monthsStore.fetchSummary(selectedMonthId.value),
      transactionsStore.fetchTransactions(selectedMonthId.value),
    ])
  }
  finally {
    isLoading.value = false
  }
}

watch(selectedMonthId, async (newId) => {
  if (newId) {
    await loadMonthData()
  }
})

// Computed stats
const totalIncome = computed(() => {
  return monthsStore.summary.reduce((sum, s) => sum + (s.total_in || 0), 0)
})

const totalExpenses = computed(() => {
  return monthsStore.summary.reduce((sum, s) => sum + (s.total_out || 0) + (s.total_fee || 0), 0)
})

const netCashflow = computed(() => {
  return totalIncome.value - totalExpenses.value
})

// Category breakdown
const categoryBreakdown = computed(() => {
  const breakdown: Record<string, { amount: number; count: number; color: string }> = {}

  transactionsStore.transactions.forEach((transaction) => {
    if (transaction.categories) {
      transaction.categories.forEach((category) => {
        if (!breakdown[category.name]) {
          breakdown[category.name] = { amount: 0, count: 0, color: category.color }
        }
        const transactionAmount = transaction.lines.reduce(
          (sum, line) => sum + (line.amount_out || 0) + (line.fee || 0),
          0,
        )
        breakdown[category.name].amount += transactionAmount
        breakdown[category.name].count += 1
      })
    }
  })

  return Object.entries(breakdown)
    .map(([name, data]) => ({ name, ...data }))
    .sort((a, b) => b.amount - a.amount)
})

// Account breakdown
const accountBreakdown = computed(() => {
  return monthsStore.summary.map((s) => ({
    account_id: s.account_id,
    account_name: accountsStore.getAccountById(s.account_id)?.name || 'Unknown',
    account_color: accountsStore.getAccountById(s.account_id)?.color || '#64748B',
    starting_balance: s.starting_balance,
    total_in: s.total_in,
    total_out: s.total_out,
    total_fee: s.total_fee,
    remaining_balance: s.remaining_balance,
  }))
})

// Daily spending data
const dailySpending = computed(() => {
  const dailyData: Record<string, number> = {}
  transactionsStore.transactions.forEach((t) => {
    if (t.type === 'expense') {
      const date = t.date.split('T')[0]
      const amount = t.lines.reduce((sum, l) => sum + (l.amount_out || 0) + (l.fee || 0), 0)
      dailyData[date] = (dailyData[date] || 0) + amount
    }
  })
  return Object.entries(dailyData)
    .map(([date, amount]) => ({ date, amount }))
    .sort((a, b) => new Date(a.date).getTime() - new Date(b.date).getTime())
})

// Account share data (pie chart)
const accountShare = computed(() => {
  const share: typeof accountBreakdown.value = []
  const total = accountBreakdown.value.reduce((sum, a) => sum + (a.total_out + a.total_fee), 0)
  accountBreakdown.value.forEach((a) => {
    const amount = a.total_out + a.total_fee
    if (amount > 0) {
      share.push({
        ...a,
        share_amount: amount,
        share_percentage: (amount / total) * 100,
      })
    }
  })
  return share.sort((a, b) => (b as any).share_amount - (a as any).share_amount)
})

// Balance trend data (line chart)
const balanceTrend = computed(() => {
  const trend: { month: string; accounts: { id: number; name: string; color: string; balance: number }[] }[] = []
  
  // Get last 6 months sorted chronologically
  const recentMonths = monthsStore.sortedMonths.slice(0, 6).reverse()
  
  recentMonths.forEach((month) => {
    const monthLabel = new Date(month.year, month.month - 1).toLocaleDateString('default', { month: 'short', year: 'numeric' })
    const accountsWithBalance: { id: number; name: string; color: string; balance: number }[] = []
    
    // For each account, get its balance in this month
    accountsStore.activeAccounts.forEach((account) => {
      // Try to get balance from summary
      const monthSummary = monthsStore.summary.find(s => s.account_id === account.id)
      if (monthSummary) {
        accountsWithBalance.push({
          id: account.id,
          name: account.name,
          color: account.color,
          balance: monthSummary.remaining_balance,
        })
      }
    })
    
    trend.push({
      month: monthLabel,
      accounts: accountsWithBalance,
    })
  })
  
  return trend
})

// Month-over-month comparison
const monthOverMonthComparison = computed(() => {
  if (monthsStore.sortedMonths.length < 2) return null
  
  const currentMonth = monthsStore.sortedMonths[0]
  const previousMonth = monthsStore.sortedMonths[1]
  
  return {
    current: {
      id: currentMonth.id,
      label: new Date(currentMonth.year, currentMonth.month - 1).toLocaleDateString('default', { month: 'long', year: 'numeric' }),
    },
    previous: {
      id: previousMonth.id,
      label: new Date(previousMonth.year, previousMonth.month - 1).toLocaleDateString('default', { month: 'long', year: 'numeric' }),
    },
  }
})

function formatCurrency(amount: number): string {
  return new Intl.NumberFormat('en-US', {
    style: 'currency',
    currency: 'USD',
  }).format(amount)
}

function getMonthLabel(month: typeof monthsStore.months[0]): string {
  const date = new Date(month.year, month.month - 1)
  return date.toLocaleString('default', { month: 'long', year: 'numeric' })
}
</script>

<template>
  <div class="space-y-6">
    <div class="flex items-center justify-between">
      <div>
        <h1 class="text-3xl font-bold tracking-tight">Reports</h1>
        <p class="text-muted-foreground">
          Financial insights and analytics
        </p>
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
      <p class="text-muted-foreground">Select a month to view reports</p>
    </div>

    <div v-else-if="isLoading" class="text-center py-12">
      <p class="text-muted-foreground">Loading reports...</p>
    </div>

    <div v-else class="space-y-6">
      <!-- Summary Stats -->
      <div class="grid gap-4 md:grid-cols-2 lg:grid-cols-4">
        <Card>
          <CardHeader class="flex flex-row items-center justify-between space-y-0 pb-2">
            <CardTitle class="text-sm font-medium">
              Total Income
            </CardTitle>
            <TrendingUp class="size-4 text-green-600" />
          </CardHeader>
          <CardContent>
            <div class="text-2xl font-bold text-green-600">
              {{ formatCurrency(totalIncome) }}
            </div>
          </CardContent>
        </Card>

        <Card>
          <CardHeader class="flex flex-row items-center justify-between space-y-0 pb-2">
            <CardTitle class="text-sm font-medium">
              Total Expenses
            </CardTitle>
            <TrendingDown class="size-4 text-red-600" />
          </CardHeader>
          <CardContent>
            <div class="text-2xl font-bold text-red-600">
              {{ formatCurrency(totalExpenses) }}
            </div>
          </CardContent>
        </Card>

        <Card>
          <CardHeader class="flex flex-row items-center justify-between space-y-0 pb-2">
            <CardTitle class="text-sm font-medium">
              Net Cashflow
            </CardTitle>
            <Wallet class="size-4" :class="netCashflow >= 0 ? 'text-green-600' : 'text-red-600'" />
          </CardHeader>
          <CardContent>
            <div class="text-2xl font-bold" :class="netCashflow >= 0 ? 'text-green-600' : 'text-red-600'">
              {{ netCashflow >= 0 ? '+' : '' }}{{ formatCurrency(netCashflow) }}
            </div>
          </CardContent>
        </Card>

        <Card>
          <CardHeader class="flex flex-row items-center justify-between space-y-0 pb-2">
            <CardTitle class="text-sm font-medium">
              Transactions
            </CardTitle>
            <BarChart3 class="size-4 text-muted-foreground" />
          </CardHeader>
          <CardContent>
            <div class="text-2xl font-bold">
              {{ transactionsStore.transactions.length }}
            </div>
          </CardContent>
        </Card>
      </div>

      <div class="grid gap-6 lg:grid-cols-2">
        <!-- Daily Spending Chart -->
        <Card>
          <CardHeader>
            <div class="flex items-center gap-2">
              <BarChart3 class="size-5" />
              <CardTitle>Daily Spending</CardTitle>
            </div>
            <CardDescription>
              Expenses by date
            </CardDescription>
          </CardHeader>
          <CardContent>
            <div v-if="dailySpending.length === 0" class="text-center py-8">
              <p class="text-muted-foreground">No spending data available</p>
            </div>
            <div v-else class="space-y-2">
              <div class="flex items-end gap-1 h-40">
                <div
                  v-for="(day, index) in dailySpending"
                  :key="day.date"
                  class="flex-1 bg-primary/80 hover:bg-primary transition-colors rounded-t-sm relative group"
                  :style="{
                    height: `${(day.amount / Math.max(...dailySpending.map(d => d.amount))) * 100}%`,
                  }"
                >
                  <div class="absolute -top-8 left-1/2 -translate-x-1/2 bg-background border px-2 py-1 rounded text-xs opacity-0 group-hover:opacity-100 transition-opacity whitespace-nowrap">
                    {{ formatCurrency(day.amount) }}
                  </div>
                </div>
              </div>
              <div class="flex gap-1 text-xs text-muted-foreground overflow-x-auto">
                <div
                  v-for="day in dailySpending"
                  :key="day.date"
                  class="flex-1 text-center min-w-[40px]"
                >
                  {{ new Date(day.date).toLocaleDateString('default', { day: 'numeric', month: 'short' }) }}
                </div>
              </div>
            </div>
          </CardContent>
        </Card>

        <!-- Account Share Pie Chart -->
        <Card>
          <CardHeader>
            <div class="flex items-center gap-2">
              <PieChart class="size-5" />
              <CardTitle>Account Share</CardTitle>
            </div>
            <CardDescription>
              Spending distribution by account
            </CardDescription>
          </CardHeader>
          <CardContent>
            <div v-if="accountShare.length === 0" class="text-center py-8">
              <p class="text-muted-foreground">No account spending data available</p>
            </div>
            <div v-else class="space-y-4">
              <div class="flex items-center justify-center">
                <div class="relative size-40">
                  <svg viewBox="0 0 100 100" class="transform -rotate-90">
                    <circle
                      cx="50"
                      cy="50"
                      r="40"
                      fill="transparent"
                      stroke="#e5e7eb"
                      stroke-width="20"
                    />
                    <g>
                      <circle
                        v-for="(account, index) in accountShare"
                        :key="account.account_id"
                        cx="50"
                        cy="50"
                        r="40"
                        fill="transparent"
                        :stroke="account.account_color"
                        stroke-width="20"
                        :stroke-dasharray="`${(account as any).share_percentage * 2.513} 251.3`"
                        :stroke-dashoffset="`${accountShare.slice(0, index).reduce((sum, a) => sum + (a as any).share_percentage * 2.513, 0)}`"
                      />
                    </g>
                  </svg>
                  <div class="absolute inset-0 flex items-center justify-center">
                    <span class="text-sm font-semibold">{{ formatCurrency(totalExpenses) }}</span>
                  </div>
                </div>
              </div>
              <div class="space-y-2">
                <div
                  v-for="account in accountShare"
                  :key="account.account_id"
                  class="flex items-center justify-between text-sm"
                >
                  <div class="flex items-center gap-2">
                    <div
                      class="size-3 rounded-full"
                      :style="{ backgroundColor: account.account_color }"
                    />
                    <span class="font-medium">{{ account.account_name }}</span>
                  </div>
                  <div class="flex items-center gap-2">
                    <span class="text-muted-foreground">{{ formatCurrency((account as any).share_amount) }}</span>
                    <span class="font-semibold">{{ (account as any).share_percentage.toFixed(1) }}%</span>
                  </div>
                </div>
              </div>
            </div>
          </CardContent>
        </Card>

        <!-- Category Breakdown -->
        <Card>
          <CardHeader>
            <div class="flex items-center gap-2">
              <PieChart class="size-5" />
              <CardTitle>Spending by Category</CardTitle>
            </div>
            <CardDescription>
              Expenses grouped by category
            </CardDescription>
          </CardHeader>
          <CardContent>
            <div v-if="categoryBreakdown.length === 0" class="text-center py-8">
              <p class="text-muted-foreground">No category data available</p>
            </div>
            <div v-else class="space-y-4">
              <div
                v-for="category in categoryBreakdown"
                :key="category.name"
                class="space-y-2"
              >
                <div class="flex items-center justify-between text-sm">
                  <div class="flex items-center gap-2">
                    <div
                      class="size-3 rounded-full"
                      :style="{ backgroundColor: category.color }"
                    />
                    <span class="font-medium">{{ category.name }}</span>
                    <span class="text-muted-foreground">({{ category.count }})</span>
                  </div>
                  <span class="font-semibold">{{ formatCurrency(category.amount) }}</span>
                </div>
                <div class="h-2 rounded-full bg-muted overflow-hidden">
                  <div
                    class="h-full rounded-full"
                    :style="{
                      backgroundColor: category.color,
                      width: `${(category.amount / totalExpenses) * 100}%`,
                    }"
                  />
                </div>
              </div>
            </div>
          </CardContent>
        </Card>

        <!-- Balance Trend Chart -->
        <Card class="lg:col-span-2">
          <CardHeader>
            <div class="flex items-center gap-2">
              <LineChart class="size-5" />
              <CardTitle>Balance Trend</CardTitle>
            </div>
            <CardDescription>
              Account balances over last 6 months
            </CardDescription>
          </CardHeader>
          <CardContent>
            <div v-if="balanceTrend.length === 0" class="text-center py-8">
              <p class="text-muted-foreground">No trend data available</p>
            </div>
            <div v-else class="space-y-4">
              <!-- Legend -->
              <div class="flex flex-wrap gap-2">
                <div
                  v-for="account in accountsStore.activeAccounts.slice(0, 5)"
                  :key="account.id"
                  class="flex items-center gap-2 text-sm"
                >
                  <div
                    class="size-3 rounded-full"
                    :style="{ backgroundColor: account.color }"
                  />
                  <span>{{ account.name }}</span>
                </div>
              </div>
              
              <!-- Chart -->
              <div class="relative h-64 border-l border-b">
                <svg class="w-full h-full" viewBox="0 0 100 100" preserveAspectRatio="none">
                  <!-- Grid lines -->
                  <line x1="0" y1="25" x2="100" y2="25" stroke="#e5e7eb" stroke-width="0.5" />
                  <line x1="0" y1="50" x2="100" y2="50" stroke="#e5e7eb" stroke-width="0.5" />
                  <line x1="0" y1="75" x2="100" y2="75" stroke="#e5e7eb" stroke-width="0.5" />
                  
                  <!-- Account lines -->
                  <g v-for="account in accountsStore.activeAccounts.slice(0, 5)" :key="account.id">
                    <polyline
                      :points="balanceTrend.map((t, i) => {
                        const acc = t.accounts.find(a => a.id === account.id)
                        if (!acc) return ''
                        const x = balanceTrend.length > 1 ? (i / (balanceTrend.length - 1)) * 100 : 50
                        const maxBalance = Math.max(...balanceTrend.flatMap(t => t.accounts.map(a => a.balance)))
                        const minBalance = Math.min(...balanceTrend.flatMap(t => t.accounts.map(a => a.balance)))
                        const range = maxBalance - minBalance || 1
                        const y = 100 - ((acc.balance - minBalance) / range) * 100
                        return `${x},${y}`
                      }).join(' ')"
                      fill="none"
                      :stroke="account.color"
                      stroke-width="1.5"
                      stroke-linecap="round"
                      stroke-linejoin="round"
                    />
                    <!-- Points -->
                    <circle
                      v-for="(t, i) in balanceTrend"
                      :key="`${account.id}-${i}`"
                      :cx="balanceTrend.length > 1 ? (i / (balanceTrend.length - 1)) * 100 : 50"
                      :cy="(() => {
                        const acc = t.accounts.find(a => a.id === account.id)
                        if (!acc) return 50
                        const maxBalance = Math.max(...balanceTrend.flatMap(t => t.accounts.map(a => a.balance)))
                        const minBalance = Math.min(...balanceTrend.flatMap(t => t.accounts.map(a => a.balance)))
                        const range = maxBalance - minBalance || 1
                        return 100 - ((acc.balance - minBalance) / range) * 100
                      })()"
                      r="1.5"
                      :fill="account.color"
                    />
                  </g>
                </svg>
                
                <!-- X-axis labels -->
                <div class="flex justify-between text-xs text-muted-foreground mt-2">
                  <span v-for="t in balanceTrend" :key="t.month">{{ t.month }}</span>
                </div>
              </div>
            </div>
          </CardContent>
        </Card>

        <!-- Month-over-Month Comparison -->
        <Card>
          <CardHeader>
            <div class="flex items-center gap-2">
              <TrendingUp class="size-5" />
              <CardTitle>Month-over-Month</CardTitle>
            </div>
            <CardDescription>
              Compare current month with previous month
            </CardDescription>
          </CardHeader>
          <CardContent>
            <div v-if="!monthOverMonthComparison" class="text-center py-8">
              <p class="text-muted-foreground">Need at least 2 months of data</p>
            </div>
            <div v-else class="space-y-4">
              <div class="text-sm font-medium">
                {{ monthOverMonthComparison.current.label }} vs {{ monthOverMonthComparison.previous.label }}
              </div>
              <div class="space-y-3">
                <div class="flex items-center justify-between">
                  <span class="text-sm text-muted-foreground">Income</span>
                  <div class="flex items-center gap-2">
                    <span class="text-sm">{{ formatCurrency(totalIncome) }}</span>
                    <span class="text-xs text-muted-foreground">vs prev</span>
                  </div>
                </div>
                <div class="flex items-center justify-between">
                  <span class="text-sm text-muted-foreground">Expenses</span>
                  <div class="flex items-center gap-2">
                    <span class="text-sm">{{ formatCurrency(totalExpenses) }}</span>
                    <span class="text-xs text-muted-foreground">vs prev</span>
                  </div>
                </div>
                <div class="flex items-center justify-between">
                  <span class="text-sm text-muted-foreground">Net Cashflow</span>
                  <div class="flex items-center gap-2">
                    <span class="text-sm font-semibold" :class="netCashflow >= 0 ? 'text-green-600' : 'text-red-600'">
                      {{ netCashflow >= 0 ? '+' : '' }}{{ formatCurrency(netCashflow) }}
                    </span>
                  </div>
                </div>
              </div>
            </div>
          </CardContent>
        </Card>

        <!-- Account Breakdown -->
        <Card>
          <CardHeader>
            <div class="flex items-center gap-2">
              <Wallet class="size-5" />
              <CardTitle>Account Summary</CardTitle>
            </div>
            <CardDescription>
              Balance changes per account
            </CardDescription>
          </CardHeader>
          <CardContent>
            <div v-if="accountBreakdown.length === 0" class="text-center py-8">
              <p class="text-muted-foreground">No account data available</p>
            </div>
            <div v-else class="space-y-4">
              <div
                v-for="account in accountBreakdown"
                :key="account.account_id"
                class="space-y-2"
              >
                <div class="flex items-center justify-between">
                  <div class="flex items-center gap-2">
                    <div
                      class="size-8 rounded-md flex items-center justify-center text-white text-xs font-semibold"
                      :style="{ backgroundColor: account.account_color }"
                    >
                      {{ account.account_name.charAt(0) }}
                    </div>
                    <span class="font-medium">{{ account.account_name }}</span>
                  </div>
                </div>
                <div class="grid grid-cols-4 gap-2 text-xs">
                  <div class="text-center">
                    <p class="text-muted-foreground">Start</p>
                    <p class="font-semibold">{{ formatCurrency(account.starting_balance) }}</p>
                  </div>
                  <div class="text-center">
                    <p class="text-muted-foreground">In</p>
                    <p class="font-semibold text-green-600">+{{ formatCurrency(account.total_in) }}</p>
                  </div>
                  <div class="text-center">
                    <p class="text-muted-foreground">Out</p>
                    <p class="font-semibold text-red-600">-{{ formatCurrency(account.total_out + account.total_fee) }}</p>
                  </div>
                  <div class="text-center">
                    <p class="text-muted-foreground">End</p>
                    <p class="font-semibold">{{ formatCurrency(account.remaining_balance) }}</p>
                  </div>
                </div>
              </div>
            </div>
          </CardContent>
        </Card>
      </div>
    </div>
  </div>
</template>
