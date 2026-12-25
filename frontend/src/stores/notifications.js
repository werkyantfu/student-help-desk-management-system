import { defineStore } from 'pinia';
import { ref } from 'vue';
import { notificationsApi } from '../services/notifications.service.js';

export const useNotificationsStore = defineStore('notifications', () => {
  const all = ref([]);
  const unread = ref([]);
  const unreadCount = ref(0);
  let pollTimer = null;

  async function fetchUnreadCount() {
    const { data } = await notificationsApi.unreadCount();
    unreadCount.value = Number(data?.count ?? 0);
    return unreadCount.value;
  }

  async function fetchUnread() {
    const [listRes, countRes] = await Promise.all([
      notificationsApi.unread(),
      notificationsApi.unreadCount(),
    ]);
    unread.value = Array.isArray(listRes.data) ? listRes.data : [];
    unreadCount.value = Number(countRes.data?.count ?? unread.value.length);
  }

  async function fetchAll(params = {}) {
    const { data } = await notificationsApi.list(params);
    all.value = data.data ?? data;
    return data;
  }

  async function markRead(id) {
    await notificationsApi.markRead(id);
    const existed = unread.value.some((n) => n.id === id);
    unread.value = unread.value.filter((n) => n.id !== id);
    if (existed && unreadCount.value > 0) {
      unreadCount.value -= 1;
    } else {
      await fetchUnreadCount().catch(() => {});
    }
  }

  async function markAllRead() {
    await notificationsApi.markAllRead();
    unread.value = [];
    unreadCount.value = 0;
  }

  function startPolling(intervalMs = 30000) {
    stopPolling();
    pollTimer = setInterval(() => {
      if (localStorage.getItem('token')) {
        fetchUnreadCount().catch(() => {});
      }
    }, intervalMs);
  }

  function stopPolling() {
    if (pollTimer !== null) {
      clearInterval(pollTimer);
      pollTimer = null;
    }
  }

  return {
    all,
    unread,
    unreadCount,
    fetchUnreadCount,
    fetchUnread,
    fetchAll,
    markRead,
    markAllRead,
    startPolling,
    stopPolling,
  };
});
