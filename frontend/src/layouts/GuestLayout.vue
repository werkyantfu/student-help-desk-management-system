<script setup>
// No external icon needed — logo is built from text marks
</script>

<template>
  <div class="guest-shell">
    <div class="guest-top-band" aria-hidden="true" />

    <router-link to="/" class="guest-brand" style="text-decoration:none">
      <!-- Logo mark: stacked university initials -->
      <div class="guest-logo" aria-hidden="true">
        <span class="logo-wu">WU</span>
        <span class="logo-kiot">KIOT</span>
      </div>

      <div class="guest-title-block">
        <h1 class="guest-title">Wollo University of Education</h1>
        <p class="guest-sub">KIOT Campus &nbsp;·&nbsp; Student Support Portal</p>
      </div>
    </router-link>

    <div class="guest-card card">
      <slot />
    </div>

    <p class="guest-footer">
      <router-link to="/" class="footer-home-link">← Back to portal</router-link>
      &nbsp;·&nbsp;
      © {{ new Date().getFullYear() }} Wollo University of Education — KIOT Campus
    </p>
  </div>
</template>

<style scoped>
/* ── Shell ── */
.guest-shell {
  position: relative;
  min-height: 100vh;
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  padding: 2.5rem 1rem 2rem;
  background: var(--canvas);
  overflow: hidden;
}

/* Deep-navy gradient band behind the brand block */
.guest-top-band {
  position: absolute;
  top: 0;
  left: 0;
  right: 0;
  height: 260px;
  background:
    radial-gradient(ellipse at 70% 0%, rgba(245, 184, 0, 0.18) 0%, transparent 50%),
    linear-gradient(170deg, #071428 0%, #0d2246 100%);
  pointer-events: none;
}

/* ── Brand block ── */
.guest-brand {
  position: relative;
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 1rem;
  margin-bottom: 1.75rem;
  text-align: center;
}

/* Logo mark */
.guest-logo {
  width: 72px;
  height: 72px;
  border-radius: 18px;
  background: linear-gradient(145deg, #f5b800 0%, #c98f00 100%);
  box-shadow:
    0 0 0 3px rgba(245, 184, 0, 0.22),
    0 12px 28px rgba(245, 184, 0, 0.32);
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  gap: 0;
  flex-shrink: 0;
}

.logo-wu {
  font-size: 1.3rem;
  font-weight: 900;
  letter-spacing: -0.04em;
  line-height: 1;
  color: #071428;
}

.logo-kiot {
  font-size: 0.55rem;
  font-weight: 800;
  letter-spacing: 0.14em;
  text-transform: uppercase;
  color: #071428;
  margin-top: 1px;
  opacity: 0.8;
}

/* Title block */
.guest-title-block {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 0.25rem;
}

.guest-title {
  font-size: 1.45rem;
  font-weight: 800;
  color: #ffffff;
  letter-spacing: -0.02em;
  line-height: 1.15;
}

.guest-sub {
  color: rgba(255, 255, 255, 0.68);
  font-size: 0.82rem;
  font-weight: 500;
  letter-spacing: 0.01em;
}

/* ── Card ── */
.guest-card {
  position: relative;
  width: 100%;
  max-width: 460px;
  padding: 2.25rem 2rem;
  border: 1px solid var(--border);
  border-radius: 16px;
  box-shadow: 0 20px 48px rgba(7, 20, 40, 0.16);
  background: var(--surface);
}

/* ── Footer ── */
.guest-footer {
  position: relative;
  color: var(--gray-400);
  font-size: 0.74rem;
  margin-top: 1.5rem;
  text-align: center;
  line-height: 1.6;
}

.footer-home-link {
  color: #94a3b8;
  font-weight: 600;
  text-decoration: none;
}
.footer-home-link:hover { color: #f5b800; }
</style>
