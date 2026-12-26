<script setup>
import { ref, computed } from 'vue';
import { useRouter } from 'vue-router';
import { useAuthStore } from '../../stores/auth.js';
import { ROLE_DASHBOARDS } from '../../utils/constants.js';
import { TriangleAlert, GraduationCap, Wrench, Info, Eye, EyeOff } from 'lucide-vue-next';
import GuestLayout from '../../layouts/GuestLayout.vue';

const router = useRouter();
const auth   = useAuthStore();

const selectedRole = ref('student');
const showPassword = ref(false);
const showConfirm  = ref(false);

const roleOptions = [
  { key: 'student', label: 'Student', sub: 'Self-registration', icon: GraduationCap },
  { key: 'staff',   label: 'Staff',   sub: 'Admin-provisioned', icon: Wrench },
];

const form   = ref({ university_id: '', full_name: '', email: '', password: '', password_confirmation: '' });
const busy   = ref(false);
const errors = ref({});

const passwordsMismatch = computed(() =>
  Boolean(form.value.password_confirmation) &&
  form.value.password !== form.value.password_confirmation
);

function clearFieldError(field) {
  if (errors.value[field]) {
    const next = { ...errors.value };
    delete next[field];
    errors.value = next;
  }
  if (errors.value._general) {
    const next = { ...errors.value };
    delete next._general;
    errors.value = next;
  }
}

async function submit() {
  if (selectedRole.value === 'staff') return;
  errors.value = {};

  if (form.value.password.length < 8) {
    errors.value.password = ['Password must be at least 8 characters.'];
    return;
  }
  if (form.value.password !== form.value.password_confirmation) {
    errors.value.password_confirmation = ['Passwords do not match.'];
    return;
  }

  busy.value = true;
  try {
    const user = await auth.register(form.value);
    router.push(ROLE_DASHBOARDS[user.role] ?? '/student/dashboard');
  } catch (e) {
    errors.value = e.response?.data?.errors ?? {};
    if (!Object.keys(errors.value).length) {
      errors.value._general = !e.response
        ? 'Cannot reach the server. Is the backend running on port 8000?'
        : (e.response.data?.message ?? 'Registration failed.');
    }
  } finally {
    busy.value = false;
  }
}
</script>

