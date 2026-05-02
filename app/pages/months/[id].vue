<script setup lang="ts">
import {
  Plus,
  ArrowLeft,
  Lock,
  Calculator,
  Trash2,
  Pencil,
  Filter,
  X,
  Search,
} from "lucide-vue-next";

definePageMeta({
  middleware: ["auth"],
});

const route = useRoute();
const router = useRouter();
const monthsStore = useMonthsStore();
const transactionsStore = useTransactionsStore();
const accountsStore = useAccountsStore();
const categoriesStore = useCategoriesStore();

const monthId = parseInt(route.params.id as string);

useSeoMeta({
  title: "Month Ledger - Expense Tracker",
});

// Fetch data on mount
onMounted(async () => {
  await Promise.all([
    monthsStore.fetchMonth(monthId),
    monthsStore.fetchBalances(monthId),
    transactionsStore.fetchTransactions(monthId),
    accountsStore.fetchAccounts(),
    categoriesStore.fetchCategories(),
  ]);
});

const isLoading = computed(
  () => monthsStore.isLoading || transactionsStore.isLoading,
);
const currentMonth = computed(() => monthsStore.currentMonth);

// Filter state
const showFilters = ref(false);
const filterAccount = ref<number | null>(null);
const filterType = ref<string | null>(null);
const filterCategory = ref<number | null>(null);
const filterSearch = ref("");

// Computed filtered transactions
const filteredTransactions = computed(() => {
  let filtered = transactionsStore.transactions;

  // Filter by account
  if (filterAccount.value) {
    filtered = filtered.filter((t) =>
      t.lines.some((l) => l.account_id === filterAccount.value),
    );
  }

  // Filter by type
  if (filterType.value) {
    filtered = filtered.filter((t) => t.type === filterType.value);
  }

  // Filter by category
  if (filterCategory.value) {
    filtered = filtered.filter((t) =>
      t.categories?.some((c) => c.id === filterCategory.value),
    );
  }

  // Filter by search text
  if (filterSearch.value) {
    const search = filterSearch.value.toLowerCase();
    filtered = filtered.filter(
      (t) =>
        t.purpose.toLowerCase().includes(search) ||
        t.note?.toLowerCase().includes(search),
    );
  }

  return filtered;
});

// Group filtered transactions by date
const filteredTransactionsByDate = computed(() => {
  const grouped: Record<string, typeof transactionsStore.transactions> = {};
  filteredTransactions.value.forEach((t) => {
    const date = t.date?.split("T")[0] || t.date;
    if (date) {
      if (!grouped[date]) {
        grouped[date] = [];
      }
      grouped[date].push(t);
    }
  });
  return grouped;
});

const filteredSortedDates = computed(() => {
  return Object.keys(filteredTransactionsByDate.value).sort(
    (a, b) => new Date(b).getTime() - new Date(a).getTime(),
  );
});

// Active filters count
const activeFilterCount = computed(() => {
  let count = 0;
  if (filterAccount.value) count++;
  if (filterType.value) count++;
  if (filterCategory.value) count++;
  if (filterSearch.value) count++;
  return count;
});

function clearFilters() {
  filterAccount.value = null;
  filterType.value = null;
  filterCategory.value = null;
  filterSearch.value = "";
}

function formatDate(dateStr: string): string {
  return new Date(dateStr).toLocaleDateString("default", {
    month: "short",
    day: "numeric",
  });
}

function formatCurrency(amount: number | null | undefined): string {
  if (amount === null || amount === undefined) return "$0.00";
  return new Intl.NumberFormat("en-US", {
    style: "currency",
    currency: "USD",
  }).format(amount);
}

function getAccountName(accountId: number): string {
  return accountsStore.getAccountById(accountId)?.name || "Unknown";
}

function getAccountColor(accountId: number): string {
  return accountsStore.getAccountById(accountId)?.color || "#64748B";
}

function getCategoryById(categoryId: number) {
  return categoriesStore.categories.find((c) => c.id === categoryId);
}

function getCategoryName(categoryId: number): string {
  return getCategoryById(categoryId)?.name || "Unknown";
}

function getCategoryColor(categoryId: number): string {
  return getCategoryById(categoryId)?.color || "#64748B";
}

async function handleDeleteTransaction(id: number) {
  if (currentMonth?.value?.is_closed) {
    alert("Cannot delete transactions from a closed month");
    return;
  }
  if (!confirm("Are you sure you want to delete this transaction?")) return;
  try {
    await transactionsStore.deleteTransaction(id);
  } catch {
    // Error handled by store
  }
}

async function handleCloseMonth() {
  if (
    !confirm(
      "Are you sure you want to close this month? No further edits will be allowed.",
    )
  )
    return;
  try {
    await monthsStore.closeMonth(monthId);
  } catch {
    // Error handled by store
  }
}
</script>

