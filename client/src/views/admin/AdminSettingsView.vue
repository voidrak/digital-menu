<script setup lang="ts">
import { onMounted, ref } from 'vue'
import { Phone, Lock, User, CheckCircle2, Palette, Store, Eye, EyeOff } from 'lucide-vue-next'
import { useAuthStore } from '@/stores/auth'
import { useCafeStore } from '@/stores/cafe'

const auth = useAuthStore()
const cafeStore = useCafeStore()

const colorPresets = [
  { name: 'Warm Amber', primary: '#b45309', accent: '#78350f' },
  { name: 'Espresso', primary: '#6f4e37', accent: '#3e2723' },
  { name: 'Emerald', primary: '#047857', accent: '#064e3b' },
  { name: 'Crimson', primary: '#be123c', accent: '#881337' },
  { name: 'Royal Indigo', primary: '#4338ca', accent: '#312e81' },
  { name: 'Charcoal Slate', primary: '#334155', accent: '#0f172a' },
]

// Cafe branding form
const cafeName = ref('Rak Cafe')
const cafeSubtitle = ref('')
const primaryColor = ref('#b45309')
const accentColor = ref('#78350f')
const currency = ref('ETB')
const savingBranding = ref(false)
const brandingSuccess = ref<string | null>(null)
const brandingError = ref<string | null>(null)

// Profile & Phone form
const name = ref('')
const phone = ref('')
const savingProfile = ref(false)
const profileSuccess = ref<string | null>(null)
const profileError = ref<string | null>(null)

// Password form
const currentPassword = ref('')
const newPassword = ref('')
const confirmPassword = ref('')
const showCurrentPassword = ref(false)
const showNewPassword = ref(false)
const showConfirmPassword = ref(false)
const savingPassword = ref(false)
const passwordSuccess = ref<string | null>(null)
const passwordError = ref<string | null>(null)

onMounted(async () => {
  await Promise.all([
    !auth.user ? auth.fetchMe() : Promise.resolve(),
    cafeStore.fetchSettings(),
  ])

  cafeName.value = cafeStore.cafeName
  cafeSubtitle.value = cafeStore.cafeSubtitle
  primaryColor.value = cafeStore.primaryColor
  accentColor.value = cafeStore.accentColor
  currency.value = cafeStore.currency

  name.value = auth.user?.name || ''
  phone.value = auth.user?.phone || ''
})

function selectPreset(preset: { primary: string; accent: string }) {
  primaryColor.value = preset.primary
  accentColor.value = preset.accent
}

async function handleBrandingUpdate() {
  savingBranding.value = true
  brandingSuccess.value = null
  brandingError.value = null
  try {
    brandingSuccess.value = await cafeStore.updateSettings({
      cafe_name: cafeName.value.trim(),
      cafe_subtitle: cafeSubtitle.value.trim() || null,
      primary_color: primaryColor.value,
      accent_color: accentColor.value,
      currency: currency.value.trim() || 'ETB',
    })
  } catch (err: any) {
    brandingError.value = err?.message || 'Could not update cafe branding.'
  } finally {
    savingBranding.value = false
  }
}

async function handleProfileUpdate() {
  savingProfile.value = true
  profileSuccess.value = null
  profileError.value = null
  try {
    profileSuccess.value = await auth.updateProfile(name.value, phone.value)
  } catch (err: any) {
    profileError.value = err?.message || 'Could not update profile.'
  } finally {
    savingProfile.value = false
  }
}

async function handlePasswordUpdate() {
  savingPassword.value = true
  passwordSuccess.value = null
  passwordError.value = null
  try {
    passwordSuccess.value = await auth.updatePassword(
      currentPassword.value,
      newPassword.value,
      confirmPassword.value,
    )
    currentPassword.value = ''
    newPassword.value = ''
    confirmPassword.value = ''
  } catch (err: any) {
    passwordError.value = err?.message || 'Could not change password.'
  } finally {
    savingPassword.value = false
  }
}
</script>

