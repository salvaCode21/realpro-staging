<template>
  <AppLayout>
    <div class="screen">
      <div class="admin-hdr">
        <div class="back" @click="router.visit('/admin')">← Admin</div>
        <div class="admin-title">Visit <em>Requests</em></div>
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
        <button class="nav-btn active">Visits</button>
        <button class="nav-btn" @click="router.visit('/admin/accord-documents')">Accord Docs</button>
        <button class="nav-btn" @click="router.visit('/admin/question-proposals')">Question Proposals</button>
        <button class="nav-btn" @click="router.visit('/admin/self-formed-groups')">Self-Formed Groups</button>
        <button class="nav-btn" @click="router.visit('/admin/landing-content')">Front Page</button>
      </div>

      <div v-if="$page.props.flash?.status" class="flash">{{ $page.props.flash.status }}</div>

      <div class="section-label">PENDING FIRST</div>
      <div class="list">
        <div v-for="r in requests" :key="r.id" class="row">
          <div class="row-top">
            <div class="user">{{ r.user_name }} <span class="phone">{{ r.visitor_phone }}</span></div>
            <div :class="['status', r.status]">{{ r.status }}</div>
          </div>
          <div class="property">{{ r.property_type }} · {{ r.property_city }}</div>
          <div class="address" v-if="r.property_address">{{ r.property_address }}</div>
          <div class="requested">Requested: {{ r.requested_date }} — {{ r.requested_time_slot }}</div>
          <div class="note" v-if="r.note">Note: {{ r.note }}</div>

          <template v-if="r.status === 'pending'">
            <div class="respond-form">
              <input v-model="forms[r.id].confirmed_date" type="date" class="input" placeholder="Confirm date" />
              <select v-model="forms[r.id].confirmed_time_slot" class="input">
                <option value="">Time slot</option>
                <option>Morning (9am–12pm)</option>
                <option>Afternoon (12pm–4pm)</option>
                <option>Evening (4pm–7pm)</option>
              </select>
              <input v-model="forms[r.id].admin_note" class="input" placeholder="Note to member (optional)" />
              <div class="actions">
                <button class="btn-approve" @click="respond(r.id, 'confirmed')" :disabled="busy === r.id">Confirm</button>
                <button class="btn-counter" @click="respond(r.id, 'countered')" :disabled="busy === r.id">Counter-propose</button>
                <button class="btn-reject" @click="respond(r.id, 'declined')" :disabled="busy === r.id">Decline</button>
              </div>
            </div>
          </template>
          <div v-else class="resolved">
            <span v-if="r.confirmed_date">{{ r.status === 'countered' ? 'Countered to' : 'Confirmed for' }}: {{ r.confirmed_date }} — {{ r.confirmed_time_slot }}</span>
            <span v-if="r.admin_note"> · {{ r.admin_note }}</span>
          </div>
        </div>
        <div v-if="!requests.length" class="empty-state">No visit requests yet.</div>
      </div>
    </div>
  </AppLayout>
</template>

<script setup>
import { reactive, ref } from 'vue'
import { router } from '@inertiajs/vue3'
import AppLayout from '@/Layouts/AppLayout.vue'

const props = defineProps({ requests: Array })
const busy = ref(null)
const forms = reactive(Object.fromEntries(props.requests.map(r => [r.id, { confirmed_date: '', confirmed_time_slot: '', admin_note: '' }])))

function respond(id, status) {
  busy.value = id
  router.post(`/admin/visit-requests/${id}/respond`, { status, ...forms[id] }, {
    preserveScroll: true,
    onFinish: () => { busy.value = null },
  })
}
</script>

<style scoped>
.screen { min-height:calc(100vh - 60px); padding:16px 20px 80px; }
.admin-hdr { display:flex; align-items:center; gap:12px; margin-bottom:12px; }
.back { font-size:12px; color:#aaa; cursor:pointer; }
.back:hover { color:#00f5d4; }
.admin-title { font-size:18px; font-weight:900; color:#fff; flex:1; }
.admin-nav { display:flex; gap:6px; overflow-x:auto; margin-bottom:16px; padding-bottom:4px; }
.nav-btn { flex-shrink:0; background:#111; border:1px solid #1e1e1e; color:#aaa; border-radius:8px; padding:7px 12px; font-size:11px; font-weight:700; cursor:pointer; white-space:nowrap; }
.nav-btn.active { background:rgba(0,245,212,.1); border-color:#00f5d4; color:#00f5d4; }
.flash { background:rgba(0,245,212,.1); border:1px solid #00f5d4; color:#00f5d4; border-radius:8px; padding:8px 12px; font-size:12px; margin-bottom:12px; }
.section-label { font-size:10px; font-weight:700; color:#888; letter-spacing:.08em; margin-bottom:10px; }
.list { display:flex; flex-direction:column; gap:10px; }
.row { background:#111; border:1px solid #1e1e1e; border-radius:10px; padding:12px; }
.row-top { display:flex; justify-content:space-between; align-items:center; margin-bottom:4px; }
.user { font-size:13px; font-weight:700; color:#fff; }
.phone { font-size:11px; color:#888; font-weight:400; }
.status { font-size:10px; font-weight:700; padding:3px 10px; border-radius:10px; text-transform:capitalize; }
.status.pending { background:rgba(245,158,11,.1); color:#f59e0b; }
.status.confirmed { background:rgba(0,245,212,.1); color:#00f5d4; }
.status.countered { background:rgba(96,165,250,.1); color:#60a5fa; }
.status.declined { background:rgba(248,113,113,.1); color:#f87171; }
.property { font-size:12px; color:#ccc; }
.address, .requested, .note { font-size:11px; color:#888; margin-top:2px; }
.respond-form { display:flex; flex-direction:column; gap:6px; margin-top:10px; }
.input { background:#0a0a0a; border:1px solid #1e1e1e; border-radius:7px; padding:7px 10px; font-size:11px; color:#fff; }
.actions { display:flex; gap:6px; }
.btn-approve { background:#00f5d4; color:#0a0a0a; border:none; border-radius:7px; padding:7px 12px; font-size:11px; font-weight:700; cursor:pointer; }
.btn-counter { background:transparent; border:1px solid #60a5fa; color:#60a5fa; border-radius:7px; padding:7px 12px; font-size:11px; font-weight:700; cursor:pointer; }
.btn-reject { background:transparent; border:1px solid #f87171; color:#f87171; border-radius:7px; padding:7px 12px; font-size:11px; font-weight:700; cursor:pointer; }
.resolved { font-size:11px; color:#aaa; margin-top:8px; }
.empty-state { font-size:12px; color:#666; text-align:center; padding:30px 0; }
</style>
