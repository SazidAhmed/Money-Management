<script setup lang="ts">
import {
  Plus,
  Pencil,
  Trash2,
  Repeat,
  Power,
} from 'lucide-vue-next'
import { z } from 'zod'

definePageMeta({
  middleware: ['auth'],
})

useSeoMeta({
  title: 'Fixed Costs - Expense Tracker',
})

const fixedCostsStore = useFixedCostsStore()
const accountsStore = useAccountsStore()
const monthsStore = useMonthsStore()
const transactionsStore = useTransactionsStore()

// Fetch data on mount
onMounted(async () => {
  await Promise.all([
    fixedCostsStore.fetchFixedCosts(),
    accountsStore.fetchAccounts(),
    monthsStore.fetchMonths(),
  ])
  
  // Get current month and transactions
  if (monthsStore.months.length > 0) {
    const currentMonth = monthsStore.sortedMonths[0]
    await Promise.all([
      monthsStore.fetchBalances(currentMonth.id),
      monthsStore.fetchSummary(currentMonth.id),
      transactionsStore.fetchTransactions(currentMonth.id),
    ])
  }
})

const isLoading = computed(() => fixedCostsStore.isLoading)

// Current month fixed costs status
const currentMonth = computed(() => monthsStore.sortedMonths[0] || null)

const unrecordedFixedCosts = computed(() => {
  if (!currentMonth.value) return []
  
  const currentMonthId = currentMonth.value.id
  const currentYear = currentMonth.value.year
  const currentMonthNum = currentMonth.value.month
  
  return fixedCostsStore.activeFixedCosts.filter((fixedCost) => {
    // Check if a matching transaction exists for this fixed cost in the current month
    const matchingTransaction = transactionsStore.transactions.some((t) => {
      const transactionDate = new Date(t.date)
      return (
        transactionDate.getFullYear() === currentYear
        && transactionDate.getMonth() + 1 === currentMonthNum
        && t.purpose === fixedCost.name
        && t.lines.some(l => l.account_id === fixedCost.account_id)
        && t.lines.some(l => Math.abs((l.amount_out || 0) - fixedCost.amount) < 0.01)
      )
    })
    
    return !matchingTransaction
  })
})

const recordedFixedCosts = computed(() => {
  if (!currentMonth.value) return []
  
  const currentYear = currentMonth.value.year
  const currentMonthNum = currentMonth.value.month
  
  return fixedCostsStore.activeFixedCosts.filter((fixedCost) => {
    const matchingTransaction = transactionsStore.transactions.some((t) => {
      const transactionDate = new Date(t.date)
      return (
        transactionDate.getFullYear() === currentYear
        && transactionDate.getMonth() + 1 === currentMonthNum
        && t.purpose === fixedCost.name
        && t.lines.some(l => l.account_id === fixedCost.account_id)
        && t.lines.some(l => Math.abs((l.amount_out || 0) - fixedCost.amount) < 0.01)
      )
    })
    
    return matchingTransaction
  })
})

// Form state
const isFormOpen = ref(false)
const isEditing = ref(false)
const editingId = ref<number | null>(null)

const form = reactive({
  name: '',
  account_id: null as number | null,
  amount: null as number | null,
  day_of_month: 1,
  is_active: true,
})

const formSchema = z.object({
  name: z.string().min(1, 'Name is required').max(255, 'Name is too long'),
  account_id: z.number({ invalid_type_error: 'Please select an account' }),
  amount: z.number({ invalid_type_error: 'Amount is required' }).min(0, 'Amount must be positive'),
  day_of_month: z.number().min(1).max(31, 'Day must be between 1 and 31'),
  is_active: z.boolean(),
})

const formErrors = reactive<Record<string, string>>({})

function resetForm() {
  form.name = ''
  form.account_id = null
  form.amount = null
  form.day_of_month = 1
  form.is_active = true
  isEditing.value = false
  editingId.value = null
  Object.keys(formErrors).forEach(key => delete formErrors[key])
}

function openCreateForm() {
  resetForm()
  isFormOpen.value = true
}

function openEditForm(fixedCost: typeof fixedCostsStore.fixedCosts[0]) {
  form.name = fixedCost.name
  form.account_id = fixedCost.account_id
  form.amount = fixedCost.amount
  form.day_of_month = fixedCost.day_of_month
  form.is_active = fixedCost.is_active
  isEditing.value = true
  editingId.value = fixedCost.id
  isFormOpen.value = true
}

function validateForm(): boolean {
  Object.keys(formErrors).forEach(key => delete formErrors[key])

  const result = formSchema.safeParse(form)

  if (!result.success) {
    result.error.issues.forEach((issue) => {
      const field = issue.path[0] as string
      formErrors[field] = issue.message
    })
    return false
  }

  return true
}