<template>
  <div class="mx-auto max-w-3xl space-y-6">
    <div>
      <h1 class="text-2xl font-extrabold text-stone-900">Admin Settings & Branding</h1>
      <p class="text-sm text-stone-500">Customize restaurant name, theme color, admin phone, and password</p>
    </div>

    <!-- Cafe Branding & Theme Color -->
    <form
      @submit.prevent="handleBrandingUpdate"
      class="rounded-2xl border border-stone-200 bg-white p-6 shadow-xs space-y-5"
    >
      <div class="flex items-center gap-2 border-b border-stone-100 pb-3">
        <Store class="h-5 w-5 text-brand" />
        <div>
          <h2 class="text-base font-bold text-stone-900">Restaurant Name & Theme Color</h2>
          <p class="text-xs text-stone-500">Applies across the customer digital menu, QR table cards, and admin portal</p>
        </div>
      </div>

      <div class="grid gap-4 sm:grid-cols-3">
        <div class="sm:col-span-2">
          <label class="mb-1 block text-xs font-bold text-stone-700">Restaurant / Cafe Name</label>
          <input
            v-model="cafeName"
            type="text"
            required
            placeholder="Rak Cafe"
            class="w-full rounded-xl border border-stone-200 px-3.5 py-2 text-sm font-semibold focus:border-amber-600 focus:outline-none"
          />
        </div>

        <div>
          <label class="mb-1 block text-xs font-bold text-stone-700">Currency</label>
          <input
            v-model="currency"
            type="text"
            required
            maxlength="10"
            placeholder="ETB"
            class="w-full rounded-xl border border-stone-200 px-3.5 py-2 text-sm font-semibold uppercase focus:border-amber-600 focus:outline-none"
          />
        </div>
      </div>

      <div>
        <label class="mb-1 block text-xs font-bold text-stone-700">Subtitle / Tagline (optional)</label>
        <input
          v-model="cafeSubtitle"
          type="text"
          placeholder="Cafe & Breakfast House"
          class="w-full rounded-xl border border-stone-200 px-3.5 py-2 text-sm focus:border-amber-600 focus:outline-none"
        />
      </div>

      <div class="space-y-3">
        <label class="flex items-center gap-1.5 text-xs font-bold text-stone-700">
          <Palette class="h-4 w-4 text-brand" />
          Theme Color Presets
        </label>
        <div class="flex flex-wrap gap-2">
          <button
            v-for="preset in colorPresets"
            :key="preset.name"
            type="button"
            @click="selectPreset(preset)"
            :class="[
              'inline-flex items-center gap-2 rounded-xl border px-3 py-1.5 text-xs font-bold transition',
              primaryColor.toLowerCase() === preset.primary.toLowerCase()
                ? 'border-stone-900 bg-stone-100 text-stone-900'
                : 'border-stone-200 text-stone-600 hover:bg-stone-50',
            ]"
          >
            <span
              class="h-4 w-4 rounded-full ring-1 ring-black/10"
              :style="{ background: `linear-gradient(135deg, ${preset.accent}, ${preset.primary})` }"
            />
            {{ preset.name }}
          </button>
        </div>

        <div class="grid gap-4 pt-2 sm:grid-cols-2">
          <div class="flex items-center justify-between rounded-xl border border-stone-200 px-3.5 py-2">
            <div>
              <p class="text-xs font-bold text-stone-700">Primary Color</p>
              <p class="font-mono text-[11px] text-stone-500">{{ primaryColor }}</p>
            </div>
            <input v-model="primaryColor" type="color" class="h-9 w-12 cursor-pointer rounded border-0 bg-transparent" />
          </div>

          <div class="flex items-center justify-between rounded-xl border border-stone-200 px-3.5 py-2">
            <div>
              <p class="text-xs font-bold text-stone-700">Header Gradient Accent</p>
              <p class="font-mono text-[11px] text-stone-500">{{ accentColor }}</p>
            </div>
            <input v-model="accentColor" type="color" class="h-9 w-12 cursor-pointer rounded border-0 bg-transparent" />
          </div>
        </div>

        <!-- Live Banner Preview -->
        <div
          class="rounded-2xl p-4 text-white shadow-sm"
          :style="{ background: `linear-gradient(135deg, ${accentColor} 0%, ${primaryColor} 100%)` }"
        >
          <p class="text-[10px] font-semibold uppercase tracking-wider opacity-80">Live Header Preview</p>
          <p class="text-lg font-extrabold">{{ cafeName || 'Rak Cafe' }}</p>
          <p v-if="cafeSubtitle" class="text-xs opacity-90">{{ cafeSubtitle }}</p>
        </div>
      </div>

      <div v-if="brandingSuccess" class="flex items-center gap-2 rounded-xl bg-emerald-50 p-3 text-xs font-semibold text-emerald-800">
        <CheckCircle2 class="h-4 w-4" />
        {{ brandingSuccess }}
      </div>
      <div v-if="brandingError" class="rounded-xl bg-red-50 p-3 text-xs font-semibold text-red-700">
        {{ brandingError }}
      </div>

      <div class="flex justify-end">
        <button
          type="submit"
          :disabled="savingBranding"
          class="bg-brand rounded-xl px-5 py-2.5 text-xs font-bold text-white shadow-sm transition hover:opacity-90 disabled:opacity-50"
        >
          {{ savingBranding ? 'Saving...' : 'Save Branding & Theme' }}
        </button>
      </div>
    </form>

    <!-- Profile & Phone Number -->
    <form
      @submit.prevent="handleProfileUpdate"
      class="rounded-2xl border border-stone-200 bg-white p-6 shadow-xs space-y-4"
    >
      <div class="flex items-center gap-2 border-b border-stone-100 pb-3">
        <Phone class="h-5 w-5 text-brand" />
        <div>
          <h2 class="text-base font-bold text-stone-900">Admin Profile & Phone Number</h2>
          <p class="text-xs text-stone-500">Your phone number can be used to log in to the admin portal</p>
        </div>
      </div>

      <div class="grid gap-4 sm:grid-cols-2">
        <div>
          <label class="mb-1 block text-xs font-bold text-stone-700">Admin Name</label>
          <div class="relative">
            <User class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-stone-400" />
            <input
              v-model="name"
              type="text"
              required
              class="w-full rounded-xl border border-stone-200 py-2 pl-9 pr-3 text-sm focus:border-amber-600 focus:outline-none"
            />
          </div>
        </div>

        <div>
          <label class="mb-1 block text-xs font-bold text-stone-700">Phone Number</label>
          <div class="relative">
            <Phone class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-stone-400" />
            <input
              v-model="phone"
              type="tel"
              required
              placeholder="0911746063"
              class="w-full rounded-xl border border-stone-200 py-2 pl-9 pr-3 text-sm focus:border-amber-600 focus:outline-none"
            />
          </div>
        </div>
      </div>

      <div v-if="profileSuccess" class="flex items-center gap-2 rounded-xl bg-emerald-50 p-3 text-xs font-semibold text-emerald-800">
        <CheckCircle2 class="h-4 w-4" />
        {{ profileSuccess }}
      </div>
      <div v-if="profileError" class="rounded-xl bg-red-50 p-3 text-xs font-semibold text-red-700">
        {{ profileError }}
      </div>

      <div class="flex justify-end">
        <button
          type="submit"
          :disabled="savingProfile"
          class="bg-brand rounded-xl px-5 py-2.5 text-xs font-bold text-white transition hover:opacity-90 disabled:opacity-50"
        >
          {{ savingProfile ? 'Saving...' : 'Save Profile & Phone' }}
        </button>
      </div>
    </form>

    <!-- Change Password -->
    <form
      @submit.prevent="handlePasswordUpdate"
      class="rounded-2xl border border-stone-200 bg-white p-6 shadow-xs space-y-4"
    >
      <div class="flex items-center gap-2 border-b border-stone-100 pb-3">
        <Lock class="h-5 w-5 text-brand" />
        <div>
          <h2 class="text-base font-bold text-stone-900">Change Password</h2>
          <p class="text-xs text-stone-500">Choose a strong password of at least 6 characters</p>
        </div>
      </div>

      <div>
        <label class="mb-1 block text-xs font-bold text-stone-700">Current Password</label>
        <div class="relative">
          <input
            v-model="currentPassword"
            :type="showCurrentPassword ? 'text' : 'password'"
            required
            class="w-full rounded-xl border border-stone-200 py-2 pl-3.5 pr-10 text-sm focus:border-amber-600 focus:outline-none"
          />
          <button
            type="button"
            @click="showCurrentPassword = !showCurrentPassword"
            class="absolute right-3 top-1/2 -translate-y-1/2 text-stone-400 hover:text-stone-600"
            :aria-label="showCurrentPassword ? 'Hide password' : 'Show password'"
          >
            <EyeOff v-if="showCurrentPassword" class="h-4 w-4" />
            <Eye v-else class="h-4 w-4" />
          </button>
        </div>
      </div>

      <div class="grid gap-4 sm:grid-cols-2">
        <div>
          <label class="mb-1 block text-xs font-bold text-stone-700">New Password</label>
          <div class="relative">
            <input
              v-model="newPassword"
              :type="showNewPassword ? 'text' : 'password'"
              required
              minlength="6"
              class="w-full rounded-xl border border-stone-200 py-2 pl-3.5 pr-10 text-sm focus:border-amber-600 focus:outline-none"
            />
            <button
              type="button"
              @click="showNewPassword = !showNewPassword"
              class="absolute right-3 top-1/2 -translate-y-1/2 text-stone-400 hover:text-stone-600"
              :aria-label="showNewPassword ? 'Hide password' : 'Show password'"
            >
              <EyeOff v-if="showNewPassword" class="h-4 w-4" />
              <Eye v-else class="h-4 w-4" />
            </button>
          </div>
        </div>

        <div>
          <label class="mb-1 block text-xs font-bold text-stone-700">Confirm New Password</label>
          <div class="relative">
            <input
              v-model="confirmPassword"
              :type="showConfirmPassword ? 'text' : 'password'"
              required
              minlength="6"
              class="w-full rounded-xl border border-stone-200 py-2 pl-3.5 pr-10 text-sm focus:border-amber-600 focus:outline-none"
            />
            <button
              type="button"
              @click="showConfirmPassword = !showConfirmPassword"
              class="absolute right-3 top-1/2 -translate-y-1/2 text-stone-400 hover:text-stone-600"
              :aria-label="showConfirmPassword ? 'Hide password' : 'Show password'"
            >
              <EyeOff v-if="showConfirmPassword" class="h-4 w-4" />
              <Eye v-else class="h-4 w-4" />
            </button>
          </div>
        </div>
      </div>

      <div v-if="passwordSuccess" class="flex items-center gap-2 rounded-xl bg-emerald-50 p-3 text-xs font-semibold text-emerald-800">
        <CheckCircle2 class="h-4 w-4" />
        {{ passwordSuccess }}
      </div>
      <div v-if="passwordError" class="rounded-xl bg-red-50 p-3 text-xs font-semibold text-red-700">
        {{ passwordError }}
      </div>

      <div class="flex justify-end">
        <button
          type="submit"
          :disabled="savingPassword"
          class="rounded-xl bg-stone-900 px-5 py-2.5 text-xs font-bold text-white hover:bg-stone-800 disabled:opacity-50"
        >
          {{ savingPassword ? 'Updating...' : 'Update Password' }}
        </button>
      </div>
    </form>
  </div>
</template>
