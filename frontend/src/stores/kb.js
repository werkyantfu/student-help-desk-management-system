import { defineStore } from 'pinia';
import { ref } from 'vue';
import { kbApi } from '../api/kb.js';

export const useKbStore = defineStore('kb', () => {
  const articles = ref([]);
  const current  = ref(null);
  const loading  = ref(false);

  async function fetchList(params = {}) {
    loading.value = true;
    try {
      const { data } = await kbApi.list(params);
      articles.value = data.data ?? data;
    } finally {
      loading.value = false;
    }
  }

  async function fetchOne(id) {
    loading.value = true;
    try {
      const { data } = await kbApi.get(id);
      current.value = data;
      return data;
    } finally {
      loading.value = false;
    }
  }

  return { articles, current, loading, fetchList, fetchOne };
});
