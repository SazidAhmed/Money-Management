<script setup lang="ts">
import {
  Plus,
  Calendar,
  ChevronRight,
  Lock,
  Unlock,
  Sparkles,
} from 'lucide-vue-next'

definePageMeta({
  middleware: ['auth'],
})

useSeoMeta({
  title: 'Months - Expense Tracker',
})

const monthsStore = useMonthsStore()
const isLoading = computed(() => monthsStore.isLoading)

// Fetch months on mount
onMounted(() => {
  monthsStore.fetchMonths()
})

// Auto-create current month functionality
const currentYear = new Date().getFullYear()
const currentMonth = new Date().getMonth() + 1

const currentMonthName = computed(() => {
  const date = new Date(currentYear, currentMonth - 1)
  return date.toLocaleString('default', { month: 'long', year: 'numeric' })
})

const currentMonthExists = computed(() => {
  return monthsStore.months.some(m => m.year === currentYear && m.month === currentMonth)
})

async function autoCreateCurrentMonth() {
  if (currentMonthExists.value) {
    alert(`${currentMonthName.value} already exists`)
    return
  }

  try {
    const newMonth = await monthsStore.createMonth(currentYear, currentMonth)
    // Navigate to setup page for the new month
    await navigateTo(`/months/${newMonth.id}/setup`)
  }
  catch {
    // Error handled by store
  }
}

// Form state for creating new month
const isFormOpen = ref(false)

const form = reactive({
  year: currentYear,
  month: currentMonth,
})

const monthOptions = [
  { value: 1, label: 'January' },
  { value: 2, label: 'February' },
  { value: 3, label: 'March' },
  { value: 4, label: 'April' },
  { value: 5, label: 'May' },
  { value: 6, label: 'June' },
  { value: 7, label: 'July' },
  { value: 8, label: 'August' },
  { value: 9, label: 'September' },
  { value: 10, label: 'October' },
  { value: 11, label: 'November' },
  { value: 12, label: 'December' },
]

async function handleSubmit() {
  try {
    // Check if month already exists
    const exists = monthsStore.months.some(
      m => m.year === form.year && m.month === form.month
    )

    if (exists) {
      alert('This month already exists')
      return
    }

    const newMonth = await monthsStore.createMonth(form.year, form.month)
    isFormOpen.value = false

    // Navigate to setup page for the new month
    await navigateTo(`/months/${newMonth.id}/setup`)
  }
  catch {
    // Error handled by store
  }
}

function formatMonth(year: number, month: number): string {
  return monthsStore.formatMonthName(year, month)
}
</script>

<template>
  <div class="space-y-6">
    <div class="flex items-center justify-between">
      <div>
        <h1 class="text-3xl font-bold tracking-tight">Months</h1>
        <p class="text-muted-foreground">
          Manage your monthly expense tracking periods
        </p>
      </div>
      <div class="flex gap-2">
        <Button
          v-if="!currentMonthExists"
          variant="outline"
          @click="autoCreateCurrentMonth"
        >
          <Sparkles class="mr-2 size-4" />
          Open {{ currentMonthName }}
        </Button>
        <Button @click="isFormOpen = true">
          <Plus class="mr-2 size-4" />
          Open New Month
        </Button>
      </div>
    </div>

    <!-- Create Month Form Dialog -->
    <Card v-if="isFormOpen" class="border-primary/20">
      <CardHeader>
        <CardTitle>Open New Month</CardTitle>
        <CardDescription>
          Create a new month to start tracking expenses
        </CardDescription>
      </CardHeader>
      <form @submit.prevent="handleSubmit">
        <CardContent class="space-y-4">
          <div class="grid gap-4 md:grid-cols-2">
            <div class="space-y-2">
              <Label for="year">Year</Label>
              <Input
                id="year"
                v-model.number="form.year"
                type="number"
                :min="2000"
                :max="2100"
              />
            </div>

            <div class="space-y-2">
              <Label for="month">Month</Label>
              <select
                id="month"
                v-model="form.month"
                class="flex h-10 w-full rounded-md border border-input bg-background px-3 py-2 text-sm ring-offset-background file:border-0 file:bg-transparent file:text-sm file:font-medium placeholder:text-muted-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50"
              >
                <option v-for="m in monthOptions" :key="m.value" :value="m.value">
                  {{ m.label }}
                </option>
              </select>
            </div>
          </div>
        </CardContent>
        <CardFooter class="flex gap-2">
          <Button type="button" variant="outline" @click="isFormOpen = false">
            Cancel
          </Button>
          <Button type="submit" :disabled="isLoading">
            Create Month
          </Button>
        </CardFooter>
      </form>
    </Card>

    <!-- Months List -->
    <div v-if="monthsStore.sortedMonths.length === 0 && !isLoading" class="text-center py-12">
      <Calendar class="mx-auto size-12 text-muted-foreground" />
      <h3 class="mt-4 text-lg font-semibold">No months yet</h3>
      <p class="text-muted-foreground">Create your first month to start tracking expenses</p>
      <Button class="mt-4" @click="isFormOpen = true">
        <Plus class="mr-2 size-4" />
        Open New Month
      </Button>
    </div>

    <div v-else class="grid gap-4">
      <Card
        v-for="month in monthsStore.sortedMonths"
        :key="month.id"
        class="hover:bg-accent/50 transition-colors cursor-pointer group"
        @click="navigateTo(`/months/${month.id}`)"
      >
        <CardContent class="p-6">
          <div class="flex items-center justify-between">
            <div class="flex items-center gap-4">
              <div
                class="flex size-12 items-center justify-center rounded-lg transition-colors"
                :class="month.is_closed ? 'bg-gray-100 text-gray-500' : 'bg-primary/10 text-primary group-hover:bg-primary group-hover:text-white'"
              >
                <component :is="month.is_closed ? Lock : Unlock" class="size-5" />
              </div>
              <div>
                <h3 class="text-lg font-semibold group-hover:text-primary transition-colors">
                  {{ formatMonth(month.year, month.month) }}
                </h3>
                <div class="flex items-center gap-2 mt-1">
                  <span
                    v-if="month.is_closed"
                    class="inline-flex items-center rounded-full bg-gray-100 px-2 py-0.5 text-xs font-medium text-gray-800"
                  >
                    Closed
                  </span>
                  <span
                    v-else
                    class="inline-flex items-center rounded-full bg-green-100 px-2 py-0.5 text-xs font-medium text-green-800"
                  >
                    Open
                  </span>
                  <span v-if="month.notes" class="text-sm text-muted-foreground">
                    {{ month.notes }}
                  </span>
                </div>
              </div>
            </div>

            <div class="flex items-center gap-2">
              <div class="flex items-center text-sm font-medium text-primary opacity-0 group-hover:opacity-100 transition-opacity">
                View Ledger
                <ChevronRight class="ml-1 size-4" />
              </div>
            </div>
          </div>
        </CardContent>
      </Card>
    </div>
  </div>
</template>
