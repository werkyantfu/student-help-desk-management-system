<script setup>
import { ref } from 'vue';
import { authApi } from '../../services/auth.service.js';
import GuestLayout from '../../layouts/GuestLayout.vue';

const email = ref('');
const busy  = ref(false);
const done  = ref(false);
const error = ref('');

async function submit() {
  busy.value  = true;
  error.value = '';
  try {
    await authApi.forgotPassword(email.value);
    done.value = true;
  } catch {
    error.value = 'Something went wrong. Please try again.';
  } finally {
    busy.value = false;
  }
}
</script>
<template>
  <GuestLayout>
    <div v-if="done" class="card text-center" style="padding:2rem">
      <div class="alert alert-success" style="justify-content:center">Reset link sent!</div>
      <p class="text-sm" style="color:var(--gray-500);margin-top:0.75rem">Check your email for a password reset link.</p>
      <router-link to="/login" class="btn btn-secondary" style="margin-top:1rem">Back to login</router-link>
    </div>
    <form v-else @submit.prevent="submit" style="display:flex;flex-direction:column;gap:1rem">
      <h2 style="font-size:1.3rem;font-weight:800;color:var(--gray-900)">Forgot password</h2>
      <p class="text-sm" style="color:var(--gray-500)">Enter your email and we'll send a reset link.</p>
      <div v-if="error" class="alert alert-error">{{ error }}</div>
      <div class="form-group">
        <label class="label">Email</label>
        <input v-model="email" type="email" class="input" required />
      </div>
      <button type="submit" class="btn btn-primary btn-block" :disabled="busy">{{ busy ? 'Sending…' : 'Send reset link' }}</button>
      <p class="text-sm text-center"><router-link to="/login">Back to login</router-link></p>
    </form>
  </GuestLayout>
</template>
