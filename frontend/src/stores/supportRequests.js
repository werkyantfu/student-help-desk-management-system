import { defineStore } from 'pinia';
import { ref } from 'vue';
import { supportRequestsApi } from '../services/supportRequests.service.js';

export const useSupportRequestsStore = defineStore('supportRequests', () => {
  const supportRequests = ref([]);
  const current = ref(null);
  const pagination = ref(null);
  const stats = ref(null);
  const loading = ref(false);

  async function fetchList(params = {}) {
    loading.value = true;
    try {
      const { data } = await supportRequestsApi.list(params);
      const list = Array.isArray(data) ? data : (data.data ?? []);
      supportRequests.value = list;
      pagination.value = Array.isArray(data)
        ? null
        : {
            currentPage: data.current_page ?? data.meta?.current_page ?? 1,
            lastPage: data.last_page ?? data.meta?.last_page ?? 1,
            total: data.total ?? data.meta?.total ?? list.length,
          };
    } finally {
      loading.value = false;
    }
  }

  async function fetchStats() {
    const { data } = await supportRequestsApi.stats();
    stats.value = data;
    return data;
  }

  async function fetchOne(code) {
    loading.value = true;
    if (current.value?.ticket_code !== code) {
      current.value = null;
    }
    try {
      const { data } = await supportRequestsApi.get(code);
      current.value = data;
      return data;
    } finally {
      loading.value = false;
    }
  }

  async function create(payload) {
    const { data } = await supportRequestsApi.create(payload);
    supportRequests.value.unshift(data);
    return data;
  }

  async function updateStatus(code, status) {
    const { data } = await supportRequestsApi.updateStatus(code, status);
    if (current.value?.ticket_code === code) current.value = data;
    const idx = supportRequests.value.findIndex((r) => r.ticket_code === code);
    if (idx !== -1) supportRequests.value[idx] = data;
    return data;
  }

  return {
    supportRequests,
    current,
    pagination,
    stats,
    loading,
    fetchList,
    fetchStats,
    fetchOne,
    create,
    updateStatus,
  };
});
