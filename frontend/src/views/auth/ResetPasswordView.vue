<script setup>
import { ref } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { authApi } from '../../api/auth.js';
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
    <div v-if="done" class="text-center space-y-2">
      <p class="text-green-700 font-medium">Password reset! Redirecting to login…</p>
    </div>
    <form v-else @submit.prevent="submit" class="space-y-4">
      <h2 class="text-xl font-bold text-gray-800">Reset password</h2>
      <div v-if="error" class="bg-red-50 border border-red-200 text-red-700 text-sm rounded-lg px-4 py-3">{{ error }}</div>
      <div>
        <label class="label">Email</label>
        <input v-model="form.email" type="email" class="input" required />
      </div>
      <div>
        <label class="label">New password</label>
        <input v-model="form.password" type="password" class="input" required />
      </div>
      <div>
        <label class="label">Confirm password</label>
        <input v-model="form.password_confirmation" type="password" class="input" required />
      </div>
      <button type="submit" class="btn-primary w-full" :disabled="busy">{{ busy ? 'Resetting…' : 'Reset password' }}</button>
    </form>
  </GuestLayout>
</template>
