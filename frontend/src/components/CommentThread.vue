<script setup>
import { ref } from 'vue';
import { MessageSquare, Send, Lock } from 'lucide-vue-next';
import { supportRequestsApi } from '../services/supportRequests.service.js';
import { formatDateTime } from '../utils/formatDate.js';
import { getInitials } from '../utils/supportRequestMetrics.js';

const props = defineProps({
  requestCode: { type: String, required: true },
  comments: { type: Array, default: () => [] },
  isStaff: { type: Boolean, default: false },
  disabled: { type: Boolean, default: false },
});

const emit = defineEmits(['refresh']);

const msg = ref('');
const isInternal = ref(false);
const busy = ref(false);
const err = ref('');

async function submit() {
  if (!msg.value.trim() || props.disabled) return;
  busy.value = true;
  err.value = '';
  try {
    await supportRequestsApi.addComment(props.requestCode, {
      message: msg.value.trim(),
      is_internal: props.isStaff ? isInternal.value : false,
    });
    msg.value = '';
    isInternal.value = false;
    emit('refresh');
  } catch (e) {
    err.value = e.response?.data?.errors?.message?.[0]
      ?? e.response?.data?.message
      ?? 'Failed to post comment.';
  } finally {
    busy.value = false;
  }
}
</script>

<template>
  <div>
    <h3 class="thread-heading">
      <MessageSquare :size="16" /> Conversation
      <span class="badge badge-gray" style="margin-left:auto">{{ comments?.length ?? 0 }}</span>
    </h3>

    <div v-if="comments?.length" class="thread-list">
      <div
        v-for="c in comments"
        :key="c.id"
        class="comment-bubble"
        :class="{ 'comment-bubble--internal': c.is_internal }"
      >
        <div
          class="avatar avatar--sm"
          :class="c.is_internal ? 'avatar--amber' : 'avatar--soft'"
        >
          {{ getInitials(c.user?.full_name) }}
        </div>
        <div class="comment-body">
          <div class="comment-meta">
            <span class="comment-author">{{ c.user?.full_name ?? 'User' }}</span>
            <span v-if="c.is_internal" class="badge badge-orange">
              <Lock :size="11" /> Internal note
            </span>
            <span class="comment-time">{{ formatDateTime(c.created_at) }}</span>
          </div>
          <p class="comment-text">{{ c.message }}</p>
        </div>
      </div>
    </div>
    <p v-else class="text-sm text-muted" style="margin-bottom:1rem">No replies yet. Start the conversation below.</p>

    <form v-if="!disabled" class="composer" @submit.prevent="submit">
      <textarea
        v-model="msg"
        class="input composer-input"
        :class="{ 'composer-input--internal': isStaff && isInternal }"
        :placeholder="isStaff && isInternal ? 'Write an internal note (visible only to staff)…' : 'Write a reply…'"
        :disabled="busy"
        rows="3"
        @keydown.ctrl.enter.prevent="submit"
      />
      <div class="composer-actions">
        <label v-if="isStaff" class="internal-toggle">
          <input v-model="isInternal" type="checkbox" />
          <Lock :size="13" />
          <span>Internal note (staff only)</span>
        </label>
        <span v-else class="text-xs text-muted">Press Ctrl+Enter to send</span>

        <button
          type="submit"
          class="btn"
          :class="isStaff && isInternal ? 'btn-secondary' : 'btn-primary'"
          :disabled="busy || !msg.trim()"
        >
          <Send :size="14" />
          {{ busy ? 'Sending…' : isStaff && isInternal ? 'Add note' : 'Send reply' }}
        </button>
      </div>
    </form>
    <p v-else class="text-xs text-muted">This support request is closed; replies are disabled for requesters.</p>

    <p v-if="err" class="field-error" style="margin-top:0.5rem">{{ err }}</p>
  </div>
</template>

<style scoped>
.thread-heading {
  display: flex;
  align-items: center;
  gap: 0.45rem;
  font-weight: 700;
  color: var(--navy);
  margin-bottom: 1rem;
}
.thread-list {
  display: flex;
  flex-direction: column;
  gap: 0.75rem;
  margin-bottom: 1.25rem;
}
.comment-bubble {
  display: flex;
  gap: 0.75rem;
  padding: 0.9rem 1rem;
  border-radius: 10px;
  border: 1px solid var(--border);
  background: var(--gray-50);
}
.comment-bubble--internal {
  background: #fffbeb;
  border-color: #fde68a;
}
.comment-body { flex: 1; min-width: 0; }
.comment-meta {
  display: flex;
  align-items: center;
  flex-wrap: wrap;
  gap: 0.45rem;
  margin-bottom: 0.35rem;
}
.comment-author { font-size: 0.82rem; font-weight: 700; color: var(--navy); }
.comment-time { font-size: 0.72rem; color: var(--gray-400); margin-left: auto; }
.comment-text { font-size: 0.86rem; color: var(--gray-700); white-space: pre-wrap; line-height: 1.6; }
.composer {
  display: flex;
  flex-direction: column;
  gap: 0.65rem;
  padding-top: 0.9rem;
  border-top: 1px solid var(--border);
}
.composer-input { min-height: 84px; }
.composer-input--internal {
  background: #fffbeb;
  border-color: #fcd34d;
}
.composer-actions {
  display: flex;
  align-items: center;
  justify-content: space-between;
  flex-wrap: wrap;
  gap: 0.5rem;
}
.internal-toggle {
  display: inline-flex;
  align-items: center;
  gap: 0.4rem;
  font-size: 0.8rem;
  font-weight: 600;
  color: #b45309;
  cursor: pointer;
}
</style>
