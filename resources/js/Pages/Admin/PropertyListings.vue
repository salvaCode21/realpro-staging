<template>
  <AppLayout>
    <div class="screen">
      <div class="admin-hdr">
        <div class="back" @click="router.visit('/admin')">← Admin</div>
        <div class="admin-title">Property <em>Listings</em></div>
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
.back { font-size:13px; color:var(--text-2); cursor:pointer; }
.back:hover { color:var(--primary-text); }
.admin-title { font-size:20px; font-weight: 700; color:var(--text); }
.admin-title em { font-style:normal; color:var(--primary-text); }
.admin-nav { display:flex; gap:6px; margin-bottom:16px; overflow-x:auto; scrollbar-width:none; }
.admin-nav::-webkit-scrollbar { display:none; }
.nav-btn { flex-shrink:0; background:var(--surface); border:1px solid var(--border); color:var(--text-2); border-radius:8px; padding:7px 12px; font-size:13px; font-weight:700; cursor:pointer; white-space:nowrap; }
.nav-btn.active { background:rgba(15,118,110,0.1); border-color:var(--primary); color:var(--primary-text); }
.list { display:flex; flex-direction:column; gap:10px; }
.row { background:var(--surface); border:1px solid var(--border); border-radius:12px; padding:14px; cursor:pointer; }
.row:hover { border-color:var(--primary); }
.row-top { display:flex; justify-content:space-between; align-items:center; }
.row-title { font-size:14px; font-weight:700; color:var(--text); }
.row-meta { font-size:13px; color:var(--muted); margin-top:4px; }
.badge { font-size:12px; font-weight:700; padding:2px 10px; border-radius:10px; text-transform:capitalize; }
.badge.pending { background:rgba(180,83,9,0.1); color:var(--warning); }
.badge.approved { background:rgba(15,118,110,0.1); color:var(--primary-text); }
.badge.rejected { background:rgba(185,28,28,0.1); color:var(--danger); }
.empty { text-align:center; padding:40px; font-size:14px; color:var(--subtle); background:var(--surface); border:1px solid var(--border); border-radius:12px; }
</style>
