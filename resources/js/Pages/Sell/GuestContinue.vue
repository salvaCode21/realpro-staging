<template>
  <AppLayout>
    <div class="screen">
      <div class="card">
        <div class="icon">✓</div>
        <div class="title">Thanks, {{ sellerName }} — your details are saved</div>
        <div class="body">
          For submitting {{ listingIntent === 'lease' ? 'your property for Lease' : 'your property for Sale' }},
          you may log in please. Your draft stays right here — log in and you'll land straight back in Step 2,
          nothing to re-enter.
        </div>
        <div class="actions">
          <button class="btn-main" @click="router.visit('/register')">Log In to Continue →</button>
          <button class="btn-back" @click="router.visit('/')">← Back to Home</button>
        </div>
      </div>
    </div>
  </AppLayout>
</template>

<script setup>
import { router } from '@inertiajs/vue3'
import AppLayout from '@/Layouts/AppLayout.vue'

defineProps({ propertyId: String, sellerName: String, listingIntent: String })
</script>

<style scoped>
.screen { min-height: calc(100vh - 60px); display: flex; align-items: center; justify-content: center; padding: 40px 20px; }
.card { max-width: 420px; width: 100%; background: var(--surface); border: 1px solid var(--border); border-radius: 16px; padding: 32px 28px; text-align: center; }
.icon { width: 48px; height: 48px; border-radius: 50%; background: rgba(15,118,110,0.12); color: var(--primary-text); font-size: 22px; font-weight: 700; display: flex; align-items: center; justify-content: center; margin: 0 auto 18px; }
.title { font-size: 18px; font-weight: 700; color: var(--text); margin-bottom: 12px; line-height: 1.35; }
.body { font-size: 14px; color: var(--text-2); line-height: 1.7; margin-bottom: 26px; }
.actions { display: flex; flex-direction: column; gap: 10px; }
.btn-main { background: var(--primary); color: #fff; border: none; border-radius: 10px; padding: 14px; font-size: 15px; font-weight: 700; cursor: pointer; }
.btn-back { background: transparent; border: 1px solid var(--border); color: var(--muted); border-radius: 10px; padding: 12px; font-size: 14px; font-weight: 700; cursor: pointer; }
.btn-back:hover { border-color: var(--border); color: var(--text-2); }
</style>