<template>
  <div class="space-y-6">
    <!-- Header -->
    <div class="flex items-center justify-between">
      <div class="flex items-center gap-4">
        <Button variant="ghost" size="icon" as-child>
          <NuxtLink to="/months">
            <ArrowLeft class="size-4" />
          </NuxtLink>
        </Button>
        <div>
          <h1 class="text-3xl font-bold tracking-tight">
            {{ monthsStore.currentMonthName || "Month Details" }}
          </h1>
          <div class="flex items-center gap-2 mt-1">
            <span
              v-if="currentMonth?.is_closed"
              class="inline-flex items-center rounded-full bg-gray-100 px-2 py-0.5 text-xs font-medium text-gray-800"
            >
              <Lock class="mr-1 size-3" />
              Closed
            </span>
            <span
              v-else
              class="inline-flex items-center rounded-full bg-green-100 px-2 py-0.5 text-xs font-medium text-green-800"
            >
              Open
            </span>
          </div>
        </div>
      </div>

      <div class="flex items-center gap-2">
        <Button variant="outline" @click="showFilters = !showFilters">
          <Filter class="mr-2 size-4" />
          Filters
          <span
            v-if="activeFilterCount > 0"
            class="ml-2 rounded-full bg-primary px-2 py-0.5 text-xs text-primary-foreground"
          >
            {{ activeFilterCount }}
          </span>
        </Button>
        <Button v-if="!currentMonth?.is_closed" variant="outline" as-child>
          <NuxtLink :to="`/months/${monthId}/reconcile`">
            <Calculator class="mr-2 size-4" />
            Reconcile
          </NuxtLink>
        </Button>
        <Button v-if="!currentMonth?.is_closed" as-child>
          <NuxtLink to="/transactions/new">
            <Plus class="mr-2 size-4" />
            Add Transaction
          </NuxtLink>
        </Button>
        <Button
          v-if="!currentMonth?.is_closed"
          variant="outline"
          @click="handleCloseMonth"
        >
          <Lock class="mr-2 size-4" />
          Close Month
        </Button>
      </div>
    </div>

    <!-- Filter Panel -->
    <Card v-if="showFilters" class="border-primary/20">
      <CardHeader class="pb-3">
        <div class="flex items-center justify-between">
          <CardTitle class="text-lg">Filter Transactions</CardTitle>
          <div class="flex items-center gap-2">
            <Button variant="outline" size="sm" @click="clearFilters">
              Clear
            </Button>
            <Button variant="outline" size="sm" @click="showFilters = false">
              Hide
            </Button>
          </div>
        </div>
      </CardHeader>
      <CardContent>
        <div class="grid gap-4 md:grid-cols-2 lg:grid-cols-4">
          <!-- Search -->
          <div class="space-y-2">
            <Label for="search">Search</Label>
            <div class="relative">
              <Search
                class="absolute left-3 top-1/2 -translate-y-1/2 size-4 text-muted-foreground"
              />
              <Input
                id="search"
                v-model="filterSearch"
                placeholder="Purpose or note..."
                class="pl-9"
              />
            </div>
          </div>

          <!-- Account Filter -->
          <div class="space-y-2">
            <Label for="account">Account</Label>
            <select
              id="account"
              v-model="filterAccount"
              class="flex h-10 w-full rounded-md border border-input bg-background px-3 py-2 text-sm"
            >
              <option :value="null">All Accounts</option>
              <option
                v-for="account in accountsStore.activeAccounts"
                :key="account.id"
                :value="account.id"
              >
                {{ account.name }}
              </option>
            </select>
          </div>

          <!-- Type Filter -->
          <div class="space-y-2">
            <Label for="type">Type</Label>
            <select
              id="type"
              v-model="filterType"
              class="flex h-10 w-full rounded-md border border-input bg-background px-3 py-2 text-sm"
            >
              <option :value="null">All Types</option>
              <option value="expense">Expense</option>
              <option value="income">Income</option>
              <option value="transfer">Transfer</option>
            </select>
          </div>

          <!-- Category Filter -->
          <div class="space-y-2">
            <Label for="category">Category</Label>
            <select
              id="category"
              v-model="filterCategory"
              class="flex h-10 w-full rounded-md border border-input bg-background px-3 py-2 text-sm"
            >
              <option :value="null">All Categories</option>
              <option
                v-for="category in categoriesStore.sortedCategories"
                :key="category.id"
                :value="category.id"
              >
                {{ category.name }}
              </option>
            </select>
          </div>
        </div>
      </CardContent>
    </Card>

    <!-- Opening Balances Summary -->
    <Card>
      <CardHeader>
        <CardTitle>Opening Balances</CardTitle>
      </CardHeader>
      <CardContent>
        <div v-if="monthsStore.balances.length === 0" class="text-center py-4">
          <p class="text-muted-foreground">
            No balances set.
            <NuxtLink
              :to="`/months/${monthId}/setup`"
              class="text-primary hover:underline"
              >Setup month</NuxtLink
            >
          </p>
        </div>
        <div v-else class="grid gap-4 md:grid-cols-2 lg:grid-cols-3">
          <div
            v-for="balance in monthsStore.balances"
            :key="balance.id"
            class="flex items-center justify-between p-3 rounded-lg border"
          >
            <div class="flex items-center gap-2">
              <div
                class="size-8 rounded-md flex items-center justify-center text-white text-sm font-semibold"
                :style="{
                  backgroundColor: getAccountColor(balance.account_id),
                }"
              >
                {{ getAccountName(balance.account_id).charAt(0) }}
              </div>
              <span class="text-sm">{{
                getAccountName(balance.account_id)
              }}</span>
            </div>
            <span class="font-medium">{{
              formatCurrency(balance.starting_balance)
            }}</span>
          </div>
        </div>
      </CardContent>
    </Card>

    <!-- Transactions List -->
    <Card>
      <CardHeader>
        <CardTitle>Transactions</CardTitle>
        <CardDescription>
          {{ filteredTransactions.length }} of
          {{ transactionsStore.transactions.length }} transactions
          <span v-if="activeFilterCount > 0" class="text-muted-foreground">
            (filtered)</span
          >
        </CardDescription>
      </CardHeader>
      <CardContent>
        <div
          v-if="transactionsStore.transactions.length === 0"
          class="text-center py-12"
        >
          <p class="text-muted-foreground">No transactions yet</p>
          <Button class="mt-4" as-child>
            <NuxtLink to="/transactions/new">Add First Transaction</NuxtLink>
          </Button>
        </div>

        <div
          v-else-if="filteredTransactions.length === 0"
          class="text-center py-12"
        >
          <p class="text-muted-foreground">
            No transactions match your filters
          </p>
          <Button class="mt-4" variant="outline" @click="clearFilters">
            Clear Filters
          </Button>
        </div>

        <div v-else class="space-y-6">
          <div
            v-for="date in filteredSortedDates"
            :key="date"
            class="space-y-2"
          >
            <div class="sticky top-0 bg-background py-2 border-b">
              <h3 class="font-semibold text-muted-foreground">
                {{
                  new Date(date).toLocaleDateString("default", {
                    weekday: "long",
                    month: "long",
                    day: "numeric",
                  })
                }}
              </h3>
            </div>

            <div class="space-y-2">
              <div
                v-for="transaction in filteredTransactionsByDate[date]"
                :key="transaction.id"
                class="flex items-center justify-between p-4 rounded-lg border hover:bg-accent/50 transition-colors"
                :class="{ 'opacity-60': currentMonth?.is_closed }"
              >
                <div class="flex items-center gap-4">
                  <div
                    class="size-10 rounded-lg flex items-center justify-center text-white font-semibold"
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
                    <div
                      v-if="
                        transaction.categories &&
                        transaction.categories.length > 0
                      "
                      class="flex flex-wrap gap-1 mt-1"
                    >
                      <span
                        v-for="category in transaction.categories"
                        :key="category.id"
                        class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium text-white"
                        :style="{ backgroundColor: category.color }"
                      >
                        {{ category.name }}
                      </span>
                    </div>
                    <div
                      class="flex items-center gap-2 text-sm text-muted-foreground mt-1"
                    >
                      <span
                        v-for="line in transaction.lines"
                        :key="line.id"
                        class="inline-flex items-center gap-1"
                      >
                        <span
                          class="size-2 rounded-full"
                          :style="{
                            backgroundColor: getAccountColor(line.account_id),
                          }"
                        />
                        {{ getAccountName(line.account_id) }}
                        <span v-if="line.amount_out" class="text-red-600"
                          >-{{ formatCurrency(line.amount_out) }}</span
                        >
                        <span v-if="line.amount_in" class="text-green-600"
                          >+{{ formatCurrency(line.amount_in) }}</span
                        >
                      </span>
                    </div>
                    <p
                      v-if="transaction.note"
                      class="text-sm text-muted-foreground mt-1"
                    >
                      {{ transaction.note }}
                    </p>
                  </div>
                </div>

                <div class="flex items-center gap-2">
                  <div v-if="!currentMonth?.is_closed" class="flex gap-1">
                    <Button
                      variant="ghost"
                      size="icon"
                      @click="
                        navigateTo(`/transactions/${transaction.id}/edit`)
                      "
                    >
                      <Pencil class="size-4" />
                    </Button>
                    <Button
                      variant="ghost"
                      size="icon"
                      @click="handleDeleteTransaction(transaction.id)"
                    >
                      <Trash2 class="size-4 text-destructive" />
                    </Button>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>
      </CardContent>
    </Card>
  </div>
</template>
