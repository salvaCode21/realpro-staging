<template>
  <AppLayout>
    <div class="screen">
      <div class="hdr">
        <div class="back" @click="router.visit('/dashboard')">← Dashboard</div>
        <div class="title">Manage Your Group</div>
      </div>
      <div v-if="$page.props.flash?.status" class="flash">{{ $page.props.flash.status }}</div>

      <div class="summary">
        <div>Status: <strong>{{ proposal.status }}</strong></div>
        <div>Your declared combined share: <strong>{{ proposal.declared_total_stake_pct }}%</strong></div>
        <div v-if="property">Property: {{ property.reference_code }} — {{ property.city }}</div>
      </div>

      <div class="section-label">CO-OWNER ROSTER</div>
      <div v-for="m in members" :key="m.id" class="member-row-view">
        <div>{{ m.name || '(no name yet)' }} <span v-if="m.is_lead" class="lead-tag">LEAD — you</span></div>
        <div class="sub">{{ m.mobile || 'no mobile yet' }} · {{ m.pledged_stake_pct != null ? m.pledged_stake_pct + '%' : 'no pledge yet' }}
          · <span :class="m.matched ? 'ok' : 'warn'">{{ m.matched ? 'matched to a real account' : 'not matched yet' }}</span>
        </div>
        <div v-if="!m.is_lead" class="complete-row">
          <input v-model="editMember[m.id].name" class="input" placeholder="Name" />
          <input v-model="editMember[m.id].mobile" class="input" placeholder="Mobile" />
          <input v-model.number="editMember[m.id].pledged_stake_pct" class="input pct" type="number" min="0" max="100" placeholder="%" />
          <button class="btn-outline" @click="updateMember(m.id)">Save →</button>
        </div>
      </div>
      <button type="button" class="btn-add" @click="addMember">+ Add another co-owner</button>

      <div class="section-label">INITIATE AN ACTION</div>
      <p class="hint">Start the group's unified participation in one of the 8 products. Each
        co-owner then has 7 days to personally complete their own part of that action's own
        normal process (plus a 3-day grace period if warned).</p>
      <select v-model="newAction.action_type" class="input">
        <option value="">Action type *</option>
        <option v-for="t in action_types" :key="t" :value="t">{{ t.replaceAll('_', ' ') }}</option>
      </select>
      <input v-model.number="newAction.declared_combined_stake_pct" class="input pct" type="number" min="1" max="100" placeholder="Declared combined share % *" />
      <button class="btn-main" @click="initiateAction" :disabled="!newAction.action_type || !newAction.declared_combined_stake_pct">Initiate Action →</button>

      <div class="section-label" v-if="actions.length">ACTIONS IN PROGRESS</div>
      <div v-for="a in actions" :key="a.id" class="action-row">
        <div class="row-top">
          <div class="name">{{ a.action_type.replaceAll('_', ' ') }} — {{ a.declared_combined_stake_pct }}%</div>
          <div :class="['status-badge', a.status]">{{ a.status }}</div>
        </div>
        <div class="sub" v-if="a.status_note">{{ a.status_note }}</div>
        <div v-for="ms in a.member_statuses" :key="ms.member_id" class="member-status-row">
          <span>{{ ms.name || '(unnamed)' }}</span>
          <span v-if="ms.inner_layer_complete" class="ok">✓ complete</span>
          <button v-else class="btn-outline small" @click="markComplete(a.id, ms.member_id)">Mark Complete →</button>
        </div>
      </div>
    </div>
  </AppLayout>
</template>

<script setup>
import { reactive, ref } from 'vue'
import { router } from '@inertiajs/vue3'
import AppLayout from '@/Layouts/AppLayout.vue'

const props = defineProps({ proposal: Object, property: Object, members: Array, actions: Array, action_types: Array })

const editMember = reactive({})
for (const m of props.members) {
  editMember[m.id] = { name: m.name, mobile: m.mobile, pledged_stake_pct: m.pledged_stake_pct }
}

const newMember = ref({ name: '', mobile: '', email: '', pledged_stake_pct: null })
const newAction = ref({ action_type: '', declared_combined_stake_pct: null })