<template>
  <GuestLayout>
    <div class="auth-container">
      <!-- Heading -->
      <div class="form-head">
        <h2 class="form-heading">Create account</h2>
        <p class="form-sub">Select your account type to continue.</p>
      </div>

      <!-- Role selector -->
      <div class="role-selector" role="radiogroup" aria-label="Account type">
        <button
          v-for="r in roleOptions"
          :key="r.key"
          type="button"
          role="radio"
          class="role-btn"
          :class="{ 'role-btn--on': selectedRole === r.key }"
          :aria-checked="selectedRole === r.key"
          @click="selectedRole = r.key"
        >
          <span class="role-btn-icon" aria-hidden="true">
            <component :is="r.icon" :size="16" />
          </span>
          <span class="role-btn-copy">
            <span class="role-btn-label">{{ r.label }}</span>
            <span class="role-btn-sub">{{ r.sub }}</span>
          </span>
          <span v-if="selectedRole === r.key" class="role-btn-check" aria-hidden="true">✓</span>
        </button>
      </div>

      <!-- Staff: administrator-provisioned notice -->
      <div v-if="selectedRole === 'staff'" class="notice-box" role="note">
        <div class="notice-icon" aria-hidden="true"><Info :size="17" /></div>
        <div class="notice-body">
          <p class="notice-title">Staff accounts are administrator-provisioned</p>
          <p class="notice-text">
            Technician, Facility Service Manager, and Admin accounts are created by a
            System Administrator. Contact the KIOT Campus IT department or your
            department head to request access.
          </p>
          <router-link to="/login" class="btn btn-primary btn-sm notice-cta">
            Go to Sign In
          </router-link>
        </div>
      </div>

      <!-- Student: registration form -->
      <form v-else class="register-form" @submit.prevent="submit" novalidate>
        <div v-if="errors._general" class="alert alert-error" role="alert">
          <TriangleAlert :size="14" /> {{ errors._general }}
        </div>

        <div class="field">
          <label class="label" for="reg-uid">University ID</label>
          <input
            id="reg-uid"
            v-model.trim="form.university_id"
            class="input"
            :class="{ 'input--error': errors.university_id }"
            :aria-invalid="Boolean(errors.university_id)"
            required
            placeholder="e.g. ETS0001/15"
            autocomplete="off"
            @input="clearFieldError('university_id')"
          />
          <span v-if="errors.university_id" class="field-error">{{ errors.university_id[0] }}</span>
        </div>

        <div class="field">
          <label class="label" for="reg-name">Full name</label>
          <input
            id="reg-name"
            v-model="form.full_name"
            class="input"
            :class="{ 'input--error': errors.full_name }"
            :aria-invalid="Boolean(errors.full_name)"
            required
            placeholder="Abebe Kebede"
            autocomplete="name"
            @input="clearFieldError('full_name')"
          />
          <span v-if="errors.full_name" class="field-error">{{ errors.full_name[0] }}</span>
        </div>

        <div class="field">
          <label class="label" for="reg-email">Email address</label>
          <input
            id="reg-email"
            v-model.trim="form.email"
            type="email"
            class="input"
            :class="{ 'input--error': errors.email }"
            :aria-invalid="Boolean(errors.email)"
            required
            placeholder="you@gmail.com"
            autocomplete="email"
            @input="clearFieldError('email')"
          />
          <span v-if="errors.email" class="field-error">{{ errors.email[0] }}</span>
        </div>

        <div class="field">
          <label class="label" for="reg-pass">Password</label>
          <div class="input-wrap">
            <input
              id="reg-pass"
              v-model="form.password"
              :type="showPassword ? 'text' : 'password'"
              class="input input--has-toggle"
              :class="{ 'input--error': errors.password }"
              :aria-invalid="Boolean(errors.password)"
              required
              placeholder="Min. 8 characters"
              autocomplete="new-password"
              @input="clearFieldError('password')"
            />
            <button
              type="button"
              class="toggle-btn"
              :aria-label="showPassword ? 'Hide password' : 'Show password'"
              @click="showPassword = !showPassword"
            >
              <EyeOff v-if="showPassword" :size="15" />
              <Eye v-else :size="15" />
            </button>
          </div>
          <span v-if="errors.password" class="field-error">{{ errors.password[0] }}</span>
        </div>

        <div class="field field--last">
          <label class="label" for="reg-pass-confirm">Confirm password</label>
          <div class="input-wrap">
            <input
              id="reg-pass-confirm"
              v-model="form.password_confirmation"
              :type="showConfirm ? 'text' : 'password'"
              class="input input--has-toggle"
              :class="{ 'input--error': errors.password_confirmation || passwordsMismatch }"
              :aria-invalid="Boolean(errors.password_confirmation || passwordsMismatch)"
              required
              placeholder="Repeat password"
              autocomplete="new-password"
              @input="clearFieldError('password_confirmation')"
            />
            <button
              type="button"
              class="toggle-btn"
              :aria-label="showConfirm ? 'Hide confirmation password' : 'Show confirmation password'"
              @click="showConfirm = !showConfirm"
            >
              <EyeOff v-if="showConfirm" :size="15" />
              <Eye v-else :size="15" />
            </button>
          </div>
          <span v-if="errors.password_confirmation" class="field-error">
            {{ errors.password_confirmation[0] }}
          </span>
          <span v-else-if="passwordsMismatch" class="field-error">
            Passwords do not match
          </span>
        </div>

        <button type="submit" class="btn btn-primary btn-block" :disabled="busy">
          <span v-if="busy" class="spinner" />
          {{ busy ? 'Creating account…' : 'Create student account' }}
        </button>

        <p class="foot-link">
          Already have an account? <router-link to="/login">Sign in</router-link>
        </p>
      </form>
    </div>
  </GuestLayout>
