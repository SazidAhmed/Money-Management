<script setup lang="ts">
import {
  Trash2,
  ArrowLeft,
  Loader2,
  Lock,
} from 'lucide-vue-next'
import { z } from 'zod'

definePageMeta({
  middleware: ['auth'],
})

useSeoMeta({
  title: 'Edit Transaction - Expense Tracker',
})

const route = useRoute()
const router = useRouter()
const transactionsStore = useTransactionsStore()
const accountsStore = useAccountsStore()
const monthsStore = useMonthsStore()
const categoriesStore = useCategoriesStore()

const transactionId = parseInt(route.params.id as string)

// Fetch data on mount
onMounted(async () => {
  await Promise.all([
    accountsStore.fetchAccounts(),
    categoriesStore.fetchCategories(),
  ])

  // Load transaction data
  try {
    const transaction = await transactionsStore.fetchTransaction(transactionId)
    populateForm(transaction)
    // Load month data to check if closed
    await monthsStore.fetchMonth(transaction.month_id)
  }
  catch {
    // Error handled by store, redirect if not found
    if (!transactionsStore.getTransactionById(transactionId)) {
      router.push('/')
    }
  }
})

const isLoading = computed(() => transactionsStore.isLoading || monthsStore.isLoading)
const currentMonth = computed(() => monthsStore.currentMonth)
const isClosed = computed(() => currentMonth.value?.is_closed || false)

// Transaction types
const transactionTypes = [
  { value: 'expense', label: 'Expense', color: 'text-red-600' },
  { value: 'income', label: 'Income', color: 'text-green-600' },
  { value: 'transfer', label: 'Transfer', color: 'text-blue-600' },
]

interface FormLine {
  id?: number
  account_id: number | null
  amount_in: number | null
  amount_out: number | null
  fee: number | null
}

// Form state
const form = reactive({
  date: '',
  purpose: '',
  note: '',
  type: 'expense' as 'expense' | 'income' | 'transfer',
  category_ids: [] as number[],
  lines: [] as FormLine[],
})

const isSubmitting = ref(false)

// Populate form from transaction
function populateForm(transaction: typeof transactionsStore.transactions[0]) {
  form.date = transaction.date
  form.purpose = transaction.purpose
  form.note = transaction.note || ''
  form.type = transaction.type
  form.category_ids = transaction.categories?.map(c => c.id) || []

  form.lines = transaction.lines.map(line => ({
    id: line.id,
    account_id: line.account_id,
    amount_in: line.amount_in,
    amount_out: line.amount_out,
    fee: line.fee,
  }))
}

// Add/remove transaction lines
function addLine() {
  form.lines.push({
    account_id: null,
    amount_in: null,
    amount_out: null,
    fee: null,
  })
}

function removeLine(index: number) {
  if (form.lines.length > 1) {
    form.lines.splice(index, 1)
  }
}

// Toggle category selection
function toggleCategory(categoryId: number) {
  const index = form.category_ids.indexOf(categoryId)
  if (index === -1) {
    form.category_ids.push(categoryId)
  }
  else {
    form.category_ids.splice(index, 1)
  }
}

// Validation
const formSchema = z.object({
  date: z.string().min(1, 'Date is required'),
  purpose: z.string().min(1, 'Purpose is required').max(255, 'Purpose is too long'),
  type: z.enum(['expense', 'income', 'transfer']),
  category_ids: z.array(z.number()).optional(),
  lines: z.array(z.object({
    account_id: z.number({ invalid_type_error: 'Select an account' }),
    amount_in: z.number().nullable().optional(),
    amount_out: z.number().nullable().optional(),
    fee: z.number().nullable().optional(),
  })).min(1, 'At least one line is required'),
})

const formErrors = reactive<Record<string, string>>({})

function validateForm(): boolean {
  Object.keys(formErrors).forEach(key => delete formErrors[key])

  const result = formSchema.safeParse(form)

  if (!result.success) {
    result.error.issues.forEach((issue) => {
      const path = issue.path.join('.')
      formErrors[path] = issue.message
    })
    return false
  }

  return true
}

