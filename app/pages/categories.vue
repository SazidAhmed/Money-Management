<script setup lang="ts">
import {
  Plus,
  Pencil,
  Trash2,
  Tag,
} from 'lucide-vue-next'
import { z } from 'zod'

definePageMeta({
  middleware: ['auth'],
})

useSeoMeta({
  title: 'Categories - Expense Tracker',
})

const categoriesStore = useCategoriesStore()

// Fetch categories on mount
onMounted(() => {
  categoriesStore.fetchCategories()
})

const isLoading = computed(() => categoriesStore.isLoading)

// Form state
const isFormOpen = ref(false)
const isEditing = ref(false)
const editingId = ref<number | null>(null)

const form = reactive({
  name: '',
  color: '#64748B',
})

const formSchema = z.object({
  name: z.string().min(1, 'Name is required').max(100, 'Name is too long'),
  color: z.string().regex(/^#[A-Fa-f0-9]{6}$/, 'Invalid color format'),
})

const formErrors = reactive<Record<string, string>>({})

function resetForm() {
  form.name = ''
  form.color = '#64748B'
  isEditing.value = false
  editingId.value = null
  Object.keys(formErrors).forEach(key => delete formErrors[key])
}

function openCreateForm() {
  resetForm()
  isFormOpen.value = true
}

function openEditForm(category: typeof categoriesStore.categories[0]) {
  form.name = category.name
  form.color = category.color
  isEditing.value = true
  editingId.value = category.id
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
    if (isEditing.value && editingId.value) {
      await categoriesStore.updateCategory(editingId.value, form)
    }
    else {
      await categoriesStore.createCategory(form)
    }

    isFormOpen.value = false
    resetForm()
  }
  catch {
    // Error handled by store
  }
}

async function handleDelete(category: typeof categoriesStore.categories[0]) {
  if (!confirm(`Are you sure you want to delete "${category.name}"?`)) return

  try {
    await categoriesStore.deleteCategory(category.id)
  }
  catch {
    // Error handled by store
  }
}
</script>

<template>
  <div class="space-y-6">
    <div class="flex items-center justify-between">
      <div>
        <h1 class="text-3xl font-bold tracking-tight">Categories</h1>
        <p class="text-muted-foreground">
          Manage transaction categories for better organization
        </p>
      </div>
      <Button @click="openCreateForm">
        <Plus class="mr-2 size-4" />
        Add Category
      </Button>
    </div>

    <!-- Category Form Dialog -->
    <Card v-if="isFormOpen" class="border-primary/20">
      <CardHeader>
        <CardTitle>{{ isEditing ? 'Edit Category' : 'Create Category' }}</CardTitle>
        <CardDescription>
          {{ isEditing ? 'Update category details' : 'Add a new category' }}
        </CardDescription>
      </CardHeader>
      <form @submit.prevent="handleSubmit">
        <CardContent class="space-y-4">
          <div class="grid gap-4 md:grid-cols-2">
            <div class="space-y-2">
              <Label for="name">Category Name</Label>
              <Input
                id="name"
                v-model="form.name"
                placeholder="e.g., Food, Transport, Utilities"
                :class="{ 'border-destructive': formErrors.name }"
              />
              <p v-if="formErrors.name" class="text-sm text-destructive">{{ formErrors.name }}</p>
            </div>

            <div class="space-y-2">
              <Label for="color">Color</Label>
              <div class="flex items-center gap-2">
                <input
                  id="color"
                  v-model="form.color"
                  type="color"
                  class="h-10 w-20 rounded-md border border-input"
                />
                <Input v-model="form.color" placeholder="#64748B" class="flex-1" />
              </div>
              <p v-if="formErrors.color" class="text-sm text-destructive">{{ formErrors.color }}</p>
            </div>
          </div>
        </CardContent>
        <CardFooter class="flex gap-2">
          <Button type="button" variant="outline" @click="isFormOpen = false">
            Cancel
          </Button>
          <Button type="submit" :disabled="isLoading">
            {{ isEditing ? 'Update' : 'Create' }} Category
          </Button>
        </CardFooter>
      </form>
    </Card>

    <!-- Categories List -->
    <div v-if="categoriesStore.sortedCategories.length === 0 && !isLoading" class="text-center py-12">
      <Tag class="mx-auto size-12 text-muted-foreground" />
      <h3 class="mt-4 text-lg font-semibold">No categories yet</h3>
      <p class="text-muted-foreground">Create your first category to organize transactions</p>
      <Button class="mt-4" @click="openCreateForm">
        <Plus class="mr-2 size-4" />
        Add Category
      </Button>
    </div>

    <div v-else class="grid gap-4 md:grid-cols-2 lg:grid-cols-3">
      <Card
        v-for="category in categoriesStore.sortedCategories"
        :key="category.id"
        class="relative"
      >
        <CardHeader class="pb-3">
          <div class="flex items-start justify-between">
            <div class="flex items-center gap-3">
              <div
                class="size-10 rounded-lg flex items-center justify-center text-white font-semibold"
                :style="{ backgroundColor: category.color }"
              >
                <Tag class="size-5" />
              </div>
              <div>
                <CardTitle class="text-lg">{{ category.name }}</CardTitle>
                <CardDescription class="text-xs">ID: {{ category.id }}</CardDescription>
              </div>
            </div>
            <div class="flex gap-1">
              <Button variant="ghost" size="icon" @click="openEditForm(category)">
                <Pencil class="size-4" />
              </Button>
              <Button variant="ghost" size="icon" @click="handleDelete(category)">
                <Trash2 class="size-4 text-destructive" />
              </Button>
            </div>
          </div>
        </CardHeader>
      </Card>
    </div>
  </div>
</template>
