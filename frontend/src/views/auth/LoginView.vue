<script setup>
import { ref } from 'vue';
import { useRouter, useRoute } from 'vue-router';
import { useAuthStore } from '../../stores/auth.js';
import GuestLayout from '../../layouts/GuestLayout.vue';

const router = useRouter();
const route  = useRoute();
const auth   = useAuthStore();
const form   = ref({ login: '', password: '' });
const busy   = ref(false);
const error  = ref('');
const showPw = ref(false);

async function submit() {
  busy.value  = true;
  error.value = '';
  try {
    const user = await auth.login(form.value);
    const dest = route.query.redirect || roleDash(user.role);
    router.push(dest);
  } catch (e) {
    error.value = e.response?.data?.message ?? 'Invalid email or password.';
  } finally {
    busy.value = false;
  }
}

function roleDash(role) {
  return { student: '/my-tickets', technician: '/queue', supervisor: '/board', admin: '/admin/users' }[role] ?? '/my-tickets';
}
</script>

<template>
  <GuestLayout>
    <form @submit.prevent="submit">
      <h2 style="font-size:1.3rem;font-weight:800;margin-bottom:1.5rem;color:var(--gray-900)">Sign in to your account</h2>

      <div v-if="error" class="alert alert-error" style="margin-bottom:1rem">
        ⚠ {{ error }}
      </div>

      <div class="form-group" style="margin-bottom:1rem">
        <label class="label">Email or university ID</label>
        <input v-model="form.login" type="text" class="input" required placeholder="you@kiot.edu.et or STU-0001" autocomplete="username" />
      </div>

      <div class="form-group" style="margin-bottom:1.5rem;position:relative">
        <label class="label">Password</label>
        <input
          v-model="form.password"
          :type="showPw ? 'text' : 'password'"
          class="input"
          required
          placeholder="••••••••"
          autocomplete="current-password"
          style="padding-right:3rem"
        />
        <button
          type="button"
          @click="showPw = !showPw"
          style="position:absolute;right:0.75rem;bottom:0.55rem;background:none;border:none;cursor:pointer;color:var(--gray-400);font-size:0.9rem"
        >{{ showPw ? '🙈' : '👁' }}</button>
      </div>

      <button type="submit" class="btn btn-primary btn-block" :disabled="busy">
        <span v-if="busy" class="spinner"></span>
        {{ busy ? 'Signing in…' : 'Sign in' }}
      </button>

      <div style="text-align:center;margin-top:1.25rem;font-size:0.85rem;color:var(--gray-500)">
        No account? <router-link to="/register">Register</router-link>
        &nbsp;·&nbsp;
        <router-link to="/forgot-password">Forgot password?</router-link>
      </div>

      <!-- Demo accounts hint -->
      <div style="margin-top:1.5rem;padding:0.75rem;background:var(--gray-50);border-radius:8px;border:1px solid var(--gray-200)">
        <p style="font-size:0.72rem;font-weight:700;color:var(--gray-500);text-transform:uppercase;letter-spacing:0.05em;margin-bottom:0.5rem">Demo accounts</p>
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:0.3rem;font-size:0.75rem;color:var(--gray-600)">
          <span>👤 student@kiot.edu.et</span><span style="color:var(--gray-400)">Student@1234</span>
          <span>🔧 tech@kiot.edu.et</span><span style="color:var(--gray-400)">Tech@1234</span>
          <span>📊 supervisor@kiot.edu.et</span><span style="color:var(--gray-400)">Sup@1234</span>
          <span>⚙️ admin@kiot.edu.et</span><span style="color:var(--gray-400)">Admin@1234</span>
        </div>
      </div>
    </form>
  </GuestLayout>
</template>
