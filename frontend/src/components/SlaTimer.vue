<script setup>
import { ref, computed, onMounted, onUnmounted } from 'vue';
import { AlertTriangle, Clock } from 'lucide-vue-next';

const props = defineProps({ dueAt: String, isOverdue: Boolean });
const now = ref(Date.now());
let timer;

onMounted(() => {
  timer = setInterval(() => {
    now.value = Date.now();
  }, 60000);
});

onUnmounted(() => clearInterval(timer));

const diff = computed(() => {
  if (!props.dueAt) return null;
  const dueMs = new Date(props.dueAt).getTime();
  if (Number.isNaN(dueMs)) return null;
  const ms = dueMs - now.value;
  const abs = Math.abs(ms);
  return {
    overdue: Boolean(props.isOverdue || ms < 0),
    h: Math.floor(abs / 3600000),
    m: Math.floor((abs % 3600000) / 60000),
  };
});
</script>

<template>
  <span
    v-if="diff"
    class="sla-pill"
    :class="diff.overdue ? 'sla-pill--overdue' : 'sla-pill--ok'"
  >
    <AlertTriangle v-if="diff.overdue" :size="12" />
    <Clock v-else :size="12" />
    {{ diff.overdue ? `Overdue ${diff.h}h ${diff.m}m` : `${diff.h}h ${diff.m}m left` }}
  </span>
  <span v-else class="text-xs text-muted">No SLA set</span>
</template>

<style scoped>
.sla-pill {
  display: inline-flex;
  align-items: center;
  gap: 0.3rem;
  font-size: 0.74rem;
  font-weight: 600;
}
.sla-pill--overdue { color: var(--danger); }
.sla-pill--ok { color: var(--gray-600); }
</style>
