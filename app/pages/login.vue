<script setup lang="ts">
import { z } from 'zod'
import { Loader2 } from 'lucide-vue-next'

useSeoMeta({
  title: 'Login - Expense Tracker',
  description: 'Sign in to your Expense Tracker account',
})

definePageMeta({
  layout: false,
})

const authStore = useAuthStore()
const router = useRouter()

// Redirect if already authenticated
if (authStore.isAuthenticated) {
  await router.push('/')
}

const formSchema = z.object({
  email: z.string().email('Please enter a valid email address'),
  password: z.string().min(6, 'Password must be at least 6 characters'),
})

const form = reactive({
  email: 'admin@example.com',
  password: 'password123',
})

const errors = reactive<Record<string, string>>({
  email: '',
  password: '',
  general: '',
})

const isLoading = ref(false)

function validateForm(): boolean {
  errors.email = ''
  errors.password = ''
  errors.general = ''

  const result = formSchema.safeParse(form)

  if (!result.success) {
    result.error.issues.forEach((issue) => {
      const field = issue.path[0] as string
      if (field in errors) {
        errors[field] = issue.message
      }
    })
    return false
  }

  return true
}

async function handleSubmit() {
  if (!validateForm()) return

  isLoading.value = true
  errors.general = ''

  try {
    await authStore.login({
      email: form.email,
      password: form.password,
    })
  }
  catch (error) {
    errors.general = error instanceof Error ? error.message : 'Login failed. Please try again.'
  }
  finally {
    isLoading.value = false
  }
}
</script>

<template>
  <div class="min-h-screen flex items-center justify-center bg-background">
    <Card class="w-full max-w-md mx-4">
      <CardHeader class="space-y-1">
        <div class="flex items-center gap-2 mb-2">
          <div class="flex size-10 items-center justify-center rounded-xl bg-primary text-primary-foreground">
            <svg
              xmlns="http://www.w3.org/2000/svg"
              viewBox="0 0 24 24"
              fill="none"
              stroke="currentColor"
              stroke-width="2"
              stroke-linecap="round"
              stroke-linejoin="round"
              class="size-5"
            >
              <path d="M12 2v20" />
              <path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6" />
            </svg>
          </div>
          <span class="text-xl font-semibold">Expense Tracker</span>
        </div>
        <CardTitle class="text-2xl">Welcome back</CardTitle>
        <CardDescription>
          Enter your credentials to sign in to your account
        </CardDescription>
      </CardHeader>

      <form @submit.prevent="handleSubmit">
        <CardContent class="space-y-4">
          <div class="space-y-2">
            <Label for="email">Email</Label>
            <Input
              id="email"
              v-model="form.email"
              type="email"
              placeholder="name@example.com"
              :disabled="isLoading"
              :class="{ 'border-destructive': errors.email }"
            />
            <p v-if="errors.email" class="text-sm text-destructive">
              {{ errors.email }}
            </p>
          </div>

          <div class="space-y-2">
            <Label for="password">Password</Label>
            <Input
              id="password"
              v-model="form.password"
              type="password"
              placeholder="••••••••"
              :disabled="isLoading"
              :class="{ 'border-destructive': errors.password }"
            />
            <p v-if="errors.password" class="text-sm text-destructive">
              {{ errors.password }}
            </p>
          </div>

          <p v-if="errors.general" class="text-sm text-destructive text-center">
            {{ errors.general }}
          </p>
        </CardContent>

        <CardFooter>
          <Button type="submit" class="w-full" :disabled="isLoading">
            <Loader2 v-if="isLoading" class="mr-2 size-4 animate-spin" />
            {{ isLoading ? 'Signing in...' : 'Sign in' }}
          </Button>
        </CardFooter>
      </form>
    </Card>
  </div>
</template>
