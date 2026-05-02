<script setup lang="ts">
import {
  User,
  Mail,
  Shield,
  LogOut,
  ChevronRight,
  Wallet,
  Tag,
  Repeat,
} from 'lucide-vue-next'

definePageMeta({
  middleware: ['auth'],
})

useSeoMeta({
  title: 'Settings - Expense Tracker',
})

const authStore = useAuthStore()
const router = useRouter()

async function handleLogout() {
  await authStore.logout()
  router.push('/login')
}
</script>

<template>
  <div class="space-y-6 max-w-2xl mx-auto">
    <div>
      <h1 class="text-3xl font-bold tracking-tight">Settings</h1>
      <p class="text-muted-foreground">
        Manage your account and preferences
      </p>
    </div>

    <!-- User Profile Section -->
    <Card>
      <CardHeader>
        <CardTitle class="flex items-center gap-2">
          <User class="size-5" />
          User Profile
        </CardTitle>
      </CardHeader>
      <CardContent class="space-y-4">
        <div class="flex items-center gap-4">
          <div class="size-16 rounded-full bg-primary/10 flex items-center justify-center">
            <span class="text-2xl font-semibold text-primary">
              {{ authStore.user?.name?.charAt(0).toUpperCase() || 'U' }}
            </span>
          </div>
          <div>
            <p class="font-medium text-lg">{{ authStore.user?.name }}</p>
            <p class="text-muted-foreground">{{ authStore.user?.email }}</p>
          </div>
        </div>

        <div class="border-t pt-4">
          <div class="grid gap-4">
            <div class="flex items-center justify-between">
              <div class="flex items-center gap-3">
                <Mail class="size-4 text-muted-foreground" />
                <span>Email Address</span>
              </div>
              <span class="text-muted-foreground">{{ authStore.user?.email }}</span>
            </div>

            <div class="flex items-center justify-between">
              <div class="flex items-center gap-3">
                <Shield class="size-4 text-muted-foreground" />
                <span>Account Status</span>
              </div>
              <Badge variant="default">Active</Badge>
            </div>
          </div>
        </div>
      </CardContent>
    </Card>

    <!-- Data Management -->
    <Card>
      <CardHeader>
        <CardTitle>Data Management</CardTitle>
      </CardHeader>
      <CardContent>
        <div class="space-y-2">
          <NuxtLink to="/accounts">
            <div class="flex items-center justify-between p-3 rounded-lg hover:bg-accent transition-colors">
              <div class="flex items-center gap-3">
                <Wallet class="size-4 text-muted-foreground" />
                <span>Manage Accounts</span>
              </div>
              <ChevronRight class="size-4 text-muted-foreground" />
            </div>
          </NuxtLink>

          <NuxtLink to="/categories">
            <div class="flex items-center justify-between p-3 rounded-lg hover:bg-accent transition-colors">
              <div class="flex items-center gap-3">
                <Tag class="size-4 text-muted-foreground" />
                <span>Manage Categories</span>
              </div>
              <ChevronRight class="size-4 text-muted-foreground" />
            </div>
          </NuxtLink>

          <NuxtLink to="/fixed-costs">
            <div class="flex items-center justify-between p-3 rounded-lg hover:bg-accent transition-colors">
              <div class="flex items-center gap-3">
                <Repeat class="size-4 text-muted-foreground" />
                <span>Manage Fixed Costs</span>
              </div>
              <ChevronRight class="size-4 text-muted-foreground" />
            </div>
          </NuxtLink>
        </div>
      </CardContent>
    </Card>

    <!-- Session -->
    <Card>
      <CardHeader>
        <CardTitle>Session</CardTitle>
      </CardHeader>
      <CardContent>
        <Button variant="destructive" class="w-full" @click="handleLogout">
          <LogOut class="mr-2 size-4" />
          Log Out
        </Button>
      </CardContent>
    </Card>

    <!-- App Info -->
    <div class="text-center text-sm text-muted-foreground">
      <p>Expense Tracker v1.0</p>
      <p>Laravel 13 + Nuxt 4 + shadcn-vue</p>
    </div>
  </div>
</template>
