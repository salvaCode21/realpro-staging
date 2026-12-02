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
.back { font-size:12px; color:#aaa; cursor:pointer; }
.back:hover { color:#00f5d4; }
.admin-title { font-size:17px; font-weight:900; color:#fff; }
.admin-title em { font-style:normal; color:#00f5d4; }
.flash { background: rgba(0,245,212,.1); color: #00f5d4; padding: 10px 14px; border-radius: 8px; margin-bottom: 16px; font-size: 13px; }
.section-label { font-size:10px; font-weight:700; color:#555; letter-spacing:.08em; margin-bottom:8px; }
.note { font-size:12px; color:#888; line-height:1.6; margin-bottom:16px; max-width:680px; }
.list { max-width:680px; }
.row { background:#111; border:1px solid #1e1e1e; border-radius:12px; padding:14px; margin-bottom:10px; }
.row-top { display:flex; justify-content:space-between; align-items:baseline; gap:10px; }
.row-title { font-size:13px; font-weight:700; color:#fff; }
.badge { font-size:10px; font-weight:700; text-transform:uppercase; padding:3px 8px; border-radius:6px; }
.badge.requested { background:rgba(245,158,11,.12); color:#f59e0b; }
.badge.approved { background:rgba(0,245,212,.1); color:#00f5d4; }
.badge.rejected { background:rgba(255,255,255,.06); color:#888; }
.row-meta { font-size:11px; color:#888; margin-top:4px; }
.actions { display:flex; gap:8px; margin-top:12px; }
.btn-main { background:#00f5d4; color:#0a0a0a; border:none; border-radius:8px; padding:9px 14px; font-size:12px; font-weight:700; cursor:pointer; }
.btn-outline { background:transparent; border:1px solid #333; color:#aaa; border-radius:8px; padding:9px 14px; font-size:12px; font-weight:700; cursor:pointer; }
.btn-outline:hover { border-color:#555; color:#ddd; }
.empty { text-align:center; padding:40px; font-size:13px; color:#555; background:#111; border:1px solid #1e1e1e; border-radius:12px; }
</style>