// Build lines for API
function buildLines() {
  return form.lines.map((line) => {
    const lineData: {
      id?: number
      account_id: number
      amount_in?: number
      amount_out?: number
      fee?: number
    } = {
      account_id: line.account_id!,
    }

    if (line.id) {
      lineData.id = line.id
    }
    if (line.amount_in != null && line.amount_in > 0) {
      lineData.amount_in = line.amount_in
    }
    if (line.amount_out != null && line.amount_out > 0) {
      lineData.amount_out = line.amount_out
    }
    if (line.fee != null && line.fee > 0) {
      lineData.fee = line.fee
    }

    return lineData
  })
}

// Submit handler
async function handleSubmit() {
  if (isClosed.value) {
    alert('This month is closed and cannot be edited.')
    return
  }

  if (!validateForm()) return

  isSubmitting.value = true
  try {
    const data = {
      date: form.date,
      purpose: form.purpose,
      note: form.note || undefined,
      type: form.type,
      category_ids: form.category_ids.length > 0 ? form.category_ids : undefined,
      lines: buildLines(),
    }

    await transactionsStore.updateTransaction(transactionId, data)
    router.back()
  }
  catch {
    // Error handled by store
  }
  finally {
    isSubmitting.value = false
  }
}

function getAccountName(accountId: number | null): string {
  if (!accountId) return ''
  return accountsStore.getAccountById(accountId)?.name || ''
}
</script>

