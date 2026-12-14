<template>
  <AppLayout>
    <div class="screen">
      <div class="admin-hdr">
        <div class="back" @click="router.visit('/admin')">← Admin</div>
        <div class="admin-title">Accord <em>Documents</em></div>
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
.back { font-size: 13px; color: var(--text-2); cursor: pointer; }
.back:hover { color: var(--primary-text); }
.admin-title { font-size: 18px; font-weight: 700; color: var(--text); }
.admin-title em { font-style: normal; color: var(--primary-text); }
.admin-nav { display:flex; gap:6px; margin-bottom:20px; overflow-x:auto; scrollbar-width:none; }
.admin-nav::-webkit-scrollbar { display:none; }
.nav-btn { flex-shrink:0; background:var(--surface); border:1px solid var(--border); color:var(--text-2); border-radius:8px; padding:7px 12px; font-size:13px; font-weight:700; cursor:pointer; white-space:nowrap; }
.nav-btn.active { background:rgba(15,118,110,0.1); border-color:var(--primary); color:var(--primary-text); }
.flash { background: rgba(15,118,110,0.1); border: 1px solid rgba(15,118,110,0.35); border-radius: 8px; padding: 10px 14px; font-size: 13px; color: var(--primary-text); margin-bottom: 16px; }
.section-label { font-size: 12px; font-weight: 700; color: var(--subtle); letter-spacing: .1em; margin-bottom: 10px; }
.list { display: flex; flex-direction: column; gap: 8px; }
.row { background: var(--surface); border: 1px solid var(--border); border-radius: 10px; padding: 12px 14px; cursor: pointer; }
.row:hover { border-color: var(--primary); }
.row-top { display: flex; justify-content: space-between; align-items: center; }
.user { font-size: 14px; font-weight: 700; color: var(--text); }
.status { font-size: 12px; font-weight: 700; border-radius: 6px; padding: 3px 9px; }
.status.pending { background: rgba(180,83,9,0.1); color: var(--warning); }
.status.done { background: rgba(15,118,110,0.1); color: var(--primary-text); }
.meta { font-size: 13px; color: var(--muted); margin-top: 4px; }
.empty { font-size: 13px; color: var(--subtle); text-align: center; padding: 30px; }
</style>
