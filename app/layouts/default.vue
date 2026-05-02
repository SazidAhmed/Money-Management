<script setup lang="ts">
import {
  LayoutDashboard,
  Wallet,
  CalendarDays,
  Receipt,
  Tag,
  Repeat,
  LogOut,
  Menu,
  X,
  CheckCircle,
  AlertCircle,
  Info,
  AlertTriangle,
  X as XIcon,
  BarChart3,
  Settings,
  Search,
  Bell,
  User,
} from 'lucide-vue-next'

const authStore = useAuthStore()
const route = useRoute()
const { toasts, remove } = useToast()

const isMobileMenuOpen = ref(false)

const navigation = [
  { name: 'Dashboard', href: '/', icon: LayoutDashboard },
  { name: 'Accounts', href: '/accounts', icon: Wallet },
  { name: 'Months', href: '/months', icon: CalendarDays },
  { name: 'Transactions', href: '/transactions', icon: Receipt },
  { name: 'Categories', href: '/categories', icon: Tag },
  { name: 'Fixed Costs', href: '/fixed-costs', icon: Repeat },
  { name: 'Reports', href: '/reports', icon: BarChart3 },
  { name: 'Settings', href: '/settings', icon: Settings },
]

function isActive(href: string): boolean {
  if (href === '/') {
    return route.path === '/'
  }
  return route.path.startsWith(href)
}

async function handleLogout() {
  await authStore.logout()
}
</script>

