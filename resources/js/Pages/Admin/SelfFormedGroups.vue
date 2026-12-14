<template>
  <AppLayout>
    <div class="screen">
      <div class="admin-hdr">
        <div class="back" @click="router.visit('/admin')">← Admin</div>
        <div class="admin-title">Self-Formed <em>Groups</em></div>
      </div>


      <div v-if="$page.props.flash?.status" class="flash">{{ $page.props.flash.status }}</div>

      <div class="section-label">PENDING REVIEW FIRST</div>
      <div class="list">
        <div v-for="p in proposals" :key="p.id" class="row">
          <div class="row-top">
            <div class="user">{{ p.property_reference_code }} — {{ p.property_type }} · {{ p.property_city }}</div>
            <div :class="['status-badge', p.status]">{{ p.status }}</div>
          </div>
          <div class="property">Proposed by {{ p.proposer_name }} <span class="phone">{{ p.proposer_phone }}</span> on {{ p.created_at }}</div>
          <div class="group-note" :class="{ warn: p.total_pledged_pct > 100 }">
            Total pledged: {{ p.total_pledged_pct }}% — {{ p.unmatched_count }} unmatched
          </div>

          <table class="members">
            <thead><tr><th>Name</th><th>Mobile</th><th>Email</th><th>%</th><th>Match</th></tr></thead>
            <tbody>
              <tr v-for="(m, i) in p.members" :key="i">
                <td>{{ m.name }}</td>
                <td>{{ m.mobile }}</td>
                <td>{{ m.email || '—' }}</td>
                <td>{{ m.pledged_stake_pct }}%</td>
                <td :class="m.matched ? 'ok' : 'bad'">{{ m.matched ? 'Registered' : 'Not found' }}</td>
              </tr>
            </tbody>
          </table>

          <div v-if="p.status === 'pending'" class="actions">
            <button class="btn-approve" @click="approve(p.id)" :disabled="busy === p.id">Approve</button>
            <button class="btn-reject" @click="reject(p.id)" :disabled="busy === p.id">Reject</button>
          </div>
          <!-- 26 Oct 2026 -- incremental roster: a matched-and-pledged member who joined the
               roster AFTER initial admission needs this separate admit pass, since
               adminApprove() only ever runs once. -->
          <div v-if="p.status === 'approved' && p.pending_admission_count > 0" class="actions">
            <button class="btn-approve" @click="admitAdditional(p.id)" :disabled="busy === p.id">
              Admit {{ p.pending_admission_count }} Newly-Completed Co-Owner(s) →
            </button>
          </div>

          <div v-if="p.actions && p.actions.length" class="actions-list">
            <div class="section-label" style="margin:10px 0 6px">ACTIONS UNDER THIS GROUP</div>
            <div v-for="a in p.actions" :key="a.id" class="action-item">
              <span class="atype">{{ a.action_type.replaceAll('_', ' ') }}</span>
              <span>{{ a.declared_combined_stake_pct }}%</span>
              <span :class="['status-badge', a.status]">{{ a.status }}</span>
              <span class="members-complete">{{ a.members_complete }} complete</span>
            </div>
          </div>
        </div>
        <div v-if="!proposals.length" class="empty-state">No self-formed group proposals yet.</div>
      </div>
    </div>
  </AppLayout>
</template>

<script setup>
import { ref } from 'vue'
import { router } from '@inertiajs/vue3'
import AppLayout from '@/Layouts/AppLayout.vue'

defineProps({ proposals: Array })
const busy = ref(null)

function approve(id) {
  busy.value = id
  router.post(`/admin/self-formed-groups/${id}/approve`, {}, { preserveScroll: true, onFinish: () => { busy.value = null } })
}
function reject(id) {
  busy.value = id
  router.post(`/admin/self-formed-groups/${id}/reject`, {}, { preserveScroll: true, onFinish: () => { busy.value = null } })
}
function admitAdditional(id) {
  busy.value = id
  router.post(`/admin/self-formed-groups/${id}/admit-additional`, {}, { preserveScroll: true, onFinish: () => { busy.value = null } })
}
</script>

