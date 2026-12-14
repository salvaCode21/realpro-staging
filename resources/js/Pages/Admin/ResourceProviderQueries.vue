<template>
  <AppLayout>
    <div class="screen">
      <div class="admin-hdr">
        <div class="back" @click="router.visit('/admin')">← Admin</div>
        <div class="admin-title">Provider Queries <em>& Appointments</em></div>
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
.back { font-size:13px; color:var(--text-2); cursor:pointer; }
.back:hover { color:var(--primary-text); }
.admin-title { font-size:18px; font-weight: 700; color:var(--text); }
.admin-title em { font-style:normal; color:var(--primary-text); }
.admin-nav { display:flex; gap:6px; margin-bottom:20px; overflow-x:auto; scrollbar-width:none; }
.admin-nav::-webkit-scrollbar { display:none; }
.nav-btn { flex-shrink:0; background:var(--surface); border:1px solid var(--border); color:var(--text-2); border-radius:8px; padding:7px 12px; font-size:13px; font-weight:700; cursor:pointer; white-space:nowrap; }
.nav-btn.active { background:rgba(15,118,110,0.1); border-color:var(--primary); color:var(--primary-text); }
.flash { background:rgba(15,118,110,0.1); color:var(--primary-text); padding:10px 14px; border-radius:8px; margin-bottom:16px; font-size:14px; }
.section-label { font-size:12px; font-weight:700; color:var(--subtle); letter-spacing:.1em; margin-bottom:10px; }
.list { display:flex; flex-direction:column; gap:8px; }
.row { background:var(--surface); border:1px solid var(--border); border-radius:10px; padding:12px 14px; }
.row-top { display:flex; justify-content:space-between; align-items:center; gap:10px; }
.row-title { font-size:14px; font-weight:700; color:var(--text); }
.row-meta { font-size:13px; color:var(--muted); margin-top:4px; }
.row-body { font-size:13px; color:var(--text-2); margin-top:8px; line-height:1.5; }
.badge { font-size:12px; font-weight:700; border-radius:6px; padding:3px 9px; white-space:nowrap; }
.badge.pending { background:rgba(180,83,9,0.1); color:var(--warning); }
.badge.answered, .badge.confirmed { background:rgba(15,118,110,0.1); color:var(--primary-text); }
.badge.declined { background:rgba(185,28,28,0.1); color:var(--danger); }
.row-actions { display:flex; gap:8px; margin-top:10px; }
.btn-approve { background:transparent; border:1px solid var(--primary); color:var(--primary-text); border-radius:6px; padding:6px 12px; font-size:13px; font-weight:700; cursor:pointer; margin-top:10px; }
.btn-reject { background:transparent; border:1px solid var(--danger); color:var(--danger); border-radius:6px; padding:6px 12px; font-size:13px; font-weight:700; cursor:pointer; }
.empty { text-align:center; padding:30px; font-size:13px; color:var(--subtle); background:var(--surface); border:1px solid var(--border); border-radius:12px; }
</style>
