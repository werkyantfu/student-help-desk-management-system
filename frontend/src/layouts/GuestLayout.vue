<script setup>
import { Headset } from 'lucide-vue-next';
</script>

<template>
  <div class="guest-shell">
    <div class="guest-top-band" aria-hidden="true" />

    <router-link to="/" class="guest-brand" style="text-decoration:none">
      <div class="guest-logo"><Headset :size="26" /></div>
      <h1 class="guest-title">KIoT HelpDesk</h1>
      <p class="guest-sub">Campus Student Support Management System</p>
    </router-link>

    <div class="guest-card card">
      <slot />
    </div>

    <p class="guest-footer">
      <router-link to="/" style="color:#475569;font-weight:600">← Back to portal home</router-link>
      &nbsp;·&nbsp; © {{ new Date().getFullYear() }} Kotebe University of Education — IoT Campus
    </p>
  </div>
</template>

<style scoped>
.guest-shell {
  position: relative;
  min-height: 100vh;
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  padding: 2rem 1rem;
  background: var(--canvas);
  overflow: hidden;
}

.guest-top-band {
  position: absolute;
  top: 0;
  left: 0;
  right: 0;
  height: 220px;
  background:
    radial-gradient(circle at 80% 10%, rgba(245, 184, 0, 0.14), transparent 40%),
    linear-gradient(180deg, #0b1622 0%, #132538 100%);
  pointer-events: none;
}

.guest-brand {
  position: relative;
  text-align: center;
  margin-bottom: 1.6rem;
}

.guest-logo {
  width: 56px;
  height: 56px;
  background: #f5b800;
  border-radius: 14px;
  display: flex;
  align-items: center;
  justify-content: center;
  color: #0b1622;
  margin: 0 auto 0.85rem;
  box-shadow: 0 8px 20px rgba(0, 0, 0, 0.28);
}

.guest-title {
  font-size: 1.65rem;
  font-weight: 800;
  color: #ffffff;
  letter-spacing: -0.025em;
}

.guest-sub {
  color: rgba(255, 255, 255, 0.78);
  font-size: 0.86rem;
  margin-top: 0.2rem;
  font-weight: 500;
}

.guest-card {
  position: relative;
  width: 100%;
  max-width: 440px;
  padding: 2rem;
  border: 1px solid var(--border);
  border-radius: 14px;
  box-shadow: 0 12px 30px rgba(20, 36, 58, 0.1);
}

.guest-footer {
  position: relative;
  color: var(--gray-400);
  font-size: 0.75rem;
  margin-top: 1.5rem;
  text-align: center;
}
</style>
