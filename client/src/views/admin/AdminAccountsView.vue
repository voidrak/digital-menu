<script setup lang="ts">
import { onMounted, ref } from 'vue'
import { Plus, Pencil, Trash2, X, Landmark, Smartphone } from 'lucide-vue-next'
import { apiRequest } from '@/services/api'
import type { PaymentAccount } from '@/types'

const accounts = ref<PaymentAccount[]>([])
const loading = ref(true)

const modalOpen = ref(false)
const editingAccount = ref<PaymentAccount | null>(null)
const formProvider = ref('')
const formType = ref<'bank' | 'mobile_money'>('bank')
const formNumber = ref('')
const formHolder = ref('')
const formSortOrder = ref(1)
const formActive = ref(true)
const saving = ref(false)
const formError = ref<string | null>(null)

async function loadAccounts() {
  loading.value = true
  try {
    accounts.value = await apiRequest<PaymentAccount[]>('/admin/payment-accounts')
  } finally {
    loading.value = false
  }
}

function openCreateModal() {
  editingAccount.value = null
  formProvider.value = ''
  formType.value = 'bank'
  formNumber.value = ''
  formHolder.value = 'Teji-Ha Cafe'
  formSortOrder.value = accounts.value.length + 1
  formActive.value = true
  formError.value = null
  modalOpen.value = true
}

function openEditModal(account: PaymentAccount) {
  editingAccount.value = account
  formProvider.value = account.provider_name
  formType.value = account.account_type
  formNumber.value = account.account_number
  formHolder.value = account.account_holder || ''
  formSortOrder.value = account.sort_order
  formActive.value = account.is_active
  formError.value = null
  modalOpen.value = true
}

async function saveAccount() {
  saving.value = true
  formError.value = null
  try {
    const payload = {
      provider_name: formProvider.value.trim(),
      account_type: formType.value,
      account_number: formNumber.value.trim(),
      account_holder: formHolder.value.trim() || null,
      sort_order: formSortOrder.value,
      is_active: formActive.value,
    }

    if (editingAccount.value) {
      await apiRequest(`/admin/payment-accounts/${editingAccount.value.id}`, {
        method: 'PUT',
        body: JSON.stringify(payload),
      })
    } else {
      await apiRequest('/admin/payment-accounts', {
        method: 'POST',
        body: JSON.stringify(payload),
      })
    }

    modalOpen.value = false
    await loadAccounts()
  } catch (err: any) {
    formError.value = err?.message || 'Failed to save account.'
  } finally {
    saving.value = false
  }
}

async function toggleActive(account: PaymentAccount) {
  const updated = await apiRequest<PaymentAccount>(`/admin/payment-accounts/${account.id}`, {
    method: 'PUT',
    body: JSON.stringify({
      provider_name: account.provider_name,
      account_type: account.account_type,
      account_number: account.account_number,
      account_holder: account.account_holder,
      sort_order: account.sort_order,
      is_active: !account.is_active,
    }),
  })
  const idx = accounts.value.findIndex((a) => a.id === account.id)
  if (idx !== -1) accounts.value[idx] = updated
}

async function deleteAccount(account: PaymentAccount) {
  if (!confirm(`Delete "${account.provider_name} (${account.account_number})"?`)) return
  await apiRequest(`/admin/payment-accounts/${account.id}`, { method: 'DELETE' })
  accounts.value = accounts.value.filter((a) => a.id !== account.id)
}

onMounted(loadAccounts)
</script>

