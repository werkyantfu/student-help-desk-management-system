<script setup>
import { ref } from 'vue';
import { useRouter } from 'vue-router';
import { useAuthStore } from '../../stores/auth.js';
import { ROLE_DASHBOARDS } from '../../utils/constants.js';
import { TriangleAlert } from 'lucide-vue-next';
import GuestLayout from '../../layouts/GuestLayout.vue';

const router = useRouter();
const auth   = useAuthStore();
const form   = ref({ university_id: '', full_name: '', email: '', password: '', password_confirmation: '' });
const busy   = ref(false);
const errors = ref({});

async function submit() {
  busy.value   = true;
  errors.value = {};
  try {
    const user = await auth.register(form.value);
    router.push(ROLE_DASHBOARDS[user.role] ?? '/student/dashboard');
  } catch (e) {
    errors.value = e.response?.data?.errors ?? {};
    if (!Object.keys(errors.value).length)
      errors.value._general = !e.response
        ? 'Cannot reach the server. Is the backend running on port 8000?'
        : e.response.data?.message ?? 'Registration failed.';
  } finally { busy.value = false; }
}
</script>

<template>
  <GuestLayout>
    <form @submit.prevent="submit">
      <h2 style="font-size:1.3rem;font-weight:800;margin-bottom:0.35rem">Create account</h2>
      <p style="font-size:0.8rem;color:var(--gray-500);margin-bottom:1.25rem">
        Student (Service Requester) self-registration only. Staff accounts are created by a System Administrator.
      </p>

      <div v-if="errors._general" class="alert alert-error" style="margin-bottom:1rem"><TriangleAlert :size="15" /> {{ errors._general }}</div>

      <div class="form-group" style="margin-bottom:0.9rem">
        <label class="label">University ID</label>
        <input v-model="form.university_id" class="input" required placeholder="ETS0001/15" />
        <span v-if="errors.university_id" class="field-error">{{ errors.university_id[0] }}</span>
      </div>
      <div class="form-group" style="margin-bottom:0.9rem">
        <label class="label">Full name</label>
        <input v-model="form.full_name" class="input" required />
        <span v-if="errors.full_name" class="field-error">{{ errors.full_name[0] }}</span>
      </div>
      <div class="form-group" style="margin-bottom:0.9rem">
        <label class="label">Email</label>
        <input v-model="form.email" type="email" class="input" required />
        <span v-if="errors.email" class="field-error">{{ errors.email[0] }}</span>
      </div>
      <div class="form-group" style="margin-bottom:0.9rem">
        <label class="label">Password</label>
        <input v-model="form.password" type="password" class="input" required />
        <span v-if="errors.password" class="field-error">{{ errors.password[0] }}</span>
      </div>
      <div class="form-group" style="margin-bottom:1.5rem">
        <label class="label">Confirm password</label>
        <input v-model="form.password_confirmation" type="password" class="input" required />
      </div>

      <button type="submit" class="btn btn-primary btn-block" :disabled="busy">
        <span v-if="busy" class="spinner"></span>
        {{ busy ? 'Creating account…' : 'Create account' }}
      </button>

      <p style="text-align:center;margin-top:1rem;font-size:0.85rem;color:var(--gray-500)">
        Already have an account? <router-link to="/login">Sign in</router-link>
      </p>
    </form>
  </GuestLayout>
</template>
