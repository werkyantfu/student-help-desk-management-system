<script setup>
import { onMounted, onUnmounted, ref } from 'vue';
import { useRouter } from 'vue-router';
import { Bell, CheckCheck } from 'lucide-vue-next';
import { useNotificationsStore } from '../stores/notifications.js';
import { formatDateTime } from '../utils/formatDate.js';

const router = useRouter();
const store = useNotificationsStore();
const open = ref(false);
const root = ref(null);

function handleOutside(e) {
  if (root.value && !root.value.contains(e.target)) {
    open.value = false;
  }
}

onMounted(() => {
  store.fetchUnread().catch(() => {});
  document.addEventListener('click', handleOutside);
});

onUnmounted(() => {
  document.removeEventListener('click', handleOutside);
});

async function toggle() {
  open.value = !open.value;
  if (open.value) {
    await store.fetchUnread().catch(() => {});
  }
}

async function openNotification(n) {
  await store.markRead(n.id).catch(() => {});
  open.value = false;
  const code = n.data?.support_request_code ?? n.data?.ticket_code;
  if (code) {
    router.push({ name: 'SupportRequestDetail', params: { code } });
  } else {
    router.push('/notifications');
  }
}

async function markAll() {
  await store.markAllRead().catch(() => {});
}
</script>

<template>
  <div ref="root" class="bell-wrap">
    <button type="button" class="bell-btn" title="Notifications" @click="toggle">
      <Bell :size="19" />
      <span v-if="store.unreadCount > 0" class="bell-dot" aria-label="Unread notifications">
        {{ store.unreadCount > 99 ? '99+' : store.unreadCount }}
      </span>
    </button>

    <transition name="fade">
      <div v-if="open" class="bell-panel card">
        <div class="bell-header">
          <span>Notifications ({{ store.unreadCount }})</span>
          <button
            v-if="store.unreadCount > 0"
            type="button"
            class="mark-all-btn"
            @click="markAll"
          >
            <CheckCheck :size="14" /> Mark all read
          </button>
        </div>

        <div v-if="store.unread.length" class="bell-list">
          <button
            v-for="n in store.unread.slice(0, 6)"
            :key="n.id"
            type="button"
            class="bell-item"
            @click="openNotification(n)"
          >
            <div class="bell-item-title">{{ n.data?.message ?? n.data?.title ?? 'Support request update' }}</div>
            <div class="bell-item-time">
              <span v-if="n.data?.support_request_code || n.data?.ticket_code" class="bell-code">
                {{ n.data.support_request_code ?? n.data.ticket_code }}
              </span>
              {{ formatDateTime(n.created_at) }}
            </div>
          </button>
        </div>
        <div v-else class="bell-empty">You're all caught up!</div>

        <router-link to="/notifications" class="bell-footer-link" @click="open = false">
          View all notifications
        </router-link>
      </div>
    </transition>
  </div>
</template>

<style scoped>
.bell-wrap { position: relative; }
.bell-btn {
  position: relative;
  width: 38px;
  height: 38px;
  background: var(--white);
  border: 1px solid var(--border);
  cursor: pointer;
  border-radius: 50%;
  transition: background 0.15s, border-color 0.15s, color 0.15s;
  color: var(--gray-700);
  display: inline-flex;
  align-items: center;
  justify-content: center;
}
.bell-btn:hover { background: var(--primary-light); border-color: #cfe0fc; color: var(--primary-dark); }
.bell-dot {
  position: absolute;
  top: -3px;
  right: -3px;
  background: var(--danger);
  color: #fff;
  font-size: 0.64rem;
  font-weight: 700;
  border-radius: 9999px;
  min-width: 18px;
  height: 18px;
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 0 4px;
  border: 2px solid var(--white);
}
.bell-panel {
  position: absolute;
  top: calc(100% + 10px);
  right: 0;
  width: 330px;
  padding: 0;
  box-shadow: var(--shadow-lg);
  z-index: 60;
  overflow: hidden;
}
.bell-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: 0.85rem 1rem;
  border-bottom: 1px solid var(--border);
  font-size: 0.85rem;
  font-weight: 700;
  color: var(--gray-900);
}
.mark-all-btn {
  display: inline-flex;
  align-items: center;
  gap: 0.25rem;
  background: none;
  border: none;
  color: var(--primary);
  font-size: 0.75rem;
  font-weight: 600;
  cursor: pointer;
}
.mark-all-btn:hover { text-decoration: underline; }
.bell-list { display: flex; flex-direction: column; max-height: 300px; overflow-y: auto; }
.bell-item {
  width: 100%;
  text-align: left;
  background: transparent;
  border: none;
  border-bottom: 1px solid #f1f5f9;
  padding: 0.75rem 1rem;
  cursor: pointer;
  transition: background 0.12s;
}
.bell-item:hover { background: #f4f8ff; }
.bell-item:last-child { border-bottom: none; }
.bell-item-title { font-size: 0.8rem; font-weight: 600; color: var(--gray-800); line-height: 1.4; }
.bell-item-time { font-size: 0.7rem; color: var(--gray-400); margin-top: 0.25rem; display: flex; align-items: center; gap: 0.4rem; }
.bell-code { font-family: ui-monospace, monospace; font-weight: 700; color: var(--primary-dark); }
.bell-empty { padding: 1.75rem 1rem; text-align: center; font-size: 0.82rem; color: var(--gray-500); }
.bell-footer-link {
  display: block;
  text-align: center;
  padding: 0.65rem 1rem;
  border-top: 1px solid var(--border);
  background: var(--gray-50);
  font-size: 0.78rem;
  font-weight: 600;
  color: var(--navy);
  text-decoration: none;
}
.bell-footer-link:hover { background: var(--gray-100); text-decoration: none; }
</style>
