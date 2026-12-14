<template>
  <AppLayout>
    <div class="screen">
      <div class="admin-hdr">
        <div class="back" @click="router.visit('/admin')">← Admin</div>
        <div class="admin-title">Property <em>Interests</em></div>
      </div>


      <div v-if="$page.props.flash?.status" class="flash">{{ $page.props.flash.status }}</div>

      <div class="section-label">PENDING APPROVAL</div>
      <div class="list">
        <div v-for="grp in grouped" :key="grp.property_id" class="prop-group">
          <div v-if="grp.items.length > 1" class="multi-banner">
            <span>{{ grp.items.length }} pending requests on this property, totaling {{ grp.totalRequested.toFixed(2) }}% (current group stake: {{ grp.currentStakeTotal.toFixed(2) }}%). There is no 100% ceiling — every member is admitted at their own full requested stake; any resulting over-100% total is thinned down later by consensus/MAQ/exit, not capped at admission.</span>
            <button class="btn-pro" @click="approveProportionately(grp.property_id)" :disabled="busy === grp.property_id">
              Approve All at Full Requested Stake →
            </button>
          </div>
          <div v-for="i in grp.items" :key="i.id" class="row">
            <div class="row-top">
              <div class="user">{{ i.user_name }} <span class="phone">{{ i.user_phone }}</span></div>
              <div class="pct">{{ i.requested_stake_pct }}%</div>
            </div>
            <div class="property">{{ i.property_type }} · {{ i.property_city }}</div>
            <div class="address" v-if="i.property_address">{{ i.property_address }}</div>
            <div class="group-note">
              <span v-if="i.group_exists">Existing group — {{ i.group_member_count }} active members · {{ i.current_stake_total_pct }}% stake committed so far</span>
              <span v-else class="new-group">Will create a new group (first interested member)</span>
            </div>
            <div class="actions">
              <button class="btn-approve" @click="approve(i.id)" :disabled="busy === i.id">Approve</button>
              <button class="btn-reject" @click="reject(i.id)" :disabled="busy === i.id">Reject</button>
            </div>
          </div>
        </div>
        <div v-if="!interests.length" class="empty-state">No pending interest requests.</div>
      </div>
    </div>
  </AppLayout>
</template>

<script setup>
import { ref, computed } from 'vue'
import { router } from '@inertiajs/vue3'
import AppLayout from '@/Layouts/AppLayout.vue'

const props = defineProps({ interests: Array })
const busy = ref(null)

// 9 Dec 2026 -- owner correction: there is no stake ceiling, ever (only the 20-member
// headcount cap). Groups the flat interest list by property purely so an admin with
// several pending requests on the same property can approve them all at once, each at
// its own full requested stake, instead of one at a time -- never scaled/capped to fit.
const grouped = computed(() => {
  const byProperty = {}
  for (const i of props.interests) {
    if (!byProperty[i.property_id]) byProperty[i.property_id] = { property_id: i.property_id, currentStakeTotal: i.current_stake_total_pct, items: [] }
    byProperty[i.property_id].items.push(i)
  }
  return Object.values(byProperty).map(g => {
    const totalRequested = g.items.reduce((sum, i) => sum + Number(i.requested_stake_pct), 0)
    return { ...g, totalRequested }
  })
})

function approve(id) {
  busy.value = id
  router.post(`/admin/property-interests/${id}/approve`, {}, { preserveScroll: true, onFinish: () => { busy.value = null } })
}
function reject(id) {
  busy.value = id
  router.post(`/admin/property-interests/${id}/reject`, {}, { preserveScroll: true, onFinish: () => { busy.value = null } })
}
function approveProportionately(propertyId) {
  busy.value = propertyId
  router.post(`/admin/property-interests/property/${propertyId}/approve-proportionately`, {}, { preserveScroll: true, onFinish: () => { busy.value = null } })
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
.row-top { display: flex; justify-content: space-between; align-items: baseline; margin-bottom: 4px; }
.user { font-size: 14px; font-weight: 700; color: var(--text); }
.phone { font-size: 13px; color: var(--muted); font-weight: 400; margin-left: 6px; }
.pct { font-size: 16px; font-weight: 700; color: var(--primary-text); }
.property { font-size: 13px; color: var(--text-2); }
.address { font-size: 13px; color: var(--subtle); margin-bottom: 6px; }
.group-note { font-size: 13px; color: var(--muted); margin-bottom: 10px; }
.group-note .new-group { color: var(--warning); }
.actions { display: flex; gap: 8px; }
.btn-approve { flex: 1; background: var(--primary); color: #fff; border: none; border-radius: 8px; padding: 9px; font-size: 13px; font-weight: 700; cursor: pointer; }
.btn-reject { flex: 1; background: transparent; border: 1px solid var(--danger); color: var(--danger); border-radius: 8px; padding: 9px; font-size: 13px; font-weight: 700; cursor: pointer; }
.btn-approve:disabled, .btn-reject:disabled { opacity: .4; cursor: not-allowed; }
.empty-state { text-align: center; padding: 40px; font-size: 14px; color: var(--subtle); background: var(--surface); border: 1px solid var(--border); border-radius: 12px; }
.prop-group { display: flex; flex-direction: column; gap: 10px; margin-bottom: 14px; }
.multi-banner { background: rgba(15,118,110,0.06); border: 1px solid rgba(15,118,110,0.35); border-radius: 10px; padding: 10px 12px; display: flex; flex-direction: column; gap: 8px; font-size: 13px; color: var(--info); }
.btn-pro { background: var(--primary); color: #fff; border: none; border-radius: 8px; padding: 8px 12px; font-size: 13px; font-weight: 700; cursor: pointer; align-self: flex-start; }
.btn-pro:disabled { opacity: .4; cursor: not-allowed; }
</style>