<template>
  <div class="min-h-screen bg-background flex">
    <!-- Sidebar Navigation -->
    <aside class="fixed left-0 top-0 z-40 h-screen w-64 border-r bg-background hidden md:flex flex-col">
      <!-- Logo -->
      <div class="flex h-14 items-center border-b px-4">
        <div class="flex items-center gap-2">
          <div class="flex size-8 items-center justify-center rounded-lg bg-primary text-primary-foreground">
            <svg
              xmlns="http://www.w3.org/2000/svg"
              viewBox="0 0 24 24"
              fill="none"
              stroke="currentColor"
              stroke-width="2"
              stroke-linecap="round"
              stroke-linejoin="round"
              class="size-4"
            >
              <path d="M12 2v20" />
              <path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6" />
            </svg>
          </div>
          <span class="font-semibold">Expense Tracker</span>
        </div>
      </div>

      <!-- Navigation Links -->
      <nav class="flex-1 overflow-auto py-4 px-3">
        <div class="space-y-1">
          <NuxtLink
            v-for="item in navigation"
            :key="item.name"
            :to="item.href"
            :class="[
              'flex items-center gap-3 rounded-md px-3 py-2 text-sm font-medium transition-colors',
              isActive(item.href)
                ? 'bg-primary/10 text-primary'
                : 'text-muted-foreground hover:bg-accent hover:text-accent-foreground',
            ]"
          >
            <component :is="item.icon" class="size-5" />
            {{ item.name }}
          </NuxtLink>
        </div>
      </nav>

      <!-- Footer/Settings -->
      <div class="border-t p-4">
        <Button variant="ghost" class="w-full justify-start text-muted-foreground" size="sm" @click="handleLogout">
          <LogOut class="mr-2 size-4" />
          Logout
        </Button>
      </div>
    </aside>

    <!-- Mobile Header -->
    <header class="fixed top-0 left-0 right-0 z-40 h-14 border-b bg-background/95 backdrop-blur supports-[backdrop-filter]:bg-background/60 md:hidden">
      <div class="container flex h-14 items-center">
        <div class="flex items-center gap-2">
          <div class="flex size-8 items-center justify-center rounded-lg bg-primary text-primary-foreground">
            <svg
              xmlns="http://www.w3.org/2000/svg"
              viewBox="0 0 24 24"
              fill="none"
              stroke="currentColor"
              stroke-width="2"
              stroke-linecap="round"
              stroke-linejoin="round"
              class="size-4"
            >
              <path d="M12 2v20" />
              <path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6" />
            </svg>
          </div>
          <span class="font-semibold">Expense Tracker</span>
        </div>
        <div class="flex flex-1 items-center justify-end">
          <Button
            variant="ghost"
            size="icon"
            @click="isMobileMenuOpen = !isMobileMenuOpen"
          >
            <Menu v-if="!isMobileMenuOpen" class="size-5" />
            <X v-else class="size-5" />
          </Button>
        </div>
      </div>

      <!-- Mobile Navigation -->
      <div v-if="isMobileMenuOpen" class="border-t bg-background">
        <nav class="flex flex-col p-4 space-y-1">
          <NuxtLink
            v-for="item in navigation"
            :key="item.name"
            :to="item.href"
            :class="[
              'flex items-center px-3 py-2 rounded-md transition-colors',
              isActive(item.href)
                ? 'bg-primary/10 text-primary'
                : 'text-muted-foreground hover:bg-accent hover:text-accent-foreground',
            ]"
            @click="isMobileMenuOpen = false"
          >
            <component :is="item.icon" class="mr-2 size-4" />
            {{ item.name }}
          </NuxtLink>
          <div class="border-t pt-2 mt-2">
            <div v-if="authStore.user" class="px-3 py-2 text-sm text-muted-foreground">
              {{ authStore.user.name }}
            </div>
            <Button variant="ghost" class="w-full justify-start" @click="handleLogout">
              <LogOut class="mr-2 size-4" />
              Logout
            </Button>
          </div>
        </nav>
      </div>
    </header>

    <!-- Main Content -->
    <div class="flex-1 flex flex-col md:ml-64 w-full">
      <!-- Top Navigation -->
      <header class="hidden md:flex h-16 items-center justify-between border-b bg-background px-6 sticky top-0 z-30">
        <div class="flex items-center gap-4">
          <h2 class="text-sm font-medium text-muted-foreground">
            {{ route.path === '/' ? 'Overview' : route.path.split('/')[1].replace('-', ' ') }}
          </h2>
          <div class="h-4 w-px bg-border"></div>
          <GlobalSearch />
        </div>
        
        <div class="flex items-center gap-3">
          <Button variant="ghost" size="icon" class="relative text-muted-foreground hover:text-foreground">
            <Bell class="size-5" />
            <span class="absolute top-2 right-2 size-1.5 rounded-full bg-red-500"></span>
          </Button>
          
          <div class="h-8 w-px bg-border mx-1"></div>
          
          <div v-if="authStore.user" class="flex items-center gap-3 pl-2">
            <div class="flex flex-col items-end hidden lg:flex">
              <span class="text-sm font-semibold">{{ authStore.user.name }}</span>
              <span class="text-[10px] text-muted-foreground uppercase tracking-wider font-bold">{{ authStore.user.role || 'Super Admin' }}</span>
            </div>
            <div class="size-9 rounded-full bg-gradient-to-br from-primary to-primary/60 flex items-center justify-center text-white border-2 border-background shadow-sm">
              <span class="text-xs font-bold">{{ authStore.user.name.charAt(0).toUpperCase() }}</span>
            </div>
          </div>
        </div>
      </header>

      <main class="flex-1 overflow-x-hidden bg-muted/5">
        <div class="p-6 lg:p-10">
          <slot />
        </div>
      </main>
    </div>

    <!-- Toast Notifications -->
    <div class="fixed bottom-4 right-4 z-50 flex flex-col gap-2">
      <TransitionGroup name="toast">
        <div
          v-for="toast in toasts"
          :key="toast.id"
          class="flex items-center gap-3 p-4 rounded-lg border shadow-lg min-w-[300px]"
          :class="{
            'bg-green-50 border-green-200 text-green-800': toast.type === 'success',
            'bg-red-50 border-red-200 text-red-800': toast.type === 'error',
            'bg-blue-50 border-blue-200 text-blue-800': toast.type === 'info',
            'bg-yellow-50 border-yellow-200 text-yellow-800': toast.type === 'warning',
          }"
        >
          <CheckCircle v-if="toast.type === 'success'" class="size-5 flex-shrink-0" />
          <AlertCircle v-if="toast.type === 'error'" class="size-5 flex-shrink-0" />
          <Info v-if="toast.type === 'info'" class="size-5 flex-shrink-0" />
          <AlertTriangle v-if="toast.type === 'warning'" class="size-5 flex-shrink-0" />
          <span class="text-sm font-medium">{{ toast.message }}</span>
          <button
            @click="remove(toast.id)"
            class="ml-auto opacity-70 hover:opacity-100 transition-opacity"
          >
            <XIcon class="size-4" />
          </button>
        </div>
      </TransitionGroup>
    </div>
  </div>
</template>

<style scoped>
.toast-enter-active,
.toast-leave-active {
  transition: all 0.3s ease;
}

.toast-enter-from {
  opacity: 0;
  transform: translateX(100%);
}

.toast-leave-to {
  opacity: 0;
  transform: translateX(100%);
}
</style>
