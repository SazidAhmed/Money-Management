<script setup lang="ts">
import {
  Wallet,
  TrendingUp,
  TrendingDown,
  Calendar,
  Plus,
  ArrowRight,
} from 'lucide-vue-next'
import { formatCurrency } from '@/lib/utils'

definePageMeta({
  middleware: ['auth'],
})

useSeoMeta({
  title: 'Dashboard - Expense Tracker',
})

const authStore = useAuthStore()
const accountsStore = useAccountsStore()
const dashboardStore = useDashboardStore()

// Fetch data on mount
onMounted(() => {
  accountsStore.fetchAccounts()
  dashboardStore.fetchDashboard()
})

const hasMonth = computed(() => !!dashboardStore.data.month)
</script>

<template>
  <div class="space-y-6">
    <div>
      <h1 class="text-3xl font-bold tracking-tight">
        Welcome back{{ authStore.user?.name ? `, ${authStore.user.name}` : '' }}
      </h1>
      <p class="text-muted-foreground">
        Here's an overview of your finances
      </p>
    </div>

    <!-- Quick Stats -->
    <div class="grid gap-4 md:grid-cols-2 lg:grid-cols-4">
      <Card>
        <CardHeader class="flex flex-row items-center justify-between space-y-0 pb-2">
          <CardTitle class="text-sm font-medium">
            Total Balance
          </CardTitle>
          <Wallet class="size-4 text-muted-foreground" />
        </CardHeader>
        <CardContent>
          <div class="text-2xl font-bold">
            {{ formatCurrency(dashboardStore.data.total_balance) }}
          </div>
          <p class="text-xs text-muted-foreground">
            {{ accountsStore.activeAccounts.length }} active accounts
          </p>
        </CardContent>
      </Card>

      <Card>
        <CardHeader class="flex flex-row items-center justify-between space-y-0 pb-2">
          <CardTitle class="text-sm font-medium">
            Current Month
          </CardTitle>
          <Calendar class="size-4 text-muted-foreground" />
        </CardHeader>
        <CardContent>
          <div class="text-2xl font-bold">
            {{ dashboardStore.currentMonthName || 'No month' }}
          </div>
          <p class="text-xs text-muted-foreground">
            <NuxtLink v-if="hasMonth" :to="`/months/${dashboardStore.data.month?.id}`" class="text-primary hover:underline">
              View ledger
            </NuxtLink>
            <NuxtLink v-else to="/months" class="text-primary hover:underline">
              Create month
            </NuxtLink>
          </p>
        </CardContent>
      </Card>

      <Card>
        <CardHeader class="flex flex-row items-center justify-between space-y-0 pb-2">
          <CardTitle class="text-sm font-medium text-green-600">
            Income
          </CardTitle>
          <TrendingUp class="size-4 text-green-600" />
        </CardHeader>
        <CardContent>
          <div class="text-2xl font-bold text-green-600">
            {{ formatCurrency(dashboardStore.monthlyIncome) }}
          </div>
          <p class="text-xs text-muted-foreground">
            This month
          </p>
        </CardContent>
      </Card>

      <Card>
        <CardHeader class="flex flex-row items-center justify-between space-y-0 pb-2">
          <CardTitle class="text-sm font-medium text-red-600">
            Expenses
          </CardTitle>
          <TrendingDown class="size-4 text-red-600" />
        </CardHeader>
        <CardContent>
          <div class="text-2xl font-bold text-red-600">
            {{ formatCurrency(dashboardStore.monthlyExpenses) }}
          </div>
          <p class="text-xs text-muted-foreground">
            Today's spending: {{ formatCurrency(dashboardStore.data.today_spending) }}
          </p>
        </CardContent>
      </Card>
    </div>

    <!-- Quick Actions -->
    <div class="flex gap-2">
      <Button as-child>
        <NuxtLink to="/transactions/new">
          <Plus class="mr-2 size-4" />
          Add Transaction
        </NuxtLink>
      </Button>
      <Button variant="outline" as-child>
        <NuxtLink to="/months">
          Manage Months
        </NuxtLink>
      </Button>
    </div>

    <div class="grid gap-6 lg:grid-cols-2">
      <!-- Account Balances -->
      <Card>
        <CardHeader>
          <CardTitle>Account Balances</CardTitle>
          <CardDescription>Current balances per account</CardDescription>
        </CardHeader>
        <CardContent>
          <div v-if="dashboardStore.data.summary.length === 0" class="text-center py-8">
            <p class="text-muted-foreground">No data available. Create a month and add transactions.</p>
          </div>
          <div v-else class="space-y-3">
            <div
              v-for="summary in dashboardStore.data.summary"
              :key="summary.account_id"
              class="flex items-center justify-between p-3 rounded-lg border"
            >
              <div class="flex items-center gap-3">
                <div
                  class="size-8 rounded-md flex items-center justify-center text-white text-sm font-semibold"
                  :style="{ backgroundColor: accountsStore.getAccountById(summary.account_id)?.color || '#64748B' }"
                >
                  {{ (accountsStore.getAccountById(summary.account_id)?.name || '?').charAt(0) }}
                </div>
                <span class="text-sm">{{ accountsStore.getAccountById(summary.account_id)?.name || 'Unknown' }}</span>
              </div>
              <div class="text-right">
                <div class="font-medium">{{ formatCurrency(summary.remaining_balance) }}</div>
                <div class="text-xs text-muted-foreground">
                  Started: {{ formatCurrency(summary.starting_balance) }}
                </div>
              </div>
            </div>
          </div>
        </CardContent>
      </Card>

      <!-- Recent Transactions -->
      <Card>
        <CardHeader class="flex flex-row items-center justify-between">
          <div>
            <CardTitle>Recent Transactions</CardTitle>
            <CardDescription>Last 15 transactions</CardDescription>
          </div>
          <Button variant="ghost" size="sm" as-child>
            <NuxtLink v-if="hasMonth" :to="`/months/${dashboardStore.data.month?.id}`">
              View All
              <ArrowRight class="ml-1 size-4" />
            </NuxtLink>
          </Button>
        </CardHeader>
        <CardContent>
          <div v-if="dashboardStore.data.recent_transactions.length === 0" class="text-center py-8">
            <p class="text-muted-foreground">No transactions yet.</p>
            <Button class="mt-4" as-child>
              <NuxtLink to="/transactions/new">Add Transaction</NuxtLink>
            </Button>
          </div>
          <div v-else class="space-y-3">
            <div
              v-for="transaction in dashboardStore.data.recent_transactions.slice(0, 5)"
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
                  <p class="text-sm font-medium truncate max-w-[200px]">{{ transaction.purpose }}</p>
                  <p class="text-xs text-muted-foreground">{{ new Date(transaction.date).toLocaleDateString() }}</p>
                </div>
              </div>
              <div class="font-medium">
                <span v-if="transaction.type === 'expense'" class="text-red-600">
                  -{{ formatCurrency(transaction.lines?.reduce((sum, l) => sum + (l.amount_out || 0) + (l.fee || 0), 0)) }}
                </span>
                <span v-else-if="transaction.type === 'income'" class="text-green-600">
                  +{{ formatCurrency(transaction.lines?.reduce((sum, l) => sum + (l.amount_in || 0), 0)) }}
                </span>
                <span v-else>
                  {{ formatCurrency(transaction.lines?.reduce((sum, l) => sum + (l.amount_out || 0), 0)) }}
                </span>
              </div>
            </div>
          </div>
        </CardContent>
      </Card>
    </div>
  </div>
</template>