async function handleSubmit() {
  if (!validateForm()) return

  try {
    const data = {
      name: form.name,
      account_id: form.account_id!,
      amount: form.amount!,
      day_of_month: form.day_of_month,
      is_active: form.is_active,
    }

    if (isEditing.value && editingId.value) {
      await fixedCostsStore.updateFixedCost(editingId.value, data)
    }
    else {
      await fixedCostsStore.createFixedCost(data)
    }

    isFormOpen.value = false
    resetForm()
  }
  catch {
    // Error handled by store
  }
}

async function handleToggle(fixedCost: typeof fixedCostsStore.fixedCosts[0]) {
  try {
    await fixedCostsStore.updateFixedCost(fixedCost.id, {
      is_active: !fixedCost.is_active,
    })
  }
  catch {
    // Error handled by store
  }
}

async function handleDelete(fixedCost: typeof fixedCostsStore.fixedCosts[0]) {
  if (!confirm(`Are you sure you want to delete "${fixedCost.name}"?`)) return

  try {
    await fixedCostsStore.deleteFixedCost(fixedCost.id)
  }
  catch {
    // Error handled by store
  }
}

function getAccountName(accountId: number): string {
  return accountsStore.getAccountById(accountId)?.name || 'Unknown'
}
</script>

<template>
  <div class="space-y-6">
    <div class="flex items-center justify-between">
      <div>
        <h1 class="text-3xl font-bold tracking-tight">Fixed Costs</h1>
        <p class="text-muted-foreground">
          Manage recurring monthly expenses
        </p>
      </div>
      <Button @click="openCreateForm">
        <Plus class="mr-2 size-4" />
        Add Fixed Cost
      </Button>
    </div>

    <!-- Current Month Fixed Costs Status -->
    <Card v-if="currentMonth" class="mb-6">
      <CardHeader>
        <CardTitle>Current Month Status</CardTitle>
        <CardDescription>
          {{ new Date(currentMonth.year, currentMonth.month - 1).toLocaleDateString('default', { month: 'long', year: 'numeric' }) }}
        </CardDescription>
      </CardHeader>
      <CardContent>
        <div v-if="fixedCostsStore.activeFixedCosts.length === 0" class="text-center py-4">
          <p class="text-muted-foreground">No active fixed costs</p>
        </div>
        <div v-else class="space-y-4">
          <div class="flex items-center justify-between text-sm">
            <span class="text-muted-foreground">Recorded this month</span>
            <span class="font-semibold text-green-600">{{ recordedFixedCosts.length }} / {{ fixedCostsStore.activeFixedCosts.length }}</span>
          </div>
          
          <!-- Unrecorded Fixed Costs -->
          <div v-if="unrecordedFixedCosts.length > 0" class="space-y-2">
            <p class="text-sm font-medium text-amber-600">Not yet recorded:</p>
            <div class="space-y-1">
              <div
                v-for="fixedCost in unrecordedFixedCosts"
                :key="fixedCost.id"
                class="flex items-center justify-between p-2 rounded-md bg-amber-50 border border-amber-200"
              >
                <div class="flex items-center gap-2">
                  <div class="size-2 rounded-full bg-amber-500" />
                  <span class="text-sm">{{ fixedCost.name }}</span>
                </div>
                <span class="text-sm font-medium">${{ fixedCost.amount.toFixed(2) }}</span>
              </div>
            </div>
          </div>
          
          <div v-else class="text-center py-2 text-sm text-green-600">
            All fixed costs recorded for this month!
          </div>
        </div>
      </CardContent>
    </Card>

    <!-- Create/Edit Form Dialog -->
    <Card v-if="isFormOpen" class="border-primary/20">
      <CardHeader>
        <CardTitle>{{ isEditing ? 'Edit Fixed Cost' : 'Create Fixed Cost' }}</CardTitle>
        <CardDescription>
          {{ isEditing ? 'Update fixed cost details' : 'Add a recurring monthly expense' }}
        </CardDescription>
      </CardHeader>
      <form @submit.prevent="handleSubmit">
        <CardContent class="space-y-4">
          <div class="grid gap-4 md:grid-cols-2">
            <div class="space-y-2">
              <Label for="name">Name</Label>
              <Input
                id="name"
                v-model="form.name"
                placeholder="e.g., Rent, Internet, Netflix"
                :class="{ 'border-destructive': formErrors.name }"
              />
              <p v-if="formErrors.name" class="text-sm text-destructive">{{ formErrors.name }}</p>
            </div>

            <div class="space-y-2">
              <Label for="account">Default Account</Label>
              <select
                id="account"
                v-model="form.account_id"
                class="flex h-10 w-full rounded-md border border-input bg-background px-3 py-2 text-sm"
                :class="{ 'border-destructive': formErrors.account_id }"
              >
                <option :value="null">Select account</option>
                <option
                  v-for="account in accountsStore.activeAccounts"
                  :key="account.id"
                  :value="account.id"
                >
                  {{ account.name }}
                </option>
              </select>
              <p v-if="formErrors.account_id" class="text-sm text-destructive">{{ formErrors.account_id }}</p>
            </div>
          </div>

          <div class="grid gap-4 md:grid-cols-2">
            <div class="space-y-2">
              <Label for="amount">Amount</Label>
              <div class="flex items-center gap-2">
                <span class="text-lg">$</span>
                <Input
                  id="amount"
                  v-model.number="form.amount"
                  type="number"
                  step="0.01"
                  min="0"
                  placeholder="0.00"
                  :class="{ 'border-destructive': formErrors.amount }"
                />
              </div>
              <p v-if="formErrors.amount" class="text-sm text-destructive">{{ formErrors.amount }}</p>
            </div>

            <div class="space-y-2">
              <Label for="day">Day of Month</Label>
              <Input
                id="day"
                v-model.number="form.day_of_month"
                type="number"
                min="1"
                max="31"
                :class="{ 'border-destructive': formErrors.day_of_month }"
              />
              <p v-if="formErrors.day_of_month" class="text-sm text-destructive">{{ formErrors.day_of_month }}</p>
            </div>
          </div>

          <div class="flex items-center space-x-2">
            <input
              id="is_active"
              v-model="form.is_active"
              type="checkbox"
              class="h-4 w-4 rounded border-gray-300 text-primary focus:ring-primary"
            />
            <Label for="is_active" class="text-sm font-normal">Active</Label>
          </div>
        </CardContent>
        <CardFooter class="flex gap-2">
          <Button type="button" variant="outline" @click="isFormOpen = false">
            Cancel
          </Button>
          <Button type="submit" :disabled="isLoading">
            {{ isEditing ? 'Update' : 'Create' }} Fixed Cost
          </Button>
        </CardFooter>
      </form>
    </Card>

    <!-- Fixed Costs List -->
    <div v-if="fixedCostsStore.sortedFixedCosts.length === 0 && !isLoading" class="text-center py-12">
      <Repeat class="mx-auto size-12 text-muted-foreground" />
      <h3 class="mt-4 text-lg font-semibold">No fixed costs yet</h3>
      <p class="text-muted-foreground">Create your first recurring expense</p>
      <Button class="mt-4" @click="openCreateForm">
        <Plus class="mr-2 size-4" />
        Add Fixed Cost
      </Button>
    </div>

    <div v-else class="grid gap-4 md:grid-cols-2">
      <Card
        v-for="fixedCost in fixedCostsStore.sortedFixedCosts"
        :key="fixedCost.id"
        :class="{ 'opacity-60': !fixedCost.is_active }"
      >
        <CardHeader class="pb-3">
          <div class="flex items-start justify-between">
            <div class="flex items-center gap-3">
              <div class="size-10 rounded-lg flex items-center justify-center bg-primary/10 text-primary">
                <Repeat class="size-5" />
              </div>
              <div>
                <CardTitle class="text-lg">{{ fixedCost.name }}</CardTitle>
                <CardDescription class="text-xs">
                  Day {{ fixedCost.day_of_month }} • {{ getAccountName(fixedCost.account_id) }}
                </CardDescription>
              </div>
            </div>
            <div class="flex gap-1">
              <Button variant="ghost" size="icon" @click="openEditForm(fixedCost)">
                <Pencil class="size-4" />
              </Button>
              <Button variant="ghost" size="icon" @click="handleToggle(fixedCost)">
                <Power class="size-4" :class="fixedCost.is_active ? 'text-green-500' : 'text-gray-400'" />
              </Button>
              <Button variant="ghost" size="icon" @click="handleDelete(fixedCost)">
                <Trash2 class="size-4 text-destructive" />
              </Button>
            </div>
          </div>
        </CardHeader>
        <CardContent>
          <div class="flex items-center justify-between">
            <div class="text-2xl font-bold">
              ${{ fixedCost.amount.toFixed(2) }}
            </div>
            <span
              v-if="!fixedCost.is_active"
              class="inline-flex items-center rounded-full bg-gray-100 px-2 py-1 text-xs font-medium text-gray-800"
            >
              Inactive
            </span>
          </div>
        </CardContent>
      </Card>
    </div>
  </div>
</template>
