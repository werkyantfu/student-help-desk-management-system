<script setup>
import {
  CircleDot, UserCheck, RefreshCw, PauseCircle, CircleCheck, CircleSlash, RotateCcw,
} from 'lucide-vue-next';

defineProps({ status: { type: String, required: true } });

const cls = {
  open: 'badge badge-blue', assigned: 'badge badge-purple',
  in_progress: 'badge badge-yellow', pending_user: 'badge badge-orange',
  resolved: 'badge badge-green', closed: 'badge badge-gray', reopened: 'badge badge-red',
};
const labels = {
  open: 'Open', assigned: 'Assigned', in_progress: 'In Progress',
  pending_user: 'Pending', resolved: 'Resolved', closed: 'Closed', reopened: 'Reopened',
};
const icons = {
  open: CircleDot, assigned: UserCheck, in_progress: RefreshCw,
  pending_user: PauseCircle, resolved: CircleCheck, closed: CircleSlash, reopened: RotateCcw,
};
</script>
<template>
  <span :class="cls[status] ?? 'badge badge-gray'">
    <component :is="icons[status] ?? CircleDot" :size="12" />
    {{ labels[status] ?? status }}
  </span>
</template>
