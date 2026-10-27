<template>
  <AppLayout>
    <div class="screen">
      <div class="admin-hdr">
        <div class="back" @click="router.visit('/admin')">← Admin</div>
        <div class="admin-title">Provider Queries <em>& Appointments</em></div>
      </div>

      <div class="admin-nav">
        <button class="nav-btn" @click="router.visit('/admin')">Groups</button>
        <button class="nav-btn" @click="router.visit('/admin/users')">Users</button>
        <button class="nav-btn" @click="router.visit('/admin/property-links')">Properties</button>
        <button class="nav-btn" @click="router.visit('/admin/property-listings')">Listings</button>
        <button class="nav-btn" @click="router.visit('/admin/kr-texts')">KR Texts</button>
        <button class="nav-btn" @click="router.visit('/admin/analytics')">Analytics</button>
        <button class="nav-btn" @click="router.visit('/admin/resource-providers/finance')">Finance Agents</button>
        <button class="nav-btn" @click="router.visit('/admin/resource-providers/legal')">Legal Agents</button>
        <button class="nav-btn" @click="router.visit('/admin/resource-providers/broker')">Broker Agents</button>
        <button class="nav-btn" @click="router.visit('/admin/resource-providers/developer')">Developers</button>
        <button class="nav-btn" @click="router.visit('/admin/resource-providers/channel-partner')">Channel Partners</button>
        <button class="nav-btn" @click="router.visit('/admin/resource-providers/financial-fund')">Financial Funds</button>
        <button class="nav-btn" @click="router.visit('/admin/resource-providers/financial-institution')">Financial Institutions</button>
        <button class="nav-btn active">Provider Queries</button>
        <button class="nav-btn" @click="router.visit('/admin/visit-requests')">Visits</button>
        <button class="nav-btn" @click="router.visit('/admin/accord-documents')">Accord Docs</button>
        <button class="nav-btn" @click="router.visit('/admin/question-proposals')">Question Proposals</button>
        <button class="nav-btn" @click="router.visit('/admin/self-formed-groups')">Self-Formed Groups</button>
        <button class="nav-btn" @click="router.visit('/admin/landing-content')">Front Page</button>
      </div>

      <div v-if="$page.props.flash?.status" class="flash">{{ $page.props.flash.status }}</div>

      <div class="section-label">CONSULTATION QUERIES — PENDING FIRST</div>
      <div class="list">
        <div v-for="q in queries" :key="q.id" class="row">
          <div class="row-top">
            <div class="row-title">{{ q.full_name }} → {{ q.company_name }} ({{ q.provider_type }})</div>
            <div :class="['badge', q.status]">{{ q.status }}</div>
          </div>
          <div class="row-meta">{{ q.email }} · {{ q.mobile || '—' }} · {{ q.service || 'General' }}</div>
          <div class="row-body">{{ q.query_text }}</div>
          <button v-if="q.status === 'pending'" class="btn-approve" @click="markAnswered(q.id)">Mark Answered</button>
        </div>
        <div v-if="!queries.length" class="empty">No consultation queries yet.</div>
      </div>

      <div class="section-label" style="margin-top:24px">APPOINTMENT REQUESTS — PENDING FIRST</div>
      <div class="list">
        <div v-for="a in appointments" :key="a.id" class="row">
          <div class="row-top">
            <div class="row-title">{{ a.full_name }} → {{ a.company_name }} ({{ a.provider_type }})</div>
            <div :class="['badge', a.status]">{{ a.status }}</div>
          </div>
          <div class="row-meta">{{ a.email }} · {{ a.requested_date }} {{ a.requested_time }} · {{ placeLabel(a) }}</div>
          <div class="row-body" v-if="a.query_text">{{ a.query_text }}</div>
          <div class="row-actions" v-if="a.status === 'pending'">
            <button class="btn-approve" @click="respond(a.id, 'confirmed')">Confirm</button>
            <button class="btn-reject" @click="respond(a.id, 'declined')">Decline</button>
          </div>
        </div>
        <div v-if="!appointments.length" class="empty">No appointment requests yet.</div>
      </div>
    </div>
  </AppLayout>
</template>

<script setup>
import { router } from '@inertiajs/vue3'
import AppLayout from '@/Layouts/AppLayout.vue'

defineProps({ queries: Array, appointments: Array })

function placeLabel(a) {
  const map = { property_project: 'Property Project', other_place: 'Other Place', agent_office: 'Agent Office' }
  return (map[a.meeting_place_type] || a.meeting_place_type) + (a.meeting_place_detail ? ` — ${a.meeting_place_detail}` : '')
}
function markAnswered(id) {
  router.post(`/admin/resource-provider-queries/${id}/answered`)
}
function respond(id, status) {
  router.post(`/admin/resource-provider-appointments/${id}/respond`, { status })
}
</script>

<style scoped>
.screen { min-height:calc(100vh - 60px); padding:16px 20px 80px; }
.admin-hdr { display:flex; align-items:center; gap:12px; margin-bottom:16px; }
.back { font-size:12px; color:#aaa; cursor:pointer; }
.back:hover { color:#00f5d4; }
.admin-title { font-size:18px; font-weight:900; color:#fff; }
.admin-title em { font-style:normal; color:#00f5d4; }
.admin-nav { display:flex; gap:6px; margin-bottom:20px; overflow-x:auto; scrollbar-width:none; }
.admin-nav::-webkit-scrollbar { display:none; }
.nav-btn { flex-shrink:0; background:#111; border:1px solid #1e1e1e; color:#aaa; border-radius:8px; padding:7px 12px; font-size:11px; font-weight:700; cursor:pointer; white-space:nowrap; }
.nav-btn.active { background:rgba(0,245,212,.1); border-color:#00f5d4; color:#00f5d4; }
.flash { background:rgba(0,245,212,.1); color:#00f5d4; padding:10px 14px; border-radius:8px; margin-bottom:16px; font-size:13px; }
.section-label { font-size:9px; font-weight:700; color:#555; letter-spacing:.1em; margin-bottom:10px; }
.list { display:flex; flex-direction:column; gap:8px; }
.row { background:#111; border:1px solid #1e1e1e; border-radius:10px; padding:12px 14px; }
.row-top { display:flex; justify-content:space-between; align-items:center; gap:10px; }
.row-title { font-size:13px; font-weight:700; color:#fff; }
.row-meta { font-size:11px; color:#777; margin-top:4px; }
.row-body { font-size:12px; color:#ccc; margin-top:8px; line-height:1.5; }
.badge { font-size:10px; font-weight:700; border-radius:6px; padding:3px 9px; white-space:nowrap; }
.badge.pending { background:rgba(245,158,11,.1); color:#f59e0b; }
.badge.answered, .badge.confirmed { background:rgba(0,245,212,.1); color:#00f5d4; }
.badge.declined { background:rgba(239,68,68,.1); color:#ef4444; }
.row-actions { display:flex; gap:8px; margin-top:10px; }
.btn-approve { background:transparent; border:1px solid #00f5d4; color:#00f5d4; border-radius:6px; padding:6px 12px; font-size:11px; font-weight:700; cursor:pointer; margin-top:10px; }
.btn-reject { background:transparent; border:1px solid #ef4444; color:#ef4444; border-radius:6px; padding:6px 12px; font-size:11px; font-weight:700; cursor:pointer; }
.empty { text-align:center; padding:30px; font-size:12px; color:#555; background:#111; border:1px solid #1e1e1e; border-radius:12px; }
</style>
