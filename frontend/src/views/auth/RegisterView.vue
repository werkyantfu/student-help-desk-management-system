<script setup>
import { ref } from 'vue';
import { useRouter } from 'vue-router';
import { useAuthStore } from '../../stores/auth.js';
import { ROLE_DASHBOARDS } from '../../utils/constants.js';
import { TriangleAlert, GraduationCap, Wrench, Info } from 'lucide-vue-next';
import GuestLayout from '../../layouts/GuestLayout.vue';

const router = useRouter();
const auth   = useAuthStore();

const selectedRole = ref('student');

const roleOptions = [
  { key: 'student', label: 'Student',       sub: 'Service Requester — self-registration', icon: GraduationCap },
  { key: 'staff',   label: 'Staff',          sub: 'Technician / Manager / Admin',           icon: Wrench },
];

const form   = ref({ university_id: '', full_name: '', email: '', password: '', password_confirmation: '' });
const busy   = ref(false);
const errors = ref({});

async function submit() {
  if (selectedRole.value === 'staff') return;
  busy.value   = true;
  errors.value = {};
  try {
    const user = await auth.register(form.value);
    router.push(ROLE_DASHBOARDS[user.role] ?? '/student/dashboard');
  } catch (e) {
    errors.value = e.response?.data?.errors ?? {};
    if (!Object.keys(errors.value).length)
      errors.value._general = !e.response
        ? 'Cannot reach the server. Is the backend running on port 8000?'
        : (e.response.data?.message ?? 'Registration failed.');
  } finally { busy.value = false; }
}
</script>

<template>
  <GuestLayout>
    <!-- Heading -->
    <div class="form-head">
      <h2 class="form-heading">Create account</h2>
      <p class="form-sub">Select your account type to continue.</p>
    </div>

    <!-- Role selector -->
    <div class="role-selector" role="group" aria-label="Account type">
      <button
        v-for="r in roleOptions"
        :key="r.key"
        type="button"
        class="role-btn"
        :class="{ 'role-btn--on': selectedRole === r.key }"
        :aria-pressed="selectedRole === r.key"
        @click="selectedRole = r.key"
      >
        <span class="role-btn-icon">
          <component :is="r.icon" :size="17" />
        </span>
        <span class="role-btn-copy">
          <span class="role-btn-label">{{ r.label }}</span>
          <span class="role-btn-sub">{{ r.sub }}</span>
        </span>
        <!-- Active check mark -->
        <span v-if="selectedRole === r.key" class="role-btn-check" aria-hidden="true">✓</span>
      </button>
    </div>

    <!-- Staff: administrator-provisioned notice -->
    <div v-if="selectedRole === 'staff'" class="notice-box">
      <div class="notice-icon"><Info :size="18" /></div>
      <div class="notice-body">
        <p class="notice-title">Staff accounts are administrator-provisioned</p>
        <p class="notice-text">
          Technician, Facility Service Manager, and Admin accounts are created by a
          System Administrator. Contact the KIOT Campus IT department or your
          department head to request access.
        </p>
        <router-link to="/login" class="btn btn-primary btn-sm" style="margin-top:0.9rem;display:inline-flex">
          Go to Sign In
        </router-link>
      </div>
    </div>

    <!-- Student: registration form -->
    <form v-else @submit.prevent="submit" novalidate>
      <div v-if="errors._general" class="alert alert-error" style="margin-bottom:1rem">
        <TriangleAlert :size="14" /> {{ errors._general }}
      </div>

      <div class="field">
        <label class="label">University ID</label>
        <input v-model="form.university_id" class="input" required placeholder="e.g. ETS0001/15" autocomplete="off" />
        <span v-if="errors.university_id" class="field-error">{{ errors.university_id[0] }}</span>
      </div>

      <div class="field">
        <label class="label">Full name</label>
        <input v-model="form.full_name" class="input" required placeholder="Abebe Kebede" autocomplete="name" />
        <span v-if="errors.full_name" class="field-error">{{ errors.full_name[0] }}</span>
      </div>

      <div class="field">
        <label class="label">Email address</label>
        <input v-model="form.email" type="email" class="input" required placeholder="you@wu.edu.et" autocomplete="email" />
        <span v-if="errors.email" class="field-error">{{ errors.email[0] }}</span>
      </div>

      <div class="field">
        <label class="label">Password</label>
        <input v-model="form.password" type="password" class="input" required placeholder="Min. 8 characters" autocomplete="new-password" />
        <span v-if="errors.password" class="field-error">{{ errors.password[0] }}</span>
      </div>

      <div class="field" style="margin-bottom:1.5rem">
        <label class="label">Confirm password</label>
        <input v-model="form.password_confirmation" type="password" class="input" required placeholder="Repeat password" autocomplete="new-password" />
      </div>

      <button type="submit" class="btn btn-primary btn-block" :disabled="busy">
        <span v-if="busy" class="spinner" />
        {{ busy ? 'Creating account…' : 'Create student account' }}
      </button>

      <p class="foot-link">
        Already have an account? <router-link to="/login">Sign in</router-link>
      </p>
    </form>
  </GuestLayout>
