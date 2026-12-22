import { defineStore } from 'pinia';
import { ref } from 'vue';
import { ticketsApi } from '../api/tickets.js';

export const useTicketsStore = defineStore('tickets', () => {
  const tickets = ref([]);
  const current = ref(null);
  const pagination = ref(null);
  const loading = ref(false);

  async function fetchList(params = {}) {
    loading.value = true;
    try {
      const { data } = await ticketsApi.list(params);
      tickets.value = data.data;
      pagination.value = {
        currentPage: data.current_page,
        lastPage: data.last_page,
        total: data.total,
      };
    } finally {
      loading.value = false;
    }
  }

  async function fetchOne(code) {
    loading.value = true;
    try {
      const { data } = await ticketsApi.get(code);
      current.value = data;
      return data;
    } finally {
      loading.value = false;
    }
  }

  async function create(payload) {
    const { data } = await ticketsApi.create(payload);
    tickets.value.unshift(data);
    return data;
  }

  async function updateStatus(code, status) {
    const { data } = await ticketsApi.updateStatus(code, status);
    if (current.value?.ticket_code === code) current.value = data;
    return data;
  }

  return { tickets, current, pagination, loading, fetchList, fetchOne, create, updateStatus };
});
