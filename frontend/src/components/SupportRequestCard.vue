<script setup>
import { useRouter } from 'vue-router';
import StatusBadge from './StatusBadge.vue';
import PriorityBadge from './PriorityBadge.vue';
import SlaTimer from './SlaTimer.vue';
import { formatDate } from '../utils/formatDate.js';

const props = defineProps({
  supportRequest: { type: Object, required: true },
});
const router = useRouter();
</script>

<template>
  <div
    class="card card-hover request-card"
    @click="router.push({ name: 'SupportRequestDetail', params: { code: props.supportRequest.ticket_code } })"
  >
    <div class="request-top">
      <div class="request-left">
        <code class="request-code">{{ supportRequest.ticket_code }}</code>
        <h3 class="request-title">{{ supportRequest.title }}</h3>
        <p class="request-meta">{{ supportRequest.department?.name }} › {{ supportRequest.category?.name }}</p>
      </div>
      <div class="request-badges">
        <StatusBadge :status="supportRequest.status" />
        <PriorityBadge :priority="supportRequest.priority" />
      </div>
    </div>
    <div class="request-footer">
      <SlaTimer v-if="supportRequest.due_at" :due-at="supportRequest.due_at" :is-overdue="supportRequest.is_overdue" />
      <span v-else class="text-xs text-muted">No SLA set</span>
      <span class="request-date">{{ formatDate(supportRequest.created_at) }}</span>
    </div>
  </div>
</template>

<style scoped>
.request-card {
  cursor: pointer;
  padding: 1.15rem 1.25rem;
}
.request-top {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 0.75rem;
}
.request-left { flex: 1; min-width: 0; }
.request-code {
  display: inline-block;
  font-size: 0.72rem;
  font-weight: 600;
  color: var(--primary-dark);
  background: var(--primary-light);
  padding: 0.12rem 0.5rem;
  border-radius: 6px;
}
.request-title {
  font-size: 0.94rem;
  font-weight: 700;
  color: var(--gray-900);
  margin: 0.4rem 0 0.18rem;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}
.request-meta {
  font-size: 0.78rem;
  color: var(--gray-500);
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}
.request-badges {
  display: flex;
  flex-direction: column;
  gap: 0.35rem;
  align-items: flex-end;
  flex-shrink: 0;
}
.request-footer {
  display: flex;
  align-items: center;
  justify-content: space-between;
  margin-top: 0.9rem;
  padding-top: 0.75rem;
  border-top: 1px solid #f0f4f8;
}
.request-date {
  font-size: 0.73rem;
  color: var(--gray-400);
  font-weight: 500;
}
</style>
