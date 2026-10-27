<template>
  <AppLayout>
    <div class="screen">
      <div class="admin-hdr">
        <div class="back" @click="router.visit('/admin')">← Admin</div>
        <div class="admin-title">{{ typeLabel }} <em>Providers</em></div>
      </div>

      <div class="admin-nav">
        <button class="nav-btn" @click="router.visit('/admin')">Groups</button>
        <button class="nav-btn" @click="router.visit('/admin/users')">Users</button>
        <button class="nav-btn" @click="router.visit('/admin/property-links')">Properties</button>
        <button class="nav-btn" @click="router.visit('/admin/property-listings')">Listings</button>
        <button class="nav-btn" @click="router.visit('/admin/kr-texts')">KR Texts</button>
        <button :class="['nav-btn', { active: type === 'finance' }]" @click="router.visit('/admin/resource-providers/finance')">Finance Agents</button>
        <button :class="['nav-btn', { active: type === 'legal' }]" @click="router.visit('/admin/resource-providers/legal')">Legal Agents</button>
        <button :class="['nav-btn', { active: type === 'broker' }]" @click="router.visit('/admin/resource-providers/broker')">Broker Agents</button>
        <button :class="['nav-btn', { active: type === 'developer' }]" @click="router.visit('/admin/resource-providers/developer')">Developers</button>
        <button :class="['nav-btn', { active: type === 'channel-partner' }]" @click="router.visit('/admin/resource-providers/channel-partner')">Channel Partners</button>
        <button :class="['nav-btn', { active: type === 'financial-fund' }]" @click="router.visit('/admin/resource-providers/financial-fund')">Financial Funds</button>
        <button :class="['nav-btn', { active: type === 'financial-institution' }]" @click="router.visit('/admin/resource-providers/financial-institution')">Financial Institutions</button>
        <button class="nav-btn" @click="router.visit('/admin/resource-provider-queries')">Provider Queries</button>
        <button class="nav-btn" @click="router.visit('/admin/visit-requests')">Visits</button>
        <button class="nav-btn" @click="router.visit('/admin/accord-documents')">Accord Docs</button>
        <button class="nav-btn" @click="router.visit('/admin/question-proposals')">Question Proposals</button>
        <button class="nav-btn" @click="router.visit('/admin/self-formed-groups')">Self-Formed Groups</button>
        <button class="nav-btn" @click="router.visit('/admin/landing-content')">Front Page</button>
      </div>

      <div v-if="$page.props.flash?.status" class="flash">{{ $page.props.flash.status }}</div>

      <div class="list">
        <div v-for="p in providers" :key="p.id" class="row">
          <div class="row-top">
            <div class="row-title">{{ p.company_name || 'Unnamed Provider' }}</div>
            <div :class="['badge', p.status]">{{ p.status }}</div>
          </div>
          <div class="row-meta">{{ p.field_of_service || '—' }} · {{ p.phone || '—' }} · {{ p.email || '—' }}</div>
          <div class="row-actions" v-if="p.status === 'pending'">
            <button class="btn-approve" @click="approve(p.id)">Approve</button>
            <button class="btn-reject" @click="reject(p.id)">Reject</button>
          </div>
        </div>
        <div v-if="!providers.length" class="empty">No {{ typeLabel.toLowerCase() }} registrations yet.</div>
      </div>
    </div>
  </AppLayout>
</template>

<script setup>
import { router } from '@inertiajs/vue3'
import AppLayout from '@/Layouts/AppLayout.vue'

const props = defineProps({ type: String, providers: Array })
const typeLabel = { legal: 'Legal', broker: 'Broker/Agent', finance: 'Finance Agent', developer: 'Developer', 'channel-partner': 'Channel Partner', 'financial-fund': 'Financial Fund', 'financial-institution': 'Financial Institution' }[props.type] || props.type

function approve(id) {
  router.post(`/admin/resource-providers/${id}/approve`)
}
function reject(id) {
  if (confirm('Reject this provider registration?')) router.post(`/admin/resource-providers/${id}/reject`)
}
</script>

<style scoped>
.screen { min-height:calc(100vh - 60px); padding:16px 20px 80px; }
.admin-hdr { display:flex; align-items:center; gap:12px; margin-bottom:16px; }
.back { font-size:12px; color:#aaa; cursor:pointer; }
.back:hover { color:#00f5d4; }
.admin-title { font-size:20px; font-weight:900; color:#fff; }
.admin-title em { font-style:normal; color:#00f5d4; }
.admin-nav { display:flex; gap:6px; margin-bottom:16px; overflow-x:auto; scrollbar-width:none; }
.admin-nav::-webkit-scrollbar { display:none; }
.nav-btn { flex-shrink:0; background:#111; border:1px solid #1e1e1e; color:#aaa; border-radius:8px; padding:7px 12px; font-size:11px; font-weight:700; cursor:pointer; white-space:nowrap; }
.nav-btn.active { background:rgba(0,245,212,.1); border-color:#00f5d4; color:#00f5d4; }
.flash { background:rgba(0,245,212,.1); color:#00f5d4; padding:10px 14px; border-radius:8px; margin-bottom:16px; font-size:13px; }
.list { display:flex; flex-direction:column; gap:10px; }
.row { background:#111; border:1px solid #1e1e1e; border-radius:12px; padding:14px; }
.row-top { display:flex; justify-content:space-between; align-items:center; }
.row-title { font-size:13px; font-weight:700; color:#fff; }
.row-meta { font-size:11px; color:#888; margin-top:4px; }
.badge { font-size:10px; font-weight:700; padding:2px 10px; border-radius:10px; text-transform:capitalize; }
.badge.pending { background:rgba(245,158,11,.1); color:#f59e0b; }
.badge.approved { background:rgba(0,245,212,.1); color:#00f5d4; }
.badge.rejected { background:rgba(239,68,68,.1); color:#ef4444; }
.row-actions { display:flex; gap:8px; margin-top:10px; }
.btn-approve { background:#00f5d4; color:#0a0a0a; border:none; border-radius:8px; padding:7px 14px; font-size:11px; font-weight:700; cursor:pointer; }
.btn-reject { background:rgba(239,68,68,.1); border:1px solid #ef4444; color:#ef4444; border-radius:8px; padding:7px 14px; font-size:11px; font-weight:700; cursor:pointer; }
.empty { text-align:center; padding:40px; font-size:13px; color:#555; background:#111; border:1px solid #1e1e1e; border-radius:12px; }
</style>
