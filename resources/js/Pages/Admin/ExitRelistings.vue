<template>
  <AppLayout>
    <div class="screen">
      <div class="admin-hdr">
        <div class="back" @click="router.visit('/admin')">← Admin</div>
        <div class="admin-title">Exit <em>Relistings</em></div>
      </div>

      <div v-if="$page.props.flash?.status" class="flash">{{ $page.props.flash.status }}</div>

      <div class="section-label">OUTSIDE-BUYER RELISTING REQUESTS — EXIT YOUR INVESTMENT</div>
      <div class="note">
        An exiting member's vacated stake may be offered to an outside, non-group investor only
        with admin approval here. Approving clones the group's own listing as a Restructure Your
        Asset-style part-sale (only the vacated % is reflected as for sale) and opens a 14-day
        window during which a new investor accepts the group's existing resolved terms as fixed,
        no fresh vote required.
      </div>

      <div class="list">
        <div v-for="r in rows" :key="r.id" class="row">
          <div class="row-top">
            <div class="row-title">{{ r.group_name }} — {{ r.exiting_label }}'s {{ r.stake_pct }}%</div>
            <div :class="['badge', r.relisting_status]">{{ r.relisting_status }}</div>
          </div>
          <div class="row-meta">{{ r.channel_label }}</div>
          <div class="row-meta" v-if="r.relisting_requested_at">Requested {{ fmtDate(r.relisting_requested_at) }}</div>
          <div class="row-meta" v-if="r.relisting_decided_at">Decided {{ fmtDate(r.relisting_decided_at) }}</div>
          <div class="row-meta" v-if="r.fixed_terms_deadline_at">Fixed-terms window until {{ fmtDate(r.fixed_terms_deadline_at) }}</div>

          <div class="actions" v-if="r.relisting_status === 'requested'">
            <button class="btn-main" @click="approve(r.id)">Approve Relisting →</button>
            <button class="btn-outline" @click="reject(r.id)">Decline</button>
          </div>
        </div>
        <div v-if="!rows.length" class="empty">No outside-buyer relisting requests yet.</div>
      </div>
    </div>
  </AppLayout>
</template>

<script setup>
import { router } from '@inertiajs/vue3'
import AppLayout from '@/Layouts/AppLayout.vue'

defineProps({ rows: Array })

function fmtDate(d) {
  return new Date(d).toLocaleDateString('en-IN', { day: '2-digit', month: 'short', year: 'numeric' })
}
function approve(exitId) {
  router.post(`/admin/exit-relistings/${exitId}/approve`)
}
function reject(exitId) {
  router.post(`/admin/exit-relistings/${exitId}/reject`)
}
</script>

<style scoped>
.screen { min-height:calc(100vh - 60px); padding:16px 20px 80px; }
.admin-hdr { display:flex; align-items:center; gap:12px; margin-bottom:16px; }
.back { font-size:13px; color:var(--text-2); cursor:pointer; }
.back:hover { color:var(--primary-text); }
.admin-title { font-size:17px; font-weight: 700; color:var(--text); }
.admin-title em { font-style:normal; color:var(--primary-text); }
.flash { background: rgba(15,118,110,0.1); color: var(--primary-text); padding: 10px 14px; border-radius: 8px; margin-bottom: 16px; font-size: 14px; }
.section-label { font-size:12px; font-weight:700; color:var(--subtle); letter-spacing:.08em; margin-bottom:8px; }
.note { font-size:13px; color:var(--muted); line-height:1.6; margin-bottom:16px; max-width:680px; }
.list { max-width:680px; }
.row { background:var(--surface); border:1px solid var(--border); border-radius:12px; padding:14px; margin-bottom:10px; }
.row-top { display:flex; justify-content:space-between; align-items:baseline; gap:10px; }
.row-title { font-size:14px; font-weight:700; color:var(--text); }
.badge { font-size:12px; font-weight:700; text-transform:uppercase; padding:3px 8px; border-radius:6px; }
.badge.requested { background:rgba(180,83,9,0.12); color:var(--warning); }
.badge.approved { background:rgba(15,118,110,0.1); color:var(--primary-text); }
.badge.rejected { background:rgba(15,23,42,0.06); color:var(--muted); }
.row-meta { font-size:13px; color:var(--muted); margin-top:4px; }
.actions { display:flex; gap:8px; margin-top:12px; }
.btn-main { background:var(--primary); color:#fff; border:none; border-radius:8px; padding:9px 14px; font-size:13px; font-weight:700; cursor:pointer; }
.btn-outline { background:transparent; border:1px solid var(--border); color:var(--text-2); border-radius:8px; padding:9px 14px; font-size:13px; font-weight:700; cursor:pointer; }
.btn-outline:hover { border-color:var(--border-strong); color:var(--text); }
.empty { text-align:center; padding:40px; font-size:14px; color:var(--subtle); background:var(--surface); border:1px solid var(--border); border-radius:12px; }
</style>
