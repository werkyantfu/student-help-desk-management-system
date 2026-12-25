<script setup>
defineProps({ status: { type: String, required: true } });

const cls = {
  open: 'badge badge-blue',
  assigned: 'badge badge-sky',
  in_progress: 'badge badge-purple',
  pending_user: 'badge badge-orange',
  resolved: 'badge badge-green',
  closed: 'badge badge-gray',
  reopened: 'badge badge-red',
};
const labels = {
  open: 'Open',
  assigned: 'Assigned',
  in_progress: 'In Progress',
  pending_user: 'Pending',
  resolved: 'Resolved',
  closed: 'Closed',
  reopened: 'Reopened',
};
</script>

<template>
  <span :class="cls[status] ?? 'badge badge-gray'">
    {{ labels[status] ?? status }}
  </span>
</template>
