<script setup>
import AppShell from '../../layouts/AppShell.vue';
import SupportRequestBrowser from '../../components/SupportRequestBrowser.vue';
import { FileText } from 'lucide-vue-next';
</script>

<template>
  <AppShell>
    <SupportRequestBrowser
      title="All Support Requests"
      :icon="FileText"
      :show-department-filter="true"
      empty-message="No support requests found."
    />
  </AppShell>
</template>
<style scoped>
.admin-requests-view {
  min-width: 0;
  display: flex;
  flex-direction: column;
  gap: 1rem;
}

.admin-requests-view :deep(.page-header) {
  margin-bottom: 1.25rem;
}

.admin-requests-view :deep(.table-wrap) {
  width: 100%;
  overflow-x: auto;
}
</style>
