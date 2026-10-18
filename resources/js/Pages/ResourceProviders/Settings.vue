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
.back { font-size:12px; color:#444; cursor:pointer; }
.back:hover { color:#00f5d4; }
.title { font-size:16px; font-weight:900; color:#fff; flex:1; }
.flash { background:rgba(0,245,212,.1); color:#00f5d4; padding:10px 14px; border-radius:8px; margin-bottom:16px; font-size:13px; }
.section-label { font-size:9px; font-weight:700; color:#444; letter-spacing:.1em; margin:18px 0 8px; }
.danger-label { color:#ef4444; }
.block { background:#111; border:1px solid #1e1e1e; border-radius:12px; padding:14px; }
.input { width:100%; background:#0a0a0a; border:1px solid #1e1e1e; color:#fff; border-radius:8px; padding:10px 12px; font-size:13px; margin-bottom:8px; outline:none; box-sizing:border-box; font-family:inherit; }
.input:focus { border-color:#00f5d4; }
.btn-outline { background:transparent; border:1px solid #00f5d4; color:#00f5d4; border-radius:8px; padding:10px 16px; font-size:12px; font-weight:700; cursor:pointer; }
.danger-note { font-size:12px; color:#aaa; margin-bottom:12px; }
.btn-danger { background:rgba(239,68,68,.1); border:1px solid #ef4444; color:#ef4444; border-radius:8px; padding:10px 16px; font-size:12px; font-weight:700; cursor:pointer; }
</style>
