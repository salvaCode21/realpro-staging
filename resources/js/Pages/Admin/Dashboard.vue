<template>
  <AppLayout>
    <div class="screen">
      <div class="glow1"></div>

      <!-- Header -->
      <div class="admin-hdr">
        <div class="admin-title">WeGrow <em>Admin</em></div>
        <div class="admin-badge">ADMIN</div>
      </div>

      <!-- Nav -->
      <div class="admin-nav">
        <button class="nav-btn active">Groups</button>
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
        <button class="nav-btn" @click="router.visit('/admin/question-proposals')">Question Proposals</button>
        <button class="nav-btn" @click="router.visit('/admin/self-formed-groups')">Self-Formed Groups</button>
        <button class="nav-btn" @click="router.visit('/admin/landing-content')">Front Page</button>
      </div>

      <!-- Stats -->
      <div class="stats-grid">
        <div class="stat-card" v-for="s in statsList" :key="s.label">
          <div class="stat-val">{{ s.val }}</div>
          <div class="stat-lbl">{{ s.label }}</div>
        </div>
      </div>

      <!-- Create group button -->
      <button class="btn-create" @click="router.visit('/admin/groups/create')">
        + Create New Group
      </button>
      <button class="btn-property" @click="router.visit('/admin/property-links')">
        + Add Property Listing
      </button>

      <!-- Groups list -->
      <div class="section-label">ALL GROUPS</div>
      <div class="groups-list">
        <div v-for="g in groups" :key="g.id" class="group-card" @click="router.visit('/admin/groups/'+g.id)">
          <div class="gc-top">
            <div class="gc-name">{{ g.name }}</div>
            <div :class="['gc-status', g.status]">{{ stageLabel(g.status) }}</div>
          </div>
          <div class="gc-meta">
            <span>{{ g.member_count }} members</span>
            <span>{{ g.voted_count }}/{{ g.member_count }} voted KR1</span>
            <span v-if="g.property_cost > 0">₹{{ formatINR(g.property_cost) }}</span>
          </div>
          <div v-if="g.property" class="gc-property">{{ g.portal }} — {{ g.property }}</div>
          <div class="gc-footer">
            <span class="gc-date">{{ formatDate(g.created_at) }}</span>
            <span v-if="!g.permitted" class="gc-warn">Needs permit</span>
            <span class="gc-arrow">→</span>
          </div>
        </div>
        <div v-if="!groups.length" class="empty-state">No groups yet. Create one above.</div>
      </div>
    </div>
  </AppLayout>
</template>

<script setup>
import { computed } from 'vue'
import { router } from '@inertiajs/vue3'
import AppLayout from '@/Layouts/AppLayout.vue'

const props = defineProps({ groups: Array, stats: Object })

const statsList = computed(() => [
  { label: 'Total Groups',  val: props.stats.total_groups },
  { label: 'Active',        val: props.stats.active_groups },
  { label: 'Users',         val: props.stats.total_users },
  { label: 'Votes Cast',    val: props.stats.total_votes },
  { label: 'KR Sent',       val: props.stats.kr_sent },
  { label: 'Complete',      val: props.stats.complete },
])

function stageLabel(s) {
  // 25 Nov 2026 -- kr2_pending/batna_pending/consensus_stalled added. Found missing here
  // (and in the byte-for-byte identical copy in Admin/GroupDetail.vue) while confirming the
  // new deadline-chain build is fully integrated, not grafted alongside existing screens.
  const map = { forming:'Forming', active:'KR1 Open', voting:'Voting', polis_shown:'Pol.is', doodle_shown:'Doodle', window_open:'48hr Window', window_closed:'GOAL Processing', goal_fired:'GOAL Fired', kr2_pending:'KR2 Starting Soon', kr2:'KR2', batna_pending:'BATNA Starting Soon', batna:'BATNA', maq:'MAQ', consensus_stalled:'Consensus Stalled', stake_reconciliation:'Stake Reconciliation', reserve_list:'Reserve List', valuation:'Valuation Q', purchase_vote:'Purchase Vote', communications:'Comms', llp_formation:'LLP', agreement:'Agreement', complete:'Complete' }
  return map[s] || s
}
function formatINR(n) { return new Intl.NumberFormat('en-IN',{maximumFractionDigits:0}).format(n) }
function formatDate(d) { return new Date(d).toLocaleDateString('en-IN',{day:'numeric',month:'short',year:'numeric'}) }
</script>

