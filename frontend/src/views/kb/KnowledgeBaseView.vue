<script setup>
import { ref, onMounted } from 'vue';
import { kbApi } from '../../api/kb.js';
import StaffLayout from '../../layouts/StaffLayout.vue';

const articles = ref([]);
const search   = ref('');
const busy     = ref(false);

onMounted(async () => {
  busy.value = true;
  const r = await kbApi.list().catch(() => ({ data: [] }));
  articles.value = r.data.data ?? r.data;
  busy.value = false;
});

const filtered = () => articles.value.filter(a =>
  !search.value || a.title.toLowerCase().includes(search.value.toLowerCase())
);
</script>

<template>
  <StaffLayout>
    <div class="page-header">
      <h1 class="page-title">📚 Knowledge Base</h1>
      <input v-model="search" class="input" style="max-width:280px" placeholder="🔍 Search articles…" />
    </div>

    <div v-if="busy" class="grid-2">
      <div v-for="i in 4" :key="i" style="height:150px" class="skeleton"></div>
    </div>
    <div v-else-if="filtered().length" class="grid-2">
      <div v-for="a in filtered()" :key="a.id" class="card card-hover">
        <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:0.5rem;margin-bottom:0.75rem">
          <h3>{{ a.title }}</h3>
          <span class="badge badge-blue" style="flex-shrink:0">{{ a.department?.name }}</span>
        </div>
        <p style="font-size:0.85rem;color:var(--gray-600);line-height:1.6;display:-webkit-box;-webkit-line-clamp:3;-webkit-box-orient:vertical;overflow:hidden">{{ a.body }}</p>
        <p style="font-size:0.72rem;color:var(--gray-400);margin-top:0.75rem">By {{ a.author?.full_name }} · {{ new Date(a.updated_at).toLocaleDateString() }}</p>
      </div>
    </div>
    <div v-else class="empty-state card">
      <div class="empty-icon">📚</div>
      <p>No articles found.</p>
    </div>
  </StaffLayout>
</template>