<template>
  <div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-4">
      <div>
        <h1 class="text-2xl font-extrabold text-stone-900">Payment Accounts & Banks</h1>
        <p class="text-sm text-stone-500">Manage TeleBirr, CBE, and other bank accounts shown to customers</p>
      </div>
      <button
        type="button"
        @click="openCreateModal"
        class="inline-flex items-center gap-1.5 rounded-xl bg-amber-800 px-4 py-2 text-xs font-bold text-white shadow-sm hover:bg-amber-900"
      >
        <Plus class="h-4 w-4" />
        Add Bank / Account
      </button>
    </div>

    <div v-if="loading" class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
      <div v-for="n in 3" :key="n" class="h-40 animate-pulse rounded-2xl bg-stone-200" />
    </div>

    <div
      v-else-if="accounts.length === 0"
      class="rounded-2xl border border-stone-200 bg-white p-12 text-center text-sm text-stone-500"
    >
      No payment accounts configured. Click "Add Bank / Account" to add one.
    </div>

    <div v-else class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
      <div
        v-for="acc in accounts"
        :key="acc.id"
        class="flex flex-col justify-between rounded-2xl border border-stone-200 bg-white p-5 shadow-xs"
      >
        <div>
          <div class="flex items-start justify-between gap-2">
            <div class="flex items-center gap-2.5">
              <div
                :class="[
                  'flex h-10 w-10 items-center justify-center rounded-xl',
                  acc.account_type === 'mobile_money'
                    ? 'bg-emerald-50 text-emerald-700'
                    : 'bg-amber-50 text-amber-800',
                ]"
              >
                <Smartphone v-if="acc.account_type === 'mobile_money'" class="h-5 w-5" />
                <Landmark v-else class="h-5 w-5" />
              </div>
              <div>
                <h3 class="text-base font-bold text-stone-900">{{ acc.provider_name }}</h3>
                <p class="text-[11px] font-semibold uppercase text-stone-400">
                  {{ acc.account_type === 'mobile_money' ? 'Mobile Money' : 'Bank Account' }}
                </p>
              </div>
            </div>

            <button
              type="button"
              @click="toggleActive(acc)"
              :class="[
                'rounded-full px-2.5 py-0.5 text-[11px] font-bold transition',
                acc.is_active
                  ? 'bg-emerald-100 text-emerald-800 hover:bg-emerald-200'
                  : 'bg-stone-200 text-stone-600 hover:bg-stone-300',
              ]"
            >
              {{ acc.is_active ? 'Active' : 'Hidden' }}
            </button>
          </div>

          <div class="mt-4 rounded-xl bg-stone-50 p-3">
            <p class="text-[11px] font-semibold uppercase text-stone-400">Account / Phone Number</p>
            <p class="mt-0.5 font-mono text-sm font-extrabold text-stone-900">{{ acc.account_number }}</p>
            <p v-if="acc.account_holder" class="mt-1 text-xs text-stone-500">
              Holder: {{ acc.account_holder }}
            </p>
          </div>
        </div>

        <div class="mt-4 flex items-center justify-between border-t border-stone-100 pt-3">
          <span class="text-xs font-medium text-stone-400">Order #{{ acc.sort_order }}</span>
          <div class="flex items-center gap-1">
            <button
              type="button"
              @click="openEditModal(acc)"
              class="rounded-lg p-1.5 text-stone-500 hover:bg-stone-100 hover:text-stone-900"
              title="Edit account"
            >
              <Pencil class="h-4 w-4" />
            </button>
            <button
              type="button"
              @click="deleteAccount(acc)"
              class="rounded-lg p-1.5 text-stone-400 hover:bg-red-50 hover:text-red-600"
              title="Delete account"
            >
              <Trash2 class="h-4 w-4" />
            </button>
          </div>
        </div>
      </div>
    </div>

    <!-- Add/Edit Modal -->
    <div v-if="modalOpen" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4 backdrop-blur-xs">
      <div class="w-full max-w-md rounded-3xl bg-white p-6 shadow-2xl">
        <div class="mb-4 flex items-center justify-between">
          <h2 class="text-lg font-extrabold text-stone-900">
            {{ editingAccount ? 'Edit Payment Account' : 'Add Bank / Payment Account' }}
          </h2>
          <button type="button" @click="modalOpen = false" class="rounded-lg p-1 text-stone-400 hover:bg-stone-100">
            <X class="h-5 w-5" />
          </button>
        </div>

        <form @submit.prevent="saveAccount" class="space-y-4">
          <div class="grid grid-cols-2 gap-3">
            <div>
              <label class="mb-1 block text-xs font-bold text-stone-700">Provider / Bank Name</label>
              <input
                v-model="formProvider"
                type="text"
                required
                placeholder="e.g. CBE, TeleBirr, Awash Bank"
                class="w-full rounded-xl border border-stone-200 px-3.5 py-2 text-sm focus:border-amber-600 focus:outline-none"
              />
            </div>

            <div>
              <label class="mb-1 block text-xs font-bold text-stone-700">Account Type</label>
              <select
                v-model="formType"
                class="w-full rounded-xl border border-stone-200 px-3 py-2 text-sm focus:border-amber-600 focus:outline-none"
              >
                <option value="bank">Bank Account</option>
                <option value="mobile_money">Mobile Money</option>
              </select>
            </div>
          </div>

          <div>
            <label class="mb-1 block text-xs font-bold text-stone-700">Account / Phone Number</label>
            <input
              v-model="formNumber"
              type="text"
              required
              placeholder="e.g. 1000104430744 or 0911746063"
              class="w-full rounded-xl border border-stone-200 px-3.5 py-2 text-sm focus:border-amber-600 focus:outline-none"
            />
          </div>

          <div class="grid grid-cols-2 gap-3">
            <div>
              <label class="mb-1 block text-xs font-bold text-stone-700">Account Holder (optional)</label>
              <input
                v-model="formHolder"
                type="text"
                placeholder="e.g. Teji-Ha Cafe"
                class="w-full rounded-xl border border-stone-200 px-3.5 py-2 text-sm focus:border-amber-600 focus:outline-none"
              />
            </div>
            <div>
              <label class="mb-1 block text-xs font-bold text-stone-700">Sort Order</label>
              <input
                v-model.number="formSortOrder"
                type="number"
                min="0"
                required
                class="w-full rounded-xl border border-stone-200 px-3.5 py-2 text-sm focus:border-amber-600 focus:outline-none"
              />
            </div>
          </div>

          <label class="flex items-center gap-2 text-xs font-semibold text-stone-700">
            <input v-model="formActive" type="checkbox" class="h-4 w-4 rounded accent-amber-700" />
            Visible to customers
          </label>

          <div v-if="formError" class="rounded-xl bg-red-50 p-3 text-xs text-red-700">{{ formError }}</div>

          <div class="flex justify-end gap-2 pt-2">
            <button
              type="button"
              @click="modalOpen = false"
              class="rounded-xl border border-stone-200 px-4 py-2 text-xs font-bold text-stone-600"
            >
              Cancel
            </button>
            <button
              type="submit"
              :disabled="saving"
              class="rounded-xl bg-amber-800 px-5 py-2 text-xs font-bold text-white hover:bg-amber-900 disabled:opacity-50"
            >
              {{ saving ? 'Saving...' : 'Save Account' }}
            </button>
          </div>
        </form>
      </div>
    </div>
  </div>
</template>
