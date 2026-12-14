<template>
  <AppLayout>
    <div class="screen">
      <div class="hdr">
        <div class="back" @click="router.visit(`/resources/${type}/profile`)">← Profile</div>
        <div class="title">Account Settings</div>
      </div>
      <div v-if="$page.props.flash?.status" class="flash">{{ $page.props.flash.status }}</div>

      <!-- No password section -- this platform is OTP-only auth, no password field exists
           on the users table (confirmed against the real schema, not guessed). -->
      <div class="section-label danger-label">DANGER ZONE</div>
      <div class="block">
        <p class="danger-note">This removes your {{ typeLabel }} registration only — your platform account stays active.</p>
        <button class="btn-danger" @click="confirmDelete">Delete My Account</button>
      </div>
    </div>
  </AppLayout>
</template>

<script setup>
import { ref } from 'vue'
import { router } from '@inertiajs/vue3'
import AppLayout from '@/Layouts/AppLayout.vue'

const props = defineProps({ type: String })
const typeLabel = { legal: 'Legal Service Provider', broker: 'Broker / Agent', finance: 'Finance Agent' }[props.type] || props.type

function confirmDelete() {
  if (confirm(`Remove your ${typeLabel} registration? This cannot be undone.`)) {
    router.post(`/resources/${props.type}/settings/delete`)
  }
}
</script>

<style scoped>
.screen { min-height:calc(100vh - 60px); padding:16px 20px 80px; }
.hdr { display:flex; align-items:center; gap:10px; margin-bottom:16px; }
.back { font-size:13px; color:var(--subtle); cursor:pointer; }
.back:hover { color:var(--primary-text); }
.title { font-size:16px; font-weight: 700; color:var(--text); flex:1; }
.flash { background:rgba(15,118,110,0.1); color:var(--primary-text); padding:10px 14px; border-radius:8px; margin-bottom:16px; font-size:14px; }
.section-label { font-size:12px; font-weight:700; color:var(--subtle); letter-spacing:.1em; margin:18px 0 8px; }
.danger-label { color:var(--danger); }
.block { background:var(--surface); border:1px solid var(--border); border-radius:12px; padding:14px; }
.input { width:100%; background:var(--bg); border:1px solid var(--border); color:var(--text); border-radius:8px; padding:10px 12px; font-size:14px; margin-bottom:8px; outline:none; box-sizing:border-box; font-family: var(--font); }
.input:focus { border-color:var(--primary); }
.btn-outline { background:transparent; border:1px solid var(--primary); color:var(--primary-text); border-radius:8px; padding:10px 16px; font-size:13px; font-weight:700; cursor:pointer; }
.danger-note { font-size:13px; color:var(--text-2); margin-bottom:12px; }
.btn-danger { background:rgba(185,28,28,0.1); border:1px solid var(--danger); color:var(--danger); border-radius:8px; padding:10px 16px; font-size:13px; font-weight:700; cursor:pointer; }
</style>
