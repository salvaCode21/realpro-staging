<template>
  <AppLayout>
    <div class="screen">
      <div class="admin-hdr">
        <div class="back" @click="router.visit('/admin')">← Admin</div>
        <div class="admin-title">{{ typeLabel }} <em>Providers</em></div>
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
.back { font-size:13px; color:var(--text-2); cursor:pointer; }
.back:hover { color:var(--primary-text); }
.admin-title { font-size:20px; font-weight: 700; color:var(--text); }
.admin-title em { font-style:normal; color:var(--primary-text); }
.admin-nav { display:flex; gap:6px; margin-bottom:16px; overflow-x:auto; scrollbar-width:none; }
.admin-nav::-webkit-scrollbar { display:none; }
.nav-btn { flex-shrink:0; background:var(--surface); border:1px solid var(--border); color:var(--text-2); border-radius:8px; padding:7px 12px; font-size:13px; font-weight:700; cursor:pointer; white-space:nowrap; }
.nav-btn.active { background:rgba(15,118,110,0.1); border-color:var(--primary); color:var(--primary-text); }
.flash { background:rgba(15,118,110,0.1); color:var(--primary-text); padding:10px 14px; border-radius:8px; margin-bottom:16px; font-size:14px; }
.list { display:flex; flex-direction:column; gap:10px; }
.row { background:var(--surface); border:1px solid var(--border); border-radius:12px; padding:14px; }
.row-top { display:flex; justify-content:space-between; align-items:center; }
.row-title { font-size:14px; font-weight:700; color:var(--text); }
.row-meta { font-size:13px; color:var(--muted); margin-top:4px; }
.badge { font-size:12px; font-weight:700; padding:2px 10px; border-radius:10px; text-transform:capitalize; }
.badge.pending { background:rgba(180,83,9,0.1); color:var(--warning); }
.badge.approved { background:rgba(15,118,110,0.1); color:var(--primary-text); }
.badge.rejected { background:rgba(185,28,28,0.1); color:var(--danger); }
.row-actions { display:flex; gap:8px; margin-top:10px; }
.btn-approve { background:var(--primary); color:#fff; border:none; border-radius:8px; padding:7px 14px; font-size:13px; font-weight:700; cursor:pointer; }
.btn-reject { background:rgba(185,28,28,0.1); border:1px solid var(--danger); color:var(--danger); border-radius:8px; padding:7px 14px; font-size:13px; font-weight:700; cursor:pointer; }
.empty { text-align:center; padding:40px; font-size:14px; color:var(--subtle); background:var(--surface); border:1px solid var(--border); border-radius:12px; }
</style>
