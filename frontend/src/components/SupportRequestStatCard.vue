<script setup>
import { computed } from 'vue';
import { ArrowUpRight } from 'lucide-vue-next';

const props = defineProps({
  label: { type: String, required: true },
  value: { type: [Number, String], default: 0 },
  meta: { type: String, default: '' },
  pill: { type: String, default: '' },
  pillTone: { type: String, default: 'neutral' }, // neutral | ok | warn | danger
  variant: { type: String, default: 'navy' },     // navy | blue | amber | teal | red
  icon: { type: [Object, Function], required: true },
  loading: { type: Boolean, default: false },
  to: { type: [String, Object], default: null },
});

const pillClass = computed(() => ({
  'stat-pill--ok': props.pillTone === 'ok',
  'stat-pill--warn': props.pillTone === 'warn',
  'stat-pill--danger': props.pillTone === 'danger',
  'stat-pill--neutral': props.pillTone === 'neutral',
}));
</script>

<template>
  <component
    :is="to ? 'router-link' : 'div'"
    :to="to || undefined"
    class="stat-tile"
    :class="[`stat-tile--${variant}`, { 'stat-tile--link': Boolean(to) }]"
  >
    <div class="stat-tile__head">
      <span class="stat-tile__icon">
        <component :is="icon" :size="19" />
      </span>
      <ArrowUpRight v-if="to" :size="16" class="stat-tile__arrow" />
    </div>

    <div class="stat-tile__label">{{ label }}</div>

    <div v-if="loading" class="skeleton stat-tile__skeleton" />
    <div v-else class="stat-tile__value">{{ value }}</div>

    <div class="stat-tile__foot">
      <span class="stat-tile__meta">{{ meta }}</span>
      <span v-if="pill" class="stat-pill" :class="pillClass">{{ pill }}</span>
    </div>
  </component>
</template>

<style scoped>
.stat-tile {
  position: relative;
  display: flex;
  flex-direction: column;
  background: #ffffff;
  border: 1px solid #e2e8f0;
  border-top: 3px solid #0b1622;
  border-radius: 12px;
  padding: 1.15rem 1.25rem;
  box-shadow: 0 1px 3px rgba(11, 22, 34, 0.05);
  text-decoration: none;
  color: inherit;
  min-height: 138px;
  transition: transform 0.16s ease, box-shadow 0.16s ease, border-color 0.16s ease;
}

.stat-tile--link { cursor: pointer; }
.stat-tile--link:hover {
  transform: translateY(-2px);
  box-shadow: 0 10px 22px rgba(11, 22, 34, 0.09);
  border-color: #cbd5e1;
  text-decoration: none;
}
.stat-tile--link:hover .stat-tile__arrow { color: #0b1622; transform: translate(1px, -1px); }

.stat-tile--navy  { border-top-color: #0b1622; }
.stat-tile--blue  { border-top-color: #2563eb; }
.stat-tile--amber { border-top-color: #f5b800; }
.stat-tile--teal  { border-top-color: #0d9488; }
.stat-tile--red   { border-top-color: #dc2626; }

.stat-tile__head {
  display: flex;
  align-items: center;
  justify-content: space-between;
  margin-bottom: 0.7rem;
}

.stat-tile__icon {
  width: 38px;
  height: 38px;
  border-radius: 10px;
  display: inline-flex;
  align-items: center;
  justify-content: center;
}
.stat-tile--navy  .stat-tile__icon { background: #0b1622; color: #f5b800; }
.stat-tile--blue  .stat-tile__icon { background: #eff6ff; color: #1d4ed8; }
.stat-tile--amber .stat-tile__icon { background: #fff8db; color: #8a6400; }
.stat-tile--teal  .stat-tile__icon { background: #f0fdfa; color: #0f766e; }
.stat-tile--red   .stat-tile__icon { background: #fef2f2; color: #dc2626; }

.stat-tile__arrow {
  color: #94a3b8;
  transition: color 0.15s ease, transform 0.15s ease;
}

.stat-tile__label {
  font-size: 0.78rem;
  font-weight: 700;
  text-transform: uppercase;
  letter-spacing: 0.04em;
  color: #64748b;
}

.stat-tile__value {
  font-size: 2rem;
  font-weight: 800;
  line-height: 1.15;
  letter-spacing: -0.025em;
  color: #0b1622;
  margin: 0.28rem 0 0.65rem;
}

.stat-tile__skeleton {
  height: 34px;
  width: 72px;
  border-radius: 8px;
  margin: 0.35rem 0 0.7rem;
}

.stat-tile__foot {
  margin-top: auto;
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 0.5rem;
  font-size: 0.78rem;
}

.stat-tile__meta {
  color: #64748b;
  font-weight: 500;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}

.stat-pill {
  display: inline-flex;
  align-items: center;
  padding: 0.16rem 0.55rem;
  border-radius: 9999px;
  font-size: 0.72rem;
  font-weight: 700;
  white-space: nowrap;
}
.stat-pill--neutral { background: #f4f6f8; color: #334155; }
.stat-pill--ok      { background: #ecfdf5; color: #047857; }
.stat-pill--warn    { background: #fff8db; color: #8a6400; }
.stat-pill--danger  { background: #fef2f2; color: #b91c1c; }
</style>
