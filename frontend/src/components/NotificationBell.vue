<script setup>
import { onMounted } from 'vue';
import { useNotificationsStore } from '../stores/notifications.js';
const store = useNotificationsStore();
onMounted(() => store.fetchUnread().catch(() => {}));
</script>
<template>
  <button class="bell-btn" @click="store.fetchUnread()" title="Notifications">
    🔔
    <span v-if="store.unreadCount > 0" class="bell-count">{{ store.unreadCount > 9 ? '9+' : store.unreadCount }}</span>
  </button>
</template>
<style scoped>
.bell-btn { position:relative; background:none; border:none; cursor:pointer; font-size:1.2rem; padding:0.25rem; border-radius:8px; transition:background 0.15s; }
.bell-btn:hover { background:var(--gray-100); }
.bell-count { position:absolute; top:-4px; right:-4px; background:var(--danger); color:#fff; font-size:0.6rem; font-weight:700; border-radius:9999px; min-width:16px; height:16px; display:flex; align-items:center; justify-content:center; padding:0 3px; }
</style>