</template>

<style scoped>
/* ── Shared Width Container ── */
.auth-container {
  width: 100%;
  max-width: 460px;
  margin: 0 auto;
}

/* ── Heading ── */
.form-head {
  margin-bottom: 1rem;
}
.form-heading {
  font-size: 1.25rem;
  font-weight: 800;
  color: var(--navy);
  margin-bottom: 0.15rem;
  letter-spacing: -0.015em;
}
.form-sub {
  font-size: 0.8rem;
  color: var(--gray-500);
}

/* ── Role Selector (equal 50/50 width, no overflow) ── */
.role-selector {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 0.625rem;
  width: 100%;
  margin-bottom: 1.15rem;
}

.role-btn {
  position: relative;
  display: flex;
  align-items: center;
  gap: 0.55rem;
  min-width: 0;
  width: 100%;
  padding: 0.7rem 1.35rem 0.7rem 0.72rem;
  border-radius: 10px;
  border: 1.5px solid var(--border-strong);
  background: var(--white);
  color: var(--gray-700);
  cursor: pointer;
  text-align: left;
  box-sizing: border-box;
  overflow: hidden;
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
  width: 30px;
  height: 30px;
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
  flex: 1 1 0;
  display: flex;
  flex-direction: column;
  line-height: 1.2;
  min-width: 0;
  overflow: hidden;
}
.role-btn-label {
  font-size: 0.85rem;
  font-weight: 700;
  letter-spacing: -0.01em;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}
.role-btn-sub {
  font-size: 0.7rem;
  color: var(--gray-500);
  font-weight: 400;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}
.role-btn--on .role-btn-sub {
  color: #7c5800;
}

.role-btn-check {
  position: absolute;
  top: 0.36rem;
  right: 0.46rem;
  font-size: 0.7rem;
  font-weight: 800;
  color: var(--amber-dark, #c98f00);
}

/* ── Staff Notice Box ── */
.notice-box {
  width: 100%;
  display: flex;
  gap: 0.75rem;
  align-items: flex-start;
  padding: 0.95rem 1rem;
  border-radius: 12px;
  background: var(--primary-light);
  border: 1px solid var(--primary-soft);
}
.notice-icon {
  width: 32px;
  height: 32px;
  border-radius: 8px;
  background: var(--primary);
  color: #fff;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
  margin-top: 1px;
}
.notice-title {
  font-size: 0.86rem;
  font-weight: 700;
  color: var(--navy);
  margin-bottom: 0.25rem;
}
.notice-text {
  font-size: 0.79rem;
  color: var(--gray-700);
  line-height: 1.48;
}
.notice-cta {
  margin-top: 0.75rem;
  display: inline-flex;
}

/* ── Form fields ── */
.register-form {
  width: 100%;
}
.alert {
  display: flex;
  align-items: center;
  gap: 0.45rem;
  margin-bottom: 0.85rem;
}
.field {
  display: flex;
  flex-direction: column;
  gap: 0.25rem;
  margin-bottom: 0.7rem;
}
.field--last {
  margin-bottom: 1.1rem;
}
.input-wrap {
  position: relative;
  display: flex;
  align-items: center;
}
.input--has-toggle {
  padding-right: 2.35rem;
}
.input--error {
  border-color: #dc2626 !important;
}
.toggle-btn {
  position: absolute;
  right: 0.55rem;
  background: transparent;
  border: 0;
  color: var(--gray-500);
  cursor: pointer;
  padding: 0.25rem;
  display: inline-flex;
  align-items: center;
}
.toggle-btn:hover {
  color: var(--navy);
}
.field-error {
  font-size: 0.74rem;
  color: #dc2626;
}

/* ── Footer link ── */
.foot-link {
  text-align: center;
  margin-top: 0.85rem;
  font-size: 0.8rem;
  color: var(--gray-500);
}

@media (max-width: 500px) {
  .role-selector {
    grid-template-columns: 1fr;
  }
}
</style>