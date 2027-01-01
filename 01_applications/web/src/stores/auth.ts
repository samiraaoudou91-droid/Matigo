import { defineStore } from 'pinia'
import { ref } from 'vue'

export interface AuthUser {
  id: number | string
  name: string
  email: string
}

export const useAuthStore = defineStore('auth', () => {
  const user = ref<AuthUser | null>(null)
  const isAuthenticated = ref(false)

  function setUser(value: AuthUser | null): void {
    user.value = value
    isAuthenticated.value = value !== null
  }

  function clear(): void {
    setUser(null)
  }

  return { user, isAuthenticated, setUser, clear }
})
