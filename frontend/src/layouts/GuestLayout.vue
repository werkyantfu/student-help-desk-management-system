<template>
  <div class="guest-shell">
    <div class="guest-brand">
      <div class="guest-logo">K</div>
      <h1 class="guest-title">KIoT Help Desk</h1>
      <p class="guest-sub">Student Support Management System</p>
    </div>
    <div class="guest-card card">
      <slot />
    </div>
    <p class="guest-footer">© {{ new Date().getFullYear() }} Kotebe University of Education IoT Campus</p>
  </div>
</template>

<style scoped>
.guest-shell {
  min-height: 100vh;
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  padding: 2rem 1rem;
  background: linear-gradient(135deg, #1e3a8a 0%, #1d4ed8 50%, #2563eb 100%);
}
.guest-brand { text-align: center; margin-bottom: 2rem; }
.guest-logo {
  width: 64px; height: 64px;
  background: rgba(255,255,255,0.15);
  border: 2px solid rgba(255,255,255,0.3);
  border-radius: 16px;
  display: flex; align-items: center; justify-content: center;
  font-size: 2rem; font-weight: 900; color: #fff;
  margin: 0 auto 1rem;
  backdrop-filter: blur(10px);
}
.guest-title { font-size: 1.75rem; font-weight: 800; color: #fff; }
.guest-sub   { color: rgba(255,255,255,0.75); font-size: 0.875rem; margin-top: 0.3rem; }
.guest-card  { width: 100%; max-width: 420px; box-shadow: 0 20px 60px rgba(0,0,0,0.3); padding: 2rem; }
.guest-footer { color: rgba(255,255,255,0.4); font-size: 0.72rem; margin-top: 1.5rem; text-align: center; }
</style>
