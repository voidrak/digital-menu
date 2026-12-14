<script setup lang="ts">
import { onMounted, onUnmounted, ref } from 'vue'
import {
  RefreshCw,
  Search,
  Trash2,
  Clock,
  ChefHat,
  CheckCircle2,
  CreditCard,
} from 'lucide-vue-next'
import { apiRequest } from '@/services/api'
import type { DashboardStats, Order, OrderStatus, PaymentStatus } from '@/types'

const orders = ref<Order[]>([])
const stats = ref<DashboardStats | null>(null)
const loading = ref(true)
const statusFilter = ref<'all' | OrderStatus>('all')
const searchQuery = ref('')
let pollTimer: number | null = null

const statusTabs: { value: 'all' | OrderStatus; label: string }[] = [
  { value: 'all', label: 'All' },
  { value: 'pending', label: 'Pending' },
  { value: 'preparing', label: 'Preparing' },
  { value: 'ready', label: 'Ready' },
  { value: 'served', label: 'Served' },
  { value: 'cancelled', label: 'Cancelled' },
]

const statusBadgeMap: Record<OrderStatus, string> = {
  pending: 'bg-amber-100 text-amber-800',
  preparing: 'bg-blue-100 text-blue-800',
  ready: 'bg-emerald-100 text-emerald-800',
  served: 'bg-stone-200 text-stone-700',
  cancelled: 'bg-red-100 text-red-700',
}

async function loadData() {
  try {
    const params = new URLSearchParams()
    if (statusFilter.value !== 'all') params.set('status', statusFilter.value)
    if (searchQuery.value.trim()) params.set('search', searchQuery.value.trim())

    const [ordersRes, statsRes] = await Promise.all([
      apiRequest<Order[]>(`/admin/orders?${params.toString()}`),
      apiRequest<DashboardStats>('/admin/dashboard'),
    ])
    orders.value = ordersRes
    stats.value = statsRes
  } finally {
    loading.value = false
  }
}

async function updateStatus(order: Order, status: OrderStatus) {
  const updated = await apiRequest<Order>(`/admin/orders/${order.id}/status`, {
    method: 'PATCH',
    body: JSON.stringify({ status }),
  })
  const idx = orders.value.findIndex((o) => o.id === order.id)
  if (idx !== -1) orders.value[idx] = updated
  loadData()
}

async function togglePayment(order: Order) {
  const nextStatus: PaymentStatus = order.payment_status === 'paid' ? 'unpaid' : 'paid'
  const updated = await apiRequest<Order>(`/admin/orders/${order.id}/payment`, {
    method: 'PATCH',
    body: JSON.stringify({
      payment_status: nextStatus,
      payment_method: order.payment_method || 'cash',
    }),
  })
  const idx = orders.value.findIndex((o) => o.id === order.id)
  if (idx !== -1) orders.value[idx] = updated
}

async function deleteOrder(order: Order) {
  if (!confirm(`Delete order ${order.order_number}?`)) return
  await apiRequest(`/admin/orders/${order.id}`, { method: 'DELETE' })
  orders.value = orders.value.filter((o) => o.id !== order.id)
  loadData()
}

onMounted(() => {
  loadData()
  pollTimer = window.setInterval(loadData, 10000)
})

onUnmounted(() => {
  if (pollTimer) clearInterval(pollTimer)
})
</script>