<style scoped>
.screen { min-height: calc(100vh - 60px); padding: 16px 20px 80px; }
.admin-hdr { display: flex; align-items: center; gap: 12px; margin-bottom: 16px; }
.back { font-size: 13px; color: var(--text-2); cursor: pointer; }
.back:hover { color: var(--primary-text); }
.admin-title { font-size: 20px; font-weight: 700; color: var(--text); flex: 1; }
.admin-title em { font-style: normal; color: var(--primary-text); }
.admin-nav { display: flex; gap: 6px; margin-bottom: 16px; overflow-x: auto; scrollbar-width: none; }
.admin-nav::-webkit-scrollbar { display: none; }
.nav-btn { flex-shrink: 0; background: var(--surface); border: 1px solid var(--border); color: var(--text-2); border-radius: 8px; padding: 7px 12px; font-size: 13px; font-weight: 700; cursor: pointer; }
.nav-btn.active { background: rgba(15,118,110,0.1); border-color: var(--primary); color: var(--primary-text); }
.flash { background: rgba(15,118,110,0.1); border: 1px solid rgba(15,118,110,0.35); border-radius: 8px; padding: 10px 14px; font-size: 13px; color: var(--primary-text); margin-bottom: 16px; }
.section-label { font-size: 12px; font-weight: 700; color: var(--muted); letter-spacing: .1em; margin-bottom: 10px; }
.list { display: flex; flex-direction: column; gap: 10px; }
.row { background: var(--surface); border: 1px solid var(--border); border-radius: 12px; padding: 14px; }
.row-top { display: flex; justify-content: space-between; align-items: baseline; margin-bottom: 4px; gap: 10px; }
.user { font-size: 14px; font-weight: 700; color: var(--text); }
.status-badge { font-size: 12px; font-weight: 700; padding: 3px 10px; border-radius: 20px; background: rgba(180,83,9,0.1); color: var(--warning); text-transform: uppercase; flex-shrink: 0; }
.status-badge.approved { background: rgba(15,118,110,0.1); color: var(--primary-text); }
.status-badge.rejected { background: rgba(185,28,28,0.1); color: var(--danger); }
.status-badge.in_progress { background: rgba(15,118,110,0.1); color: var(--primary-text); }
.status-badge.warned { background: rgba(180,83,9,0.1); color: var(--warning); }
.status-badge.eliminated { background: rgba(185,28,28,0.1); color: var(--danger); }
.status-badge.completed { background: rgba(21,128,61,0.1); color: var(--success); }
.phone { font-size: 13px; color: var(--muted); font-weight: 400; margin-left: 4px; }
.property { font-size: 13px; color: var(--text-2); margin-bottom: 4px; }
.group-note { font-size: 13px; color: var(--muted); margin-bottom: 10px; }
.group-note.warn { color: var(--danger); font-weight: 700; }
.members { width: 100%; margin-bottom: 10px; font-size: 13px; border-collapse: collapse; }
.members th { text-align: left; color: var(--subtle); font-size: 12px; text-transform: uppercase; padding: 4px 8px; }
.members td { padding: 4px 8px; border-top: 1px solid var(--border); color: var(--text-2); }
.members td.ok { color: var(--primary-text); }
.members td.bad { color: var(--danger); }
.actions { display: flex; gap: 8px; }
.btn-approve { flex: 1; background: var(--primary); color: #fff; border: none; border-radius: 8px; padding: 9px; font-size: 13px; font-weight: 700; cursor: pointer; }
.btn-reject { flex: 1; background: transparent; border: 1px solid var(--danger); color: var(--danger); border-radius: 8px; padding: 9px; font-size: 13px; font-weight: 700; cursor: pointer; }
.btn-approve:disabled, .btn-reject:disabled { opacity: .4; cursor: not-allowed; }
.empty-state { text-align: center; padding: 40px; font-size: 14px; color: var(--subtle); background: var(--surface); border: 1px solid var(--border); border-radius: 12px; }
.actions-list { margin-top: 6px; }
.action-item { display: flex; gap: 10px; align-items: center; font-size: 13px; color: var(--text-2); padding: 6px 0; border-top: 1px solid var(--border); }
.action-item .atype { text-transform: capitalize; font-weight: 700; color: var(--text); flex: 1; }
.members-complete { color: var(--muted); margin-left: auto; }
</style>
