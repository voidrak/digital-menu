import { defineStore } from 'pinia'
import { ref } from 'vue'
import { apiRequest } from '@/services/api'

export interface CafeSettings {
  cafe_name: string
  cafe_subtitle: string | null
  primary_color: string
  accent_color: string
  currency: string
}

export const useCafeStore = defineStore('cafe', () => {
  const cafeName = ref('Rak Cafe')
  const cafeSubtitle = ref('Cafe & Breakfast House')
  const primaryColor = ref('#b45309')
  const accentColor = ref('#78350f')
  const currency = ref('ETB')
  const loaded = ref(false)

  function applyTheme(settings: Partial<CafeSettings>) {
    if (settings.cafe_name) {
      cafeName.value = settings.cafe_name
      document.title = `${settings.cafe_name} | Digital Menu`
    }
    if (settings.cafe_subtitle !== undefined) {
      cafeSubtitle.value = settings.cafe_subtitle || ''
    }
    if (settings.primary_color) {
      primaryColor.value = settings.primary_color
      document.documentElement.style.setProperty('--brand-primary', settings.primary_color)
    }
    if (settings.accent_color) {
      accentColor.value = settings.accent_color
      document.documentElement.style.setProperty('--brand-accent', settings.accent_color)
    }
    if (settings.currency) {
      currency.value = settings.currency
    }
  }

  async function fetchSettings(): Promise<void> {
    try {
      const data = await apiRequest<CafeSettings>('/settings')
      applyTheme(data)
    } catch {
      // keep defaults
    } finally {
      loaded.value = true
    }
  }

  async function updateSettings(payload: CafeSettings): Promise<string> {
    const res = await apiRequest<{ message: string; settings: CafeSettings }>('/admin/cafe-settings', {
      method: 'PUT',
      body: JSON.stringify(payload),
    })
    applyTheme(res.settings)
    return res.message
  }

  return {
    cafeName,
    cafeSubtitle,
    primaryColor,
    accentColor,
    currency,
    loaded,
    applyTheme,
    fetchSettings,
    updateSettings,
  }
})
