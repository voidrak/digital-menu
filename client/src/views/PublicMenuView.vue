<script setup lang="ts">
import { computed, onMounted, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import {
  Search,
  ShoppingBag,
  Plus,
  Minus,
  Trash2,
  X,
  UtensilsCrossed,
  QrCode,
  ShieldCheck,
  Receipt,
  Phone,
  Landmark,
} from 'lucide-vue-next'
import { apiRequest } from '@/services/api'
import { useCartStore } from '@/stores/cart'
import { useCafeStore } from '@/stores/cafe'
import type { CafeInfo, Category, DiningTable, Order, PaymentAccount, PaymentMethod } from '@/types'

const route = useRoute()
const router = useRouter()
const cart = useCartStore()
const cafeStore = useCafeStore()

const loading = ref(true)
const error = ref<string | null>(null)
const cafe = ref<CafeInfo | null>(null)
const paymentAccounts = ref<PaymentAccount[]>([])
const categories = ref<Category[]>([])
const tables = ref<DiningTable[]>([])

const activeCategoryId = ref<number | 'all'>('all')
const searchQuery = ref('')
const cartOpen = ref(false)

// Checkout form
const selectedTableId = ref<number | null>(null)
const customerName = ref('')
const customerPhone = ref('')
const orderNotes = ref('')
const paymentMethod = ref<PaymentMethod>('cash')
const submitting = ref(false)
const checkoutError = ref<string | null>(null)

const filteredCategories = computed(() => {
  const q = searchQuery.value.trim().toLowerCase()
  return categories.value
    .filter((cat) => activeCategoryId.value === 'all' || cat.id === activeCategoryId.value)
    .map((cat) => {
      const items = (cat.menu_items || []).filter((item) => {
        if (!q) return true
        return (
          item.title.toLowerCase().includes(q) ||
          (item.description || '').toLowerCase().includes(q)
        )
      })
      return { ...cat, menu_items: items }
    })
    .filter((cat) => (cat.menu_items?.length ?? 0) > 0)
})

async function loadMenu() {
  loading.value = true
  error.value = null
  try {
    const data = await apiRequest<{
      cafe: CafeInfo
      payment_accounts: PaymentAccount[]
      categories: Category[]
      tables: DiningTable[]
    }>('/menu')
    cafe.value = data.cafe
    cafeStore.applyTheme({
      cafe_name: data.cafe.name,
      cafe_subtitle: data.cafe.subtitle,
      primary_color: (data.cafe as any).primary_color,
      accent_color: (data.cafe as any).accent_color,
      currency: data.cafe.currency,
    })
    paymentAccounts.value = data.payment_accounts || []
    categories.value = data.categories
    tables.value = data.tables

    const token =
      (route.params.tableToken as string | undefined) ||
      (route.query.table as string | undefined)

    if (token) {
      await resolveTableToken(token)
    } else if (cart.selectedTable) {
      selectedTableId.value = cart.selectedTable.id
    }
  } catch (err: any) {
    error.value = err?.message || 'Failed to load menu.'
  } finally {
    loading.value = false
  }
}

async function resolveTableToken(token: string) {
  try {
    const table = await apiRequest<DiningTable>(`/tables/resolve/${encodeURIComponent(token)}`)
    cart.setTable(table)
    selectedTableId.value = table.id
  } catch {
    // fallback if invalid token
  }
}

watch(selectedTableId, (newId) => {
  const found = tables.value.find((t) => t.id === newId) || null
  cart.setTable(found)
})

async function placeOrder() {
  if (cart.items.length === 0) return
  submitting.value = true
  checkoutError.value = null

  try {
    const payload = {
      dining_table_id: selectedTableId.value,
      table_token: cart.selectedTable?.qr_token || null,
      customer_name: customerName.value.trim() || null,
      customer_phone: customerPhone.value.trim() || null,
      notes: orderNotes.value.trim() || null,
      payment_method: paymentMethod.value,
      items: cart.items.map((entry) => ({
        menu_item_id: entry.menuItem.id,
        quantity: entry.quantity,
        notes: entry.notes.trim() || null,
      })),
    }

    const res = await apiRequest<{ message: string; order: Order }>('/orders', {
      method: 'POST',
      body: JSON.stringify(payload),
    })

    cart.clearCart()
    cart.setLastOrderNumber(res.order.order_number)
    cartOpen.value = false
    router.push({ name: 'order-status', params: { orderNumber: res.order.order_number } })
  } catch (err: any) {
    checkoutError.value = err?.message || 'Could not place order. Please try again.'
  } finally {
    submitting.value = false
  }
}

onMounted(loadMenu)
</script>

<template>
  <div class="min-h-screen bg-stone-50 pb-28">
    <!-- Top Header / Hero -->
    <header class="bg-brand-gradient text-white shadow-lg">
      <div class="mx-auto max-w-5xl px-4 py-6 sm:px-6">
        <div class="flex flex-wrap items-center justify-between gap-4">
          <div class="flex items-center gap-3">
            <div class="flex h-12 w-12 items-center justify-center rounded-2xl bg-amber-500/20 ring-1 ring-amber-300/40">
              <UtensilsCrossed class="h-6 w-6 text-amber-200" />
            </div>
            <div>
              <h1 class="text-xl font-extrabold tracking-tight sm:text-2xl">
                {{ cafe?.name || cafeStore.cafeName }}
              </h1>
              <p class="text-xs text-white/80 sm:text-sm">
                {{ cafe?.subtitle || cafeStore.cafeSubtitle }}
              </p>
            </div>
          </div>

          <div class="flex items-center gap-2">
            <router-link
              v-if="cart.lastOrderNumber"
              :to="{ name: 'order-status', params: { orderNumber: cart.lastOrderNumber } }"
              class="inline-flex items-center gap-1.5 rounded-full bg-emerald-500/20 px-3 py-1.5 text-xs font-semibold text-emerald-100 ring-1 ring-emerald-300/40 hover:bg-emerald-500/30"
            >
              <Receipt class="h-3.5 w-3.5" />
              Track {{ cart.lastOrderNumber }}
            </router-link>
            <router-link
              to="/admin"
              class="inline-flex items-center gap-1.5 rounded-full bg-white/10 px-3 py-1.5 text-xs font-semibold text-white ring-1 ring-white/20 hover:bg-white/20"
            >
              <ShieldCheck class="h-3.5 w-3.5" />
              Admin
            </router-link>
          </div>
        </div>

        <!-- Table & Payment Info Bar -->
        <div class="mt-5 flex flex-wrap items-center justify-between gap-3 rounded-2xl bg-black/20 px-4 py-3 text-xs backdrop-blur-sm">
          <div class="flex items-center gap-2">
            <QrCode class="h-4 w-4 text-amber-300" />
            <span v-if="cart.selectedTable" class="font-semibold text-amber-100">
              Table: <span class="rounded bg-amber-500/30 px-2 py-0.5 text-white">{{ cart.selectedTable.name }}</span>
            </span>
            <span v-else class="text-amber-100/80">
              Dine-in or Takeaway — select your table below or at checkout
            </span>
          </div>
          <div v-if="paymentAccounts.length" class="flex flex-wrap items-center gap-4 text-amber-100/90">
            <span v-for="acc in paymentAccounts" :key="acc.id" class="inline-flex items-center gap-1">
              <Phone v-if="acc.account_type === 'mobile_money'" class="h-3.5 w-3.5 text-amber-300" />
              <Landmark v-else class="h-3.5 w-3.5 text-amber-300" />
              {{ acc.provider_name }}: <strong class="text-white">{{ acc.account_number }}</strong>
            </span>
          </div>
        </div>
      </div>
    </header>

    <!-- Sticky Search & Category Tabs -->
    <div class="sticky top-0 z-20 border-b border-stone-200 bg-white/95 backdrop-blur">
      <div class="mx-auto max-w-5xl px-4 py-3 sm:px-6">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
          <div class="relative flex-1">
            <Search class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-stone-400" />
            <input
              v-model="searchQuery"
              type="text"
              placeholder="Search dishes, drinks, Amharic or English..."
              class="w-full rounded-xl border border-stone-200 bg-stone-50 py-2 pl-9 pr-4 text-sm text-stone-800 placeholder-stone-400 focus:border-amber-500 focus:bg-white focus:outline-none focus:ring-2 focus:ring-amber-500/20"
            />
          </div>

          <div v-if="tables.length" class="flex items-center gap-2">
            <label class="text-xs font-medium text-stone-500">Table:</label>
            <select
              v-model="selectedTableId"
              class="rounded-xl border border-stone-200 bg-stone-50 px-3 py-2 text-xs font-semibold text-stone-700 focus:border-amber-500 focus:outline-none"
            >
              <option :value="null">Takeaway / Counter</option>
              <option v-for="t in tables" :key="t.id" :value="t.id">
                {{ t.name }} ({{ t.table_number }})
              </option>
            </select>
          </div>
        </div>

        <!-- Category Pills -->
        <div class="mt-3 flex gap-2 overflow-x-auto pb-1">
          <button
            type="button"
            @click="activeCategoryId = 'all'"
            :class="[
              'shrink-0 rounded-full px-4 py-1.5 text-xs font-semibold transition',
              activeCategoryId === 'all'
                ? 'bg-brand text-white shadow-sm'
                : 'bg-stone-100 text-stone-600 hover:bg-stone-200',
            ]"
          >
            All Menu
          </button>
          <button
            v-for="cat in categories"
            :key="cat.id"
            type="button"
            @click="activeCategoryId = cat.id"
            :class="[
              'shrink-0 rounded-full px-4 py-1.5 text-xs font-semibold transition',
              activeCategoryId === cat.id
                ? 'bg-brand text-white shadow-sm'
                : 'bg-stone-100 text-stone-600 hover:bg-stone-200',
            ]"
          >
            {{ cat.name }}
          </button>
        </div>
      </div>
    </div>

    <!-- Main Content -->
    <main class="mx-auto max-w-5xl px-4 py-6 sm:px-6">
      <div v-if="loading" class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
        <div v-for="n in 6" :key="n" class="h-56 animate-pulse rounded-2xl bg-stone-200/70" />
      </div>

      <div v-else-if="error" class="rounded-2xl border border-red-200 bg-red-50 p-6 text-center text-sm text-red-700">
        {{ error }}
      </div>

      <div v-else-if="filteredCategories.length === 0" class="rounded-2xl border border-stone-200 bg-white p-10 text-center text-stone-500">
        No menu items match your search.
      </div>

      <div v-else class="space-y-10">
        <section v-for="cat in filteredCategories" :key="cat.id">
          <div class="mb-4 flex items-baseline justify-between border-b border-stone-200 pb-2">
            <div>
              <h2 class="text-lg font-bold text-stone-900 sm:text-xl">{{ cat.name }}</h2>
              <p v-if="cat.description" class="text-xs text-stone-500">{{ cat.description }}</p>
            </div>
            <span class="text-xs font-medium text-stone-400">
              {{ cat.menu_items?.length || 0 }} items
            </span>
          </div>

          <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            <article
              v-for="item in cat.menu_items"
              :key="item.id"
              class="group flex flex-col overflow-hidden rounded-2xl border border-stone-200/80 bg-white shadow-sm transition hover:shadow-md"
            >
              <div class="relative h-40 w-full overflow-hidden bg-amber-50">
                <img
                  v-if="item.image_url"
                  :src="item.image_url"
                  :alt="item.title"
                  class="h-full w-full object-cover transition duration-300 group-hover:scale-105"
                />
                <div v-else class="flex h-full w-full items-center justify-center text-amber-300">
                  <UtensilsCrossed class="h-10 w-10" />
                </div>
                <span class="absolute right-3 top-3 rounded-full bg-stone-900/80 px-3 py-1 text-xs font-bold text-white backdrop-blur">
                  {{ item.price }} ETB
                </span>
              </div>

              <div class="flex flex-1 flex-col justify-between p-4">
                <div>
                  <h3 class="text-base font-bold text-stone-900">{{ item.title }}</h3>
                  <p v-if="item.description" class="mt-1 line-clamp-2 text-xs text-stone-500">
                    {{ item.description }}
                  </p>
                </div>

                <div class="mt-4 flex items-center justify-between">
                  <span class="text-brand text-sm font-extrabold">
                    {{ item.price.toFixed(0) }} <span class="text-xs font-medium text-stone-500">{{ cafeStore.currency }}</span>
                  </span>

                  <div v-if="cart.getQuantity(item.id) > 0" class="flex items-center gap-2 rounded-full bg-amber-50 p-1 ring-1 ring-amber-200">
                    <button
                      type="button"
                      @click="cart.decrementItem(item.id)"
                      class="flex h-7 w-7 items-center justify-center rounded-full bg-white text-amber-800 shadow-sm hover:bg-amber-100"
                    >
                      <Minus class="h-3.5 w-3.5" />
                    </button>
                    <span class="min-w-[1.25rem] text-center text-xs font-bold text-stone-900">
                      {{ cart.getQuantity(item.id) }}
                    </span>
                    <button
                      type="button"
                      @click="cart.addItem(item)"
                      class="bg-brand flex h-7 w-7 items-center justify-center rounded-full text-white shadow-sm hover:opacity-90"
                    >
                      <Plus class="h-3.5 w-3.5" />
                    </button>
                  </div>

                  <button
                    v-else
                    type="button"
                    @click="cart.addItem(item)"
                    class="bg-brand inline-flex items-center gap-1 rounded-full px-3.5 py-1.5 text-xs font-semibold text-white shadow-sm transition hover:opacity-90"
                  >
                    <Plus class="h-3.5 w-3.5" />
                    Add
                  </button>
                </div>
              </div>
            </article>
          </div>
        </section>
      </div>
    </main>

    <!-- Floating Bottom Cart Bar -->
    <div
      v-if="cart.totalItems > 0"
      class="fixed inset-x-0 bottom-4 z-30 mx-auto max-w-xl px-4"
    >
      <button
        type="button"
        @click="cartOpen = true"
        class="bg-brand flex w-full items-center justify-between rounded-2xl px-5 py-3.5 text-white shadow-xl transition hover:opacity-95"
      >
        <div class="flex items-center gap-3">
          <span class="flex h-8 w-8 items-center justify-center rounded-xl bg-amber-600 text-sm font-bold">
            {{ cart.totalItems }}
          </span>
          <div class="text-left">
            <p class="text-sm font-bold">View Your Order</p>
            <p class="text-[11px] text-amber-200">
              {{ cart.selectedTable ? cart.selectedTable.name : 'Takeaway / Counter' }}
            </p>
          </div>
        </div>
        <div class="flex items-center gap-2 text-base font-extrabold">
          <span>{{ cart.totalAmount.toFixed(0) }} ETB</span>
          <ShoppingBag class="h-5 w-5" />
        </div>
      </button>
    </div>

    <!-- Cart & Checkout Slide-over Drawer -->
    <div v-if="cartOpen" class="fixed inset-0 z-50 flex justify-end bg-black/50 backdrop-blur-xs">
      <div class="flex h-full w-full max-w-md flex-col bg-white shadow-2xl">
        <div class="flex items-center justify-between border-b border-stone-200 px-5 py-4">
          <div class="flex items-center gap-2">
            <ShoppingBag class="h-5 w-5 text-amber-700" />
            <h2 class="text-lg font-bold text-stone-900">Your Order</h2>
          </div>
          <button
            type="button"
            @click="cartOpen = false"
            class="rounded-lg p-1.5 text-stone-400 hover:bg-stone-100 hover:text-stone-700"
          >
            <X class="h-5 w-5" />
          </button>
        </div>

        <div class="flex-1 overflow-y-auto p-5 space-y-5">
          <div v-if="cart.items.length === 0" class="py-12 text-center text-sm text-stone-500">
            Your cart is empty.
          </div>

          <div v-else class="space-y-3">
            <div
              v-for="entry in cart.items"
              :key="entry.menuItem.id"
              class="rounded-xl border border-stone-200 p-3"
            >
              <div class="flex items-start justify-between gap-3">
                <div>
                  <p class="text-sm font-bold text-stone-900">{{ entry.menuItem.title }}</p>
                  <p class="text-xs text-stone-500">{{ entry.menuItem.price }} ETB each</p>
                </div>
                <button
                  type="button"
                  @click="cart.removeItem(entry.menuItem.id)"
                  class="text-stone-400 hover:text-red-600"
                >
                  <Trash2 class="h-4 w-4" />
                </button>
              </div>

              <div class="mt-2 flex items-center justify-between gap-2">
                <input
                  v-model="entry.notes"
                  type="text"
                  placeholder="Item note (optional)"
                  class="flex-1 rounded-lg border border-stone-200 px-2.5 py-1 text-xs focus:border-amber-500 focus:outline-none"
                />
                <div class="flex items-center gap-2">
                  <button
                    type="button"
                    @click="cart.decrementItem(entry.menuItem.id)"
                    class="flex h-7 w-7 items-center justify-center rounded-lg border border-stone-200 text-stone-700 hover:bg-stone-100"
                  >
                    <Minus class="h-3.5 w-3.5" />
                  </button>
                  <span class="w-5 text-center text-xs font-bold">{{ entry.quantity }}</span>
                  <button
                    type="button"
                    @click="cart.addItem(entry.menuItem)"
                    class="flex h-7 w-7 items-center justify-center rounded-lg border border-stone-200 text-stone-700 hover:bg-stone-100"
                  >
                    <Plus class="h-3.5 w-3.5" />
                  </button>
                </div>
              </div>
            </div>
          </div>

          <!-- Checkout Details -->
          <div v-if="cart.items.length > 0" class="space-y-3 border-t border-stone-200 pt-4">
            <div>
              <label class="mb-1 block text-xs font-semibold text-stone-700">Table</label>
              <select
                v-model="selectedTableId"
                class="w-full rounded-xl border border-stone-200 px-3 py-2 text-sm focus:border-amber-500 focus:outline-none"
              >
                <option :value="null">Takeaway / Counter</option>
                <option v-for="t in tables" :key="t.id" :value="t.id">
                  {{ t.name }} ({{ t.table_number }})
                </option>
              </select>
            </div>

            <div class="grid grid-cols-2 gap-3">
              <div>
                <label class="mb-1 block text-xs font-semibold text-stone-700">Your Name (optional)</label>
                <input
                  v-model="customerName"
                  type="text"
                  placeholder="e.g. Abebe"
                  class="w-full rounded-xl border border-stone-200 px-3 py-2 text-sm focus:border-amber-500 focus:outline-none"
                />
              </div>
              <div>
                <label class="mb-1 block text-xs font-semibold text-stone-700">Phone (optional)</label>
                <input
                  v-model="customerPhone"
                  type="tel"
                  placeholder="09..."
                  class="w-full rounded-xl border border-stone-200 px-3 py-2 text-sm focus:border-amber-500 focus:outline-none"
                />
              </div>
            </div>

            <div>
              <label class="mb-1 block text-xs font-semibold text-stone-700">Payment Method</label>
              <div class="flex flex-wrap gap-2">
                <button
                  type="button"
                  @click="paymentMethod = 'cash'"
                  :class="[
                    'rounded-xl border px-3 py-2 text-xs font-bold uppercase transition',
                    paymentMethod === 'cash'
                      ? 'border-amber-700 bg-amber-50 text-amber-800'
                      : 'border-stone-200 text-stone-600 hover:bg-stone-50',
                  ]"
                >
                  Cash
                </button>
                <button
                  v-for="acc in paymentAccounts"
                  :key="acc.id"
                  type="button"
                  @click="paymentMethod = acc.provider_name"
                  :class="[
                    'rounded-xl border px-3 py-2 text-xs font-bold transition',
                    paymentMethod === acc.provider_name
                      ? 'border-amber-700 bg-amber-50 text-amber-800'
                      : 'border-stone-200 text-stone-600 hover:bg-stone-50',
                  ]"
                >
                  {{ acc.provider_name }}
                </button>
              </div>
              <template v-for="acc in paymentAccounts" :key="'info-' + acc.id">
                <p v-if="paymentMethod === acc.provider_name" class="mt-1.5 text-[11px] text-stone-600">
                  Pay to {{ acc.provider_name }}: <strong>{{ acc.account_number }}</strong>
                  <span v-if="acc.account_holder"> ({{ acc.account_holder }})</span>
                </p>
              </template>
            </div>

            <div>
              <label class="mb-1 block text-xs font-semibold text-stone-700">Special Instructions</label>
              <textarea
                v-model="orderNotes"
                rows="2"
                placeholder="Any allergies or spice preferences..."
                class="w-full rounded-xl border border-stone-200 px-3 py-2 text-sm focus:border-amber-500 focus:outline-none"
              />
            </div>

            <div v-if="checkoutError" class="rounded-xl bg-red-50 p-3 text-xs text-red-700">
              {{ checkoutError }}
            </div>
          </div>
        </div>

        <div v-if="cart.items.length > 0" class="border-t border-stone-200 p-5">
          <div class="mb-3 flex items-center justify-between text-base font-extrabold text-stone-900">
            <span>Total</span>
            <span>{{ cart.totalAmount.toFixed(0) }} ETB</span>
          </div>
          <button
            type="button"
            :disabled="submitting"
            @click="placeOrder"
            class="bg-brand w-full rounded-xl py-3 text-sm font-bold text-white shadow-md transition hover:opacity-90 disabled:opacity-50"
          >
            {{ submitting ? 'Placing Order...' : 'Confirm & Place Order' }}
          </button>
        </div>
      </div>
    </div>
  </div>
</template>
