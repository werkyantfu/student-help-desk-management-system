<script setup>
import { ArrowDown, ArrowRight, ArrowUp } from 'lucide-vue-next';

defineProps({ priority: { type: String, required: true } });

const cls    = { low: 'badge badge-gray', medium: 'badge badge-blue', high: 'badge badge-red' };
const labels = { low: 'Low', medium: 'Medium', high: 'High' };
const icons  = { low: ArrowDown, medium: ArrowRight, high: ArrowUp };
</script>
<template>
  <span :class="cls[priority] ?? 'badge badge-gray'">
    <component :is="icons[priority] ?? ArrowRight" :size="12" />
    {{ labels[priority] ?? priority }}
  </span>
</template>
