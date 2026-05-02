<script setup lang="ts">
import {
  Plus,
  Trash2,
  ArrowLeft,
  Loader2,
} from 'lucide-vue-next'
import { z } from 'zod'
import { format } from 'date-fns'

definePageMeta({
  middleware: ['auth'],
})

useSeoMeta({
  title: 'New Transaction - Expense Tracker',
})

const router = useRouter()
const transactionsStore = useTransactionsStore()
const accountsStore = useAccountsStore()
const monthsStore = useMonthsStore()
const categoriesStore = useCategoriesStore()

// Fetch accounts, months, and categories
onMounted(() => {
  accountsStore.fetchAccounts()
  monthsStore.fetchMonths()
  categoriesStore.fetchCategories()
})

// Form state - must be defined before watchers that reference it
const today = format(new Date(), 'yyyy-MM-dd')

const form = reactive({
  month_id: null as number | null,
  date: today,
  purpose: '',
  note: '',
  type: 'expense' as 'expense' | 'income' | 'transfer',
  category_ids: [] as number[],
  lines: [
    { account_id: null as number | null, amount_in: null as number | null, amount_out: 0, fee: 0 },
  ],
})

// Auto-select the latest month when months are loaded
watch(() => monthsStore.sortedMonths, (months) => {
  if (months.length > 0 && form.month_id === null) {
    const latestOpenMonth = months.find(m => !m.is_closed)
    if (latestOpenMonth) {
      form.month_id = latestOpenMonth.id
    }
  }
}, { immediate: true })

// Auto-select Cash account when accounts are loaded
watch(() => accountsStore.activeAccounts, (accounts) => {
  if (accounts.length > 0 && form.lines[0]?.account_id === null) {
    const cashAccount = accounts.find(a => a.type === 'cash' || a.name.toLowerCase() === 'cash')
    if (cashAccount) {
      form.lines[0].account_id = cashAccount.id
    }
  }
}, { immediate: true })

// Transaction types
const transactionTypes = [
  { value: 'expense', label: 'Expense', color: 'text-red-600' },
  { value: 'income', label: 'Income', color: 'text-green-600' },
  { value: 'transfer', label: 'Transfer', color: 'text-blue-600' },
]

const isSubmitting = ref(false)

// Add/remove transaction lines
function addLine() {
  form.lines.push({
    account_id: null,
    amount_in: null,
    amount_out: 0,
    fee: 0,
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
  month_id: z.number({ invalid_type_error: 'Please select a month' }),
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

// Helper to build transaction lines based on type
function buildLines() {
  return form.lines.map((line) => {
    const amount = line.amount_out || 0
    return {
      account_id: line.account_id!,
      amount_in: form.type === 'income' ? amount : undefined,
      amount_out: form.type === 'expense' ? amount : undefined,
      fee: line.fee || undefined,
    }
  })
}

// Submit handlers
async function handleSubmit() {
  if (!validateForm()) return

  isSubmitting.value = true
  try {
    const data = {
      month_id: form.month_id!,
      date: form.date,
      purpose: form.purpose,
      note: form.note || undefined,
      type: form.type,
      category_ids: form.category_ids.length > 0 ? form.category_ids : undefined,
      lines: buildLines(),
    }

    await transactionsStore.createTransaction(data)
    await router.push('/')
  }
  catch {
    // Error handled by store
  }
  finally {
    isSubmitting.value = false
  }
}

async function handleSubmitAndContinue() {
  if (!validateForm()) return

  isSubmitting.value = true
  try {
    const data = {
      month_id: form.month_id!,
      date: form.date,
      purpose: form.purpose,
      note: form.note || undefined,
      type: form.type,
      category_ids: form.category_ids.length > 0 ? form.category_ids : undefined,
      lines: buildLines(),
    }

    await transactionsStore.createTransaction(data)

    // Reset form for next entry, keep month and date
    const savedMonth = form.month_id
    const savedDate = form.date
    const savedType = form.type

    form.purpose = ''
    form.note = ''
    form.category_ids = []
    form.lines = [{ account_id: null, amount_in: null, amount_out: 0, fee: 0 }]

    // Restore month, date, type
    form.month_id = savedMonth
    form.date = savedDate
    form.type = savedType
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
        <h1 class="text-3xl font-bold tracking-tight">New Transaction</h1>
        <p class="text-muted-foreground">
          Record a new expense, income, or transfer
        </p>
      </div>
    </div>

    <form @submit.prevent="handleSubmit" class="space-y-6">
      <!-- Basic Info -->
      <Card>
        <CardHeader>
          <CardTitle>Basic Information</CardTitle>
        </CardHeader>
        <CardContent class="space-y-4">
          <div class="grid gap-4 md:grid-cols-2">
            <div class="space-y-2">
              <Label for="month">Month</Label>
              <select
                id="month"
                v-model="form.month_id"
                class="flex h-10 w-full rounded-md border border-input bg-background px-3 py-2 text-sm ring-offset-background focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2"
                :class="{ 'border-destructive': formErrors['month_id'] }"
              >
                <option :value="null">Select a month</option>
                <option
                  v-for="month in monthsStore.sortedMonths.filter(m => !m.is_closed)"
                  :key="month.id"
                  :value="month.id"
                >
                  {{ monthsStore.formatMonthName(month.year, month.month) }}
                </option>
              </select>
              <p v-if="formErrors['month_id']" class="text-sm text-destructive">{{ formErrors['month_id'] }}</p>
            </div>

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
            <Plus class="mr-1 size-4" />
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
                <p v-if="formErrors[`lines.${index}.account_id`]" class="text-sm text-destructive">
                  {{ formErrors[`lines.${index}.account_id`] }}
                </p>
              </div>

              <div class="space-y-2">
                <Label :for="`amount-out-${index}`">
                  {{ form.type === 'income' ? 'Amount In' : 'Amount Out' }}
                </Label>
                <div class="flex items-center gap-2">
                  <span class="text-lg">$</span>
                  <Input
                    :id="`amount-out-${index}`"
                    :value="line.amount_out === 0 ? '' : line.amount_out"
                    type="number"
                    step="0.01"
                    min="0"
                    placeholder="0.00"
                    @input="line.amount_out = $event.target.value === '' ? 0 : parseFloat($event.target.value)"
                  />
                </div>
                <p v-if="form.type === 'income'" class="text-xs text-muted-foreground">
                  Use "Amount In" for income transactions
                </p>
              </div>

              <div class="space-y-2">
                <Label :for="`fee-${index}`">Fee (Optional)</Label>
                <div class="flex items-center gap-2">
                  <span class="text-lg">$</span>
                  <Input
                    :id="`fee-${index}`"
                    :value="line.fee === 0 ? '' : line.fee"
                    type="number"
                    step="0.01"
                    min="0"
                    placeholder="0.00"
                    @input="line.fee = $event.target.value === '' ? 0 : parseFloat($event.target.value)"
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
        <Button
          type="button"
          variant="secondary"
          :disabled="isSubmitting"
          @click="handleSubmitAndContinue"
        >
          <Loader2 v-if="isSubmitting" class="mr-2 size-4 animate-spin" />
          Save & Add Another
        </Button>
        <Button type="submit" :disabled="isSubmitting">
          <Loader2 v-if="isSubmitting" class="mr-2 size-4 animate-spin" />
          Save Transaction
        </Button>
      </div>
    </form>
  </div>
</template>