<template>
  <div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-4">
      <div>
        <h1 class="text-2xl font-extrabold text-stone-900">Order Management</h1>
        <p class="text-sm text-stone-500">Track incoming table orders, kitchen status, and payments</p>
      </div>
      <button
        type="button"
        @click="loadData"
        class="inline-flex items-center gap-2 rounded-xl border border-stone-200 bg-white px-4 py-2 text-xs font-bold text-stone-700 shadow-xs hover:bg-stone-50"
      >
        <RefreshCw class="h-4 w-4" />
        Refresh
      </button>
    </div>

    <!-- KPI Cards -->
    <div v-if="stats" class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
      <div class="rounded-2xl border border-stone-200 bg-white p-4 shadow-xs">
        <div class="flex items-center justify-between text-xs font-semibold text-stone-500">
          <span>Pending Orders</span>
          <Clock class="h-4 w-4 text-amber-600" />
        </div>
        <p class="mt-2 text-2xl font-extrabold text-stone-900">{{ stats.pending_orders }}</p>
      </div>
      <div class="rounded-2xl border border-stone-200 bg-white p-4 shadow-xs">
        <div class="flex items-center justify-between text-xs font-semibold text-stone-500">
          <span>Preparing</span>
          <ChefHat class="h-4 w-4 text-blue-600" />
        </div>
        <p class="mt-2 text-2xl font-extrabold text-stone-900">{{ stats.preparing_orders }}</p>
      </div>
      <div class="rounded-2xl border border-stone-200 bg-white p-4 shadow-xs">
        <div class="flex items-center justify-between text-xs font-semibold text-stone-500">
          <span>Ready to Serve</span>
          <CheckCircle2 class="h-4 w-4 text-emerald-600" />
        </div>
        <p class="mt-2 text-2xl font-extrabold text-stone-900">{{ stats.ready_orders }}</p>
      </div>
      <div class="rounded-2xl border border-stone-200 bg-white p-4 shadow-xs">
        <div class="flex items-center justify-between text-xs font-semibold text-stone-500">
          <span>Today's Revenue</span>
          <CreditCard class="h-4 w-4 text-amber-700" />
        </div>
        <p class="mt-2 text-2xl font-extrabold text-amber-800">{{ stats.today_revenue.toFixed(0) }} ETB</p>
      </div>
    </div>

    <!-- Filters -->
    <div class="flex flex-col gap-3 rounded-2xl border border-stone-200 bg-white p-4 sm:flex-row sm:items-center sm:justify-between">
      <div class="flex flex-wrap gap-1.5">
        <button
          v-for="tab in statusTabs"
          :key="tab.value"
          type="button"
          @click="statusFilter = tab.value; loadData()"
          :class="[
            'rounded-xl px-3.5 py-1.5 text-xs font-bold transition',
            statusFilter === tab.value
              ? 'bg-amber-800 text-white'
              : 'bg-stone-100 text-stone-600 hover:bg-stone-200',
          ]"
        >
          {{ tab.label }}
        </button>
      </div>

      <div class="relative w-full sm:w-64">
        <Search class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-stone-400" />
        <input
          v-model="searchQuery"
          @input="loadData"
          type="text"
          placeholder="Search order #, table, name..."
          class="w-full rounded-xl border border-stone-200 bg-stone-50 py-2 pl-9 pr-3 text-xs focus:border-amber-600 focus:bg-white focus:outline-none"
        />
      </div>
    </div>

    <!-- Orders List -->
    <div v-if="loading" class="h-48 animate-pulse rounded-2xl bg-stone-200" />

    <div v-else-if="orders.length === 0" class="rounded-2xl border border-stone-200 bg-white p-12 text-center text-sm text-stone-500">
      No orders found for the current filter.
    </div>

    <div v-else class="grid gap-4 lg:grid-cols-2">
      <div
        v-for="order in orders"
        :key="order.id"
        class="flex flex-col justify-between rounded-2xl border border-stone-200 bg-white p-5 shadow-xs"
      >
        <div>
          <div class="flex items-start justify-between gap-3">
            <div>
              <div class="flex items-center gap-2">
                <span class="text-base font-extrabold text-stone-900">{{ order.order_number }}</span>
                <span
                  :class="statusBadgeMap[order.status]"
                  class="rounded-full px-2.5 py-0.5 text-[11px] font-bold uppercase"
                >
                  {{ order.status }}
                </span>
              </div>
              <p class="mt-0.5 text-xs text-stone-500">
                <strong class="text-stone-700">{{ order.table_label || 'Takeaway' }}</strong>
                <span v-if="order.customer_name"> · {{ order.customer_name }}</span>
                <span v-if="order.customer_phone"> ({{ order.customer_phone }})</span>
              </p>
            </div>

            <div class="text-right">
              <p class="text-lg font-extrabold text-amber-800">{{ order.total_amount.toFixed(0) }} ETB</p>
              <button
                type="button"
                @click="togglePayment(order)"
                :class="[
                  'mt-0.5 rounded-full px-2.5 py-0.5 text-[10px] font-bold uppercase transition',
                  order.payment_status === 'paid'
                    ? 'bg-emerald-100 text-emerald-800 hover:bg-emerald-200'
                    : 'bg-rose-100 text-rose-700 hover:bg-rose-200',
                ]"
              >
                {{ order.payment_status }} ({{ order.payment_method || 'cash' }})
              </button>
            </div>
          </div>

          <ul class="mt-4 divide-y divide-stone-100 rounded-xl bg-stone-50 px-3 py-2 text-xs">
            <li v-for="item in order.items" :key="item.id" class="flex items-center justify-between py-1.5">
              <div>
                <span class="font-semibold text-stone-800">{{ item.quantity }}× {{ item.title_snapshot }}</span>
                <span v-if="item.notes" class="ml-1.5 text-stone-500">({{ item.notes }})</span>
              </div>
              <span class="font-bold text-stone-700">{{ item.subtotal.toFixed(0) }} ETB</span>
            </li>
          </ul>

          <p v-if="order.notes" class="mt-2 rounded-lg bg-amber-50 px-3 py-1.5 text-xs text-amber-900">
            <strong>Note:</strong> {{ order.notes }}
          </p>
        </div>

        <div class="mt-4 flex flex-wrap items-center justify-between gap-2 border-t border-stone-100 pt-3">
          <div class="flex flex-wrap gap-1.5">
            <button
              v-for="s in (['pending', 'preparing', 'ready', 'served', 'cancelled'] as OrderStatus[])"
              :key="s"
              type="button"
              @click="updateStatus(order, s)"
              :class="[
                'rounded-lg px-2.5 py-1 text-[11px] font-bold capitalize transition',
                order.status === s
                  ? 'bg-stone-900 text-white'
                  : 'bg-stone-100 text-stone-600 hover:bg-stone-200',
              ]"
            >
              {{ s }}
            </button>
          </div>

          <button
            type="button"
            @click="deleteOrder(order)"
            class="rounded-lg p-1.5 text-stone-400 hover:bg-red-50 hover:text-red-600"
            title="Delete order"
          >
            <Trash2 class="h-4 w-4" />
          </button>
        </div>
      </div>
    </div>
  </div>
</template>