function addMember() {
  router.post(`/form-group/${props.proposal.id}/members`, newMember.value, {
    onSuccess: () => { newMember.value = { name: '', mobile: '', email: '', pledged_stake_pct: null } },
  })
}
function updateMember(memberId) {
  router.post(`/form-group/${props.proposal.id}/members/${memberId}`, editMember[memberId])
}
function initiateAction() {
  router.post(`/form-group/${props.proposal.id}/actions`, newAction.value, {
    onSuccess: () => { newAction.value = { action_type: '', declared_combined_stake_pct: null } },
  })
}
function markComplete(actionId, memberId) {
  router.post(`/form-group/actions/${actionId}/members/${memberId}/complete`)
}
</script>

<style scoped>
.screen { min-height: calc(100vh - 60px); padding: 16px 20px 80px; }
.hdr { display: flex; align-items: center; gap: 10px; margin-bottom: 10px; }
.back { font-size: 12px; color: #444; cursor: pointer; }
.back:hover { color: #00f5d4; }
.title { font-size: 16px; font-weight: 900; color: #fff; flex: 1; }
.flash { background: rgba(0,245,212,.1); color: #00f5d4; padding: 10px 14px; border-radius: 8px; margin-bottom: 16px; font-size: 13px; }
.summary { background: #111; border: 1px solid #1e1e1e; border-radius: 12px; padding: 14px; font-size: 12px; color: #ccc; margin-bottom: 16px; line-height: 1.6; }
.summary strong { color: #00f5d4; }
.section-label { font-size: 9px; font-weight: 700; color: #444; letter-spacing: .1em; margin: 18px 0 8px; }
.hint { font-size: 12px; color: #666; margin: 0 0 10px; line-height: 1.5; }
.member-row-view { background: #111; border: 1px solid #1e1e1e; border-radius: 10px; padding: 12px; margin-bottom: 8px; font-size: 13px; color: #fff; }
.lead-tag { font-size: 10px; color: #00f5d4; margin-left: 6px; }
.sub { font-size: 11px; color: #888; margin-top: 4px; }
.sub .ok { color: #00f5d4; }
.sub .warn { color: #f59e0b; }
.complete-row { display: flex; gap: 6px; margin-top: 8px; }
.input { background: #0a0a0a; border: 1px solid #1e1e1e; color: #fff; border-radius: 8px; padding: 9px 10px; font-size: 12px; outline: none; box-sizing: border-box; font-family: inherit; width: 100%; margin-bottom: 8px; }
.input.pct { max-width: 90px; }
.input:focus { border-color: #00f5d4; }
.btn-add { background: transparent; border: 1px dashed #1e1e1e; color: #00f5d4; border-radius: 8px; padding: 8px; font-size: 12px; cursor: pointer; width: 100%; margin: 6px 0 16px; }
.btn-main { width: 100%; background: #00f5d4; color: #0a0a0a; border: none; border-radius: 10px; padding: 12px; font-size: 13px; font-weight: 900; cursor: pointer; margin: 6px 0 16px; }
.btn-main:disabled { opacity: .4; cursor: not-allowed; }
.btn-outline { background: transparent; border: 1px solid #00f5d4; color: #00f5d4; border-radius: 8px; padding: 7px 10px; font-size: 11px; font-weight: 700; cursor: pointer; flex-shrink: 0; }
.btn-outline.small { padding: 4px 8px; font-size: 10px; }
.action-row { background: #111; border: 1px solid #1e1e1e; border-radius: 12px; padding: 14px; margin-bottom: 10px; }
.row-top { display: flex; justify-content: space-between; align-items: baseline; }
.name { font-size: 13px; font-weight: 700; color: #fff; text-transform: capitalize; }
.status-badge { font-size: 10px; font-weight: 700; padding: 3px 8px; border-radius: 6px; text-transform: uppercase; }
.status-badge.in_progress { background: rgba(0,245,212,.1); color: #00f5d4; }
.status-badge.warned { background: rgba(245,158,11,.1); color: #f59e0b; }
.status-badge.eliminated { background: rgba(239,68,68,.1); color: #ef4444; }
.status-badge.completed { background: rgba(34,197,94,.1); color: #22c55e; }
.member-status-row { display: flex; justify-content: space-between; align-items: center; font-size: 12px; color: #ccc; margin-top: 8px; }
.member-status-row .ok { color: #00f5d4; font-size: 11px; }
</style>
