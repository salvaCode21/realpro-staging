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
.back { font-size: 13px; color: var(--subtle); cursor: pointer; }
.back:hover { color: var(--primary-text); }
.title { font-size: 16px; font-weight: 700; color: var(--text); flex: 1; }
.flash { background: rgba(15,118,110,0.1); color: var(--primary-text); padding: 10px 14px; border-radius: 8px; margin-bottom: 16px; font-size: 14px; }
.summary { background: var(--surface); border: 1px solid var(--border); border-radius: 12px; padding: 14px; font-size: 13px; color: var(--text-2); margin-bottom: 16px; line-height: 1.6; }
.summary strong { color: var(--primary-text); }
.section-label { font-size: 12px; font-weight: 700; color: var(--subtle); letter-spacing: .1em; margin: 18px 0 8px; }
.hint { font-size: 13px; color: var(--subtle); margin: 0 0 10px; line-height: 1.5; }
.member-row-view { background: var(--surface); border: 1px solid var(--border); border-radius: 10px; padding: 12px; margin-bottom: 8px; font-size: 14px; color: var(--text); }
.lead-tag { font-size: 12px; color: var(--primary-text); margin-left: 6px; }
.sub { font-size: 13px; color: var(--muted); margin-top: 4px; }
.sub .ok { color: var(--primary-text); }
.sub .warn { color: var(--warning); }
.complete-row { display: flex; gap: 6px; margin-top: 8px; }
.input { background: var(--bg); border: 1px solid var(--border); color: var(--text); border-radius: 8px; padding: 9px 10px; font-size: 13px; outline: none; box-sizing: border-box; font-family: var(--font); width: 100%; margin-bottom: 8px; }
.input.pct { max-width: 90px; }
.input:focus { border-color: var(--primary); }
.btn-add { background: transparent; border: 1px dashed var(--border); color: var(--primary-text); border-radius: 8px; padding: 8px; font-size: 13px; cursor: pointer; width: 100%; margin: 6px 0 16px; }
.btn-main { width: 100%; background: var(--primary); color: #fff; border: none; border-radius: 10px; padding: 12px; font-size: 14px; font-weight: 700; cursor: pointer; margin: 6px 0 16px; }
.btn-main:disabled { opacity: .4; cursor: not-allowed; }
.btn-outline { background: transparent; border: 1px solid var(--primary); color: var(--primary-text); border-radius: 8px; padding: 7px 10px; font-size: 13px; font-weight: 700; cursor: pointer; flex-shrink: 0; }
.btn-outline.small { padding: 4px 8px; font-size: 12px; }
.action-row { background: var(--surface); border: 1px solid var(--border); border-radius: 12px; padding: 14px; margin-bottom: 10px; }
.row-top { display: flex; justify-content: space-between; align-items: baseline; }
.name { font-size: 14px; font-weight: 700; color: var(--text); text-transform: capitalize; }
.status-badge { font-size: 12px; font-weight: 700; padding: 3px 8px; border-radius: 6px; text-transform: uppercase; }
.status-badge.in_progress { background: rgba(15,118,110,0.1); color: var(--primary-text); }
.status-badge.warned { background: rgba(180,83,9,0.1); color: var(--warning); }
.status-badge.eliminated { background: rgba(185,28,28,0.1); color: var(--danger); }
.status-badge.completed { background: rgba(21,128,61,0.1); color: var(--success); }
.member-status-row { display: flex; justify-content: space-between; align-items: center; font-size: 13px; color: var(--text-2); margin-top: 8px; }
.member-status-row .ok { color: var(--primary-text); font-size: 13px; }
</style>
