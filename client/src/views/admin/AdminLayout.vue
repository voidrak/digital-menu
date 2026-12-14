<script setup lang="ts">
import { ref } from 'vue'
import { useRouter } from 'vue-router'
import {
  ClipboardList,
  UtensilsCrossed,
  QrCode,
  Settings,
  LogOut,
  ExternalLink,
  Menu,
  X,
  FolderKanban,
  Landmark,
} from 'lucide-vue-next'
import { useAuthStore } from '@/stores/auth'
import { useCafeStore } from '@/stores/cafe'

const auth = useAuthStore()
const cafeStore = useCafeStore()
const router = useRouter()
const mobileOpen = ref(false)

const navItems = [
  { name: 'Orders', to: '/admin/orders', icon: ClipboardList },
  { name: 'Menu Management', to: '/admin/menu', icon: UtensilsCrossed },
  { name: 'Categories', to: '/admin/categories', icon: FolderKanban },
  { name: 'Tables & QR Codes', to: '/admin/tables', icon: QrCode },
  { name: 'Accounts & Banks', to: '/admin/accounts', icon: Landmark },
  { name: 'Settings & Security', to: '/admin/settings', icon: Settings },
]

async function handleLogout() {
  await auth.logout()
  router.push('/admin/login')
}
</script>

<template>
  <div class="flex min-h-screen bg-stone-100">
    <!-- Desktop Sidebar -->
    <aside class="no-print hidden w-64 shrink-0 flex-col border-r border-stone-200 bg-white lg:flex">
      <div class="flex items-center gap-3 border-b border-stone-200 px-5 py-4">
        <div class="bg-brand flex h-10 w-10 items-center justify-center rounded-xl text-white">
          <UtensilsCrossed class="h-5 w-5" />
        </div>
        <div>
          <p class="text-sm font-extrabold text-stone-900">{{ cafeStore.cafeName }}</p>
          <p class="text-[11px] text-stone-500">{{ auth.user?.phone || auth.user?.email }}</p>
        </div>
      </div>

      <nav class="flex-1 space-y-1 p-3">
        <router-link
          v-for="item in navItems"
          :key="item.to"
          :to="item.to"
          active-class="bg-amber-50 text-amber-900 ring-1 ring-amber-200"
          class="flex items-center gap-3 rounded-xl px-3.5 py-2.5 text-sm font-semibold text-stone-600 transition hover:bg-stone-50 hover:text-stone-900"
        >
          <component :is="item.icon" class="h-4 w-4" />
          {{ item.name }}
        </router-link>
      </nav>

      <div class="space-y-2 border-t border-stone-200 p-3">
        <router-link
          to="/"
          target="_blank"
          class="flex items-center justify-between rounded-xl px-3.5 py-2 text-xs font-semibold text-stone-600 hover:bg-stone-50"
        >
          <span>View Public Menu</span>
          <ExternalLink class="h-3.5 w-3.5" />
        </router-link>
        <button
          type="button"
          @click="handleLogout"
          class="flex w-full items-center gap-2 rounded-xl px-3.5 py-2 text-xs font-semibold text-red-600 hover:bg-red-50"
        >
          <LogOut class="h-4 w-4" />
          Sign Out
        </button>
      </div>
    </aside>

    <!-- Mobile Header & Drawer -->
    <div class="flex flex-1 flex-col">
      <header class="no-print flex items-center justify-between border-b border-stone-200 bg-white px-4 py-3 lg:hidden">
        <div class="flex items-center gap-2.5">
          <div class="bg-brand flex h-8 w-8 items-center justify-center rounded-lg text-white">
            <UtensilsCrossed class="h-4 w-4" />
          </div>
          <span class="text-sm font-extrabold text-stone-900">{{ cafeStore.cafeName }} Admin</span>
        </div>
        <button
          type="button"
          @click="mobileOpen = !mobileOpen"
          class="rounded-lg p-1.5 text-stone-600 hover:bg-stone-100"
        >
          <X v-if="mobileOpen" class="h-5 w-5" />
          <Menu v-else class="h-5 w-5" />
        </button>
      </header>

      <div v-if="mobileOpen" class="no-print border-b border-stone-200 bg-white p-3 lg:hidden">
        <nav class="space-y-1">
          <router-link
            v-for="item in navItems"
            :key="item.to"
            :to="item.to"
            @click="mobileOpen = false"
            active-class="bg-amber-50 text-amber-900"
            class="flex items-center gap-3 rounded-xl px-3 py-2 text-sm font-semibold text-stone-600"
          >
            <component :is="item.icon" class="h-4 w-4" />
            {{ item.name }}
          </router-link>
          <button
            type="button"
            @click="handleLogout"
            class="flex w-full items-center gap-3 rounded-xl px-3 py-2 text-sm font-semibold text-red-600"
          >
            <LogOut class="h-4 w-4" />
            Sign Out
          </button>
        </nav>
      </div>

      <main class="flex-1 p-4 sm:p-6 lg:p-8">
        <router-view />
      </main>
    </div>
  </div>
</template>
