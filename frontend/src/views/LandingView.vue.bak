<script setup>
import {
  GraduationCap,
  ArrowRight,
  Users,
  GitBranch,
  BookOpen,
  Shield,
  CheckCircle2,
  LogIn,
  Wrench,
  Building2,
  ShieldCheck,
} from 'lucide-vue-next';

// Vite serves files inside `public/` at `/wollo-logo.png`
const logoSrc = '/wollo-logo.png';

const capabilities = [
  {
    icon: Users,
    color: 'navy',
    title: 'Campus Departments',
    tag: 'Role-Scoped',
    body: 'Route requests to IT, Library, Registrar, Labs, or Facilities with dedicated managers and assigned technicians per group.',
  },
  {
    icon: GitBranch,
    color: 'amber',
    title: 'SLA & Automation',
    tag: 'Automated',
    body: 'Category-driven SLA timers calculate deadlines on submission. Scheduled jobs escalate overdue cases and auto-close stale resolutions with full audit trails.',
  },
  {
    icon: BookOpen,
    color: 'teal',
    title: 'Knowledge Base',
    tag: 'Self-Service',
    body: 'Searchable articles let students resolve common Wi-Fi, portal, and lab issues without filing a request. Staff publish and maintain guidance in the same interface.',
  },
  {
    icon: Shield,
    color: 'blue',
    title: 'Role-Based Access',
    tag: 'Secure',
    body: 'Students, technicians, facility service managers, and system administrators each see only the features and data relevant to their role.',
  },
];

const workflowSteps = [
  'Open',
  'Assigned',
  'In Progress',
  'Pending User',
  'Resolved',
  'Closed',
];

const portals = [
  {
    icon: GraduationCap,
    tag: 'Student',
    title: 'Service Requester',
    scope: 'Self-service & tickets',
    body: 'Submit requests with attachments, search the knowledge base, track SLA deadlines, reply to staff, reopen unresolved cases, and rate resolutions.',
    cta: { label: 'Register as student', to: '/register' },
  },
  {
    icon: Wrench,
    tag: 'Technician',
    title: 'Support Staff',
    scope: 'Assigned queue',
    body: 'Work a department-scoped ticket queue, post public replies or private internal notes, move tickets through the 6-stage lifecycle, and hit resolution targets.',
    cta: null,
  },
  {
    icon: Building2,
    tag: 'Facility Service Manager',
    title: 'Department Oversight',
    scope: 'Group triage & SLAs',
    body: 'Triage and assign tickets across campus groups, monitor overdue SLA escalations, balance technician workloads, and track department KPIs.',
    cta: null,
  },
  {
    icon: ShieldCheck,
    tag: 'System Administrator',
    title: 'Platform Control',
    scope: 'Global RBAC & config',
    body: 'Manage user accounts and RBAC permissions, configure the 13+ departments and 90+ categories, tune SLA timers and automation rules, and review audit logs.',
    cta: null,
  },
];
</script>

