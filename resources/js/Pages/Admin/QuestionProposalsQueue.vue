<template>
  <AppLayout>
    <div class="screen">
      <div class="admin-hdr">
        <div class="back" @click="router.visit('/admin')">← Admin</div>
        <div class="admin-title">Question <em>Proposals</em></div>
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
        <button class="nav-btn" @click="router.visit('/admin/resource-provider-queries')">Provider Queries</button>
        <button class="nav-btn" @click="router.visit('/admin/visit-requests')">Visits</button>
        <button class="nav-btn" @click="router.visit('/admin/accord-documents')">Accord Docs</button>
        <button class="nav-btn active">Question Proposals</button>
        <button class="nav-btn" @click="router.visit('/admin/self-formed-groups')">Self-Formed Groups</button>
        <button class="nav-btn" @click="router.visit('/admin/landing-content')">Front Page</button>
      </div>

      <div v-if="$page.props.flash?.status" class="flash">{{ $page.props.flash.status }}</div>

      <div class="section-label">GROUP-ADDED QUESTIONS — AWAITING DECISION FIRST</div>
      <div class="list">
        <div v-for="p in proposals" :key="p.id" class="row" @click="router.visit(`/admin/question-proposals/${p.id}`)">
          <div class="row-top">
            <div class="row-title">{{ p.group_name }} — {{ p.title }}</div>
            <div :class="['badge', p.status]">{{ p.status }}</div>
          </div>
          <div class="row-meta">Floated by {{ p.proposed_by_name }} · {{ p.yes_pct }}% yes so far</div>
          <div class="row-body">{{ p.question_text }}</div>
          <div v-if="p.admin_remarks" class="row-remarks">Admin remarks: {{ p.admin_remarks }}</div>
        </div>
        <div v-if="!proposals.length" class="empty">No question proposals have been floated by any group yet.</div>
      </div>
    </div>
  </AppLayout>
</template>

<script setup>
import { router } from '@inertiajs/vue3'
import AppLayout from '@/Layouts/AppLayout.vue'

defineProps({ proposals: Array })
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
.row { background:#111; border:1px solid #1e1e1e; border-radius:10px; padding:12px 14px; cursor:pointer; }
.row:hover { border-color:#333; }
.row-top { display:flex; justify-content:space-between; align-items:center; gap:10px; }
.row-title { font-size:13px; font-weight:700; color:#fff; }
.row-meta { font-size:11px; color:#777; margin-top:4px; }
.row-body { font-size:12px; color:#ccc; margin-top:8px; line-height:1.5; }
.row-remarks { font-size:11px; color:#f59e0b; margin-top:8px; }
.badge { font-size:10px; font-weight:700; border-radius:6px; padding:3px 9px; white-space:nowrap; text-transform:uppercase; }
.badge.voting { background:rgba(245,158,11,.1); color:#f59e0b; }
.badge.approved { background:rgba(0,245,212,.1); color:#00f5d4; }
.badge.populated { background:rgba(136,136,136,.1); color:#888; }
.badge.rejected { background:rgba(239,68,68,.1); color:#ef4444; }
.empty { text-align:center; padding:30px; font-size:12px; color:#555; background:#111; border:1px solid #1e1e1e; border-radius:12px; }
</style>
