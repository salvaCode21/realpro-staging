<template>
  <AppLayout>
    <div class="screen">
      <div class="admin-hdr">
        <div class="back" @click="router.visit('/admin')">← Admin</div>
        <div class="admin-title">Question <em>Proposals</em></div>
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
.row { background:var(--surface); border:1px solid var(--border); border-radius:10px; padding:12px 14px; cursor:pointer; }
.row:hover { border-color:var(--border); }
.row-top { display:flex; justify-content:space-between; align-items:center; gap:10px; }
.row-title { font-size:14px; font-weight:700; color:var(--text); }
.row-meta { font-size:13px; color:var(--muted); margin-top:4px; }
.row-body { font-size:13px; color:var(--text-2); margin-top:8px; line-height:1.5; }
.row-remarks { font-size:13px; color:var(--warning); margin-top:8px; }
.badge { font-size:12px; font-weight:700; border-radius:6px; padding:3px 9px; white-space:nowrap; text-transform:uppercase; }
.badge.voting { background:rgba(180,83,9,0.1); color:var(--warning); }
.badge.approved { background:rgba(15,118,110,0.1); color:var(--primary-text); }
.badge.populated { background:rgba(15,23,42,0.1); color:var(--muted); }
.badge.rejected { background:rgba(185,28,28,0.1); color:var(--danger); }
.empty { text-align:center; padding:30px; font-size:13px; color:var(--subtle); background:var(--surface); border:1px solid var(--border); border-radius:12px; }
</style>
