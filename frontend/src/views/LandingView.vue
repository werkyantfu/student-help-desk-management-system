<script setup>
import { onMounted, ref } from 'vue';
import http from '../services/http.js';
import {
  Headset,
  ArrowRight,
  Users,
  GitBranch,
  BookOpen,
  Activity,
  ShieldCheck,
  Clock,
  CheckCircle2,
  RefreshCw,
  LogIn,
  FilePlus2,
  GraduationCap,
  Wrench,
  LayoutDashboard,
} from 'lucide-vue-next';

const apiState = ref('checking');
const apiLatencyMs = ref(null);
const lastChecked = ref('');

async function checkApiStatus() {
  apiState.value = 'checking';
  const started = performance.now();
  try {
    const res = await http.get('/health');
    apiLatencyMs.value = Math.round(performance.now() - started);
    apiState.value = res.data?.status === 'ok' ? 'online' : 'degraded';
  } catch {
    apiLatencyMs.value = null;
    apiState.value = 'offline';
  } finally {
    lastChecked.value = new Date().toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
  }
}

onMounted(checkApiStatus);

const workflowSteps = [
  'Open',
  'Assigned',
  'In Progress',
  'Pending User',
  'Resolved',
  'Closed',
];

const roles = [
  {
    icon: GraduationCap,
    badge: 'Service Requester',
    title: 'Students',
    summary: 'Submit campus support requests with attachments, track real-time SLA deadlines, comment with staff, reopen unresolved cases, and submit feedback.',
  },
  {
    icon: Wrench,
    badge: 'Field & IT Staff',
    title: 'Support Technicians',
    summary: 'Work through an organized support request queue, log public updates or private internal notes, transition statuses, and keep resolutions on schedule.',
  },
  {
    icon: LayoutDashboard,
    badge: 'Oversight & Admin',
    title: 'Managers & Admins',
    summary: 'Assign work across campus groups, monitor overdue escalations and agent performance, export CSV reports, manage users, and inspect immutable audit logs.',
  },
];
</script>

