<script setup lang="ts">
import { computed, onMounted, onUnmounted, ref } from 'vue'
import { useRoute } from 'vue-router'
import { ArrowLeft, CheckCircle2, Clock, ChefHat, Utensils, XCircle, RefreshCw } from 'lucide-vue-next'
import { apiRequest } from '@/services/api'
import type { Order } from '@/types'

const route = useRoute()
const order = ref<Order | null>(null)
const loading = ref(true)
const error = ref<string | null>(null)
let pollTimer: number | null = null

const steps = [
  { key: 'pending', label: 'Received', icon: Clock },
  { key: 'preparing', label: 'Preparing', icon: ChefHat },
  { key: 'ready', label: 'Ready', icon: Utensils },
  { key: 'served', label: 'Served', icon: CheckCircle2 },
]

const currentStepIndex = computed(() => {
  if (!order.value) return 0
  const idx = steps.findIndex((s) => s.key === order.value?.status)
  return idx === -1 ? 0 : idx
})

async function fetchOrder() {
  const orderNumber = route.params.orderNumber as string
  try {
    order.value = await apiRequest<Order>(`/orders/${encodeURIComponent(orderNumber)}`)
    error.value = null
  } catch (err: any) {
    error.value = err?.message || 'Order not found.'
  } finally {
    loading.value = false
  }
}

onMounted(() => {
  fetchOrder()
  pollTimer = window.setInterval(fetchOrder, 8000)
})

onUnmounted(() => {
  if (pollTimer) clearInterval(pollTimer)
})
</script>

<template>
  <div class="min-h-screen bg-stone-50 px-4 py-8">
    <div class="mx-auto max-w-xl">
      <div class="mb-6 flex items-center justify-between">
        <router-link
          to="/"
          class="inline-flex items-center gap-1.5 text-sm font-semibold text-amber-800 hover:text-amber-900"
        >
          <ArrowLeft class="h-4 w-4" />
          Back to Menu
        </router-link>
        <button
          type="button"
          @click="fetchOrder"
          class="inline-flex items-center gap-1 rounded-lg border border-stone-200 bg-white px-3 py-1.5 text-xs font-semibold text-stone-600 hover:bg-stone-50"
        >
          <RefreshCw class="h-3.5 w-3.5" />
          Refresh
        </button>
      </div>

      <div v-if="loading" class="h-64 animate-pulse rounded-2xl bg-stone-200" />

      <div v-else-if="error" class="rounded-2xl border border-red-200 bg-red-50 p-6 text-center text-sm text-red-700">
        {{ error }}
      </div>

      <div v-else-if="order" class="overflow-hidden rounded-3xl border border-stone-200 bg-white shadow-sm">
        <div class="bg-brand-gradient px-6 py-5 text-white">
          <div class="flex items-center justify-between">
            <div>
              <p class="text-xs uppercase tracking-wider text-amber-200">Order Number</p>
              <h1 class="text-2xl font-extrabold">{{ order.order_number }}</h1>
            </div>
            <div class="text-right">
              <span class="rounded-full bg-white/15 px-3 py-1 text-xs font-bold">
                {{ order.table_label || 'Takeaway' }}
              </span>
            </div>
          </div>
        </div>

        <div class="p-6 space-y-6">
          <!-- Status Tracker -->
          <div v-if="order.status === 'cancelled'" class="flex items-center gap-3 rounded-2xl bg-red-50 p-4 text-red-700">
            <XCircle class="h-6 w-6 shrink-0" />
            <div>
              <p class="font-bold">Order Cancelled</p>
              <p class="text-xs">Please speak with our staff if you have any questions.</p>
            </div>
          </div>

          <div v-else class="grid grid-cols-4 gap-2">
            <div
              v-for="(step, idx) in steps"
              :key="step.key"
              class="flex flex-col items-center text-center"
            >
              <div
                :class="[
                  'flex h-10 w-10 items-center justify-center rounded-full border-2 transition',
                  idx <= currentStepIndex
                    ? 'border-amber-700 bg-amber-700 text-white'
                    : 'border-stone-200 bg-stone-50 text-stone-400',
                ]"
              >
                <component :is="step.icon" class="h-5 w-5" />
              </div>
              <span
                :class="[
                  'mt-1.5 text-xs font-semibold',
                  idx <= currentStepIndex ? 'text-amber-900' : 'text-stone-400',
                ]"
              >
                {{ step.label }}
              </span>
            </div>
          </div>

          <!-- Items -->
          <div class="border-t border-stone-200 pt-4">
            <h2 class="mb-3 text-sm font-bold text-stone-900">Order Summary</h2>
            <ul class="divide-y divide-stone-100">
              <li v-for="item in order.items" :key="item.id" class="flex items-center justify-between py-2.5 text-sm">
                <div>
                  <p class="font-semibold text-stone-800">
                    {{ item.quantity }}× {{ item.title_snapshot }}
                  </p>
                  <p v-if="item.notes" class="text-xs text-stone-500">Note: {{ item.notes }}</p>
                </div>
                <span class="font-bold text-stone-900">{{ item.subtotal.toFixed(0) }} ETB</span>
              </li>
            </ul>
            <div class="mt-4 flex items-center justify-between border-t border-stone-200 pt-3 text-base font-extrabold text-stone-900">
              <span>Total</span>
              <span>{{ order.total_amount.toFixed(0) }} ETB</span>
            </div>
            <div class="mt-2 flex items-center justify-between text-xs text-stone-500">
              <span>Payment Method: <strong class="uppercase text-stone-700">{{ order.payment_method || 'cash' }}</strong></span>
              <span>
                Status:
                <strong :class="order.payment_status === 'paid' ? 'text-emerald-700' : 'text-amber-700'" class="uppercase">
                  {{ order.payment_status }}
                </strong>
              </span>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>
