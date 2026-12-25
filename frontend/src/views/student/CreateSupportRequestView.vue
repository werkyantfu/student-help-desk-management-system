<script setup>
import { ref, onMounted, watch, computed } from 'vue';
import { useRouter } from 'vue-router';
import { useSupportRequestsStore } from '../../stores/supportRequests.js';
import { useNotificationsStore } from '../../stores/notifications.js';
import { catalogApi } from '../../services/catalog.service.js';
import AppShell from '../../layouts/AppShell.vue';
import { FilePlus2, ArrowLeft, TriangleAlert, Clock } from 'lucide-vue-next';

const router = useRouter();
const store = useSupportRequestsStore();
const notifications = useNotificationsStore();
const depts = ref([]);
const cats = ref([]);
const form = ref({
  department_id: '',
  category_id: '',
  title: '',
  description: '',
  building_room: '',
  priority: '',
});
const busy = ref(false);
const errors = ref({});

onMounted(async () => {
  try {
    const [d, c] = await Promise.all([catalogApi.departments(), catalogApi.categories()]);
    depts.value = d.data;
    cats.value = c.data;
  } catch {
    errors.value._g = 'Could not load departments and categories from the server.';
  }
});

// Clear category when department changes so a mismatched pair is never submitted.
watch(
  () => form.value.department_id,
  () => {
    const valid = cats.value.some(
      (c) => String(c.id) === String(form.value.category_id) && String(c.department_id) === String(form.value.department_id),
    );
    if (!valid) form.value.category_id = '';
  },
);

const filteredCats = computed(() =>
  cats.value.filter((c) => !form.value.department_id || String(c.department_id) === String(form.value.department_id)),
);

const selectedCat = computed(() =>
  cats.value.find((c) => String(c.id) === String(form.value.category_id)) ?? null,
);

async function submit() {
  busy.value = true;
  errors.value = {};
  try {
    const payload = { ...form.value };
    if (!payload.priority) delete payload.priority;
    const created = await store.create(payload);
    notifications.fetchUnreadCount().catch(() => {});
    router.push({
      name: 'SupportRequestDetail',
      params: { code: created.ticket_code },
      query: { submitted: '1' },
    });
  } catch (e) {
    errors.value = e.response?.data?.errors ?? {};
    if (!Object.keys(errors.value).length) {
      errors.value._g = e.response?.data?.message ?? 'Submission failed.';
    }
  } finally {
    busy.value = false;
  }
}
</script>

<template>
  <AppShell>
    <div class="page-header">
      <h1 class="page-title"><FilePlus2 :size="20" /> New Support Request</h1>
      <router-link to="/my-support-requests" class="btn btn-secondary">
        <ArrowLeft :size="14" /> Back
      </router-link>
    </div>

    <div style="max-width:720px">
      <div class="card">
        <div v-if="errors._g" class="alert alert-error mb-4">
          <TriangleAlert :size="15" /> {{ errors._g }}
        </div>

        <form style="display:flex;flex-direction:column;gap:1.1rem" @submit.prevent="submit">
          <div class="grid-2">
            <div class="form-group">
              <label class="label">Department *</label>
              <select v-model="form.department_id" class="input" required>
                <option value="">Select department…</option>
                <option v-for="d in depts" :key="d.id" :value="d.id">{{ d.name }}</option>
              </select>
              <span v-if="errors.department_id" class="field-error">{{ errors.department_id[0] }}</span>
            </div>
            <div class="form-group">
              <label class="label">Category *</label>
              <select v-model="form.category_id" class="input" required :disabled="!form.department_id">
                <option value="">{{ form.department_id ? 'Select category…' : 'Choose department first' }}</option>
                <option v-for="c in filteredCats" :key="c.id" :value="c.id">{{ c.name }}</option>
              </select>
              <span v-if="errors.category_id" class="field-error">{{ errors.category_id[0] }}</span>
            </div>
          </div>

          <div class="form-group">
            <label class="label">Title *</label>
            <input v-model="form.title" class="input" required maxlength="200" placeholder="Short summary of your support request" />
            <span v-if="errors.title" class="field-error">{{ errors.title[0] }}</span>
          </div>

          <div class="form-group">
            <label class="label">Description *</label>
            <textarea v-model="form.description" class="input" required placeholder="Describe the issue in detail…" style="min-height:120px" />
            <span v-if="errors.description" class="field-error">{{ errors.description[0] }}</span>
          </div>

          <div class="grid-2">
            <div class="form-group">
              <label class="label">Building / Room *</label>
              <input v-model="form.building_room" class="input" required placeholder="e.g. Block B, Room 204" />
              <span v-if="errors.building_room" class="field-error">{{ errors.building_room[0] }}</span>
            </div>
            <div class="form-group">
              <label class="label">Priority <span style="font-weight:400;color:var(--gray-400)">(optional)</span></label>
              <select v-model="form.priority" class="input">
                <option value="">Use category default</option>
                <option value="low">Low</option>
                <option value="medium">Medium</option>
                <option value="high">High</option>
              </select>
              <span v-if="errors.priority" class="field-error">{{ errors.priority[0] }}</span>
            </div>
          </div>

          <div v-if="selectedCat" class="alert alert-info">
            <Clock :size="15" />
            <span>
              Expected SLA: <strong>{{ selectedCat.sla_hours }} hours</strong> · Default priority:
              <strong>{{ selectedCat.default_priority }}</strong>
            </span>
          </div>

          <div style="display:flex;gap:0.75rem;padding-top:0.5rem">
            <button type="submit" class="btn btn-primary" :disabled="busy" style="flex:1">
              <span v-if="busy" class="spinner" />
              {{ busy ? 'Submitting…' : 'Submit Support Request' }}
            </button>
            <router-link to="/my-support-requests" class="btn btn-secondary" style="flex:1;text-align:center">Cancel</router-link>
          </div>
        </form>
      </div>
    </div>
  </AppShell>
</template>
