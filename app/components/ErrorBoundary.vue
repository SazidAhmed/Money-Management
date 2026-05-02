<script setup lang="ts">
import { AlertCircle, RefreshCw } from 'lucide-vue-next'

interface Props {
  fallback?: string
}

withDefaults(defineProps<Props>(), {
  fallback: 'Something went wrong',
})

const hasError = ref(false)
const errorMessage = ref('')

onErrorCaptured((err) => {
  hasError.value = true
  errorMessage.value = err instanceof Error ? err.message : String(err)
  console.error('ErrorBoundary caught:', err)
  return false // Stop propagation
})

function retry() {
  hasError.value = false
  errorMessage.value = ''
}
</script>

<template>
  <div v-if="hasError" class="p-8">
    <Card class="max-w-md mx-auto">
      <CardContent class="pt-6">
        <div class="flex flex-col items-center text-center space-y-4">
          <div class="rounded-full bg-red-100 p-3">
            <AlertCircle class="h-8 w-8 text-red-600" />
          </div>
          <div>
            <h3 class="text-lg font-semibold">{{ fallback }}</h3>
            <p v-if="errorMessage" class="text-sm text-muted-foreground mt-1">
              {{ errorMessage }}
            </p>
          </div>
          <Button @click="retry">
            <RefreshCw class="mr-2 h-4 w-4" />
            Try Again
          </Button>
        </div>
      </CardContent>
    </Card>
  </div>
  <slot v-else />
</template>
