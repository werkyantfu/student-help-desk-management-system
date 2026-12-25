<script setup>
import { ref } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { authApi } from '../../services/auth.service.js';
import GuestLayout from '../../layouts/GuestLayout.vue';

const route  = useRoute();
const router = useRouter();
const form   = ref({ token: route.query.token ?? '', email: route.query.email ?? '', password: '', password_confirmation: '' });
const busy   = ref(false);
const error  = ref('');
const done   = ref(false);

async function submit() {
  busy.value  = true;
  error.value = '';
  try {
    await authApi.resetPassword(form.value);
    done.value = true;
    setTimeout(() => router.push('/login'), 2000);
  } catch (e) {
    error.value = e.response?.data?.message ?? 'Reset failed.';
  } finally {
    busy.value = false;
  }
}
</script>
<template>
  <GuestLayout>
    <div v-if="done" class="card text-center" style="padding:2rem">
      <div class="alert alert-success" style="justify-content:center">Password reset! Redirecting to login…</div>
    </div>
    <form v-else @submit.prevent="submit" style="display:flex;flex-direction:column;gap:1rem">
      <h2 style="font-size:1.3rem;font-weight:800;color:var(--gray-900)">Reset password</h2>
      <div v-if="error" class="alert alert-error">{{ error }}</div>
      <div class="form-group">
        <label class="label">Email</label>
        <input v-model="form.email" type="email" class="input" required />
      </div>
      <div class="form-group">
        <label class="label">New password</label>
        <input v-model="form.password" type="password" class="input" required />
      </div>
      <div class="form-group">
        <label class="label">Confirm password</label>
        <input v-model="form.password_confirmation" type="password" class="input" required />
      </div>
      <button type="submit" class="btn btn-primary btn-block" :disabled="busy">{{ busy ? 'Resetting…' : 'Reset password' }}</button>
    </form>
  </GuestLayout>
</template>
