<script setup lang="ts">
import { ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { UtensilsCrossed, Lock, User, ArrowLeft, Eye, EyeOff } from 'lucide-vue-next'
import { useAuthStore } from '@/stores/auth'
import { useCafeStore } from '@/stores/cafe'

const auth = useAuthStore()
const cafeStore = useCafeStore()
const route = useRoute()
const router = useRouter()

const identifier = ref('')
const password = ref('')
const showPassword = ref(false)
const loading = ref(false)
const error = ref<string | null>(null)

async function handleLogin() {
  loading.value = true
  error.value = null
  try {
    await auth.login(identifier.value, password.value)
    const redirect = (route.query.redirect as string) || '/admin/orders'
    router.push(redirect)
  } catch (err: any) {
    error.value = err?.message || 'Login failed.'
  } finally {
    loading.value = false
  }
}
</script>

<template>
  <div class="flex min-h-screen items-center justify-center bg-gradient-to-br from-stone-100 via-amber-50/40 to-stone-100 px-4 py-12">
    <div class="w-full max-w-md">
      <div class="mb-6 text-center">
        <div class="bg-brand mx-auto mb-3 flex h-14 w-14 items-center justify-center rounded-2xl text-white shadow-lg">
          <UtensilsCrossed class="h-7 w-7" />
        </div>
        <h1 class="text-2xl font-extrabold text-stone-900">{{ cafeStore.cafeName }} Admin</h1>
        <p class="mt-1 text-sm text-stone-500">Sign in with your email or phone number</p>
      </div>

      <form
        @submit.prevent="handleLogin"
        class="rounded-3xl border border-stone-200 bg-white p-7 shadow-xl shadow-stone-200/60 space-y-5"
      >
        <div>
          <label class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-stone-600">
            Email or Phone Number
          </label>
          <div class="relative">
            <User class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-stone-400" />
            <input
              v-model="identifier"
              type="text"
              required
              placeholder="Enter email or phone number"
              class="w-full rounded-xl border border-stone-200 bg-stone-50 py-2.5 pl-10 pr-4 text-sm focus:border-amber-600 focus:bg-white focus:outline-none focus:ring-2 focus:ring-amber-600/20"
            />
          </div>
        </div>

        <div>
          <label class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-stone-600">
            Password
          </label>
          <div class="relative">
            <Lock class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-stone-400" />
            <input
              v-model="password"
              :type="showPassword ? 'text' : 'password'"
              required
              placeholder="••••••••"
              class="w-full rounded-xl border border-stone-200 bg-stone-50 py-2.5 pl-10 pr-10 text-sm focus:border-amber-600 focus:bg-white focus:outline-none focus:ring-2 focus:ring-amber-600/20"
            />
            <button
              type="button"
              @click="showPassword = !showPassword"
              class="absolute right-3 top-1/2 -translate-y-1/2 text-stone-400 hover:text-stone-600"
              :aria-label="showPassword ? 'Hide password' : 'Show password'"
            >
              <EyeOff v-if="showPassword" class="h-4 w-4" />
              <Eye v-else class="h-4 w-4" />
            </button>
          </div>
        </div>

        <div v-if="error" class="rounded-xl bg-red-50 p-3 text-xs font-medium text-red-700">
          {{ error }}
        </div>

        <button
          type="submit"
          :disabled="loading"
          class="bg-brand w-full rounded-xl py-3 text-sm font-bold text-white shadow-md transition hover:opacity-90 disabled:opacity-50"
        >
          {{ loading ? 'Signing in...' : 'Sign In' }}
        </button>
      </form>

      <div class="mt-6 text-center">
        <router-link
          to="/"
          class="inline-flex items-center gap-1.5 text-xs font-semibold text-stone-500 hover:text-amber-800"
        >
          <ArrowLeft class="h-3.5 w-3.5" />
          Back to Customer Menu
        </router-link>
      </div>
    </div>
  </div>
</template>