<template>
  <div class="landing">
    <!-- Top Navigation Bar -->
    <header class="landing-nav">
      <div class="landing-container nav-inner">
        <router-link to="/" class="nav-brand">
          <span class="nav-logo"><Headset :size="20" /></span>
          <span class="nav-brand-text">
            <strong>KIoT HelpDesk</strong>
            <span>Campus Support Portal</span>
          </span>
        </router-link>

        <nav class="nav-links" aria-label="Primary">
          <a href="#capabilities">Capabilities</a>
          <a href="#workflow">Workflow</a>
          <a href="#roles">Roles</a>
          <a href="#status">API Status</a>
        </nav>

        <div class="nav-actions">
          <router-link to="/login" class="btn-nav-ghost">
            <LogIn :size="15" /> Sign in
          </router-link>
          <router-link to="/register" class="btn-cta">
            Get started <ArrowRight :size="15" />
          </router-link>
        </div>
      </div>
    </header>

    <!-- Hero Section (#0B1622) -->
    <section class="hero">
      <div class="landing-container hero-grid">
        <div class="hero-copy">
          <span class="hero-badge">
            <ShieldCheck :size="14" /> Kotebe University of Education · IoT Campus
          </span>

          <h1 class="hero-title">
            Campus support requests, organized and resolved on time.
          </h1>

          <p class="hero-body">
            A unified service desk portal for KIoT students, support technicians, facility service
            managers, and administrators. Submit issues, route by campus group, enforce SLA
            targets, and share answers from one reliable platform.
          </p>

          <div class="hero-actions">
            <router-link to="/register" class="btn-cta btn-cta--lg">
              <FilePlus2 :size="18" /> Submit a Support Request
            </router-link>
            <router-link to="/login" class="btn-hero-outline">
              Sign in to Portal
            </router-link>
          </div>

          <div class="hero-meta">
            <span><CheckCircle2 :size="14" /> Atomic <code>KIOT-YYYY-NNNN</code> tracking</span>
            <span><Clock :size="14" /> Automated SLA escalation</span>
            <span><BookOpen :size="14" /> Self-service knowledge base</span>
          </div>
        </div>

        <!-- Right-side compact status / overview panel -->
        <aside class="hero-panel" aria-label="Portal service snapshot">
          <div class="hero-panel-header">
            <span class="panel-label">Live Service Snapshot</span>
            <span
              class="status-chip"
              :class="{
                'status-chip--online': apiState === 'online',
                'status-chip--offline': apiState === 'offline',
                'status-chip--checking': apiState === 'checking' || apiState === 'degraded',
              }"
            >
              <span class="status-dot" />
              {{ apiState === 'online' ? 'API Operational' : apiState === 'offline' ? 'API Offline' : apiState === 'degraded' ? 'Degraded' : 'Checking…' }}
            </span>
          </div>

          <div class="panel-row">
            <span class="panel-key">API Endpoint</span>
            <code class="panel-val">/api/health</code>
          </div>
          <div class="panel-row">
            <span class="panel-key">Response Latency</span>
            <span class="panel-val">{{ apiLatencyMs !== null ? `${apiLatencyMs} ms` : '—' }}</span>
          </div>
          <div class="panel-row">
            <span class="panel-key">Reference Format</span>
            <code class="panel-val">KIOT-2026-0001</code>
          </div>
          <div class="panel-row">
            <span class="panel-key">Last Checked</span>
            <span class="panel-val">{{ lastChecked || 'Pending' }}</span>
          </div>

          <div class="panel-workflow">
            <span class="panel-label">Support Request Lifecycle</span>
            <div class="lifecycle-pills">
              <span v-for="step in workflowSteps" :key="step" class="lifecycle-pill">{{ step }}</span>
            </div>
          </div>

          <button type="button" class="panel-refresh" :disabled="apiState === 'checking'" @click="checkApiStatus">
            <RefreshCw :size="14" /> Check API health now
          </button>
        </aside>
      </div>
    </section>

    <!-- Capabilities Section (#F4F6F8) -->
    <section id="capabilities" class="section-slate">
      <div class="landing-container">
        <div class="section-head">
          <span class="section-eyebrow">Core Capabilities</span>
          <h2 class="section-h2">Built for structured campus support</h2>
          <p class="section-lead">
            Every support request follows a transparent path across department groups, backed by
            service-level deadlines, self-service documentation, and live platform health checks.
          </p>
        </div>

        <div class="cap-grid">
          <article class="cap-card">
            <div class="cap-icon cap-icon--navy"><Users :size="22" /></div>
            <div class="cap-content">
              <div class="cap-top">
                <h3>Groups &amp; Departments</h3>
                <span class="meta-badge">Role-Scoped</span>
              </div>
              <p>
                Route requests straight to the right campus office—IT, Library, Registrar, Labs, or
                Facilities—with dedicated Facility Service Managers and assigned technicians.
              </p>
            </div>
          </article>

          <article class="cap-card">
            <div class="cap-icon cap-icon--amber"><GitBranch :size="22" /></div>
            <div class="cap-content">
              <div class="cap-top">
                <h3>SLA &amp; Workflows</h3>
                <span class="meta-badge">Automated</span>
              </div>
              <p>
                Category-based SLA timers calculate deadlines automatically. Scheduled jobs escalate
                overdue requests and auto-close inactive resolved cases with full audit logs.
              </p>
            </div>
          </article>

          <article class="cap-card">
            <div class="cap-icon cap-icon--teal"><BookOpen :size="22" /></div>
            <div class="cap-content">
              <div class="cap-top">
                <h3>Knowledge Base</h3>
                <span class="meta-badge">Self-Service</span>
              </div>
              <p>
                Searchable department articles help students solve routine Wi-Fi, portal, and lab
                issues quickly, while staff draft and publish verified guidance in one place.
              </p>
            </div>
          </article>

          <article id="status" class="cap-card cap-card--status">
            <div class="cap-icon cap-icon--blue"><Activity :size="22" /></div>
            <div class="cap-content">
              <div class="cap-top">
                <h3>API Status</h3>
                <span
                  class="meta-badge"
                  :class="{
                    'meta-badge--ok': apiState === 'online',
                    'meta-badge--err': apiState === 'offline',
                    'meta-badge--warn': apiState === 'degraded' || apiState === 'checking',
                  }"
                >
                  {{ apiState === 'online' ? 'Operational' : apiState === 'offline' ? 'Offline' : apiState === 'degraded' ? 'Degraded' : 'Checking' }}
                </span>
              </div>
              <p>
                Real-time health probe against the Laravel 12 API server (<code>GET /api/health</code>).
                <span v-if="apiLatencyMs !== null">Current round-trip: <strong>{{ apiLatencyMs }} ms</strong>.</span>
                <span v-else-if="apiState === 'offline'">Unable to reach the backend API right now.</span>
              </p>
              <button type="button" class="inline-recheck" :disabled="apiState === 'checking'" @click="checkApiStatus">
                <RefreshCw :size="13" /> Refresh status
              </button>
            </div>
          </article>
        </div>
      </div>
    </section>

    <!-- Workflow Section (#FFFFFF) -->
    <section id="workflow" class="section-white">
      <div class="landing-container">
        <div class="section-head">
          <span class="section-eyebrow">Deterministic Lifecycle</span>
          <h2 class="section-h2">From submission to verified resolution</h2>
        </div>

        <div class="workflow-track">
          <div v-for="(step, idx) in workflowSteps" :key="step" class="workflow-step">
            <span class="step-num">{{ idx + 1 }}</span>
            <span class="step-label">{{ step }}</span>
          </div>
        </div>
      </div>
    </section>

    <!-- Role Access Section (#F4F6F8) -->
    <section id="roles" class="section-slate">
      <div class="landing-container">
        <div class="section-head">
          <span class="section-eyebrow">Portal Workspaces</span>
          <h2 class="section-h2">Tailored dashboards for every role</h2>
        </div>

        <div class="role-grid">
          <article v-for="r in roles" :key="r.title" class="role-card">
            <span class="meta-badge">{{ r.badge }}</span>
            <div class="role-head">
              <component :is="r.icon" :size="20" class="role-icon" />
              <h3>{{ r.title }}</h3>
            </div>
            <p>{{ r.summary }}</p>
          </article>
        </div>
      </div>
    </section>

    <!-- Closing CTA Banner (#0B1622) -->
    <section class="cta-banner">
      <div class="landing-container cta-inner">
        <div>
          <h2 class="cta-title">Ready to submit or manage a support request?</h2>
          <p class="cta-sub">Sign in with your university ID or email, or register a new student account.</p>
        </div>
        <div class="cta-actions">
          <router-link to="/register" class="btn-cta btn-cta--lg">Create Student Account</router-link>
          <router-link to="/login" class="btn-hero-outline">Sign in</router-link>
        </div>
      </div>
    </section>

    <!-- Compact Footer (#0B1622) -->
    <footer class="landing-footer">
      <div class="landing-container footer-inner">
        <div class="footer-brand">
          <span class="nav-logo nav-logo--sm"><Headset :size="15" /></span>
          <span>© {{ new Date().getFullYear() }} Kotebe University of Education — IoT Campus HelpDesk</span>
        </div>
        <div class="footer-links">
          <router-link to="/login">Sign in</router-link>
          <router-link to="/register">Register</router-link>
          <router-link to="/forgot-password">Reset password</router-link>
          <a href="#status">API Status</a>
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
  background: #ffffff;
  color: #1e293b;
}

.landing-container {
  width: 100%;
  max-width: 1200px;
  margin: 0 auto;
  padding: 0 1.5rem;
}

/* ── Top Navigation Bar ── */
.landing-nav {
  position: sticky;
  top: 0;
  z-index: 40;
  background: rgba(11, 22, 34, 0.96);
  backdrop-filter: blur(8px);
  border-bottom: 1px solid rgba(255, 255, 255, 0.08);
}

.nav-inner {
  height: 70px;
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 1rem;
}

.nav-brand {
  display: inline-flex;
  align-items: center;
  gap: 0.7rem;
  text-decoration: none;
  color: #ffffff;
}
.nav-brand:hover { text-decoration: none; }

.nav-logo {
  width: 38px;
  height: 38px;
  border-radius: 10px;
  background: #f5b800;
  color: #0b1622;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
}
.nav-logo--sm { width: 28px; height: 28px; border-radius: 7px; }

.nav-brand-text {
  display: flex;
  flex-direction: column;
  line-height: 1.15;
}
.nav-brand-text strong { font-size: 1rem; font-weight: 800; letter-spacing: -0.02em; }
.nav-brand-text span { font-size: 0.75rem; color: rgba(255, 255, 255, 0.65); }

.nav-links {
  display: flex;
  align-items: center;
  gap: 1.5rem;
}
.nav-links a {
  font-size: 0.9rem;
  font-weight: 500;
  color: rgba(255, 255, 255, 0.8);
  text-decoration: none;
  transition: color 0.15s;
}
.nav-links a:hover { color: #f5b800; text-decoration: none; }

.nav-actions {
  display: flex;
  align-items: center;
  gap: 0.65rem;
}

.btn-nav-ghost {
  display: inline-flex;
  align-items: center;
  gap: 0.4rem;
  padding: 0.55rem 0.95rem;
  border-radius: 8px;
  color: #ffffff;
  font-size: 0.875rem;
  font-weight: 600;
  text-decoration: none;
  transition: background 0.15s;
}
.btn-nav-ghost:hover { background: rgba(255, 255, 255, 0.1); text-decoration: none; }

.btn-cta {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 0.45rem;
  padding: 0.6rem 1.1rem;
  border-radius: 8px;
  background: #f5b800;
  color: #0b1622;
  font-size: 0.875rem;
  font-weight: 700;
  text-decoration: none;
  box-shadow: 0 3px 12px rgba(245, 184, 0, 0.3);
  transition: background 0.15s, transform 0.1s;
}
.btn-cta:hover { background: #d9a200; color: #0b1622; text-decoration: none; }
.btn-cta--lg { padding: 0.82rem 1.45rem; font-size: 0.95rem; }

.btn-hero-outline {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  padding: 0.82rem 1.4rem;
  border-radius: 8px;
  border: 1px solid rgba(255, 255, 255, 0.32);
  color: #ffffff;
  font-size: 0.95rem;
  font-weight: 600;
  text-decoration: none;
  transition: background 0.15s, border-color 0.15s;
}
.btn-hero-outline:hover {
  background: rgba(255, 255, 255, 0.1);
  border-color: rgba(255, 255, 255, 0.6);
  text-decoration: none;
}

/* ── Hero Section ── */
.hero {
  background:
    radial-gradient(circle at 82% 20%, rgba(245, 184, 0, 0.12), transparent 36%),
    linear-gradient(180deg, #0b1622 0%, #112233 100%);
  color: #ffffff;
  padding: 4.5rem 0 5rem;
}

.hero-grid {
  display: grid;
  grid-template-columns: minmax(0, 1.3fr) minmax(0, 0.9fr);
  gap: 3rem;
  align-items: center;
}

.hero-badge {
  display: inline-flex;
  align-items: center;
  gap: 0.45rem;
  padding: 0.34rem 0.82rem;
  border-radius: 9999px;
  background: rgba(245, 184, 0, 0.14);
  border: 1px solid rgba(245, 184, 0, 0.38);
  color: #f5b800;
  font-size: 0.8rem;
  font-weight: 600;
  margin-bottom: 1.35rem;
}

.hero-title {
  font-size: clamp(2.25rem, 5vw, 3.5rem);
  font-weight: 800;
  line-height: 1.1;
  letter-spacing: -0.03em;
  color: #ffffff;
  margin-bottom: 1.25rem;
}

.hero-body {
  font-size: 1rem;
  line-height: 1.6;
  color: rgba(255, 255, 255, 0.82);
  max-width: 560px;
  margin-bottom: 2rem;
}

.hero-actions {
  display: flex;
  flex-wrap: wrap;
  gap: 0.85rem;
  margin-bottom: 1.85rem;
}

.hero-meta {
  display: flex;
  flex-wrap: wrap;
  gap: 1.25rem;
  font-size: 0.8125rem;
  color: rgba(255, 255, 255, 0.72);
}
.hero-meta span { display: inline-flex; align-items: center; gap: 0.4rem; }
.hero-meta code {
  background: rgba(255, 255, 255, 0.12);
  color: #f5b800;
  padding: 0.1rem 0.38rem;
  font-size: 0.78rem;
}

/* ── Hero Snapshot Panel ── */
.hero-panel {
  background: #ffffff;
  color: #0b1622;
  border-radius: 14px;
  padding: 1.5rem;
  box-shadow: 0 24px 50px rgba(0, 0, 0, 0.35);
  border: 1px solid rgba(255, 255, 255, 0.18);
}

.hero-panel-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 0.5rem;
  padding-bottom: 0.9rem;
  margin-bottom: 0.75rem;
  border-bottom: 1px solid #e2e8f0;
}

.panel-label {
  font-size: 0.75rem;
  font-weight: 700;
  text-transform: uppercase;
  letter-spacing: 0.06em;
  color: #64748b;
}

.status-chip {
  display: inline-flex;
  align-items: center;
  gap: 0.4rem;
  padding: 0.25rem 0.65rem;
  border-radius: 9999px;
  font-size: 0.78rem;
  font-weight: 600;
}
.status-dot { width: 7px; height: 7px; border-radius: 50%; background: currentColor; }
.status-chip--online { background: #ecfdf5; color: #047857; }
.status-chip--offline { background: #fef2f2; color: #b91c1c; }
.status-chip--checking { background: #fff8db; color: #8a6400; }

.panel-row {
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: 0.55rem 0;
  border-bottom: 1px solid #f1f5f9;
  font-size: 0.875rem;
}
.panel-key { color: #64748b; font-weight: 500; }
.panel-val { font-weight: 600; color: #0b1622; }

.panel-workflow {
  margin-top: 1rem;
  padding-top: 0.85rem;
}
.lifecycle-pills {
  display: flex;
  flex-wrap: wrap;
  gap: 0.4rem;
  margin-top: 0.55rem;
}
.lifecycle-pill {
  padding: 0.22rem 0.6rem;
  border-radius: 9999px;
  background: #f4f6f8;
  border: 1px solid #e2e8f0;
  color: #334155;
  font-size: 0.75rem;
  font-weight: 600;
}

.panel-refresh {
  margin-top: 1.1rem;
  width: 100%;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 0.45rem;
  padding: 0.6rem 0.9rem;
  border-radius: 8px;
  border: 1px solid #cbd5e1;
  background: #f4f6f8;
  color: #0b1622;
  font-size: 0.82rem;
  font-weight: 600;
  cursor: pointer;
  transition: background 0.15s;
}
.panel-refresh:hover:not(:disabled) { background: #e2e8f0; }

/* ── Content Sections ── */
.section-slate { background: #f4f6f8; padding: 4.5rem 0; }
.section-white { background: #ffffff; padding: 3.75rem 0; }

.section-head { max-width: 680px; margin-bottom: 2.25rem; }
.section-eyebrow {
  display: inline-block;
  font-size: 0.78rem;
  font-weight: 700;
  text-transform: uppercase;
  letter-spacing: 0.08em;
  color: #0b1622;
  background: #fff8db;
  border: 1px solid #fde68a;
  padding: 0.2rem 0.65rem;
  border-radius: 9999px;
  margin-bottom: 0.85rem;
}

.section-h2 {
  font-size: clamp(1.75rem, 3vw, 2.25rem);
  font-weight: 800;
  color: #0b1622;
  letter-spacing: -0.025em;
  line-height: 1.2;
  margin-bottom: 0.75rem;
}

.section-lead {
  font-size: 1rem;
  line-height: 1.6;
  color: #475569;
}

/* ── Capability Cards ── */
.cap-grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 1.25rem;
}

.cap-card {
  background: #ffffff;
  border: 1px solid #e2e8f0;
  border-radius: 12px;
  padding: 1.5rem;
  display: flex;
  align-items: flex-start;
  gap: 1rem;
  box-shadow: 0 1px 3px rgba(11, 22, 34, 0.04);
  transition: box-shadow 0.16s, border-color 0.16s;
}
.cap-card:hover {
  box-shadow: 0 10px 24px rgba(11, 22, 34, 0.07);
  border-color: #cbd5e1;
}

.cap-icon {
  width: 44px;
  height: 44px;
  border-radius: 10px;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
}
.cap-icon--navy { background: #0b1622; color: #f5b800; }
.cap-icon--amber { background: #fff8db; color: #9a6e00; }
.cap-icon--teal { background: #f0fdfa; color: #0f766e; }
.cap-icon--blue { background: #eff6ff; color: #1d4ed8; }

.cap-content { flex: 1; min-width: 0; }
.cap-top {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 0.75rem;
  margin-bottom: 0.45rem;
  flex-wrap: wrap;
}
.cap-top h3 { font-size: 1.05rem; font-weight: 700; color: #0b1622; }
.cap-content p { font-size: 1rem; line-height: 1.6; color: #475569; }

.meta-badge {
  display: inline-flex;
  align-items: center;
  padding: 0.2rem 0.65rem;
  border-radius: 9999px;
  font-size: 0.78rem;
  font-weight: 600;
  background: #f4f6f8;
  color: #334155;
  border: 1px solid #e2e8f0;
  white-space: nowrap;
}
.meta-badge--ok { background: #ecfdf5; color: #047857; border-color: #a7f3d0; }
.meta-badge--warn { background: #fff8db; color: #8a6400; border-color: #fde68a; }
.meta-badge--err { background: #fef2f2; color: #b91c1c; border-color: #fecaca; }

.inline-recheck {
  margin-top: 0.75rem;
  display: inline-flex;
  align-items: center;
  gap: 0.35rem;
  background: none;
  border: none;
  color: #0b1622;
  font-size: 0.84rem;
  font-weight: 700;
  cursor: pointer;
  padding: 0;
  text-decoration: underline;
  text-underline-offset: 3px;
}

/* ── Workflow Track ── */
.workflow-track {
  display: grid;
  grid-template-columns: repeat(6, minmax(0, 1fr));
  gap: 0.85rem;
}
.workflow-step {
  background: #f4f6f8;
  border: 1px solid #e2e8f0;
  border-radius: 10px;
  padding: 1rem 0.9rem;
  display: flex;
  flex-direction: column;
  gap: 0.45rem;
}
.step-num {
  width: 26px;
  height: 26px;
  border-radius: 50%;
  background: #0b1622;
  color: #f5b800;
  font-size: 0.78rem;
  font-weight: 800;
  display: inline-flex;
  align-items: center;
  justify-content: center;
}
.step-label { font-size: 0.9rem; font-weight: 700; color: #0b1622; }

/* ── Role Cards ── */
.role-grid {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 1.25rem;
}
.role-card {
  background: #ffffff;
  border: 1px solid #e2e8f0;
  border-radius: 12px;
  padding: 1.5rem;
  box-shadow: 0 1px 3px rgba(11, 22, 34, 0.04);
}
.role-head {
  display: flex;
  align-items: center;
  gap: 0.55rem;
  margin: 0.9rem 0 0.5rem;
}
.role-head h3 { font-size: 1.05rem; font-weight: 700; color: #0b1622; }
.role-icon { color: #d9a200; }
.role-card p { font-size: 0.95rem; line-height: 1.6; color: #475569; }

/* ── Closing CTA & Footer ── */
.cta-banner {
  background: #0b1622;
  color: #ffffff;
  padding: 3.25rem 0;
  border-top: 3px solid #f5b800;
}
.cta-inner {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 1.5rem;
  flex-wrap: wrap;
}
.cta-title {
  font-size: clamp(1.5rem, 2.8vw, 2rem);
  font-weight: 800;
  color: #ffffff;
  letter-spacing: -0.02em;
}
.cta-sub { color: rgba(255, 255, 255, 0.78); font-size: 1rem; margin-top: 0.35rem; }
.cta-actions { display: flex; gap: 0.75rem; flex-wrap: wrap; }

.landing-footer {
  background: #08101a;
  color: rgba(255, 255, 255, 0.68);
  padding: 1.4rem 0;
  border-top: 1px solid rgba(255, 255, 255, 0.08);
  font-size: 0.84rem;
}
.footer-inner {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 1rem;
  flex-wrap: wrap;
}
.footer-brand { display: inline-flex; align-items: center; gap: 0.6rem; }
.footer-links { display: flex; gap: 1.25rem; flex-wrap: wrap; }
.footer-links a { color: rgba(255, 255, 255, 0.78); text-decoration: none; font-weight: 500; }
.footer-links a:hover { color: #f5b800; }

/* ── Responsive ── */
@media (max-width: 980px) {
  .hero-grid { grid-template-columns: 1fr; gap: 2.25rem; }
  .cap-grid { grid-template-columns: 1fr; }
  .role-grid { grid-template-columns: 1fr; }
  .workflow-track { grid-template-columns: repeat(3, minmax(0, 1fr)); }
}
@media (max-width: 768px) {
  .nav-links { display: none; }
  .hero { padding: 3rem 0 3.5rem; }
  .workflow-track { grid-template-columns: repeat(2, minmax(0, 1fr)); }
}
</style>