<template>
 <!-- Hero -->
    <section class="hero">
      <div class="l-wrap hero-grid">
        <div>
          <span class="hero-eyebrow">Wollo University · KIOT Campus</span>
          <h1 class="hero-h1">Campus support requests, organised and resolved on time.</h1>
          <p class="hero-body">
            One portal for students, technicians, facility service managers, and system
            administrators. Route issues by department, enforce per-category SLA targets,
            track every request with an atomic <code>KIOT-YYYY-NNNN</code> reference, and
            share solutions through a shared knowledge base.
          </p>

          <div class="hero-cta-row">
            <router-link to="/register" class="btn-cta btn-cta--lg">
              Student Registration <ArrowRight :size="16" />
            </router-link>
            <router-link to="/login" class="btn-outline">
              Staff Sign In
            </router-link>
          </div>

          <ul class="hero-pills">
            <li><CheckCircle2 :size="15" /> Atomic reference tracking</li>
            <li><CheckCircle2 :size="15" /> Automated SLA escalation</li>
            <li><CheckCircle2 :size="15" /> Self-service knowledge base</li>
          </ul>
        </div>

        <aside class="uni-panel" aria-label="Wollo University KIOT Campus summary">
          <img :src="logoSrc" alt="Wollo University official seal" class="uni-logo" />
          <div class="uni-name-block">
            <span class="uni-name-am">ወሎ ዩኒቨርሲቲ</span>
            <strong class="uni-name-en">Wollo University</strong>
            <div class="uni-divider"></div>
            <span class="uni-campus">KIOT Campus</span>
            <span class="uni-tagline">Student Support Management System</span>
          </div>

          <div class="uni-stats">
            <div class="uni-stat">
              <span class="us-val">13+</span>
              <span class="us-lbl">Departments</span>
            </div>
            <div class="uni-stat-sep"></div>
            <div class="uni-stat">
              <span class="us-val">90+</span>
              <span class="us-lbl">Categories</span>
            </div>
            <div class="uni-stat-sep"></div>
            <div class="uni-stat">
              <span class="us-val">4</span>
              <span class="us-lbl">Role Portals</span>
            </div>
          </div>
        </aside>
      </div>
    </section>
  <div class="landing">
    <!-- Nav -->
    <header class="l-nav">
      <div class="l-wrap nav-row">
        <router-link to="/" class="nav-brand">
          <img :src="logoSrc" alt="Wollo University official seal" class="nav-logo-img" />
          <span class="nav-brand-copy">
            <strong>Wollo University</strong>
            <span>KIOT Campus Support Portal</span>
          </span>
        </router-link>

        <nav class="nav-links" aria-label="Primary">
          <a href="#capabilities">Capabilities</a>
          <a href="#workflow">Workflow</a>
          <a href="#portals">Portals</a>
        </nav>

        <div class="nav-actions">
          <router-link to="/login" class="btn-ghost">
            <LogIn :size="15" /> Sign in
          </router-link>
          <router-link to="/register" class="btn-cta">
            Sign up <ArrowRight :size="14" />
          </router-link>
        </div>
      </div>
    </header>

   

    <!-- Capabilities -->
    <section id="capabilities" class="s-slate">
      <div class="l-wrap">
        <div class="s-head">
          <span class="s-eyebrow">Core Capabilities</span>
          <h2 class="s-h2">Built for structured campus support</h2>
          <p class="s-lead">
            Every request follows a transparent path, backed by automated SLA
            enforcement and self-service documentation.
          </p>
        </div>

        <div class="cap-grid">
          <article v-for="c in capabilities" :key="c.title" class="cap-card">
            <div class="cap-icon" :class="`cap-icon--${c.color}`">
              <component :is="c.icon" :size="20" />
            </div>
            <div>
              <div class="cap-head">
                <h3>{{ c.title }}</h3>
                <span class="tag">{{ c.tag }}</span>
              </div>
              <p>{{ c.body }}</p>
            </div>
          </article>
        </div>
      </div>
    </section>

    <!-- Workflow -->
    <section id="workflow" class="s-white">
      <div class="l-wrap">
        <div class="s-head">
          <span class="s-eyebrow">Deterministic Lifecycle</span>
          <h2 class="s-h2">From submission to verified resolution</h2>
          <p class="s-lead">
            Every request moves through six well-defined stages with clear ownership at each step.
          </p>
        </div>

        <div class="wf-track">
          <div v-for="(step, i) in workflowSteps" :key="step" class="wf-step">
            <span class="wf-num">{{ i + 1 }}</span>
            <span class="wf-label">{{ step }}</span>
          </div>
        </div>
      </div>
    </section>

    <!-- Portals -->
    <section id="portals" class="s-slate">
      <div class="l-wrap">
        <div class="s-head">
          <span class="s-eyebrow">Role-Based Portals</span>
          <h2 class="s-h2">A tailored workspace for every role</h2>
        </div>

        <div class="portal-grid">
          <article v-for="p in portals" :key="p.tag" class="portal-card">
            <div class="portal-top">
              <span class="portal-tag">{{ p.tag }}</span>
              <div class="portal-icon">
                <component :is="p.icon" :size="19" />
              </div>
            </div>
            <h3 class="portal-h3">{{ p.title }}</h3>
            <span class="portal-scope">{{ p.scope }}</span>
            <p class="portal-body">{{ p.body }}</p>
            <router-link v-if="p.cta" :to="p.cta.to" class="btn-cta portal-cta">
              {{ p.cta.label }} <ArrowRight :size="14" />
            </router-link>
          </article>
        </div>
      </div>
    </section>

    <!-- Footer -->
    <footer class="l-footer">
      <div class="l-wrap footer-row">
        <div class="f-brand">
          <img :src="logoSrc" alt="Wollo University official seal" class="f-logo-img" />
          <span>© {{ new Date().getFullYear() }} Wollo University — KIOT Campus</span>
        </div>
        <div class="f-links">
          <router-link to="/login">Sign in</router-link>
          <router-link to="/register">Register</router-link>
          <router-link to="/forgot-password">Reset password</router-link>
        </div>
      </div>
    </footer>
  </div>
