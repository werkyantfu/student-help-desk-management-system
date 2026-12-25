<script setup>
import { computed } from 'vue';
import { computePriorityDistribution } from '../utils/supportRequestMetrics.js';

const props = defineProps({
  title: { type: String, default: 'Resolution Rate' },
  resolutionRate: { type: Number, default: 0 },
  byPriority: { type: Object, default: () => ({}) },
});

const dist = computed(() => computePriorityDistribution(props.byPriority));
</script>

<template>
  <div class="card">
    <div class="card-title"><span>{{ title }}</span></div>
    <div class="resolution-value">{{ resolutionRate }} %</div>

    <template v-if="dist.total > 0">
      <div class="segmented-bar" aria-label="Support request priority distribution">
        <div class="segmented-bar__seg segmented-bar__seg--high" :style="{ width: `${dist.high}%` }" :title="`High: ${dist.counts.high}`" />
        <div class="segmented-bar__seg segmented-bar__seg--medium" :style="{ width: `${dist.medium}%` }" :title="`Medium: ${dist.counts.medium}`" />
        <div class="segmented-bar__seg segmented-bar__seg--low" :style="{ width: `${dist.low}%` }" :title="`Low: ${dist.counts.low}`" />
      </div>
      <div class="bar-legend">
        <span class="bar-legend__item">
          <span class="bar-legend__dot bar-legend__dot--high" /> High ({{ dist.counts.high }})
        </span>
        <span class="bar-legend__item">
          <span class="bar-legend__dot bar-legend__dot--medium" /> Medium ({{ dist.counts.medium }})
        </span>
        <span class="bar-legend__item">
          <span class="bar-legend__dot bar-legend__dot--low" /> Low ({{ dist.counts.low }})
        </span>
      </div>
    </template>
    <p v-else class="text-xs text-muted">No support requests recorded yet.</p>
  </div>
</template>
