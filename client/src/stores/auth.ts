import { defineStore } from 'pinia'
import { computed, ref } from 'vue'
import { apiRequest, getStoredToken, setStoredToken } from '@/services/api'
import type { AdminUser } from '@/types'

export const useAuthStore = defineStore('auth', () => {
  const user = ref<AdminUser | null>(null)
  const token = ref<string | null>(getStoredToken())
  const initialized = ref(false)

  const isAuthenticated = computed(() => Boolean(token.value))

  async function login(identifier: string, password: string): Promise<void> {
    const res = await apiRequest<{ token: string; user: AdminUser }>('/auth/login', {
      method: 'POST',
      body: JSON.stringify({ identifier, password }),
    })
    token.value = res.token
    user.value = res.user
    setStoredToken(res.token)
    initialized.value = true
  }

  async function fetchMe(): Promise<void> {
    if (!token.value) {
      user.value = null
      initialized.value = true
      return
    }
    try {
      user.value = await apiRequest<AdminUser>('/auth/me')
    } catch {
      token.value = null
      user.value = null
      setStoredToken(null)
    } finally {
      initialized.value = true
    }
  }

  async function logout(): Promise<void> {
    try {
      if (token.value) {
        await apiRequest('/auth/logout', { method: 'POST' })
      }
    } catch {
      // ignore logout error
    } finally {
      token.value = null
      user.value = null
      setStoredToken(null)
    }
  }

  async function updateProfile(name: string, phone: string): Promise<string> {
    const res = await apiRequest<{ message: string; user: AdminUser }>('/auth/profile', {
      method: 'PUT',
      body: JSON.stringify({ name, phone }),
    })
    user.value = res.user
    return res.message
  }

  async function updatePassword(
    current_password: string,
    password: string,
    password_confirmation: string,
  ): Promise<string> {
    const res = await apiRequest<{ message: string }>('/auth/password', {
      method: 'PUT',
      body: JSON.stringify({ current_password, password, password_confirmation }),
    })
    return res.message
  }

  return {
    user,
    token,
    initialized,
    isAuthenticated,
    login,
    fetchMe,
    logout,
    updateProfile,
    updatePassword,
  }
})