<template>
  <div class="space-y-6 max-w-3xl mx-auto">
    <div class="flex items-center gap-4">
      <Button variant="ghost" size="icon" @click="router.back()">
        <ArrowLeft class="size-4" />
      </Button>
      <div>
        <h1 class="text-3xl font-bold tracking-tight">
          Edit Transaction
        </h1>
        <p class="text-muted-foreground">
          Update transaction details
        </p>
      </div>
    </div>

    <!-- Closed Month Warning -->
    <div v-if="isClosed" class="p-4 rounded-lg border bg-amber-50 border-amber-200">
      <div class="flex items-center gap-2 text-amber-800">
        <Lock class="size-5" />
        <span class="font-medium">This month is closed</span>
      </div>
      <p class="text-sm text-amber-700 mt-1">
        Closed months cannot be edited. Please reopen the month to make changes.
      </p>
    </div>

    <form v-else @submit.prevent="handleSubmit" class="space-y-6">
      <!-- Basic Info -->
      <Card>
        <CardHeader>
          <CardTitle>Basic Information</CardTitle>
        </CardHeader>
        <CardContent class="space-y-4">
          <div class="grid gap-4 md:grid-cols-2">
            <div class="space-y-2">
              <Label for="date">Date</Label>
              <Input
                id="date"
                v-model="form.date"
                type="date"
                :class="{ 'border-destructive': formErrors['date'] }"
              />
              <p v-if="formErrors['date']" class="text-sm text-destructive">{{ formErrors['date'] }}</p>
            </div>
          </div>

          <div class="space-y-2">
            <Label for="type">Transaction Type</Label>
            <div class="flex gap-2">
              <Button
                v-for="t in transactionTypes"
                :key="t.value"
                type="button"
                :variant="form.type === t.value ? 'default' : 'outline'"
                :class="form.type === t.value ? t.color : ''"
                @click="form.type = t.value as typeof form.type"
              >
                {{ t.label }}
              </Button>
            </div>
          </div>

          <div class="space-y-2">
            <Label for="purpose">Purpose</Label>
            <Input
              id="purpose"
              v-model="form.purpose"
              placeholder="e.g., Grocery shopping, Client payment"
              :class="{ 'border-destructive': formErrors['purpose'] }"
            />
            <p v-if="formErrors['purpose']" class="text-sm text-destructive">{{ formErrors['purpose'] }}</p>
          </div>

          <div class="space-y-2">
            <Label for="note">Note (Optional)</Label>
            <Input
              id="note"
              v-model="form.note"
              placeholder="Additional details..."
            />
          </div>

          <!-- Categories -->
          <div class="space-y-2">
            <Label for="categories">Categories (Optional)</Label>
            <div v-if="categoriesStore.categories.length === 0" class="text-sm text-muted-foreground">
              No categories yet. <NuxtLink to="/categories" class="text-primary hover:underline">Create categories</NuxtLink>
            </div>
            <div v-else class="flex flex-wrap gap-2">
              <div
                v-for="category in categoriesStore.sortedCategories"
                :key="category.id"
                class="cursor-pointer"
                @click="toggleCategory(category.id)"
              >
                <span
                  class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium transition-colors"
                  :class="form.category_ids.includes(category.id) ? 'text-white' : 'bg-gray-100 text-gray-700 hover:bg-gray-200'"
                  :style="form.category_ids.includes(category.id) ? { backgroundColor: category.color } : {}"
                >
                  {{ category.name }}
                </span>
              </div>
            </div>
          </div>
        </CardContent>
      </Card>

      <!-- Transaction Lines -->
      <Card>
        <CardHeader class="flex flex-row items-center justify-between">
          <CardTitle>Transaction Lines</CardTitle>
          <Button type="button" variant="outline" size="sm" @click="addLine">
            Add Line
          </Button>
        </CardHeader>
        <CardContent class="space-y-4">
          <div
            v-for="(line, index) in form.lines"
            :key="index"
            class="p-4 border rounded-lg space-y-4"
          >
            <div class="flex items-center justify-between">
              <span class="text-sm font-medium text-muted-foreground">Line {{ index + 1 }}</span>
              <Button
                v-if="form.lines.length > 1"
                type="button"
                variant="ghost"
                size="sm"
                @click="removeLine(index)"
              >
                <Trash2 class="size-4 text-destructive" />
              </Button>
            </div>

            <div class="grid gap-4 md:grid-cols-3">
              <div class="space-y-2">
                <Label :for="`account-${index}`">Account</Label>
                <select
                  :id="`account-${index}`"
                  v-model="line.account_id"
                  class="flex h-10 w-full rounded-md border border-input bg-background px-3 py-2 text-sm"
                  :class="{ 'border-destructive': formErrors[`lines.${index}.account_id`] }"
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
                <p v-if="formErrors[`lines.${index}.account_id` ]" class="text-sm text-destructive">
                  {{ formErrors[`lines.${index}.account_id`] }}
                </p>
              </div>

              <div class="space-y-2">
                <Label :for="`amount-in-${index}`">Amount In</Label>
                <div class="flex items-center gap-2">
                  <span class="text-lg">৳</span>
                  <Input
                    :id="`amount-in-${index}`"
                    :model-value="line.amount_in ?? undefined"
                    type="number"
                    step="0.01"
                    min="0"
                    placeholder="0.00"
                    @update:model-value="line.amount_in = $event as number | null"
                  />
                </div>
              </div>

              <div class="space-y-2">
                <Label :for="`amount-out-${index}`">Amount Out</Label>
                <div class="flex items-center gap-2">
                  <span class="text-lg">৳</span>
                  <Input
                    :id="`amount-out-${index}`"
                    :model-value="line.amount_out ?? undefined"
                    type="number"
                    step="0.01"
                    min="0"
                    placeholder="0.00"
                    @update:model-value="line.amount_out = $event as number | null"
                  />
                </div>
              </div>
            </div>

            <div class="grid gap-4 md:grid-cols-3">
              <div class="space-y-2">
                <Label :for="`fee-${index}`">Fee (Optional)</Label>
                <div class="flex items-center gap-2">
                  <span class="text-lg">৳</span>
                  <Input
                    :id="`fee-${index}`"
                    :model-value="line.fee ?? undefined"
                    type="number"
                    step="0.01"
                    min="0"
                    placeholder="0.00"
                    @update:model-value="line.fee = $event as number | null"
                  />
                </div>
              </div>
            </div>
          </div>
        </CardContent>
      </Card>

      <!-- Error Message -->
      <p v-if="transactionsStore.error" class="text-sm text-destructive text-center">
        {{ transactionsStore.error }}
      </p>

      <!-- Actions -->
      <div class="flex justify-end gap-2">
        <Button type="button" variant="outline" @click="router.back()">
          Cancel
        </Button>
        <Button type="submit" :disabled="isSubmitting">
          <Loader2 v-if="isSubmitting" class="mr-2 size-4 animate-spin" />
          Update Transaction
        </Button>
      </div>
    </form>
  </div>
</template>
