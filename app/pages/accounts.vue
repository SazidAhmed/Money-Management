<script setup lang="ts">
import {
  Plus,
  Pencil,
  Trash2,
  Power,
  GripVertical,
  Wallet,
} from "lucide-vue-next";
import { z } from "zod";

definePageMeta({
  middleware: ["auth"],
});

useSeoMeta({
  title: "Accounts - Expense Tracker",
});

const accountsStore = useAccountsStore();
const isLoading = computed(() => accountsStore.isLoading);

// Fetch accounts on mount
onMounted(() => {
  accountsStore.fetchAccounts();
});

// Form state
const isFormOpen = ref(false);
const isEditing = ref(false);
const editingId = ref<number | null>(null);

const accountTypes = [
  { value: "cash", label: "Cash" },
  { value: "mfs", label: "MFS (Mobile Financial Service)" },
  { value: "bank", label: "Bank" },
];

const formSchema = z.object({
  name: z.string().min(1, "Name is required").max(255, "Name is too long"),
  type: z.enum(["cash", "mfs", "bank"], {
    errorMap: () => ({ message: "Please select a valid type" }),
  }),
  color: z
    .string()
    .regex(/^#[A-Fa-f0-9]{6}$/, "Invalid color format")
    .optional(),
  has_fee: z.boolean().optional(),
  fee_percentage: z.number().min(0).max(100).nullable().optional(),
});

const form = reactive({
  name: "",
  type: "cash" as "cash" | "mfs" | "bank",
  color: "#64748B",
  has_fee: false,
  fee_percentage: null as number | null,
});

const formErrors = reactive<Record<string, string>>({});

function resetForm() {
  form.name = "";
  form.type = "cash";
  form.color = "#64748B";
  form.has_fee = false;
  form.form_fee_percentage = null;
  formErrors.name = "";
  formErrors.type = "";
  formErrors.color = "";
  isEditing.value = false;
  editingId.value = null;
}

function openCreateForm() {
  resetForm();
  isFormOpen.value = true;
}

function openEditForm(account: (typeof accountsStore.accounts)[0]) {
  form.name = account.name;
  form.type = account.type;
  form.color = account.color;
  form.has_fee = account.has_fee;
  form.fee_percentage = account.fee_percentage;
  isEditing.value = true;
  editingId.value = account.id;
  isFormOpen.value = true;
}

function validateForm(): boolean {
  formErrors.name = "";
  formErrors.type = "";
  formErrors.color = "";

  const result = formSchema.safeParse(form);

  if (!result.success) {
    result.error.issues.forEach((issue) => {
      const field = issue.path[0] as string;
      formErrors[field] = issue.message;
    });
    return false;
  }

  return true;
}

async function handleSubmit() {
  if (!validateForm()) return;

  try {
    if (isEditing.value && editingId.value) {
      await accountsStore.updateAccount(editingId.value, {
        ...form,
        fee_percentage: form.has_fee ? form.fee_percentage : null,
      });
    } else {
      await accountsStore.createAccount({
        ...form,
        fee_percentage: form.has_fee ? form.fee_percentage : null,
      });
    }

    isFormOpen.value = false;
    resetForm();
  } catch {
    // Error handled by store
  }
}

async function handleToggle(account: (typeof accountsStore.accounts)[0]) {
  try {
    await accountsStore.toggleAccount(account.id);
  } catch {
    // Error handled by store
  }
}

async function handleDelete(account: (typeof accountsStore.accounts)[0]) {
  if (accountsStore.hasTransactionHistory(account.id)) {
    alert("Cannot delete account with transaction history");
    return;
  }
  if (!confirm(`Are you sure you want to delete "${account.name}"?`)) return;

  try {
    await accountsStore.deleteAccount(account.id);
  } catch {
    // Error handled by store
  }
}

function getTypeLabel(type: string): string {
  return accountTypes.find((t) => t.value === type)?.label || type;
}
</script>

<template>
  <div class="space-y-6">
    <div class="flex items-center justify-between">
      <div>
        <h1 class="text-3xl font-bold tracking-tight">Accounts</h1>
        <p class="text-muted-foreground">
          Manage your payment sources and wallets
        </p>
      </div>
      <Button @click="openCreateForm">
        <Plus class="mr-2 size-4" />
        Add Account
      </Button>
    </div>

    <!-- Account Form Dialog -->
    <Card v-if="isFormOpen" class="border-primary/20">
      <CardHeader>
        <CardTitle>{{
          isEditing ? "Edit Account" : "Create Account"
        }}</CardTitle>
        <CardDescription>
          {{
            isEditing ? "Update account details" : "Add a new payment source"
          }}
        </CardDescription>
      </CardHeader>
      <form @submit.prevent="handleSubmit">
        <CardContent class="space-y-4">
          <div class="grid gap-4 md:grid-cols-2">
            <div class="space-y-2">
              <Label for="name">Account Name</Label>
              <Input
                id="name"
                v-model="form.name"
                placeholder="e.g., Main Cash, Bkash Wallet"
                :class="{ 'border-destructive': formErrors.name }"
              />
              <p v-if="formErrors.name" class="text-sm text-destructive">
                {{ formErrors.name }}
              </p>
            </div>

            <div class="space-y-2">
              <Label for="type">Account Type</Label>
              <select
                id="type"
                v-model="form.type"
                class="flex h-10 w-full rounded-md border border-input bg-background px-3 py-2 text-sm ring-offset-background file:border-0 file:bg-transparent file:text-sm file:font-medium placeholder:text-muted-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50"
                :class="{ 'border-destructive': formErrors.type }"
              >
                <option
                  v-for="type in accountTypes"
                  :key="type.value"
                  :value="type.value"
                >
                  {{ type.label }}
                </option>
              </select>
              <p v-if="formErrors.type" class="text-sm text-destructive">
                {{ formErrors.type }}
              </p>
            </div>
          </div>

          <div class="grid gap-4 md:grid-cols-2">
            <div class="space-y-2">
              <Label for="color">Color</Label>
              <div class="flex items-center gap-2">
                <input
                  id="color"
                  v-model="form.color"
                  type="color"
                  class="h-10 w-20 rounded-md border border-input"
                />
                <Input
                  v-model="form.color"
                  placeholder="#64748B"
                  class="flex-1"
                />
              </div>
            </div>

            <div class="space-y-2">
              <div class="flex items-center space-x-2 pt-6">
                <input
                  id="has_fee"
                  v-model="form.has_fee"
                  type="checkbox"
                  class="h-4 w-4 rounded border-gray-300 text-primary focus:ring-primary"
                />
                <Label for="has_fee" class="text-sm font-normal"
                  >This account has transaction fees</Label
                >
              </div>
            </div>
          </div>

          <div v-if="form.has_fee" class="space-y-2">
            <Label for="fee_percentage">Fee Percentage (%)</Label>
            <Input
              id="fee_percentage"
              v-model.number="form.fee_percentage"
              type="number"
              min="0"
              max="100"
              step="0.01"
              placeholder="e.g., 1.5"
            />
          </div>
        </CardContent>
        <CardFooter class="flex gap-2">
          <Button type="button" variant="outline" @click="isFormOpen = false">
            Cancel
          </Button>
          <Button type="submit" :disabled="isLoading">
            {{ isEditing ? "Update" : "Create" }} Account
          </Button>
        </CardFooter>
      </form>
    </Card>

    <!-- Accounts List -->
    <div
      v-if="accountsStore.accounts.length === 0 && !isLoading"
      class="text-center py-12"
    >
      <Wallet class="mx-auto size-12 text-muted-foreground" />
      <h3 class="mt-4 text-lg font-semibold">No accounts yet</h3>
      <p class="text-muted-foreground">
        Create your first account to start tracking expenses
      </p>
      <Button class="mt-4" @click="openCreateForm">
        <Plus class="mr-2 size-4" />
        Add Account
      </Button>
    </div>

    <div v-else class="grid gap-4 md:grid-cols-2 lg:grid-cols-3">
      <NuxtLink
        v-for="account in accountsStore.accounts"
        :key="account.id"
        :to="`/accounts/${account.id}`"
        class="block"
      >
        <Card
          :class="[
            'relative cursor-pointer hover:border-primary/50 transition-colors',
            !account.is_active && 'opacity-60',
          ]"
        >
          <CardHeader class="pb-3">
            <div class="flex items-start justify-between">
              <div class="flex items-center gap-3">
                <div
                  class="size-10 rounded-lg flex items-center justify-center text-white font-semibold"
                  :style="{ backgroundColor: account.color }"
                >
                  {{ account.name.charAt(0).toUpperCase() }}
                </div>
                <div>
                  <CardTitle class="text-lg">{{ account.name }}</CardTitle>
                  <CardDescription>{{
                    getTypeLabel(account.type)
                  }}</CardDescription>
                </div>
              </div>
              <div class="flex gap-1" @click.prevent.stop>
                <Button
                  variant="ghost"
                  size="icon"
                  @click="openEditForm(account)"
                >
                  <Pencil class="size-4" />
                </Button>
                <Button
                  variant="ghost"
                  size="icon"
                  @click="handleToggle(account)"
                >
                  <Power
                    class="size-4"
                    :class="
                      account.is_active ? 'text-green-500' : 'text-gray-400'
                    "
                  />
                </Button>
                <Button
                  variant="ghost"
                  size="icon"
                  @click="handleDelete(account)"
                >
                  <Trash2 class="size-4 text-destructive" />
                </Button>
              </div>
            </div>
          </CardHeader>
          <CardContent>
            <div class="flex items-center gap-2 text-sm text-muted-foreground">
              <span
                v-if="account.has_fee"
                class="inline-flex items-center rounded-full bg-yellow-100 px-2 py-1 text-xs font-medium text-yellow-800"
              >
                Fee: {{ account.fee_percentage }}%
              </span>
              <span
                v-if="!account.is_active"
                class="inline-flex items-center rounded-full bg-gray-100 px-2 py-1 text-xs font-medium text-gray-800"
              >
                Inactive
              </span>
            </div>
          </CardContent>
        </Card>
      </NuxtLink>
    </div>
  </div>
</template>
