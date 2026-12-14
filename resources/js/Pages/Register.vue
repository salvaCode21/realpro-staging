<template>
  <AppLayout :publicPage="true">
    <div class="screen">
      <div class="glow1"></div>
      <div class="glow2"></div>

      <div class="inner">
        <!-- Item 7, 23 Oct 2026: "Join Us" shouldn't be a one-way door -- a visitor not ready
             to commit yet can still get back to the landing page from here. -->
        <div class="back-home" @click="router.visit('/')">← Back to Home</div>
        <div class="title">Create your<br><em>account</em></div>
        <div class="sub">Join India's co-ownership platform</div>

        <form @submit.prevent="submit">
          <div class="field-wrap">
            <input
              v-model="form.name"
              type="text"
              placeholder="Your full name"
              :class="['field', { active: focused === 'name', filled: form.name }]"
              @focus="focused = 'name'"
              @blur="focused = ''"
              autocomplete="name"
            />
            <div v-if="form.errors.name" class="err">{{ form.errors.name }}</div>
          </div>

          <div class="field-wrap">
            <div :class="['field phone-field', { active: focused === 'phone', filled: form.phone }]">
              <span class="prefix">+91</span>
              <input
                v-model="form.phone"
                type="tel"
                placeholder="Mobile number"
                @focus="focused = 'phone'"
                @blur="focused = ''"
                maxlength="10"
                autocomplete="tel"
              />
            </div>
            <div v-if="form.errors.phone" class="err">{{ form.errors.phone }}</div>
          </div>

          <div class="field-wrap">
            <input
              v-model="form.city"
              type="text"
              placeholder="Your city"
              :class="['field', { active: focused === 'city', filled: form.city }]"
              @focus="focused = 'city'"
              @blur="focused = ''"
              autocomplete="address-level2"
            />
            <div v-if="form.errors.city" class="err">{{ form.errors.city }}</div>
          </div>

          <button type="submit" class="btn" :disabled="form.processing">
            <span v-if="!form.processing">GET OTP →</span>
            <span v-else>Sending OTP...</span>
          </button>
        </form>

        <div class="note">OTP sent via <em>SMS</em></div>

        <div class="login-link">
          Already have an account?<br />
          <a href="/login" class="login-link-btn">Log in →</a>
        </div>
      </div>
    </div>
  </AppLayout>
</template>

<script setup>
import { ref } from 'vue'
import { router, useForm } from '@inertiajs/vue3'
import AppLayout from '@/Layouts/AppLayout.vue'

const focused = ref('')

const form = useForm({
  name: '',
  phone: '',
  city: '',
})

const submit = () => {
  form.post('/register', {
    onSuccess: () => form.reset(),
  })
}
</script>

<style scoped>
.screen {
  min-height: calc(100vh - 60px);
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 40px 20px;
  position: relative;
  overflow: hidden;
}
.glow1 {
  position: absolute;
  width: 300px; height: 300px;
  border-radius: 50%;
  background: radial-gradient(circle, rgba(15,118,110,0.1), transparent 70%);
  top: -80px; right: -80px;
  pointer-events: none;
}
.glow2 {
  position: absolute;
  width: 200px; height: 200px;
  border-radius: 50%;
  background: radial-gradient(circle, rgba(15,118,110,0.06), transparent 70%);
  bottom: -60px; left: -60px;
  pointer-events: none;
}
.inner {
  width: 100%;
  max-width: 380px;
  position: relative;
}
/* 28 Oct 2026: a visitor landing here from the Exit Your Investment card (not logged in yet)
   found this -- and the "Log in" link below -- too small/light to notice. Both are now real,
   visible pill buttons instead of faint text links. */
.back-home {
  display: inline-block;
  font-size: 15px;
  color: var(--text-2);
  background: var(--surface);
  border: 1px solid var(--border);
  border-radius: 999px;
  padding: 10px 18px;
  cursor: pointer;
  margin-bottom: 22px;
  font-weight: 700;
}
.back-home:hover { color: var(--primary-text); border-color: var(--primary); }
.title {
  font-size: 32px;
  font-weight: 700;
  color: var(--text);
  letter-spacing: -.03em;
  line-height: 1.1;
  margin-bottom: 8px;
}
.title em {
  font-style: normal;
  color: var(--primary-text);
}
.sub {
  font-size: 14px;
  color: var(--subtle);
  margin-bottom: 28px;
}
.field-wrap {
  margin-bottom: 12px;
}
.field {
  width: 100%;
  background: var(--surface);
  border: 1px solid var(--border);
  border-radius: 10px;
  padding: 13px 16px;
  font-size: 15px;
  color: var(--muted);
  outline: none;
  transition: border-color .2s, color .2s;
  box-sizing: border-box;
}
.field.active {
  border-color: var(--primary);
  color: var(--text);
}
.field.filled {
  border-color: var(--primary);
  color: var(--primary-text);
}
.phone-field {
  display: flex;
  align-items: center;
  gap: 10px;
  padding: 0 16px;
}
.phone-field input {
  background: none;
  border: none;
  outline: none;
  font-size: 15px;
  color: inherit;
  flex: 1;
  padding: 13px 0;
}
.prefix {
  font-size: 15px;
  color: var(--subtle);
  font-weight: 500;
  flex-shrink: 0;
}
.phone-field.active .prefix { color: var(--primary-text); }
.phone-field.filled .prefix { color: var(--primary-text); }
.btn {
  width: 100%;
  background: var(--primary);
  color: #fff;
  border: none;
  border-radius: 10px;
  padding: 14px;
  font-size: 15px;
  font-weight: 700;
  letter-spacing: -.01em;
  cursor: pointer;
  margin-top: 8px;
  transition: opacity .2s;
}
.btn:disabled { opacity: .5; cursor: not-allowed; }
.btn:hover:not(:disabled) { opacity: .9; }
.note {
  font-size: 13px;
  color: var(--text);
  text-align: center;
  margin-top: 12px;
}
.note em { font-style: normal; color: var(--primary-text); }
.err {
  font-size: 13px;
  color: var(--danger);
  margin-top: 4px;
  padding-left: 4px;
}
.login-link {
  font-size: 14px;
  color: var(--muted);
  text-align: center;
  margin-top: 20px;
}
.login-link-btn {
  display: inline-block;
  color: #fff;
  background: var(--primary);
  text-decoration: none;
  font-weight: 700;
  font-size: 15px;
  padding: 9px 18px;
  border-radius: 999px;
  margin-top: 8px;
}
.login-link-btn:hover { opacity: .9; }
</style>
