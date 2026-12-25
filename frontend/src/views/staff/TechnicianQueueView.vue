<script setup>
import AppShell from '../../layouts/AppShell.vue';
import SupportRequestBrowser from '../../components/SupportRequestBrowser.vue';
import { ClipboardList } from 'lucide-vue-next';

const techStatuses = ['assigned', 'in_progress', 'pending_user', 'resolved', 'closed', 'reopened'];
</script>

<template>
  <AppShell>
    <SupportRequestBrowser
      title="Support Request Queue"
      :icon="ClipboardList"
      :statuses="techStatuses"
      empty-message="Your support request queue is empty."
    />
  </AppShell>
</template>
