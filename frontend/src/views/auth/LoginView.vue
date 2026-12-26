<script setup>
import { ref, computed } from 'vue';
import { useRouter, useRoute } from 'vue-router';
import { Eye, EyeOff, TriangleAlert, LogIn, GraduationCap, Wrench } from 'lucide-vue-next';
import { useAuthStore } from '../../stores/auth.js';
import { ROLE_DASHBOARDS } from '../../utils/constants.js';
import GuestLayout from '../../layouts/GuestLayout.vue';

const router = useRouter();
const route  = useRoute();
const auth   = useAuthStore();

const form   = ref({ login: '', password: '' });
const busy   = ref(false);
const error  = ref('');
const showPw = ref(false);

// Role hint — purely visual. Actual role is determined by the backend token.
const selectedRoleHint = ref('student');

const roleHints = [
  { key: 'student', label: 'Student', sub: 'Service Requester', icon: GraduationCap },
  { key: 'staff',   label: 'Staff',   sub: 'Technician / Manager / Admin', icon: Wrench },
];

async function submit() {
  busy.value  = true;
  error.value = '';
  try {
    const user = await auth.login(form.value);
    const dest = route.query.redirect
      || ROLE_DASHBOARDS[user.role]
      || '/student/dashboard';
    router.push(dest);
  } catch (e) {
    if (!e.response) {
      error.value = 'Cannot reach the server. Make sure the backend is running on port 8000.';
    } else {
      error.value = e.response.data?.message ?? 'Invalid credentials.';
    }
  } finally {
    busy.value = false;
  }
}
</script>

<template>
  <GuestLayout>
    <form @submit.prevent="submit">
      <h2 class="form-heading">Sign in to your account</h2>
      <p class="form-sub">Select your role, then enter your credentials.</p>

      <!-- Role Selector (visual hint only — backend enforces the real role) -->
      <div class="role-tabs">
        <button
          v-for="r in roleHints"
          :key="r.key"
          type="button"
          class="role-tab"
          :class="{ 'role-tab--active': selectedRoleHint === r.key }"
          @click="selectedRoleHint = r.key"
        >
          <component :is="r.icon" :size="18" />
          <span class="role-tab-text">
            <strong>{{ r.label }}</strong>
            <small>{{ r.sub }}</small>
          </span>
        </button>
      </div>

      <div v-if="error" class="alert alert-error" style="margin-bottom:1rem">
        <TriangleAlert :size="15" /> {{ error }}
      </div>

      <div class="form-group" style="margin-bottom:1rem">
        <label class="label">
          {{ selectedRoleHint === 'student' ? 'University ID or Email' : 'Email address' }}
        </label>
        <input
          v-model="form.login"
          type="text"
          class="input"
          required
          :placeholder="selectedRoleHint === 'student' ? 'e.g. ETS0001/15 or you@wu.edu.et' : 'you@wu.edu.et'"
          autocomplete="username"
        />
      </div>

      <div class="form-group" style="margin-bottom:1.75rem;position:relative">
        <label class="label">Password</label>
        <input
          v-model="form.password"
          :type="showPw ? 'text' : 'password'"
          class="input"
          required
          placeholder="••••••••"
          autocomplete="current-password"
          style="padding-right:2.75rem"
        />
        <button
          type="button"
          class="pw-toggle"
          :aria-label="showPw ? 'Hide password' : 'Show password'"
          @click="showPw = !showPw"
        >
          <EyeOff v-if="showPw" :size="16" />
          <Eye v-else :size="16" />
        </button>
      </div>

      <button type="submit" class="btn btn-primary btn-block" :disabled="busy">
        <span v-if="busy" class="spinner"></span>
        <LogIn v-else :size="16" />
        {{ busy ? 'Signing in…' : 'Sign in' }}
      </button>

      <div class="form-footer-links">
        <span>No account? <router-link to="/register">Register</router-link></span>
        <router-link to="/forgot-password" class="text-muted" style="font-size:0.82rem">Forgot password?</router-link>
      </div>

      <!-- Staff note -->
      <div v-if="selectedRoleHint === 'staff'" class="info-note">
        Staff accounts (Technicians, Managers, Administrators) are created by a System Administrator.
        Contact your IT department if you need access.
      </div>
    </form>
  </GuestLayout>
</template>

<style scoped>
.form-heading {
  font-size: 1.25rem;
  font-weight: 800;
  color: var(--navy);
  margin-bottom: 0.25rem;
}
.form-sub {
  font-size: 0.82rem;
  color: var(--gray-500);
  margin-bottom: 1.35rem;
}

/* ── Role Selector Tabs ── */
.role-tabs {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 0.65rem;
  margin-bottom: 1.35rem;
}

.role-tab {
  display: flex;
  align-items: center;
  gap: 0.65rem;
  padding: 0.72rem 0.9rem;
  border-radius: 10px;
  border: 1.5px solid var(--border);
  background: var(--canvas);
  color: var(--gray-600);
  cursor: pointer;
  transition: border-color 0.15s, background 0.15s, box-shadow 0.15s, color 0.15s;
  text-align: left;
}

.role-tab:hover {
  border-color: var(--amber);
  background: var(--amber-light);
  color: var(--navy);
}

.role-tab--active {
  border-color: var(--amber);
  background: var(--amber-light);
  color: var(--navy);
  box-shadow: 0 2px 8px rgba(245, 184, 0, 0.22);
}

.role-tab-text {
  display: flex;
  flex-direction: column;
  line-height: 1.2;
  min-width: 0;
}
.role-tab-text strong {
  font-size: 0.88rem;
  font-weight: 700;
}
.role-tab-text small {
  font-size: 0.71rem;
  color: var(--gray-500);
  font-weight: 400;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}
.role-tab--active .role-tab-text small { color: #7c5800; }

/* ── Password toggle ── */
.pw-toggle {
  position: absolute;
  right: 0.75rem;
  bottom: 0.6rem;
  display: inline-flex;
  align-items: center;
  background: none;
  border: none;
  cursor: pointer;
  color: var(--gray-400);
  padding: 0.25rem;
  border-radius: 6px;
}
.pw-toggle:hover { color: var(--gray-700); }
.pw-toggle svg { display: block; }

/* ── Footer links ── */
.form-footer-links {
  display: flex;
  align-items: center;
  justify-content: space-between;
  margin-top: 1.1rem;
  font-size: 0.84rem;
  color: var(--gray-500);
  flex-wrap: wrap;
  gap: 0.5rem;
}

/* ── Info note ── */
.info-note {
  margin-top: 1rem;
  padding: 0.72rem 0.9rem;
  border-radius: 8px;
  background: var(--primary-light);
  border: 1px solid var(--primary-soft);
  color: #1e40af;
  font-size: 0.8rem;
  line-height: 1.5;
}
</style>