</template>

<style scoped>
/* ── Heading ── */
.form-head   { margin-bottom: 1.25rem; }
.form-heading {
  font-size: 1.3rem;
  font-weight: 800;
  color: var(--navy);
  margin-bottom: 0.2rem;
  letter-spacing: -0.015em;
}
.form-sub { font-size: 0.82rem; color: var(--gray-500); }

/* ── Role Selector ── */
.role-selector {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 0.6rem;
  margin-bottom: 1.35rem;
}

.role-btn {
  position: relative;
  display: flex;
  align-items: center;
  gap: 0.6rem;
  padding: 0.78rem 0.85rem;
  border-radius: 10px;
  border: 1.5px solid var(--border-strong);
  background: var(--white);
  color: var(--gray-700);
  cursor: pointer;
  text-align: left;
  transition: border-color 0.14s, background 0.14s, box-shadow 0.14s, color 0.14s;
}
.role-btn:hover {
  border-color: var(--amber);
  background: #fffbeb;
  color: var(--navy);
}
.role-btn--on {
  border-color: var(--amber);
  background: #fffbeb;
  color: var(--navy);
  box-shadow: 0 0 0 3px rgba(245, 184, 0, 0.18), 0 2px 8px rgba(245, 184, 0, 0.14);
}

.role-btn-icon {
  width: 32px;
  height: 32px;
  border-radius: 8px;
  background: var(--canvas);
  display: inline-flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
  color: var(--gray-500);
  transition: background 0.14s, color 0.14s;
}
.role-btn--on .role-btn-icon {
  background: var(--amber);
  color: #0b1d3a;
}

.role-btn-copy {
  display: flex;
  flex-direction: column;
  line-height: 1.25;
  min-width: 0;
}
.role-btn-label {
  font-size: 0.88rem;
  font-weight: 700;
  letter-spacing: -0.01em;
}
.role-btn-sub {
  font-size: 0.69rem;
  color: var(--gray-500);
  font-weight: 400;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}
.role-btn--on .role-btn-sub { color: #7c5800; }

/* Active check mark */
.role-btn-check {
  position: absolute;
  top: 0.42rem;
  right: 0.52rem;
  font-size: 0.72rem;
  font-weight: 800;
  color: var(--amber-dark, #c98f00);
}

/* ── Staff Notice Box ── */
.notice-box {
  display: flex;
  gap: 0.9rem;
  align-items: flex-start;
  padding: 1.15rem 1.1rem;
  border-radius: 12px;
  background: var(--primary-light);
  border: 1px solid var(--primary-soft);
}
.notice-icon {
  width: 36px;
  height: 36px;
  border-radius: 9px;
  background: var(--primary);
  color: #fff;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
  margin-top: 1px;
}
.notice-title {
  font-size: 0.9rem;
  font-weight: 700;
  color: var(--navy);
  margin-bottom: 0.35rem;
}
.notice-text {
  font-size: 0.82rem;
  color: var(--gray-700);
  line-height: 1.55;
}

/* ── Form fields ── */
.field {
  display: flex;
  flex-direction: column;
  gap: 0.3rem;
  margin-bottom: 0.85rem;
}

/* ── Footer link ── */
.foot-link {
  text-align: center;
  margin-top: 1rem;
  font-size: 0.83rem;
  color: var(--gray-500);
}
</style>
