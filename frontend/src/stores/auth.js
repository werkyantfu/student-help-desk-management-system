import { defineStore } from 'pinia';
import { ref, computed } from 'vue';
import { authApi } from '../services/auth.service.js';

export const useAuthStore = defineStore('auth', () => {
  const user = ref(JSON.parse(localStorage.getItem('user') || 'null'));
  const token = ref(localStorage.getItem('token') || null);

  const isAuthenticated = computed(() => token.value !== null);
  const role = computed(() => user.value?.role ?? null);

  function persist(userData, tokenValue) {
    user.value = userData;
    token.value = tokenValue;
    localStorage.setItem('user', JSON.stringify(userData));
    localStorage.setItem('token', tokenValue);
  }

  function clear() {
    user.value = null;
    token.value = null;
    localStorage.removeItem('user');
    localStorage.removeItem('token');
  }

  async function login(credentials) {
    const { data } = await authApi.login(credentials);
    persist(data.user, data.token);
    return data.user;
  }

  async function register(payload) {
    const { data } = await authApi.register(payload);
    persist(data.user, data.token);
    return data.user;
  }

  async function refreshMe() {
    if (!token.value) return null;
    try {
      const { data } = await authApi.me();
      persist(data.user, token.value);
      return data.user;
    } catch {
      return null;
    }
  }

  async function logout() {
    try {
      await authApi.logout();
    } finally {
      clear();
    }
  }

  return { user, token, isAuthenticated, role, login, register, refreshMe, logout };
});
