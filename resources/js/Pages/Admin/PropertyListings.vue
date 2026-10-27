<template>
  <AppLayout>
    <div class="screen">
      <div class="admin-hdr">
        <div class="back" @click="router.visit('/admin')">← Admin</div>
        <div class="admin-title">Property <em>Listings</em></div>
      </div>

      <div class="admin-nav">
        <button class="nav-btn" @click="router.visit('/admin')">Groups</button>
        <button class="nav-btn" @click="router.visit('/admin/users')">Users</button>
        <button class="nav-btn" @click="router.visit('/admin/property-links')">Properties</button>
        <button class="nav-btn active">Listings</button>
        <button class="nav-btn" @click="router.visit('/admin/kr-texts')">KR Texts</button>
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
        <button class="nav-btn" @click="router.visit('/admin/question-proposals')">Question Proposals</button>
        <button class="nav-btn" @click="router.visit('/admin/self-formed-groups')">Self-Formed Groups</button>
        <button class="nav-btn" @click="router.visit('/admin/landing-content')">Front Page</button>
      </div>

      <div class="list">
        <div v-for="l in listings" :key="l.id" class="row" @click="router.visit(`/admin/property-listings/${l.id}`)">
          <div class="row-top">
            <div class="row-title">{{ l.seller_name }} — {{ l.property_type }}, {{ l.city || '—' }}</div>
            <div :class="['badge', l.admin_status]">{{ l.admin_status }}</div>
          </div>
          <div class="row-meta">Stage {{ l.submission_stage }}/3 · {{ l.seller_phone }} · {{ l.expected_price_lacs ? '₹'+l.expected_price_lacs+'L' : '—' }}</div>
        </div>
        <div v-if="!listings.length" class="empty">No property listings submitted yet.</div>
      </div>
    </div>
  </AppLayout>
</template>

<script setup>
import { router } from '@inertiajs/vue3'
import AppLayout from '@/Layouts/AppLayout.vue'
defineProps({ listings: Array })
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
.list { display:flex; flex-direction:column; gap:10px; }
.row { background:#111; border:1px solid #1e1e1e; border-radius:12px; padding:14px; cursor:pointer; }
.row:hover { border-color:#00f5d4; }
.row-top { display:flex; justify-content:space-between; align-items:center; }
.row-title { font-size:13px; font-weight:700; color:#fff; }
.row-meta { font-size:11px; color:#888; margin-top:4px; }
.badge { font-size:10px; font-weight:700; padding:2px 10px; border-radius:10px; text-transform:capitalize; }
.badge.pending { background:rgba(245,158,11,.1); color:#f59e0b; }
.badge.approved { background:rgba(0,245,212,.1); color:#00f5d4; }
.badge.rejected { background:rgba(239,68,68,.1); color:#ef4444; }
.empty { text-align:center; padding:40px; font-size:13px; color:#555; background:#111; border:1px solid #1e1e1e; border-radius:12px; }
</style>
