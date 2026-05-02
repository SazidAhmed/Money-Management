<script setup lang="ts">
import {
  ArrowLeft,
  Calculator,
  Save,
  Loader2,
} from 'lucide-vue-next'

definePageMeta({
  middleware: ['auth'],
})

const route = useRoute()
const router = useRouter()
const monthsStore = useMonthsStore()
const accountsStore = useAccountsStore()

const monthId = parseInt(route.params.id as string)

useSeoMeta({
  title: 'Reconcile Month - Expense Tracker',
})

// Fetch data on mount
onMounted(async () => {
  await Promise.all([
    monthsStore.fetchMonth(monthId),
    monthsStore.fetchBalances(monthId),
    monthsStore.fetchSummary(monthId),
    accountsStore.fetchAccounts(),
  ])
})

const isLoading = computed(() => monthsStore.isLoading)
const isSaving = ref(false)

// Actual balance inputs
const actualBalances = reactive<Record<number, number | null>>({})

// Initialize actual balances from store data
watch(() => monthsStore.balances, (balances) => {
  balances.forEach((balance) => {
    actualBalances[balance.account_id] = balance.actual_balance
  })
}, { immediate: true })

// Computed differences
function getDifference(accountId: number, computedBalance: number): number {
  const actual = actualBalances[accountId]
  if (actual === null || actual === undefined) return 0
  return actual - computedBalance
}

async function handleSave() {
  isSaving.value = true
  try {
    // Filter out null values and prepare data
    const reconcileData: Record<number, number> = {}
    Object.entries(actualBalances).forEach(([accountId, balance]) => {
      if (balance !== null && balance !== undefined) {
        reconcileData[parseInt(accountId)] = balance
      }
    })

    await monthsStore.reconcileMonth(monthId, reconcileData)
    await router.push(`/months/${monthId}`)
  }
  catch {
    // Error handled by store
  }
  finally {
    isSaving.value = false
  }
}

function formatCurrency(amount: number | null | undefined): string {
  if (amount === null || amount === undefined) return '$0.00'
  return new Intl.NumberFormat('en-US', {
    style: 'currency',
    currency: 'USD',
  }).format(amount)
}

function getAccountName(accountId: number): string {
  return accountsStore.getAccountById(accountId)?.name || 'Unknown'
}

function getAccountColor(accountId: number): string {
  return accountsStore.getAccountById(accountId)?.color || '#64748B'
}
</script>

<template>
  <div class="space-y-6 max-w-4xl mx-auto">
    <div class="flex items-center gap-4">
      <Button variant="ghost" size="icon" as-child>
        <NuxtLink :to="`/months/${monthId}`">
          <ArrowLeft class="size-4" />
        </NuxtLink>
      </Button>
      <div>
        <h1 class="text-3xl font-bold tracking-tight">
          Reconcile {{ monthsStore.currentMonthName }}
        </h1>
        <p class="text-muted-foreground">
          Compare computed balances with actual counted amounts
        </p>
      </div>
    </div>

    <Card>
      <CardHeader>
        <div class="flex items-center gap-2">
          <Calculator class="size-5 text-primary" />
          <CardTitle>Account Reconciliation</CardTitle>
        </div>
        <CardDescription>
          Enter the actual amount you counted for each account
        </CardDescription>
      </CardHeader>
      <CardContent>
        <div v-if="isLoading" class="text-center py-8">
          <Loader2 class="mx-auto size-8 animate-spin text-muted-foreground" />
        </div>

        <div v-else-if="monthsStore.balances.length === 0" class="text-center py-8">
          <p class="text-muted-foreground">No account balances found for this month.</p>
        </div>

        <div v-else class="space-y-4">
          <div
            v-for="balance in monthsStore.balances"
            :key="balance.id"
            class="grid gap-4 p-4 rounded-lg border md:grid-cols-4 items-center"
          >
            <!-- Account Info -->
            <div class="flex items-center gap-3">
              <div
                class="size-10 rounded-lg flex items-center justify-center text-white font-semibold"
                :style="{ backgroundColor: getAccountColor(balance.account_id) }"
              >
                {{ getAccountName(balance.account_id).charAt(0) }}
              </div>
              <div>
                <p class="font-medium">{{ getAccountName(balance.account_id) }}</p>
                <p class="text-xs text-muted-foreground">Computed Balance</p>
              </div>
            </div>

            <!-- Computed Balance -->
            <div class="text-right md:text-left">
              <p class="text-lg font-semibold">{{ formatCurrency(balance.starting_balance) }}</p>
              <p class="text-xs text-muted-foreground">Starting</p>
            </div>

            <!-- Actual Balance Input -->
            <div class="space-y-1">
              <Label :for="`actual-${balance.account_id}`" class="text-sm text-muted-foreground">
                Actual Counted
              </Label>
              <div class="flex items-center gap-2">
                <span class="text-lg">$</span>
                <Input
                  :id="`actual-${balance.account_id}`"
                  v-model.number="actualBalances[balance.account_id]"
                  type="number"
                  step="0.01"
                  min="0"
                  placeholder="0.00"
                  class="w-full"
                />
              </div>
            </div>

            <!-- Difference -->
            <div class="text-right">
              <p
                class="text-lg font-semibold"
                :class="{
                  'text-green-600': getDifference(balance.account_id, balance.starting_balance) > 0,
                  'text-red-600': getDifference(balance.account_id, balance.starting_balance) < 0,
                }"
              >
                {{ getDifference(balance.account_id, balance.starting_balance) >= 0 ? '+' : '' }}
                {{ formatCurrency(getDifference(balance.account_id, balance.starting_balance)) }}
              </p>
              <p class="text-xs text-muted-foreground">Difference</p>
            </div>
          </div>
        </div>
      </CardContent>
      <CardFooter class="flex justify-end gap-2">
        <Button variant="outline" as-child>
          <NuxtLink :to="`/months/${monthId}`">Cancel</NuxtLink>
        </Button>
        <Button :disabled="isSaving" @click="handleSave">
          <Loader2 v-if="isSaving" class="mr-2 size-4 animate-spin" />
          <Save v-else class="mr-2 size-4" />
          Save Reconciliation
        </Button>
      </CardFooter>
    </Card>
  </div>
</template>