</template>

<style scoped>
.landing {
  min-height: 100vh;
  display: flex;
  flex-direction: column;
  background: #fff;
  color: #1e293b;
  font-family: 'Inter', ui-sans-serif, system-ui, sans-serif;
}
.l-wrap {
  max-width: 1220px;
  margin: 0 auto;
  padding: 0 1.5rem;
  width: 100%;
}

/* Nav */
.l-nav {
  position: sticky;
  top: 0;
  z-index: 40;
  background: rgba(7, 20, 40, 0.97);
  backdrop-filter: blur(10px);
  border-bottom: 1px solid rgba(255, 255, 255, 0.07);
}
.nav-row {
  min-height: 66px;
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 1rem;
}
.nav-brand {
  display: inline-flex;
  align-items: center;
  gap: 0.75rem;
  text-decoration: none;
  color: #fff;
  flex-shrink: 0;
  min-width: 0;
}
.nav-logo-img {
  width: 38px;
  height: 38px;
  border-radius: 50%;
  object-fit: contain;
  background: #fff;
  padding: 2px;
  border: 2px solid #f5b800;
  flex-shrink: 0;
}
.nav-brand-copy {
  display: flex;
  flex-direction: column;
  line-height: 1.2;
  min-width: 0;
}
.nav-brand-copy strong,
.nav-brand-copy span {
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}
.nav-brand-copy strong { font-size: 0.95rem; font-weight: 800; letter-spacing: -0.015em; }
.nav-brand-copy span { font-size: 0.7rem; color: rgba(255, 255, 255, 0.65); }

