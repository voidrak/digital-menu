<script setup lang="ts">
import { onMounted, ref } from 'vue'
import QRCode from 'qrcode'
import {
  Plus,
  QrCode,
  Pencil,
  Trash2,
  Download,
  Printer,
  Copy,
  RefreshCw,
  Check,
  X,
  Users,
} from 'lucide-vue-next'
import { apiRequest } from '@/services/api'
import { useCafeStore } from '@/stores/cafe'
import type { DiningTable } from '@/types'

const cafeStore = useCafeStore()

const tables = ref<DiningTable[]>([])
const loading = ref(true)

// Add / Edit Table Modal
const tableModalOpen = ref(false)
const editingTable = ref<DiningTable | null>(null)
const formName = ref('')
const formNumber = ref('')
const formCapacity = ref(4)
const formActive = ref(true)
const savingTable = ref(false)
const tableError = ref<string | null>(null)

// QR Modal
const qrModalOpen = ref(false)
const qrTable = ref<DiningTable | null>(null)
const qrDataUrl = ref<string>('')
const copied = ref(false)

function getTableMenuUrl(table: DiningTable): string {
  return `${window.location.origin}/menu/${table.qr_token}`
}

async function loadTables() {
  loading.value = true
  try {
    tables.value = await apiRequest<DiningTable[]>('/admin/tables')
  } finally {
    loading.value = false
  }
}

function openCreateModal() {
  editingTable.value = null
  formName.value = ''
  formNumber.value = ''
  formCapacity.value = 4
  formActive.value = true
  tableError.value = null
  tableModalOpen.value = true
}

function openEditModal(table: DiningTable) {
  editingTable.value = table
  formName.value = table.name
  formNumber.value = table.table_number
  formCapacity.value = table.capacity
  formActive.value = table.is_active
  tableError.value = null
  tableModalOpen.value = true
}

async function saveTable() {
  savingTable.value = true
  tableError.value = null
  try {
    const payload = {
      name: formName.value.trim(),
      table_number: formNumber.value.trim(),
      capacity: formCapacity.value,
      is_active: formActive.value,
    }
    if (editingTable.value) {
      await apiRequest(`/admin/tables/${editingTable.value.id}`, {
        method: 'PUT',
        body: JSON.stringify(payload),
      })
    } else {
      await apiRequest('/admin/tables', {
        method: 'POST',
        body: JSON.stringify(payload),
      })
    }
    tableModalOpen.value = false
    await loadTables()
  } catch (err: any) {
    tableError.value = err?.message || 'Failed to save table.'
  } finally {
    savingTable.value = false
  }
}

async function deleteTable(table: DiningTable) {
  if (!confirm(`Delete ${table.name}?`)) return
  await apiRequest(`/admin/tables/${table.id}`, { method: 'DELETE' })
  tables.value = tables.value.filter((t) => t.id !== table.id)
}

async function openQrModal(table: DiningTable) {
  qrTable.value = table
  copied.value = false
  qrModalOpen.value = true
  await generateQrImage(table)
}

async function generateQrImage(table: DiningTable) {
  const url = getTableMenuUrl(table)
  qrDataUrl.value = await QRCode.toDataURL(url, {
    width: 360,
    margin: 2,
    color: {
      dark: '#451a03',
      light: '#ffffff',
    },
  })
}

async function regenerateQr() {
  if (!qrTable.value) return
  const updated = await apiRequest<DiningTable>(
    `/admin/tables/${qrTable.value.id}/regenerate-qr`,
    { method: 'POST' },
  )
  qrTable.value = updated
  const idx = tables.value.findIndex((t) => t.id === updated.id)
  if (idx !== -1) tables.value[idx] = updated
  await generateQrImage(updated)
}

function downloadQr() {
  if (!qrTable.value || !qrDataUrl.value) return
  const link = document.createElement('a')
  link.href = qrDataUrl.value
  link.download = `qr-${qrTable.value.table_number.toLowerCase()}.png`
  link.click()
}

async function copyUrl() {
  if (!qrTable.value) return
  await navigator.clipboard.writeText(getTableMenuUrl(qrTable.value))
  copied.value = true
  setTimeout(() => {
    copied.value = false
  }, 2000)
}

function printQr() {
  window.print()
}

onMounted(loadTables)
</script>

