<script setup lang="ts">
import {
  Loader2,
  Save,
  ArrowLeft,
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
  title: 'Month Setup - Expense Tracker',
})

// Fetch data on mount
onMounted(async () => {
  await Promise.all([
    monthsStore.fetchMonth(monthId),
    monthsStore.fetchBalances(monthId),
    accountsStore.fetchAccounts(),
  ])

  // Initialize balance inputs with existing values or 0
  accountsStore.accounts.forEach((account) => {
    const existingBalance = monthsStore.balances.find(b => b.account_id === account.id)
    balanceInputs[account.id] = existingBalance?.starting_balance ?? 0
  })
})

const isLoading = computed(() => monthsStore.isLoading || accountsStore.isLoading)
const isSaving = ref(false)

// Balance inputs mapped by account ID
const balanceInputs = reactive<Record<number, number>>({})

async function handleSave() {
  isSaving.value = true
  try {
    await monthsStore.saveBalances(monthId, balanceInputs)
    await router.push(`/months/${monthId}`)
  }
  catch {
    // Error handled by store
  }
  finally {
    isSaving.value = false
  }
}

function formatCurrency(amount: number): string {
  return new Intl.NumberFormat('en-US', {
    style: 'currency',
    currency: 'USD',
  }).format(amount)
}
</script>

<template>
  <div class="space-y-6">
    <div class="flex items-center gap-4">
      <Button variant="ghost" size="icon" as-child>
        <NuxtLink to="/months">
          <ArrowLeft class="size-4" />
        </NuxtLink>
      </Button>
      <div>
        <h1 class="text-3xl font-bold tracking-tight">
          {{ monthsStore.currentMonthName || 'Setup Month' }}
        </h1>
        <p class="text-muted-foreground">
          Set opening balances for each account
        </p>
      </div>
    </div>

    <Card v-if="accountsStore.accounts.length === 0">
      <CardContent class="py-8 text-center">
        <p class="text-muted-foreground">No accounts found. Create accounts first.</p>
        <Button class="mt-4" as-child>
          <NuxtLink to="/accounts">Create Account</NuxtLink>
        </Button>
      </CardContent>
    </Card>

    <div v-else class="space-y-4">
      <Card
        v-for="account in accountsStore.accounts"
        :key="account.id"
      >
        <CardContent class="p-6">
          <div class="flex items-center justify-between gap-4">
            <div class="flex items-center gap-3">
              <div
                class="size-10 rounded-lg flex items-center justify-center text-white font-semibold"
                :style="{ backgroundColor: account.color }"
              >
                {{ account.name.charAt(0).toUpperCase() }}
              </div>
              <div>
                <h3 class="font-semibold">{{ account.name }}</h3>
                <p class="text-sm text-muted-foreground capitalize">{{ account.type }}</p>
              </div>
            </div>

            <div class="flex items-center gap-4">
              <div class="space-y-1">
                <Label :for="`balance-${account.id}`" class="text-sm text-muted-foreground">
                  Opening Balance
                </Label>
                <div class="flex items-center gap-2">
                  <span class="text-lg font-medium">$</span>
                  <Input
                    :id="`balance-${account.id}`"
                    v-model.number="balanceInputs[account.id]"
                    type="number"
                    step="0.01"
                    min="0"
                    class="w-32 text-right"
                    :disabled="isSaving"
                  />
                </div>
              </div>
            </div>
          </div>
        </CardContent>
      </Card>

      <div class="flex justify-end gap-2 pt-4">
        <Button variant="outline" as-child>
          <NuxtLink to="/months">Cancel</NuxtLink>
        </Button>
        <Button :disabled="isSaving" @click="handleSave">
          <Loader2 v-if="isSaving" class="mr-2 size-4 animate-spin" />
          <Save v-else class="mr-2 size-4" />
          Save & Continue
        </Button>
      </div>
    </div>
  </div>
</template>
