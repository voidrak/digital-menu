<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'
import { Plus, Pencil, Trash2, Search, X, Upload, UtensilsCrossed } from 'lucide-vue-next'
import { apiRequest } from '@/services/api'
import type { Category, MenuItem } from '@/types'

const items = ref<MenuItem[]>([])
const categories = ref<Category[]>([])
const loading = ref(true)
const selectedCategoryId = ref<number | 'all'>('all')
const searchQuery = ref('')

// Item Modal
const itemModalOpen = ref(false)
const editingItem = ref<MenuItem | null>(null)
const formTitle = ref('')
const formDescription = ref('')
const formPrice = ref('')
const formCategoryId = ref<number | null>(null)
const formAvailable = ref(true)
const formImageFile = ref<File | null>(null)
const formImagePreview = ref<string | null>(null)
const removeImage = ref(false)
const savingItem = ref(false)
const itemError = ref<string | null>(null)

// Category Modal
const catModalOpen = ref(false)
const newCatName = ref('')
const newCatDescription = ref('')
const savingCat = ref(false)

const filteredItems = computed(() => {
  const q = searchQuery.value.trim().toLowerCase()
  return items.value.filter((item) => {
    const matchCat =
      selectedCategoryId.value === 'all' || item.category_id === selectedCategoryId.value
    const matchSearch =
      !q ||
      item.title.toLowerCase().includes(q) ||
      (item.description || '').toLowerCase().includes(q)
    return matchCat && matchSearch
  })
})

async function loadMenu() {
  loading.value = true
  try {
    const [itemsRes, catsRes] = await Promise.all([
      apiRequest<MenuItem[]>('/admin/menu-items'),
      apiRequest<Category[]>('/admin/categories'),
    ])
    items.value = itemsRes
    categories.value = catsRes
  } finally {
    loading.value = false
  }
}

function openCreateModal() {
  editingItem.value = null
  formTitle.value = ''
  formDescription.value = ''
  formPrice.value = ''
  formCategoryId.value = categories.value[0]?.id ?? null
  formAvailable.value = true
  formImageFile.value = null
  formImagePreview.value = null
  removeImage.value = false
  itemError.value = null
  itemModalOpen.value = true
}

function openEditModal(item: MenuItem) {
  editingItem.value = item
  formTitle.value = item.title
  formDescription.value = item.description || ''
  formPrice.value = String(item.price)
  formCategoryId.value = item.category_id
  formAvailable.value = item.is_available
  formImageFile.value = null
  formImagePreview.value = item.image_url
  removeImage.value = false
  itemError.value = null
  itemModalOpen.value = true
}

function onFileChange(e: Event) {
  const target = e.target as HTMLInputElement
  const file = target.files?.[0] || null
  formImageFile.value = file
  removeImage.value = false
  if (file) {
    formImagePreview.value = URL.createObjectURL(file)
  }
}

function clearImage() {
  formImageFile.value = null
  formImagePreview.value = null
  removeImage.value = true
}

async function saveItem() {
  savingItem.value = true
  itemError.value = null

  try {
    const fd = new FormData()
    fd.append('title', formTitle.value.trim())
    fd.append('description', formDescription.value.trim())
    fd.append('price', formPrice.value)
    if (formCategoryId.value !== null) {
      fd.append('category_id', String(formCategoryId.value))
    }
    fd.append('is_available', formAvailable.value ? '1' : '0')
    if (formImageFile.value) {
      fd.append('image', formImageFile.value)
    }
    if (removeImage.value) {
      fd.append('remove_image', '1')
    }

    if (editingItem.value) {
      await apiRequest<MenuItem>(`/admin/menu-items/${editingItem.value.id}`, {
        method: 'POST',
        body: fd,
        isFormData: true,
      })
    } else {
      await apiRequest<MenuItem>('/admin/menu-items', {
        method: 'POST',
        body: fd,
        isFormData: true,
      })
    }

    itemModalOpen.value = false
    await loadMenu()
  } catch (err: any) {
    itemError.value = err?.message || 'Failed to save menu item.'
  } finally {
    savingItem.value = false
  }
}