.nav-links { display: flex; gap: 1.6rem; }
.nav-links a {
  font-size: 0.875rem;
  font-weight: 500;
  color: rgba(255, 255, 255, 0.78);
  text-decoration: none;
  transition: color 0.15s;
}
.nav-links a:hover { color: #f5b800; }

.nav-actions { display: flex; gap: 0.55rem; align-items: center; flex-shrink: 0; }
.btn-ghost {
  display: inline-flex;
  align-items: center;
  gap: 0.4rem;
  padding: 0.5rem 0.85rem;
  border-radius: 8px;
  color: #fff;
  font-size: 0.86rem;
  font-weight: 600;
  text-decoration: none;
  white-space: nowrap;
}
.btn-ghost:hover { background: rgba(255, 255, 255, 0.1); }
.btn-cta {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 0.4rem;
  padding: 0.56rem 1.05rem;
  border-radius: 8px;
  background: #f5b800;
  color: #071428;
  font-size: 0.875rem;
  font-weight: 700;
  text-decoration: none;
  white-space: nowrap;
  box-shadow: 0 2px 10px rgba(245, 184, 0, 0.28);
}
.btn-cta:hover { background: #d9a200; color: #071428; }
.btn-cta--lg { padding: 0.76rem 1.35rem; font-size: 0.95rem; }
.btn-outline {
  display: inline-flex;
  align-items: center;
  gap: 0.4rem;
  padding: 0.76rem 1.35rem;
  border-radius: 8px;
  border: 1.5px solid rgba(255, 255, 255, 0.28);
  color: #fff;
  font-size: 0.95rem;
  font-weight: 600;
  text-decoration: none;
  white-space: nowrap;
}
.btn-outline:hover { background: rgba(255, 255, 255, 0.09); border-color: rgba(255, 255, 255, 0.55); }

/* Hero */
.hero {
  background:
    radial-gradient(ellipse at 76% 15%, rgba(245, 184, 0, 0.14) 0%, transparent 40%),
    linear-gradient(170deg, #071428 0%, #0d2246 100%);
  color: #fff;
  padding: 4.5rem 0 5rem;
}
.hero-grid {
  display: grid;
  grid-template-columns: minmax(0, 1.3fr) minmax(0, 0.85fr);
  gap: 3rem;
  align-items: start;
}
.hero-eyebrow {
  display: inline-block;
  font-size: 0.78rem;
  font-weight: 600;
  color: #f5b800;
  margin-bottom: 1.2rem;
  padding: 0.3rem 0.9rem;
  background: rgba(245, 184, 0, 0.12);
  border: 1px solid rgba(245, 184, 0, 0.3);
  border-radius: 9999px;
}
.hero-h1 {
  font-size: clamp(1.9rem, 4vw, 3rem);
  font-weight: 800;
  line-height: 1.12;
  letter-spacing: -0.025em;
  color: #fff;
  margin-bottom: 1.15rem;
}
.hero-body {
  font-size: 1rem;
  line-height: 1.65;
  color: rgba(255, 255, 255, 0.8);
  margin-bottom: 2rem;
  max-width: 540px;
}
.hero-body code {
  background: rgba(255, 255, 255, 0.1);
  color: #f5b800;
  padding: 0.08rem 0.4rem;
  border-radius: 5px;
  font-size: 0.85em;
}
.hero-cta-row { display: flex; flex-wrap: wrap; gap: 0.85rem; margin-bottom: 1.75rem; }
.hero-pills {
  list-style: none;
  padding: 0;
  margin: 0;
  display: flex;
  flex-wrap: wrap;
  gap: 1.1rem;
  font-size: 0.82rem;
  color: rgba(255, 255, 255, 0.72);
}
.hero-pills li { display: inline-flex; align-items: center; gap: 0.4rem; }

/* University panel */
.uni-panel {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 1.35rem;
  background: rgba(255, 255, 255, 0.06);
  border: 1px solid rgba(255, 255, 255, 0.14);
  border-radius: 20px;
  padding: 2.15rem 1.75rem 1.9rem;
  backdrop-filter: blur(10px);
  box-shadow: 0 24px 48px rgba(0, 0, 0, 0.3);
  text-align: center;
}
.uni-logo {
  width: 140px;
  height: 140px;
  object-fit: contain;
  border-radius: 50%;
  background: #fff;
  padding: 4px;
  box-shadow:
    0 0 0 5px rgba(245, 184, 0, 0.25),
    0 0 0 10px rgba(245, 184, 0, 0.1),
    0 16px 36px rgba(0, 0, 0, 0.35);
  display: block;
}
.uni-name-block { display: flex; flex-direction: column; align-items: center; gap: 0.2rem; }
.uni-name-am { font-size: 1.1rem; font-weight: 700; color: #f5b800; }
.uni-name-en { font-size: 1.3rem; font-weight: 800; color: #fff; line-height: 1.15; }
.uni-divider {
  width: 40px;
  height: 2px;
  background: rgba(245, 184, 0, 0.65);
  border-radius: 9999px;
  margin: 0.45rem 0;
}
.uni-campus {
  font-size: 0.92rem;
  font-weight: 700;
  color: rgba(255, 255, 255, 0.88);
  letter-spacing: 0.04em;
  text-transform: uppercase;
}
.uni-tagline { font-size: 0.76rem; color: rgba(255, 255, 255, 0.58); }
.uni-stats {
  display: flex;
  align-items: center;
  width: 100%;
  background: rgba(255, 255, 255, 0.07);
  border: 1px solid rgba(255, 255, 255, 0.1);
  border-radius: 12px;
  padding: 0.9rem 0;
}
.uni-stat { flex: 1; display: flex; flex-direction: column; align-items: center; gap: 0.2rem; }
.uni-stat-sep { width: 1px; height: 32px; background: rgba(255, 255, 255, 0.15); }
.us-val { font-size: 1.3rem; font-weight: 800; color: #f5b800; line-height: 1; }
.us-lbl {
  font-size: 0.68rem;
  color: rgba(255, 255, 255, 0.6);
  text-transform: uppercase;
  letter-spacing: 0.05em;
}

/* Sections */
.s-slate { background: #f4f6f8; padding: 4.5rem 0; }
.s-white { background: #fff; padding: 4rem 0; }
.s-head { max-width: 640px; margin-bottom: 2.25rem; }
.s-eyebrow {
  display: inline-block;
  font-size: 0.75rem;
  font-weight: 700;
  text-transform: uppercase;
  letter-spacing: 0.08em;
  color: #071428;
  background: #fff8db;
  border: 1px solid #fde68a;
  padding: 0.18rem 0.65rem;
  border-radius: 9999px;
  margin-bottom: 0.8rem;
}
.s-h2 {
  font-size: clamp(1.55rem, 2.6vw, 2.1rem);
  font-weight: 800;
  color: #071428;
  letter-spacing: -0.02em;
  line-height: 1.2;
  margin-bottom: 0.6rem;
}
.s-lead { font-size: 0.95rem; line-height: 1.65; color: #475569; }

/* Capabilities */
.cap-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 1.1rem; }
.cap-card {
  background: #fff;
  border: 1px solid #e2e8f0;
  border-radius: 12px;
  padding: 1.35rem;
  display: flex;
  align-items: flex-start;
  gap: 1rem;
  box-shadow: 0 1px 3px rgba(7, 20, 40, 0.04);
}
.cap-icon {
  width: 42px;
  height: 42px;
  border-radius: 10px;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
}
.cap-icon--navy { background: #071428; color: #f5b800; }
.cap-icon--amber { background: #fff8db; color: #9a6e00; }
.cap-icon--teal { background: #f0fdfa; color: #0f766e; }
.cap-icon--blue { background: #eff6ff; color: #1d4ed8; }
.cap-head { display: flex; align-items: center; gap: 0.6rem; margin-bottom: 0.4rem; flex-wrap: wrap; }
.cap-head h3 { font-size: 0.98rem; font-weight: 700; color: #071428; margin: 0; }
.cap-card p { font-size: 0.9rem; line-height: 1.6; color: #475569; margin: 0; }
.tag {
  padding: 0.17rem 0.6rem;
  border-radius: 9999px;
  font-size: 0.74rem;
  font-weight: 600;
  background: #f4f6f8;
  color: #334155;
  border: 1px solid #e2e8f0;
}

/* Workflow */
.wf-track { display: grid; grid-template-columns: repeat(6, minmax(0, 1fr)); gap: 0.75rem; }
.wf-step {
  background: #f4f6f8;
  border: 1px solid #e2e8f0;
  border-radius: 10px;
  padding: 0.9rem 0.85rem;
  display: flex;
  flex-direction: column;
  gap: 0.4rem;
}
.wf-num {
  width: 24px;
  height: 24px;
  border-radius: 50%;
  background: #071428;
  color: #f5b800;
  font-size: 0.74rem;
  font-weight: 800;
  display: inline-flex;
  align-items: center;
  justify-content: center;
}
.wf-label { font-size: 0.85rem; font-weight: 700; color: #071428; }

/* Portals */
.portal-grid { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 1.1rem; }
.portal-card {
  background: #fff;
  border: 1px solid #e2e8f0;
  border-radius: 12px;
  padding: 1.4rem;
  box-shadow: 0 1px 3px rgba(7, 20, 40, 0.04);
  display: flex;
  flex-direction: column;
}
.portal-top {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 0.5rem;
  margin-bottom: 0.9rem;
}
.portal-tag {
  padding: 0.17rem 0.65rem;
  border-radius: 9999px;
  font-size: 0.74rem;
  font-weight: 600;
  background: #fff8db;
  color: #7c5800;
  border: 1px solid #fde68a;
}
.portal-icon {
  width: 36px;
  height: 36px;
  border-radius: 9px;
  background: #071428;
  color: #f5b800;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
}
.portal-h3 { font-size: 1rem; font-weight: 700; color: #071428; margin: 0 0 0.25rem; }
.portal-scope { font-size: 0.75rem; font-weight: 600; color: #64748b; margin-bottom: 0.65rem; }
.portal-body { font-size: 0.9rem; line-height: 1.6; color: #475569; flex: 1; margin: 0; }
.portal-cta { margin-top: 1.1rem; padding: 0.5rem 1rem; font-size: 0.85rem; align-self: flex-start; }

/* Footer */
.l-footer {
  background: #07111e;
  color: rgba(255, 255, 255, 0.65);
  padding: 1.35rem 0;
  border-top: 1px solid rgba(255, 255, 255, 0.07);
  font-size: 0.83rem;
}
.footer-row { display: flex; align-items: center; justify-content: space-between; gap: 1rem; flex-wrap: wrap; }
.f-brand { display: inline-flex; align-items: center; gap: 0.65rem; }
.f-logo-img {
  width: 26px;
  height: 26px;
  border-radius: 50%;
  object-fit: contain;
  background: #fff;
  padding: 1px;
  border: 1.5px solid #f5b800;
  flex-shrink: 0;
}
.f-links { display: flex; gap: 1.25rem; flex-wrap: wrap; }
.f-links a { color: rgba(255, 255, 255, 0.75); text-decoration: none; font-weight: 500; }
.f-links a:hover { color: #f5b800; }

/* Responsive */
@media (max-width: 1120px) { .portal-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
@media (max-width: 1040px) {
  .hero-grid { grid-template-columns: 1fr; gap: 2.5rem; }
  .cap-grid { grid-template-columns: 1fr; }
  .wf-track { grid-template-columns: repeat(3, minmax(0, 1fr)); }
}
@media (max-width: 768px) {
  .nav-row { gap: 0.5rem; padding-inline: 0.75rem; }
  .nav-brand { gap: 0.45rem; }
  .nav-logo-img { width: 32px; height: 32px; }
  .nav-brand-copy strong { font-size: 0.85rem; }
  .nav-brand-copy span { display: none; }
  .nav-links { display: none; }
  .btn-ghost { padding: 0.4rem 0.5rem; font-size: 0.78rem; }
  .btn-cta { padding: 0.45rem 0.65rem; font-size: 0.78rem; }
  .hero { padding: 3rem 0 3.5rem; }
  .hero-cta-row { flex-direction: column; }
  .portal-grid { grid-template-columns: 1fr; }
  .wf-track { grid-template-columns: repeat(2, minmax(0, 1fr)); }
}
</style>