<script setup lang="ts">
import { onMounted, ref } from 'vue'
import { Plus, Pencil, Trash2, X, FolderKanban } from 'lucide-vue-next'
import { apiRequest } from '@/services/api'
import type { Category } from '@/types'

const categories = ref<Category[]>([])
const loading = ref(true)

const modalOpen = ref(false)
const editingCategory = ref<Category | null>(null)
const formName = ref('')
const formDescription = ref('')
const formSortOrder = ref(1)
const formActive = ref(true)
const saving = ref(false)
const formError = ref<string | null>(null)

async function loadCategories() {
  loading.value = true
  try {
    categories.value = await apiRequest<Category[]>('/admin/categories')
  } finally {
    loading.value = false
  }
}

function openCreateModal() {
  editingCategory.value = null
  formName.value = ''
  formDescription.value = ''
  formSortOrder.value = categories.value.length + 1
  formActive.value = true
  formError.value = null
  modalOpen.value = true
}

function openEditModal(category: Category) {
  editingCategory.value = category
  formName.value = category.name
  formDescription.value = category.description || ''
  formSortOrder.value = category.sort_order
  formActive.value = category.is_active
  formError.value = null
  modalOpen.value = true
}

async function saveCategory() {
  saving.value = true
  formError.value = null
  try {
    const payload = {
      name: formName.value.trim(),
      description: formDescription.value.trim() || null,
      sort_order: formSortOrder.value,
      is_active: formActive.value,
    }

    if (editingCategory.value) {
      await apiRequest<Category>(`/admin/categories/${editingCategory.value.id}`, {
        method: 'PUT',
        body: JSON.stringify(payload),
      })
    } else {
      await apiRequest<Category>('/admin/categories', {
        method: 'POST',
        body: JSON.stringify(payload),
      })
    }

    modalOpen.value = false
    await loadCategories()
  } catch (err: any) {
    formError.value = err?.message || 'Failed to save category.'
  } finally {
    saving.value = false
  }
}

async function toggleActive(category: Category) {
  const updated = await apiRequest<Category>(`/admin/categories/${category.id}`, {
    method: 'PUT',
    body: JSON.stringify({
      name: category.name,
      description: category.description,
      sort_order: category.sort_order,
      is_active: !category.is_active,
    }),
  })
  const idx = categories.value.findIndex((c) => c.id === category.id)
  if (idx !== -1) categories.value[idx] = updated
}

async function deleteCategory(category: Category) {
  const count = category.menu_items_count ?? 0
  const msg =
    count > 0
      ? `Delete "${category.name}"? Its ${count} menu item(s) will become uncategorized.`
      : `Delete "${category.name}"?`
  if (!confirm(msg)) return

  await apiRequest(`/admin/categories/${category.id}`, { method: 'DELETE' })
  categories.value = categories.value.filter((c) => c.id !== category.id)
}

onMounted(loadCategories)
</script>

