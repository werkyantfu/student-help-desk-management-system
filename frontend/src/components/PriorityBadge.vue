<script setup>
defineProps({ priority: { type: String, required: true } });

const cls = {
  low: 'badge badge-green',
  medium: 'badge badge-orange',
  high: 'badge badge-red',
};
const labels = { low: 'Low', medium: 'Medium', high: 'High' };
</script>

<template>
  <span :class="cls[priority] ?? 'badge badge-gray'">
    {{ labels[priority] ?? priority }}
  </span>
</template>
