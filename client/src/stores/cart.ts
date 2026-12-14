import { defineStore } from 'pinia'
import { computed, ref } from 'vue'
import type { DiningTable, MenuItem } from '@/types'

export interface CartEntry {
  menuItem: MenuItem
  quantity: number
  notes: string
}

export const useCartStore = defineStore('cart', () => {
  const items = ref<CartEntry[]>([])
  const selectedTable = ref<DiningTable | null>(null)
  const lastOrderNumber = ref<string | null>(localStorage.getItem('tejiha_last_order'))

  const totalItems = computed(() =>
    items.value.reduce((sum, entry) => sum + entry.quantity, 0),
  )

  const totalAmount = computed(() =>
    items.value.reduce((sum, entry) => sum + entry.menuItem.price * entry.quantity, 0),
  )

  function getQuantity(menuItemId: number): number {
    return items.value.find((entry) => entry.menuItem.id === menuItemId)?.quantity ?? 0
  }

  function addItem(menuItem: MenuItem): void {
    const existing = items.value.find((entry) => entry.menuItem.id === menuItem.id)
    if (existing) {
      existing.quantity += 1
    } else {
      items.value.push({ menuItem, quantity: 1, notes: '' })
    }
  }

  function decrementItem(menuItemId: number): void {
    const idx = items.value.findIndex((entry) => entry.menuItem.id === menuItemId)
    if (idx === -1) return
    const entry = items.value[idx]
    if (!entry) return
    if (entry.quantity > 1) {
      entry.quantity -= 1
    } else {
      items.value.splice(idx, 1)
    }
  }

  function removeItem(menuItemId: number): void {
    items.value = items.value.filter((entry) => entry.menuItem.id !== menuItemId)
  }

  function setTable(table: DiningTable | null): void {
    selectedTable.value = table
  }

  function setLastOrderNumber(orderNumber: string | null): void {
    lastOrderNumber.value = orderNumber
    if (orderNumber) {
      localStorage.setItem('tejiha_last_order', orderNumber)
    } else {
      localStorage.removeItem('tejiha_last_order')
    }
  }

  function clearCart(): void {
    items.value = []
  }

  return {
    items,
    selectedTable,
    lastOrderNumber,
    totalItems,
    totalAmount,
    getQuantity,
    addItem,
    decrementItem,
    removeItem,
    setTable,
    setLastOrderNumber,
    clearCart,
  }
})
