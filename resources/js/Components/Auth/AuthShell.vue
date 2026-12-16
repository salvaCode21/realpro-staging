<template>
  <AppLayout :publicPage="true">
    <div class="auth">
      <div class="auth-glow1"></div>
      <div class="auth-glow2"></div>
      <div class="auth-inner" :class="{ wide }">
        <div v-if="backHome" class="auth-back" @click="router.visit('/')">← Back to Home</div>
        <slot />
      </div>
    </div>
  </AppLayout>
</template>

<script setup>
import { router } from '@inertiajs/vue3'
import AppLayout from '@/Layouts/AppLayout.vue'

defineProps({
  backHome: { type: Boolean, default: true },
  wide: { type: Boolean, default: false },
})
</script>

<!-- Not scoped on purpose: shared by Register / Login / ForgotPassword / Onboarding/Role.
     Everything is namespaced under .auth so it can't leak into other pages. -->
<style>
.auth {
  min-height: calc(100vh - 60px);
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 40px 20px;
  position: relative;
  overflow: hidden;
}
.auth-glow1, .auth-glow2 { position: absolute; border-radius: 50%; pointer-events: none; }
.auth-glow1 { width: 300px; height: 300px; top: -80px; right: -80px; background: radial-gradient(circle, rgba(15,118,110,0.1), transparent 70%); }
.auth-glow2 { width: 200px; height: 200px; bottom: -60px; left: -60px; background: radial-gradient(circle, rgba(15,118,110,0.06), transparent 70%); }
.auth-inner { width: 100%; max-width: 400px; position: relative; }
.auth-inner.wide { max-width: 640px; }

.auth-back {
  display: inline-block; font-size: 15px; font-weight: 700; color: var(--text-2);
  background: var(--surface); border: 1px solid var(--border); border-radius: 999px;
  padding: 10px 18px; cursor: pointer; margin-bottom: 22px;
}
.auth-back:hover { color: var(--primary-text); border-color: var(--primary); }

.auth .title { font-size: 32px; font-weight: 700; color: var(--text); letter-spacing: -.03em; line-height: 1.1; margin-bottom: 8px; }
.auth .title em { font-style: normal; color: var(--primary-text); }
.auth .sub { font-size: 14px; color: var(--subtle); margin-bottom: 24px; }

.auth .steps { display: flex; gap: 6px; margin-bottom: 22px; }
.auth .steps span { flex: 1; height: 4px; border-radius: 2px; background: var(--border); }
.auth .steps span.on { background: var(--primary); }

.auth .field-wrap { margin-bottom: 12px; }
.auth .label { display: block; font-size: 13px; font-weight: 600; color: var(--text-2); margin: 0 0 6px 2px; }
.auth .field {
  width: 100%; box-sizing: border-box; background: var(--surface); border: 1px solid var(--border);
  border-radius: 10px; padding: 13px 16px; font-size: 15px; color: var(--text); outline: none;
  transition: border-color .2s;
}
.auth .field:focus, .auth .field:focus-within { border-color: var(--primary); }
.auth .phone-field { display: flex; align-items: center; gap: 10px; padding: 0 16px; }
.auth .phone-field input, .auth .pw-field input {
  background: none; border: none; outline: none; font-size: 15px; color: inherit; flex: 1; padding: 13px 0; min-width: 0;
}
.auth .prefix { font-size: 15px; color: var(--subtle); font-weight: 500; flex-shrink: 0; }
.auth .pw-field { display: flex; align-items: center; gap: 8px; padding: 0 8px 0 16px; }
.auth .pw-toggle { background: none; border: 0; color: var(--subtle); font: inherit; font-size: 13px; font-weight: 600; cursor: pointer; padding: 6px 8px; }
.auth .otp-field { text-align: center; font-size: 22px; letter-spacing: .4em; font-variant-numeric: tabular-nums; }
.auth .hint { font-size: 12px; color: var(--subtle); margin: 6px 0 0 4px; }

.auth .btn {
  width: 100%; background: var(--primary); color: #fff; border: none; border-radius: 10px; padding: 14px;
  font-size: 15px; font-weight: 700; cursor: pointer; margin-top: 8px; transition: opacity .2s;
}
.auth .btn:disabled { opacity: .5; cursor: not-allowed; }
.auth .btn:hover:not(:disabled) { opacity: .9; }
.auth .btn-outline { background: transparent; color: var(--primary-text); border: 1px solid var(--primary); }

.auth .err { font-size: 13px; color: var(--danger); margin-top: 4px; padding-left: 4px; }
.auth .err-block { margin: 0 0 12px; padding: 10px 12px; border-radius: 8px; background: rgba(220, 38, 38, .06); }
.auth .info { font-size: 14px; color: var(--text-2); margin-bottom: 14px; line-height: 1.5; }
.auth .info strong { color: var(--text); letter-spacing: .04em; }
.auth .link-btn { background: none; border: 0; padding: 0 0 0 6px; color: var(--primary-text); font: inherit; font-weight: 700; cursor: pointer; }
.auth .link-btn:disabled { opacity: .5; cursor: default; }
.auth .center { text-align: center; }
.auth .resend { margin-top: 14px; text-align: center; font-size: 14px; color: var(--subtle); }
.auth .row-between { display: flex; justify-content: space-between; align-items: center; margin: 2px 0 6px; font-size: 14px; }
.auth .footer-link { font-size: 14px; color: var(--muted); text-align: center; margin-top: 22px; }
.auth .pill-link {
  display: inline-block; color: #fff; background: var(--primary); text-decoration: none; font-weight: 700;
  font-size: 15px; padding: 9px 18px; border-radius: 999px; margin-top: 8px;
}
.auth .pill-link:hover { opacity: .9; }
</style>
