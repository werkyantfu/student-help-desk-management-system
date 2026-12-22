<script setup>
import { ref } from 'vue';
import { authApi } from '../../api/auth.js';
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
    <div v-if="done" class="text-center space-y-3">
      <p class="text-green-700 font-medium">Reset link sent!</p>
      <p class="text-sm text-gray-500">Check your email for a password reset link.</p>
      <router-link to="/login" class="text-blue-700 hover:underline text-sm">Back to login</router-link>
    </div>
    <form v-else @submit.prevent="submit" class="space-y-4">
      <h2 class="text-xl font-bold text-gray-800">Forgot password</h2>
      <p class="text-sm text-gray-500">Enter your email and we'll send a reset link.</p>
      <div v-if="error" class="bg-red-50 border border-red-200 text-red-700 text-sm rounded-lg px-4 py-3">{{ error }}</div>
      <div>
        <label class="label">Email</label>
        <input v-model="email" type="email" class="input" required />
      </div>
      <button type="submit" class="btn-primary w-full" :disabled="busy">{{ busy ? 'Sending…' : 'Send reset link' }}</button>
      <p class="text-sm text-center"><router-link to="/login" class="text-blue-700 hover:underline">Back to login</router-link></p>
    </form>
  </GuestLayout>
</template>
