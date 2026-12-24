<script setup>
import { ref, onMounted } from 'vue';
import { useRouter } from 'vue-router';
import { useTicketsStore } from '../../stores/tickets.js';
import { catalogApi } from '../../api/catalog.js';
import StudentLayout from '../../layouts/StudentLayout.vue';
import { TicketPlus } from 'lucide-vue-next';

const router = useRouter();
const store  = useTicketsStore();
const depts  = ref([]);
const cats   = ref([]);
const form   = ref({ department_id: '', category_id: '', title: '', description: '', building_room: '', priority: '' });
const busy   = ref(false);
const errors = ref({});

onMounted(async () => {
  const [d, c] = await Promise.all([catalogApi.departments(), catalogApi.categories()]);
  depts.value = d.data;
  cats.value  = c.data;
});

const filteredCats = () => cats.value.filter(c => !form.value.department_id || c.department_id == form.value.department_id);

async function submit() {
  busy.value = true; errors.value = {};
  try {
    const payload = { ...form.value };
    if (!payload.priority) delete payload.priority;
    const t = await store.create(payload);
    router.push({ name: 'TicketDetail', params: { code: t.ticket_code } });
  } catch (e) {
    errors.value = e.response?.data?.errors ?? {};
    if (!Object.keys(errors.value).length) errors.value._g = e.response?.data?.message ?? 'Submission failed.';
  } finally { busy.value = false; }
}
</script>

<template>
  <StudentLayout>
    <div class="page-header">
      <h1 class="page-title"><TicketPlus :size="20" style="vertical-align:-3px" /> Submit New Ticket</h1>
      <router-link to="/my-tickets" class="btn btn-secondary">← Back</router-link>
    </div>

    <div style="max-width:680px">
      <div class="card">
        <div v-if="errors._g" class="alert alert-error" style="margin-bottom:1rem">⚠ {{ errors._g }}</div>

        <form @submit.prevent="submit" style="display:flex;flex-direction:column;gap:1.1rem">
          <div class="grid-2">
            <div class="form-group">
              <label class="label">Department *</label>
              <select v-model="form.department_id" class="input" required>
                <option value="">Select department…</option>
                <option v-for="d in depts" :key="d.id" :value="d.id">{{ d.name }}</option>
              </select>
            </div>
            <div class="form-group">
              <label class="label">Category *</label>
              <select v-model="form.category_id" class="input" required>
                <option value="">Select category…</option>
                <option v-for="c in filteredCats()" :key="c.id" :value="c.id">{{ c.name }}</option>
              </select>
            </div>
          </div>

          <div class="form-group">
            <label class="label">Title *</label>
            <input v-model="form.title" class="input" required maxlength="200" placeholder="Short description of the issue" />
            <span v-if="errors.title" class="field-error">{{ errors.title[0] }}</span>
          </div>

          <div class="form-group">
            <label class="label">Description *</label>
            <textarea v-model="form.description" class="input" required placeholder="Describe the problem in detail…" style="min-height:110px" />
          </div>

          <div class="grid-2">
            <div class="form-group">
              <label class="label">Building / Room *</label>
              <input v-model="form.building_room" class="input" required placeholder="e.g. Block B, Room 204" />
            </div>
            <div class="form-group">
              <label class="label">Priority <span style="font-weight:400;color:var(--gray-400)">(optional)</span></label>
              <select v-model="form.priority" class="input">
                <option value="">Use category default</option>
                <option value="low">↓ Low</option>
                <option value="medium">→ Medium</option>
                <option value="high">↑ High</option>
              </select>
            </div>
          </div>

          <div style="display:flex;gap:0.75rem;padding-top:0.5rem">
            <button type="submit" class="btn btn-primary" :disabled="busy" style="flex:1">
              <span v-if="busy" class="spinner"></span>
              {{ busy ? 'Submitting…' : 'Submit Ticket' }}
            </button>
            <router-link to="/my-tickets" class="btn btn-secondary" style="flex:1;text-align:center">Cancel</router-link>
          </div>
        </form>
      </div>
    </div>
  </StudentLayout>
</template>