<template>
  <div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-4">
      <div>
        <h1 class="text-2xl font-extrabold text-stone-900">Category Management</h1>
        <p class="text-sm text-stone-500">Organize menu categories, display order, and visibility</p>
      </div>
      <button
        type="button"
        @click="openCreateModal"
        class="inline-flex items-center gap-1.5 rounded-xl bg-amber-800 px-4 py-2 text-xs font-bold text-white shadow-sm hover:bg-amber-900"
      >
        <Plus class="h-4 w-4" />
        Add Category
      </button>
    </div>

    <div v-if="loading" class="space-y-3">
      <div v-for="n in 4" :key="n" class="h-20 animate-pulse rounded-2xl bg-stone-200" />
    </div>

    <div
      v-else-if="categories.length === 0"
      class="rounded-2xl border border-stone-200 bg-white p-12 text-center text-sm text-stone-500"
    >
      No categories yet. Click "Add Category" to create one.
    </div>

    <div v-else class="overflow-hidden rounded-2xl border border-stone-200 bg-white shadow-xs">
      <table class="w-full text-left text-sm">
        <thead class="border-b border-stone-200 bg-stone-50 text-xs font-bold uppercase text-stone-500">
          <tr>
            <th class="px-5 py-3.5">Order</th>
            <th class="px-5 py-3.5">Category</th>
            <th class="px-5 py-3.5">Items</th>
            <th class="px-5 py-3.5">Status</th>
            <th class="px-5 py-3.5 text-right">Actions</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-stone-100">
          <tr v-for="cat in categories" :key="cat.id" class="hover:bg-stone-50/70">
            <td class="px-5 py-4">
              <span class="inline-flex h-7 w-7 items-center justify-center rounded-lg bg-stone-100 text-xs font-bold text-stone-700">
                {{ cat.sort_order }}
              </span>
            </td>
            <td class="px-5 py-4">
              <div class="flex items-center gap-2.5">
                <FolderKanban class="h-4 w-4 shrink-0 text-amber-700" />
                <div>
                  <p class="font-bold text-stone-900">{{ cat.name }}</p>
                  <p v-if="cat.description" class="text-xs text-stone-500">{{ cat.description }}</p>
                </div>
              </div>
            </td>
            <td class="px-5 py-4 text-xs font-semibold text-stone-600">
              {{ cat.menu_items_count ?? 0 }} items
            </td>
            <td class="px-5 py-4">
              <button
                type="button"
                @click="toggleActive(cat)"
                :class="[
                  'rounded-full px-2.5 py-0.5 text-[11px] font-bold transition',
                  cat.is_active
                    ? 'bg-emerald-100 text-emerald-800 hover:bg-emerald-200'
                    : 'bg-stone-200 text-stone-600 hover:bg-stone-300',
                ]"
              >
                {{ cat.is_active ? 'Active' : 'Hidden' }}
              </button>
            </td>
            <td class="px-5 py-4 text-right">
              <div class="inline-flex items-center gap-1">
                <button
                  type="button"
                  @click="openEditModal(cat)"
                  class="rounded-lg p-1.5 text-stone-500 hover:bg-stone-100 hover:text-stone-900"
                  title="Edit category"
                >
                  <Pencil class="h-4 w-4" />
                </button>
                <button
                  type="button"
                  @click="deleteCategory(cat)"
                  class="rounded-lg p-1.5 text-stone-400 hover:bg-red-50 hover:text-red-600"
                  title="Delete category"
                >
                  <Trash2 class="h-4 w-4" />
                </button>
              </div>
            </td>
          </tr>
        </tbody>
      </table>
    </div>

    <!-- Add/Edit Category Modal -->
    <div v-if="modalOpen" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4 backdrop-blur-xs">
      <div class="w-full max-w-md rounded-3xl bg-white p-6 shadow-2xl">
        <div class="mb-4 flex items-center justify-between">
          <h2 class="text-lg font-extrabold text-stone-900">
            {{ editingCategory ? 'Edit Category' : 'Add Category' }}
          </h2>
          <button type="button" @click="modalOpen = false" class="rounded-lg p-1 text-stone-400 hover:bg-stone-100">
            <X class="h-5 w-5" />
          </button>
        </div>

        <form @submit.prevent="saveCategory" class="space-y-4">
          <div>
            <label class="mb-1 block text-xs font-bold text-stone-700">Category Name</label>
            <input
              v-model="formName"
              type="text"
              required
              placeholder="e.g. የፍስክ ምግቦች (Non-Fasting)"
              class="w-full rounded-xl border border-stone-200 px-3.5 py-2 text-sm focus:border-amber-600 focus:outline-none"
            />
          </div>

          <div>
            <label class="mb-1 block text-xs font-bold text-stone-700">Description (optional)</label>
            <textarea
              v-model="formDescription"
              rows="2"
              placeholder="Short description shown on the menu..."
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

          <label class="flex items-center gap-2 text-xs font-semibold text-stone-700">
            <input v-model="formActive" type="checkbox" class="h-4 w-4 rounded accent-amber-700" />
            Visible on public menu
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
              {{ saving ? 'Saving...' : 'Save Category' }}
            </button>
          </div>
        </form>
      </div>
    </div>
  </div>
</template>