<style scoped>
.screen { min-height:calc(100vh - 60px); padding:16px 20px 80px; position:relative; }
.glow1 { position:absolute; width:300px; height:300px; border-radius:50%; background:radial-gradient(circle,rgba(0,245,212,.06),transparent 70%); top:-80px; right:-80px; pointer-events:none; }
.admin-hdr { display:flex; align-items:center; justify-content:space-between; margin-bottom:16px; }
.admin-title { font-size:22px; font-weight:900; color:#fff; letter-spacing:-.02em; }
.admin-title em { font-style:normal; color:#00f5d4; }
.admin-badge { font-size:10px; font-weight:700; color:#00f5d4; background:rgba(0,245,212,.1); padding:4px 10px; border-radius:20px; border:1px solid rgba(0,245,212,.2); }
.admin-nav { display:flex; gap:6px; margin-bottom:20px; overflow-x:auto; scrollbar-width:none; }
.admin-nav::-webkit-scrollbar { display:none; }
.nav-btn { flex-shrink:0; background:#111; border:1px solid #1e1e1e; color:#aaa; border-radius:8px; padding:7px 12px; font-size:11px; font-weight:700; cursor:pointer; white-space:nowrap; }
.nav-btn.active { background:rgba(0,245,212,.1); border-color:#00f5d4; color:#00f5d4; }
.stats-grid { display:grid; grid-template-columns:repeat(3,1fr); gap:8px; margin-bottom:16px; }
.stat-card { background:#111; border:1px solid #1e1e1e; border-radius:10px; padding:12px 8px; text-align:center; }
.stat-val { font-size:22px; font-weight:900; color:#00f5d4; letter-spacing:-.02em; }
.stat-lbl { font-size:9px; color:#aaa; margin-top:2px; }
.btn-create { width:100%; background:#00f5d4; color:#0a0a0a; border:none; border-radius:10px; padding:12px; font-size:13px; font-weight:900; cursor:pointer; margin-bottom:8px; }
.btn-property { width:100%; background:transparent; border:1px solid #00f5d4; color:#00f5d4; border-radius:10px; padding:10px; font-size:12px; font-weight:700; cursor:pointer; margin-bottom:20px; }
.section-label { font-size:9px; font-weight:700; color:#888; letter-spacing:.1em; margin-bottom:10px; }
.groups-list { display:flex; flex-direction:column; gap:10px; }
.group-card { background:#111; border:1px solid #1e1e1e; border-radius:12px; padding:14px; cursor:pointer; transition:border-color .2s; }
.group-card:hover { border-color:#333; }
.gc-top { display:flex; align-items:center; justify-content:space-between; margin-bottom:8px; }
.gc-name { font-size:14px; font-weight:700; color:#fff; }
.gc-status { font-size:10px; font-weight:700; padding:2px 8px; border-radius:10px; background:rgba(0,245,212,.1); color:#00f5d4; }
.gc-status.forming { background:rgba(245,158,11,.1); color:#f59e0b; }
.gc-status.complete { background:rgba(0,200,150,.2); color:#00f5d4; }
.gc-meta { display:flex; gap:12px; font-size:11px; color:#aaa; margin-bottom:6px; flex-wrap:wrap; }
.gc-property { font-size:11px; color:#888; margin-bottom:8px; }
.gc-footer { display:flex; align-items:center; gap:8px; }
.gc-date { font-size:10px; color:#666; flex:1; }
.gc-warn { font-size:9px; font-weight:700; color:#f59e0b; background:rgba(245,158,11,.1); padding:2px 6px; border-radius:4px; }
.gc-arrow { font-size:14px; color:#444; }
.empty-state { text-align:center; padding:40px; font-size:13px; color:#555; background:#111; border:1px solid #1e1e1e; border-radius:12px; }
</style>
