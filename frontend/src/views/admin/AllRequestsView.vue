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
