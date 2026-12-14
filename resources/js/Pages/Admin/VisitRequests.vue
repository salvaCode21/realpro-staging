<template>
  <AppLayout>
    <div class="screen">
      <div class="admin-hdr">
        <div class="back" @click="router.visit('/admin')">← Admin</div>
        <div class="admin-title">Visit <em>Requests</em></div>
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
.back { font-size:13px; color:var(--text-2); cursor:pointer; }
.back:hover { color:var(--primary-text); }
.admin-title { font-size:18px; font-weight: 700; color:var(--text); flex:1; }
.admin-nav { display:flex; gap:6px; overflow-x:auto; margin-bottom:16px; padding-bottom:4px; }
.nav-btn { flex-shrink:0; background:var(--surface); border:1px solid var(--border); color:var(--text-2); border-radius:8px; padding:7px 12px; font-size:13px; font-weight:700; cursor:pointer; white-space:nowrap; }
.nav-btn.active { background:rgba(15,118,110,0.1); border-color:var(--primary); color:var(--primary-text); }
.flash { background:rgba(15,118,110,0.1); border:1px solid var(--primary); color:var(--primary-text); border-radius:8px; padding:8px 12px; font-size:13px; margin-bottom:12px; }
.section-label { font-size:12px; font-weight:700; color:var(--muted); letter-spacing:.08em; margin-bottom:10px; }
.list { display:flex; flex-direction:column; gap:10px; }
.row { background:var(--surface); border:1px solid var(--border); border-radius:10px; padding:12px; }
.row-top { display:flex; justify-content:space-between; align-items:center; margin-bottom:4px; }
.user { font-size:14px; font-weight:700; color:var(--text); }
.phone { font-size:13px; color:var(--muted); font-weight:400; }
.status { font-size:12px; font-weight:700; padding:3px 10px; border-radius:10px; text-transform:capitalize; }
.status.pending { background:rgba(180,83,9,0.1); color:var(--warning); }
.status.confirmed { background:rgba(15,118,110,0.1); color:var(--primary-text); }
.status.countered { background:rgba(29,78,216,0.1); color:var(--info); }
.status.declined { background:rgba(185,28,28,0.1); color:var(--danger); }
.property { font-size:13px; color:var(--text-2); }
.address, .requested, .note { font-size:13px; color:var(--muted); margin-top:2px; }
.respond-form { display:flex; flex-direction:column; gap:6px; margin-top:10px; }
.input { background:var(--bg); border:1px solid var(--border); border-radius:7px; padding:7px 10px; font-size:13px; color:var(--text); }
.actions { display:flex; gap:6px; }
.btn-approve { background:var(--primary); color:#fff; border:none; border-radius:7px; padding:7px 12px; font-size:13px; font-weight:700; cursor:pointer; }
.btn-counter { background:transparent; border:1px solid var(--info); color:var(--info); border-radius:7px; padding:7px 12px; font-size:13px; font-weight:700; cursor:pointer; }
.btn-reject { background:transparent; border:1px solid var(--danger); color:var(--danger); border-radius:7px; padding:7px 12px; font-size:13px; font-weight:700; cursor:pointer; }
.resolved { font-size:13px; color:var(--text-2); margin-top:8px; }
.empty-state { font-size:13px; color:var(--subtle); text-align:center; padding:30px 0; }
</style>
