<script setup>
import { ref, computed, onMounted, onUnmounted } from 'vue';
const props = defineProps({ dueAt: String, isOverdue: Boolean });
const now   = ref(Date.now());
let t;
onMounted(()  => { t = setInterval(() => now.value = Date.now(), 60000); });
onUnmounted(() => clearInterval(t));
const diff = computed(() => {
  const ms  = new Date(props.dueAt).getTime() - now.value;
  const abs = Math.abs(ms);
  return { overdue: ms < 0, h: Math.floor(abs / 3600000), m: Math.floor((abs % 3600000) / 60000) };
});
</script>
<template>
  <span :style="{ color: diff.overdue ? 'var(--danger)' : 'var(--gray-500)', fontSize: '0.75rem', fontWeight: diff.overdue ? '700' : '400' }">
    {{ diff.overdue ? `⚠ Overdue ${diff.h}h ${diff.m}m` : `⏱ ${diff.h}h ${diff.m}m left` }}
  </span>
</template>
