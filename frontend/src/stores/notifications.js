import { defineStore } from 'pinia';
import { ref, computed } from 'vue';
import { notificationsApi } from '../api/notifications.js';

export const useNotificationsStore = defineStore('notifications', () => {
  const all = ref([]);
  const unread = ref([]);

  const unreadCount = computed(() => unread.value.length);

  async function fetchUnread() {
    const { data } = await notificationsApi.unread();
    unread.value = data;
  }

  async function fetchAll(params = {}) {
    const { data } = await notificationsApi.list(params);
    all.value = data.data ?? data;
  }

  async function markRead(id) {
    await notificationsApi.markRead(id);
    unread.value = unread.value.filter((n) => n.id !== id);
  }

  async function markAllRead() {
    await notificationsApi.markAllRead();
    unread.value = [];
  }

  return { all, unread, unreadCount, fetchUnread, fetchAll, markRead, markAllRead };
});
