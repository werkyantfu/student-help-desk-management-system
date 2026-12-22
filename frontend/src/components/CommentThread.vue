<script setup>
import { ref } from 'vue';
import { ticketsApi } from '../api/tickets.js';
const props = defineProps({ ticketCode: String, comments: Array });
const emit  = defineEmits(['refresh']);
const msg   = ref('');
const busy  = ref(false);
const err   = ref('');
async function submit() {
  if (!msg.value.trim()) return;
  busy.value = true; err.value = '';
  try { await ticketsApi.addComment(props.ticketCode, { message: msg.value.trim() }); msg.value = ''; emit('refresh'); }
  catch { err.value = 'Failed to post comment.'; }
  finally { busy.value = false; }
}
</script>
<template>
  <div>
    <h3 style="font-weight:700;margin-bottom:1rem;color:var(--gray-800)">💬 Comments</h3>
    <div v-if="comments?.length" style="display:flex;flex-direction:column;gap:0.75rem;margin-bottom:1rem">
      <div v-for="c in comments" :key="c.id" style="display:flex;gap:0.75rem">
        <div style="width:36px;height:36px;border-radius:50%;background:var(--primary);color:#fff;display:flex;align-items:center;justify-content:center;font-size:0.8rem;font-weight:700;flex-shrink:0">{{ c.user?.full_name?.charAt(0) ?? '?' }}</div>
        <div style="flex:1;background:var(--gray-50);border:1px solid var(--gray-200);border-radius:10px;padding:0.75rem">
          <div style="display:flex;justify-content:space-between;margin-bottom:0.3rem">
            <span style="font-size:0.82rem;font-weight:600">{{ c.user?.full_name }}</span>
            <span style="font-size:0.72rem;color:var(--gray-400)">{{ new Date(c.created_at).toLocaleString() }}</span>
          </div>
          <p style="font-size:0.875rem;color:var(--gray-700);white-space:pre-wrap">{{ c.message }}</p>
        </div>
      </div>
    </div>
    <p v-else style="font-size:0.85rem;color:var(--gray-400);margin-bottom:1rem">No comments yet.</p>
    <form @submit.prevent="submit" style="display:flex;gap:0.5rem">
      <input v-model="msg" class="input" placeholder="Write a comment…" :disabled="busy" />
      <button type="submit" class="btn btn-primary" :disabled="busy || !msg.trim()">{{ busy ? '…' : 'Send' }}</button>
    </form>
    <p v-if="err" style="font-size:0.8rem;color:var(--danger);margin-top:0.4rem">{{ err }}</p>
  </div>
</template>
