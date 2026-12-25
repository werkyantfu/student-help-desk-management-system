<script setup>
import AppShell from '../../layouts/AppShell.vue';
import SupportRequestBrowser from '../../components/SupportRequestBrowser.vue';
import { FileText, FilePlus2 } from 'lucide-vue-next';
</script>

<template>
  <AppShell>
    <SupportRequestBrowser
      title="My Support Requests"
      :icon="FileText"
      empty-message="No support requests match your filters."
      cta-label="New Support Request"
      cta-to="/support-requests/new"
    >
      <template #cta-icon><FilePlus2 :size="15" /></template>
    </SupportRequestBrowser>
  </AppShell>
</template>