async function toggleAvailability(item: MenuItem) {
  const fd = new FormData()
  fd.append('title', item.title)
  fd.append('price', String(item.price))
  if (item.category_id) fd.append('category_id', String(item.category_id))
  fd.append('is_available', item.is_available ? '0' : '1')

  await apiRequest(`/admin/menu-items/${item.id}`, {
    method: 'POST',
    body: fd,
    isFormData: true,
  })
  item.is_available = !item.is_available
}

async function deleteItem(item: MenuItem) {
  if (!confirm(`Delete "${item.title}"?`)) return
  await apiRequest(`/admin/menu-items/${item.id}`, { method: 'DELETE' })
  items.value = items.value.filter((i) => i.id !== item.id)
}

async function createCategory() {
  if (!newCatName.value.trim()) return
  savingCat.value = true
  try {
    await apiRequest('/admin/categories', {
      method: 'POST',
      body: JSON.stringify({
        name: newCatName.value.trim(),
        description: newCatDescription.value.trim() || null,
      }),
    })
    newCatName.value = ''
    newCatDescription.value = ''
    catModalOpen.value = false
    await loadMenu()
  } finally {
    savingCat.value = false
  }
}

onMounted(loadMenu)
</script>

<template>
  <div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-4">
      <div>
        <h1 class="text-2xl font-extrabold text-stone-900">Menu Management</h1>
        <p class="text-sm text-stone-500">Manage dishes, drinks, images, prices, and descriptions</p>
      </div>
      <div class="flex items-center gap-2">
        <button
          type="button"
          @click="catModalOpen = true"
          class="rounded-xl border border-stone-200 bg-white px-4 py-2 text-xs font-bold text-stone-700 hover:bg-stone-50"
        >
          + New Category
        </button>
        <button
          type="button"
          @click="openCreateModal"
          class="inline-flex items-center gap-1.5 rounded-xl bg-amber-800 px-4 py-2 text-xs font-bold text-white shadow-sm hover:bg-amber-900"
        >
          <Plus class="h-4 w-4" />
          Add Menu Item
        </button>
      </div>
    </div>

    <!-- Filters -->
    <div class="flex flex-col gap-3 rounded-2xl border border-stone-200 bg-white p-4 sm:flex-row sm:items-center sm:justify-between">
      <div class="flex flex-wrap gap-1.5">
        <button
          type="button"
          @click="selectedCategoryId = 'all'"
          :class="[
            'rounded-xl px-3.5 py-1.5 text-xs font-bold transition',
            selectedCategoryId === 'all'
              ? 'bg-amber-800 text-white'
              : 'bg-stone-100 text-stone-600 hover:bg-stone-200',
          ]"
        >
          All ({{ items.length }})
        </button>
        <button
          v-for="cat in categories"
          :key="cat.id"
          type="button"
          @click="selectedCategoryId = cat.id"
          :class="[
            'rounded-xl px-3.5 py-1.5 text-xs font-bold transition',
            selectedCategoryId === cat.id
              ? 'bg-amber-800 text-white'
              : 'bg-stone-100 text-stone-600 hover:bg-stone-200',
          ]"
        >
          {{ cat.name }}
        </button>
      </div>

      <div class="relative w-full sm:w-64">
        <Search class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-stone-400" />
        <input
          v-model="searchQuery"
          type="text"
          placeholder="Search menu items..."
          class="w-full rounded-xl border border-stone-200 bg-stone-50 py-2 pl-9 pr-3 text-xs focus:border-amber-600 focus:bg-white focus:outline-none"
        />
      </div>
    </div>

    <!-- Items Grid -->
    <div v-if="loading" class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
      <div v-for="n in 6" :key="n" class="h-52 animate-pulse rounded-2xl bg-stone-200" />
    </div>

    <div v-else class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
      <div
        v-for="item in filteredItems"
        :key="item.id"
        class="flex flex-col overflow-hidden rounded-2xl border border-stone-200 bg-white shadow-xs"
      >
        <div class="relative h-36 bg-amber-50">
          <img
            v-if="item.image_url"
            :src="item.image_url"
            :alt="item.title"
            class="h-full w-full object-cover"
          />
          <div v-else class="flex h-full w-full items-center justify-center text-amber-300">
            <UtensilsCrossed class="h-8 w-8" />
          </div>
          <span class="absolute right-2.5 top-2.5 rounded-full bg-stone-900/80 px-2.5 py-0.5 text-xs font-bold text-white">
            {{ item.price }} ETB
          </span>
        </div>

        <div class="flex flex-1 flex-col justify-between p-4">
          <div>
            <p class="text-[11px] font-semibold text-amber-700">{{ item.category?.name || 'Uncategorized' }}</p>
            <h3 class="mt-0.5 text-sm font-bold text-stone-900">{{ item.title }}</h3>
            <p class="mt-1 line-clamp-2 text-xs text-stone-500">{{ item.description || 'No description' }}</p>
          </div>

          <div class="mt-4 flex items-center justify-between border-t border-stone-100 pt-3">
            <button
              type="button"
              @click="toggleAvailability(item)"
              :class="[
                'rounded-full px-2.5 py-0.5 text-[11px] font-bold',
                item.is_available
                  ? 'bg-emerald-100 text-emerald-800'
                  : 'bg-stone-200 text-stone-600',
              ]"
            >
              {{ item.is_available ? 'Available' : 'Unavailable' }}
            </button>

            <div class="flex items-center gap-1">
              <button
                type="button"
                @click="openEditModal(item)"
                class="rounded-lg p-1.5 text-stone-500 hover:bg-stone-100 hover:text-stone-900"
                title="Edit"
              >
                <Pencil class="h-4 w-4" />
              </button>
              <button
                type="button"
                @click="deleteItem(item)"
                class="rounded-lg p-1.5 text-stone-400 hover:bg-red-50 hover:text-red-600"
                title="Delete"
              >
                <Trash2 class="h-4 w-4" />
              </button>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Add/Edit Menu Item Modal -->
    <div v-if="itemModalOpen" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4 backdrop-blur-xs">
      <div class="max-h-[90vh] w-full max-w-lg overflow-y-auto rounded-3xl bg-white p-6 shadow-2xl">
        <div class="mb-4 flex items-center justify-between">
          <h2 class="text-lg font-extrabold text-stone-900">
            {{ editingItem ? 'Edit Menu Item' : 'Add Menu Item' }}
          </h2>
          <button type="button" @click="itemModalOpen = false" class="rounded-lg p-1 text-stone-400 hover:bg-stone-100">
            <X class="h-5 w-5" />
          </button>
        </div>

        <form @submit.prevent="saveItem" class="space-y-4">
          <div>
            <label class="mb-1 block text-xs font-bold text-stone-700">Title</label>
            <input
              v-model="formTitle"
              type="text"
              required
              placeholder="e.g. ጥብስ (Tibs)"
              class="w-full rounded-xl border border-stone-200 px-3.5 py-2 text-sm focus:border-amber-600 focus:outline-none"
            />
          </div>

          <div class="grid grid-cols-2 gap-3">
            <div>
              <label class="mb-1 block text-xs font-bold text-stone-700">Price (ETB)</label>
              <input
                v-model="formPrice"
                type="number"
                step="0.01"
                min="0"
                required
                placeholder="450"
                class="w-full rounded-xl border border-stone-200 px-3.5 py-2 text-sm focus:border-amber-600 focus:outline-none"
              />
            </div>

            <div>
              <label class="mb-1 block text-xs font-bold text-stone-700">Category</label>
              <select
                v-model="formCategoryId"
                class="w-full rounded-xl border border-stone-200 px-3 py-2 text-sm focus:border-amber-600 focus:outline-none"
              >
                <option :value="null">Uncategorized</option>
                <option v-for="c in categories" :key="c.id" :value="c.id">{{ c.name }}</option>
              </select>
            </div>
          </div>

          <div>
            <label class="mb-1 block text-xs font-bold text-stone-700">Description</label>
            <textarea
              v-model="formDescription"
              rows="3"
              placeholder="Describe ingredients, portion, or preparation..."
              class="w-full rounded-xl border border-stone-200 px-3.5 py-2 text-sm focus:border-amber-600 focus:outline-none"
            />
          </div>

          <div>
            <label class="mb-1 block text-xs font-bold text-stone-700">Dish Image</label>
            <div v-if="formImagePreview" class="relative mb-2 h-36 w-full overflow-hidden rounded-xl border border-stone-200">
              <img :src="formImagePreview" class="h-full w-full object-cover" />
              <button
                type="button"
                @click="clearImage"
                class="absolute right-2 top-2 rounded-full bg-black/70 px-2.5 py-1 text-[11px] font-bold text-white"
              >
                Remove
              </button>
            </div>
            <label class="flex cursor-pointer items-center justify-center gap-2 rounded-xl border-2 border-dashed border-stone-200 bg-stone-50 px-4 py-3 text-xs font-semibold text-stone-600 hover:border-amber-500 hover:bg-amber-50/40">
              <Upload class="h-4 w-4" />
              <span>{{ formImageFile ? formImageFile.name : 'Upload JPG, PNG or WebP (max 5MB)' }}</span>
              <input type="file" accept="image/*" class="hidden" @change="onFileChange" />
            </label>
          </div>

          <label class="flex items-center gap-2 text-xs font-semibold text-stone-700">
            <input v-model="formAvailable" type="checkbox" class="h-4 w-4 rounded accent-amber-700" />
            Available on public menu
          </label>

          <div v-if="itemError" class="rounded-xl bg-red-50 p-3 text-xs text-red-700">{{ itemError }}</div>

          <div class="flex justify-end gap-2 pt-2">
            <button
              type="button"
              @click="itemModalOpen = false"
              class="rounded-xl border border-stone-200 px-4 py-2 text-xs font-bold text-stone-600"
            >
              Cancel
            </button>
            <button
              type="submit"
              :disabled="savingItem"
              class="rounded-xl bg-amber-800 px-5 py-2 text-xs font-bold text-white hover:bg-amber-900 disabled:opacity-50"
            >
              {{ savingItem ? 'Saving...' : 'Save Item' }}
            </button>
          </div>
        </form>
      </div>
    </div>

    <!-- New Category Modal -->
    <div v-if="catModalOpen" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4 backdrop-blur-xs">
      <div class="w-full max-w-md rounded-3xl bg-white p-6 shadow-2xl">
        <div class="mb-4 flex items-center justify-between">
          <h2 class="text-lg font-extrabold text-stone-900">New Category</h2>
          <button type="button" @click="catModalOpen = false" class="rounded-lg p-1 text-stone-400 hover:bg-stone-100">
            <X class="h-5 w-5" />
          </button>
        </div>
        <form @submit.prevent="createCategory" class="space-y-4">
          <div>
            <label class="mb-1 block text-xs font-bold text-stone-700">Category Name</label>
            <input
              v-model="newCatName"
              type="text"
              required
              placeholder="e.g. Desserts"
              class="w-full rounded-xl border border-stone-200 px-3.5 py-2 text-sm focus:border-amber-600 focus:outline-none"
            />
          </div>
          <div>
            <label class="mb-1 block text-xs font-bold text-stone-700">Description (optional)</label>
            <input
              v-model="newCatDescription"
              type="text"
              class="w-full rounded-xl border border-stone-200 px-3.5 py-2 text-sm focus:border-amber-600 focus:outline-none"
            />
          </div>
          <div class="flex justify-end gap-2">
            <button type="button" @click="catModalOpen = false" class="rounded-xl border border-stone-200 px-4 py-2 text-xs font-bold text-stone-600">
              Cancel
            </button>
            <button type="submit" :disabled="savingCat" class="rounded-xl bg-amber-800 px-5 py-2 text-xs font-bold text-white">
              {{ savingCat ? 'Creating...' : 'Create' }}
            </button>
          </div>
        </form>
      </div>
    </div>
  </div>
</template>
