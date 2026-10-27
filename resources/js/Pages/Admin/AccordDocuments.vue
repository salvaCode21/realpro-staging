<template>
  <AppLayout>
    <div class="screen">
      <div class="admin-hdr">
        <div class="back" @click="router.visit('/admin')">← Admin</div>
        <div class="admin-title">Accord <em>Documents</em></div>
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
        <button class="nav-btn active">Accord Docs</button>
        <button class="nav-btn" @click="router.visit('/admin/question-proposals')">Question Proposals</button>
        <button class="nav-btn" @click="router.visit('/admin/self-formed-groups')">Self-Formed Groups</button>
        <button class="nav-btn" @click="router.visit('/admin/landing-content')">Front Page</button>
      </div>

      <div v-if="$page.props.flash?.status" class="flash">{{ $page.props.flash.status }}</div>

      <div class="section-label">CONSENSUS RECORDS — PENDING REVIEW FIRST</div>
      <div class="list">
        <div v-for="r in records" :key="r.group_id" class="row" @click="router.visit(`/admin/accord-documents/${r.group_id}`)">
          <div class="row-top">
            <div class="user">{{ r.group_name }}</div>
            <div :class="['status', r.pdf_generated_at ? 'done' : 'pending']">{{ r.pdf_generated_at ? 'Generated' : 'Pending' }}</div>
          </div>
          <div class="meta">Group status: {{ r.group_status }}</div>
        </div>
        <div v-if="!records.length" class="empty">No consensus records yet.</div>
      </div>
    </div>
  </AppLayout>
</template>

<script setup>
import { router } from '@inertiajs/vue3'
import AppLayout from '@/Layouts/AppLayout.vue'

defineProps({ records: Array })
</script>

<style scoped>
.screen { min-height: calc(100vh - 60px); padding: 16px 20px 80px; }
.admin-hdr { display: flex; align-items: center; gap: 10px; margin-bottom: 14px; }
.back { font-size: 12px; color: #aaa; cursor: pointer; }
.back:hover { color: #00f5d4; }
.admin-title { font-size: 18px; font-weight: 900; color: #fff; }
.admin-title em { font-style: normal; color: #00f5d4; }
.admin-nav { display:flex; gap:6px; margin-bottom:20px; overflow-x:auto; scrollbar-width:none; }
.admin-nav::-webkit-scrollbar { display:none; }
.nav-btn { flex-shrink:0; background:#111; border:1px solid #1e1e1e; color:#aaa; border-radius:8px; padding:7px 12px; font-size:11px; font-weight:700; cursor:pointer; white-space:nowrap; }
.nav-btn.active { background:rgba(0,245,212,.1); border-color:#00f5d4; color:#00f5d4; }
.flash { background: rgba(0,245,212,.1); border: 1px solid rgba(0,245,212,.3); border-radius: 8px; padding: 10px 14px; font-size: 12px; color: #00f5d4; margin-bottom: 16px; }
.section-label { font-size: 9px; font-weight: 700; color: #555; letter-spacing: .1em; margin-bottom: 10px; }
.list { display: flex; flex-direction: column; gap: 8px; }
.row { background: #111; border: 1px solid #1e1e1e; border-radius: 10px; padding: 12px 14px; cursor: pointer; }
.row:hover { border-color: #00f5d4; }
.row-top { display: flex; justify-content: space-between; align-items: center; }
.user { font-size: 13px; font-weight: 700; color: #fff; }
.status { font-size: 10px; font-weight: 700; border-radius: 6px; padding: 3px 9px; }
.status.pending { background: rgba(245,158,11,.1); color: #f59e0b; }
.status.done { background: rgba(0,245,212,.1); color: #00f5d4; }
.meta { font-size: 11px; color: #777; margin-top: 4px; }
.empty { font-size: 12px; color: #555; text-align: center; padding: 30px; }
</style>