<template>
  <div class="space-y-6">
    <div class="no-print flex flex-wrap items-center justify-between gap-4">
      <div>
        <h1 class="text-2xl font-extrabold text-stone-900">Tables & QR Code Generator</h1>
        <p class="text-sm text-stone-500">Manage dining tables and generate printable QR menus</p>
      </div>
      <button
        type="button"
        @click="openCreateModal"
        class="inline-flex items-center gap-1.5 rounded-xl bg-amber-800 px-4 py-2 text-xs font-bold text-white shadow-sm hover:bg-amber-900"
      >
        <Plus class="h-4 w-4" />
        Add Table
      </button>
    </div>

    <div v-if="loading" class="no-print grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
      <div v-for="n in 6" :key="n" class="h-40 animate-pulse rounded-2xl bg-stone-200" />
    </div>

    <div v-else class="no-print grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
      <div
        v-for="table in tables"
        :key="table.id"
        class="flex flex-col justify-between rounded-2xl border border-stone-200 bg-white p-5 shadow-xs"
      >
        <div>
          <div class="flex items-start justify-between">
            <div>
              <span class="rounded-lg bg-amber-100 px-2.5 py-0.5 text-xs font-extrabold text-amber-900">
                {{ table.table_number }}
              </span>
              <h3 class="mt-2 text-lg font-bold text-stone-900">{{ table.name }}</h3>
            </div>
            <span
              :class="[
                'rounded-full px-2.5 py-0.5 text-[11px] font-bold',
                table.is_active ? 'bg-emerald-100 text-emerald-800' : 'bg-stone-200 text-stone-600',
              ]"
            >
              {{ table.is_active ? 'Active' : 'Inactive' }}
            </span>
          </div>

          <div class="mt-3 flex items-center gap-4 text-xs text-stone-500">
            <span class="inline-flex items-center gap-1">
              <Users class="h-3.5 w-3.5" />
              {{ table.capacity }} seats
            </span>
            <span v-if="table.orders_count !== undefined">
              {{ table.orders_count }} orders
            </span>
          </div>
        </div>

        <div class="mt-5 flex items-center justify-between border-t border-stone-100 pt-3">
          <button
            type="button"
            @click="openQrModal(table)"
            class="inline-flex items-center gap-1.5 rounded-xl bg-amber-50 px-3 py-1.5 text-xs font-bold text-amber-900 ring-1 ring-amber-200 hover:bg-amber-100"
          >
            <QrCode class="h-4 w-4" />
            Generate QR
          </button>

          <div class="flex items-center gap-1">
            <button
              type="button"
              @click="openEditModal(table)"
              class="rounded-lg p-1.5 text-stone-500 hover:bg-stone-100 hover:text-stone-900"
            >
              <Pencil class="h-4 w-4" />
            </button>
            <button
              type="button"
              @click="deleteTable(table)"
              class="rounded-lg p-1.5 text-stone-400 hover:bg-red-50 hover:text-red-600"
            >
              <Trash2 class="h-4 w-4" />
            </button>
          </div>
        </div>
      </div>
    </div>

    <!-- Add/Edit Table Modal -->
    <div v-if="tableModalOpen" class="no-print fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4 backdrop-blur-xs">
      <div class="w-full max-w-md rounded-3xl bg-white p-6 shadow-2xl">
        <div class="mb-4 flex items-center justify-between">
          <h2 class="text-lg font-extrabold text-stone-900">
            {{ editingTable ? 'Edit Table' : 'Add Table' }}
          </h2>
          <button type="button" @click="tableModalOpen = false" class="rounded-lg p-1 text-stone-400 hover:bg-stone-100">
            <X class="h-5 w-5" />
          </button>
        </div>

        <form @submit.prevent="saveTable" class="space-y-4">
          <div>
            <label class="mb-1 block text-xs font-bold text-stone-700">Table Name</label>
            <input
              v-model="formName"
              type="text"
              required
              placeholder="e.g. Table 7 or VIP Lounge"
              class="w-full rounded-xl border border-stone-200 px-3.5 py-2 text-sm focus:border-amber-600 focus:outline-none"
            />
          </div>

          <div class="grid grid-cols-2 gap-3">
            <div>
              <label class="mb-1 block text-xs font-bold text-stone-700">Table Code / Number</label>
              <input
                v-model="formNumber"
                type="text"
                required
                placeholder="e.g. T7"
                class="w-full rounded-xl border border-stone-200 px-3.5 py-2 text-sm focus:border-amber-600 focus:outline-none"
              />
            </div>
            <div>
              <label class="mb-1 block text-xs font-bold text-stone-700">Capacity (Seats)</label>
              <input
                v-model.number="formCapacity"
                type="number"
                min="1"
                max="50"
                required
                class="w-full rounded-xl border border-stone-200 px-3.5 py-2 text-sm focus:border-amber-600 focus:outline-none"
              />
            </div>
          </div>

          <label class="flex items-center gap-2 text-xs font-semibold text-stone-700">
            <input v-model="formActive" type="checkbox" class="h-4 w-4 rounded accent-amber-700" />
            Table is active
          </label>

          <div v-if="tableError" class="rounded-xl bg-red-50 p-3 text-xs text-red-700">{{ tableError }}</div>

          <div class="flex justify-end gap-2 pt-2">
            <button type="button" @click="tableModalOpen = false" class="rounded-xl border border-stone-200 px-4 py-2 text-xs font-bold text-stone-600">
              Cancel
            </button>
            <button type="submit" :disabled="savingTable" class="rounded-xl bg-amber-800 px-5 py-2 text-xs font-bold text-white">
              {{ savingTable ? 'Saving...' : 'Save Table' }}
            </button>
          </div>
        </form>
      </div>
    </div>

    <!-- QR Code Generator Modal & Printable Tent Card -->
    <div v-if="qrModalOpen && qrTable" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4 backdrop-blur-xs">
      <div class="w-full max-w-md rounded-3xl bg-white p-6 shadow-2xl">
        <div class="no-print mb-4 flex items-center justify-between">
          <h2 class="text-lg font-extrabold text-stone-900">Table QR Code</h2>
          <button type="button" @click="qrModalOpen = false" class="rounded-lg p-1 text-stone-400 hover:bg-stone-100">
            <X class="h-5 w-5" />
          </button>
        </div>

        <!-- Printable Card -->
        <div class="rounded-2xl border-2 border-amber-800/20 bg-gradient-to-b from-amber-50 to-white p-6 text-center">
          <p class="text-brand text-xs font-bold uppercase tracking-widest">
            {{ cafeStore.cafeName }}
          </p>
          <h3 class="mt-1 text-2xl font-extrabold text-stone-900">{{ qrTable.name }}</h3>
          <p class="text-xs font-semibold text-stone-500">Code: {{ qrTable.table_number }}</p>

          <div class="my-4 inline-block rounded-2xl bg-white p-3 shadow-md ring-1 ring-stone-200">
            <img v-if="qrDataUrl" :src="qrDataUrl" alt="Table QR Code" class="h-52 w-52" />
          </div>

          <p class="text-xs font-bold text-stone-700">Scan to view digital menu & order</p>
          <p class="mt-1 break-all text-[10px] text-stone-400">{{ getTableMenuUrl(qrTable) }}</p>
        </div>

        <div class="no-print mt-5 grid grid-cols-2 gap-2">
          <button
            type="button"
            @click="downloadQr"
            class="inline-flex items-center justify-center gap-1.5 rounded-xl bg-amber-800 px-3 py-2.5 text-xs font-bold text-white hover:bg-amber-900"
          >
            <Download class="h-4 w-4" />
            Download PNG
          </button>
          <button
            type="button"
            @click="printQr"
            class="inline-flex items-center justify-center gap-1.5 rounded-xl border border-stone-200 bg-white px-3 py-2.5 text-xs font-bold text-stone-700 hover:bg-stone-50"
          >
            <Printer class="h-4 w-4" />
            Print Card
          </button>
          <button
            type="button"
            @click="copyUrl"
            class="inline-flex items-center justify-center gap-1.5 rounded-xl border border-stone-200 bg-white px-3 py-2.5 text-xs font-bold text-stone-700 hover:bg-stone-50"
          >
            <Check v-if="copied" class="h-4 w-4 text-emerald-600" />
            <Copy v-else class="h-4 w-4" />
            {{ copied ? 'Copied!' : 'Copy Link' }}
          </button>
          <button
            type="button"
            @click="regenerateQr"
            class="inline-flex items-center justify-center gap-1.5 rounded-xl border border-stone-200 bg-white px-3 py-2.5 text-xs font-bold text-stone-700 hover:bg-stone-50"
          >
            <RefreshCw class="h-4 w-4" />
            Regenerate
          </button>
        </div>
      </div>
    </div>
  </div>
</template>
