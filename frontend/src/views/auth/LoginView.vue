<script setup>
import { ref } from 'vue';
import { useRouter, useRoute } from 'vue-router';
import { Eye, EyeOff, TriangleAlert, LogIn } from 'lucide-vue-next';
import { useAuthStore } from '../../stores/auth.js';
import { ROLE_DASHBOARDS } from '../../utils/constants.js';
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
    const dest = route.query.redirect
      || ROLE_DASHBOARDS[user.role]
      || '/student/dashboard';
    router.push(dest);
  } catch (e) {
    error.value = e.response?.data?.message ?? 'Invalid credentials.';
  } finally {
    busy.value = false;
  }
}
</script>

<template>
  <GuestLayout>
    <form @submit.prevent="submit">
      <h2 style="font-size:1.3rem;font-weight:800;margin-bottom:1.5rem;color:var(--gray-900)">Sign in to your account</h2>

      <div v-if="error" class="alert alert-error" style="margin-bottom:1rem">
        <TriangleAlert :size="16" /> {{ error }}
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
          style="padding-right:2.75rem"
        />
        <button
          type="button"
          class="pw-toggle"
          :aria-label="showPw ? 'Hide password' : 'Show password'"
          @click="showPw = !showPw"
        >
          <EyeOff v-if="showPw" :size="16" />
          <Eye v-else :size="16" />
        </button>
      </div>

      <button type="submit" class="btn btn-primary btn-block" :disabled="busy">
        <span v-if="busy" class="spinner"></span>
        <LogIn v-else :size="16" />
        {{ busy ? 'Signing in…' : 'Sign in' }}
      </button>

      <div style="text-align:center;margin-top:1.25rem;font-size:0.85rem;color:var(--gray-500)">
        No account? <router-link to="/register">Register</router-link>
        &nbsp;·&nbsp;
        <router-link to="/forgot-password">Forgot password?</router-link>
      </div>
    </form>
  </GuestLayout>
</template>

<style scoped>
.pw-toggle {
  position: absolute;
  right: 0.75rem;
  bottom: 0.6rem;
  display: inline-flex;
  align-items: center;
  background: none;
  border: none;
  cursor: pointer;
  color: var(--gray-400);
  padding: 0.25rem;
  border-radius: 6px;
}
.pw-toggle:hover { color: var(--gray-600); }
.pw-toggle svg { display: block; }
</style>
