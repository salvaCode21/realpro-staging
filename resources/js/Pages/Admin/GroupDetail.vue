<template>
  <AppLayout>
    <div class="screen">
      <div class="glow1"></div>

      <!-- Header -->
      <div class="admin-hdr">
        <div class="back" @click="router.visit('/admin')">← Admin</div>
        <div class="admin-title">{{ group.name }}</div>
        <div class="back" style="margin-right:8px" @click="router.visit(`/admin/groups/${group.id}/proposals`)">Proposals →</div>
        <div :class="['gc-status', group.status]">{{ stageLabel(group.status) }}</div>
      </div>

      <!-- Stage tabs -->
      <div class="tabs">
        <button v-for="tab in tabs" :key="tab.id"
          :class="['tab', { active: activeTab === tab.id }]"
          @click="activeTab = tab.id">
          {{ tab.label }}
        </button>
      </div>

      <!-- Flash message -->
      <div v-if="$page.props.flash?.status" class="flash">
        ✓ {{ $page.props.flash.status }}
      </div>

      <!-- ── TAB: SETUP ── -->
      <div v-if="activeTab === 'setup'" class="tab-content">
        <div class="section-label">GROUP SETUP</div>
        <div class="info-grid">
          <div class="info-row"><span>Status</span><span>{{ stageLabel(group.status) }}</span></div>
          <div class="info-row"><span>Property cost</span><span>₹{{ formatINR(group.property_cost) }}</span></div>
          <div class="info-row"><span>City</span><span>{{ group.property_city }}</span></div>
          <div class="info-row"><span>Type</span><span>{{ group.property_type }}</span></div>
          <div class="info-row"><span>Permitted</span><span>{{ group.creation_permitted ? 'Yes' : 'No' }}</span></div>
        </div>

        <div class="section-label" style="margin-top:16px">MEMBERS</div>
        <div class="members-list">
          <div v-for="m in members" :key="m.id" class="member-row">
            <div class="mr-label">{{ m.label }}</div>
            <div class="mr-info">
              <div class="mr-name">{{ m.user_name }}</div>
              <div class="mr-phone">{{ m.user_phone }}</div>
            </div>
            <div class="mr-stake">{{ m.stake_pct }}%</div>
            <div :class="['mr-status', m.status]">{{ m.status }}</div>
          </div>
        </div>

        <div v-if="!group.creation_permitted" class="action-block">
          <button class="btn-action" @click="postAction('permit')">
            ✓ Permit Group — Open KR1 Voting
          </button>
        </div>
      </div>

      <!-- ── TAB: KR1 ── -->
      <div v-if="activeTab === 'kr1'" class="tab-content">
        <div class="section-label">KR1 VOTE STATUS</div>
        <div v-for="q in questions" :key="q.id" class="q-block">
          <div class="q-top">
            <span class="q-code">{{ q.code }}</span>
            <span class="q-label">{{ q.label }}</span>
            <span class="q-pct" :style="{ color: q.anchor_pct >= 75 ? '#0f766e' : '#f59e0b' }">
              {{ q.anchor_pct }}% at anchor
            </span>
          </div>
          <div class="vote-bars">
            <div v-for="opt in q.options" :key="opt.id" class="vote-bar-row">
              <div class="vb-code" :class="{ anchor: opt.is_anchor }">{{ opt.code.toUpperCase() }}</div>
              <div class="vb-name">{{ opt.display_name }}</div>
              <div class="vb-count">{{ q.vote_counts[opt.id]?.cnt || 0 }}/{{ q.total_members }}</div>
              <div class="vb-bar-track">
                <div class="vb-bar-fill"
                  :style="{ width: ((q.vote_counts[opt.id]?.cnt || 0) / q.total_members * 100) + '%', background: opt.is_anchor ? '#0f766e' : '#2563eb' }">
                </div>
              </div>
            </div>
          </div>
        </div>

        <div class="section-label" style="margin-top:16px">MEMBER VOTES</div>
        <div v-for="m in members" :key="m.id" class="member-vote-row">
          <div class="mv-label">{{ m.label }}</div>
          <div class="mv-votes">
            <span v-for="v in m.votes.filter(v => v.round === 1)" :key="v.question_code"
              :class="['mv-chip', { anchor: v.is_anchor }]">
              {{ v.question_code }}: {{ v.option_code?.toUpperCase() }}
            </span>
            <span v-if="!m.votes.filter(v => v.round === 1).length" class="mv-pending">Not voted</span>
          </div>
        </div>

        <div class="section-label" style="margin-top:16px">GOALS SENT — WHICH CASE FIRED, PER MEMBER</div>
        <div v-for="m in members" :key="m.id + '-goals'" class="member-vote-row">
          <div class="mv-label">{{ m.label }}</div>
          <div class="mv-votes">
            <span v-for="(g, gi) in m.goals" :key="gi" :class="['mv-chip', { anchor: g.goal_code === 'E' }]">
              {{ g.question_code }} ({{ g.stage }}): GOAL-{{ g.goal_code }}{{ g.goal_label ? ' — ' + g.goal_label : '' }}
            </span>
            <span v-if="!m.goals || !m.goals.length" class="mv-pending">No GOAL fired yet for this member</span>
          </div>
        </div>

        <div class="action-block">
          <div class="section-label">SEND KR TEXT</div>
          <select v-model="krForm.member_id" class="select-input">
            <option value="">Select member</option>
            <option v-for="m in members" :key="m.id" :value="m.id">{{ m.label }} — {{ m.user_name }}</option>
          </select>
          <select v-model="krForm.question_id" class="select-input">
            <option value="">Select question</option>
            <option v-for="q in questions" :key="q.id" :value="q.id">{{ q.code }} — {{ q.label }}</option>
          </select>
          <select v-model="krForm.kr_text_id" class="select-input">
            <option value="">Select KR text (GOAL code)</option>
            <option v-for="kr in kr_texts" :key="kr.id" :value="kr.id">GOAL-{{ kr.goal_code }}: {{ kr.label }}</option>
          </select>
          <button class="btn-action" @click="sendKr" :disabled="!krForm.member_id || !krForm.kr_text_id">
            Send KR Text via WhatsApp
          </button>
        </div>

        <div class="action-block">
          <button class="btn-stage" @click="postAction('trigger-polis')">
            → Trigger Pol.is Values Reveal
          </button>
        </div>
      </div>

      <!-- ── TAB: POL.IS + DOODLE ── -->
      <div v-if="activeTab === 'polis'" class="tab-content">
        <div class="stage-info">
          <div class="si-title">Stage 1A — Pol.is Values Reveal</div>
          <div class="si-desc">Shows group shared values anonymously to all members simultaneously. Members can tap [UPDATE MY VOTE] to revise.</div>
        </div>
        <div class="action-block">
          <button class="btn-stage" @click="postAction('trigger-polis')">Trigger Pol.is Reveal</button>
        </div>

        <div class="stage-info" style="margin-top:16px">
          <div class="si-title">Stage 1B — Doodle Position Map</div>
          <div class="si-desc">Shows anonymous position grid M1-M5 per option. Own column gold. Anchor row green.</div>
        </div>
        <div class="action-block">
          <button class="btn-stage" @click="postAction('trigger-doodle')">Trigger Doodle Map</button>
        </div>

        <div class="stage-info" style="margin-top:16px">
          <div class="si-title">Stage 1C — 48hr Self-Correction Window</div>
          <div class="si-desc">Opens 48hr window. Group chat open. No KR pressure. Engine recalculates at close.</div>
        </div>
        <div class="action-block">
          <button class="btn-stage" @click="postAction('trigger-window')">Open 48hr Window</button>
          <button class="btn-stage-warn" @click="postAction('close-window')" style="margin-top:8px">Close Window Early + Fire GOAL</button>
        </div>
      </div>

      <!-- ── TAB: KR2 ── -->
      <div v-if="activeTab === 'kr2'" class="tab-content">
        <div class="stage-info">
          <div class="si-title">Stage 2 — KR2 Second Vote</div>
          <div class="si-desc">7 system corrections applied. Direction row added. KR2 dispatched per voter per question not at anchor.</div>
        </div>

        <div class="section-label">KR2 VOTE STATUS</div>
        <div v-for="m in members" :key="m.id" class="member-vote-row">
          <div class="mv-label">{{ m.label }}</div>
          <div class="mv-votes">
            <span v-for="v in m.votes.filter(v => v.round === 2)" :key="v.question_code"
              :class="['mv-chip', { anchor: v.is_anchor }]">
              {{ v.question_code }}: {{ v.option_code?.toUpperCase() }}
            </span>
            <span v-if="!m.votes.filter(v => v.round === 2).length" class="mv-pending">No KR2 vote yet</span>
          </div>
        </div>

        <div class="action-block">
          <button class="btn-stage" @click="postAction('trigger-kr2')">Trigger KR2 Voting Round</button>
        </div>
        <div class="action-block">
          <button class="btn-stage" @click="postAction('trigger-batna')">→ Trigger BATNA</button>
        </div>
      </div>

      <!-- ── TAB: BATNA ── -->
      <div v-if="activeTab === 'batna'" class="tab-content">
        <div class="stage-info">
          <div class="si-title">Stage 3 — BATNA Final Dialogue</div>
          <div class="si-desc">Full KR package sent simultaneously. Salient difference. Reserve List warning. Direction row. Positive = stays. Held/Regressed = MAQ triggered.</div>
        </div>

        <div class="section-label">DIRECTION CHECK PER MEMBER</div>
        <div v-for="m in members" :key="m.id" class="member-vote-row">
          <div class="mv-label">{{ m.label }}</div>
          <div class="mv-votes">
            <span v-for="v in m.votes" :key="v.question_code"
              :class="['mv-chip', { anchor: v.is_anchor, regressed: v.deviance < -1 }]">
              {{ v.question_code }}: {{ v.option_code?.toUpperCase() }} ({{ v.deviance > 0 ? '+' : '' }}{{ v.deviance }})
            </span>
          </div>
        </div>

        <div class="action-block">
          <button class="btn-stage" @click="postAction('trigger-batna')">Trigger BATNA</button>
        </div>
        <div class="action-block">
          <button class="btn-stage" @click="postAction('send-maq')">→ Send MAQ</button>
        </div>
      </div>

      <!-- ── TAB: MAQ ── -->
      <div v-if="activeTab === 'maq'" class="tab-content">
        <div class="stage-info">
          <div class="si-title">Stage 4 — MAQ Majority Acceptance Question</div>
          <div class="si-desc">Fires for voters not at anchor AND no positive direction in BATNA. Per question not per person. YES=full member. NO=Reserve List.</div>
        </div>

        <div class="section-label">MAQ RESPONSES</div>
        <div v-for="m in members" :key="m.id" class="member-vote-row">
          <div class="mv-label">{{ m.label }}</div>
          <div class="mv-votes">
            <span :class="['mv-chip', { anchor: m.maq_response === 'yes', regressed: m.maq_response === 'no' }]">
              {{ m.maq_response ? m.maq_response.toUpperCase() : 'Pending' }}
            </span>
          </div>
          <div class="mv-actions" v-if="!m.maq_response">
            <button class="btn-mini-yes" @click="recordMaq(m.id, 'yes')">YES</button>
            <button class="btn-mini-no" @click="recordMaq(m.id, 'no')">NO</button>
          </div>
        </div>

        <div class="action-block">
          <button class="btn-stage" @click="postAction('trigger-valuation')">→ Trigger Valuation Q</button>
        </div>
      </div>

      <!-- ── TAB: VALUATION ── -->
      <div v-if="activeTab === 'valuation'" class="tab-content">
        <div class="stage-info">
          <div class="si-title">Stage 5 — Valuation Q</div>
          <div class="si-desc">Auto-triggered after DB2 and DB3 resolved. 5 options. 80% threshold. Agreed formula written into Charter.</div>
        </div>
        <div class="action-block">
          <button class="btn-stage" @click="postAction('trigger-valuation')">Trigger Valuation Q</button>
        </div>
        <div class="action-block">
          <button class="btn-stage" @click="postAction('trigger-purchase')">→ Trigger Purchase Vote</button>
        </div>
      </div>

      <!-- ── TAB: PURCHASE ── -->
      <div v-if="activeTab === 'purchase'" class="tab-content">
        <div class="stage-info">
          <div class="si-title">Stage 6 — Purchase Vote</div>
          <div class="si-desc">75% of active group required. Live WebSocket tracker. GO animation at threshold.</div>
        </div>
        <div class="action-block">
          <button class="btn-stage" @click="postAction('trigger-purchase')">Trigger Purchase Vote</button>
        </div>
        <div class="action-block">
          <button class="btn-action" @click="postAction('record-go')"><i class="bi bi-check2-circle"></i> Record GO Decision</button>
        </div>
      </div>

      <!-- ── TAB: COMMS ── -->
      <div v-if="activeTab === 'comms'" class="tab-content">
        <div class="stage-info">
          <div class="si-title">Stage 7 — Group Communications</div>
          <div class="si-desc">Congratulation → Additional share offer (48hr) → Counteroffer broadcast (10 recipients, 3-day window). Remarks get 24hr SLA. Terms fixed.</div>
        </div>
        <div class="action-block">
          <button class="btn-stage" @click="postAction('trigger-llp')">→ Proceed to Entity Formation</button>
        </div>
      </div>

      <!-- ── TAB: LLP ── -->
      <div v-if="activeTab === 'llp'" class="tab-content">
        <div class="stage-info">
          <div class="si-title">Stage 8 — Entity Formation</div>
          <div class="si-desc">Documentation checklist dispatched. Entity type and agreement terms follow whichever Ownership Structure option the group actually resolved on (DB2) — not fixed to any one specific structure.</div>
        </div>
        <div class="action-block">
          <button class="btn-stage" @click="postAction('activate-payment')">→ Activate Payment Node (D1)</button>
        </div>
      </div>

      <!-- ── TAB: PAYMENT ── -->
      <div v-if="activeTab === 'payment'" class="tab-content">
        <div class="stage-info">
          <div class="si-title">Stage 9 — Agreement and Payment (D1 Node)</div>
          <div class="si-desc">Razorpay Route escrow. Finance Head submits release. Admin approves. All signatures. Blockchain stamp. Ownership documents issued.</div>
        </div>
        <div class="action-block">
          <button class="btn-action" @click="postAction('complete')"><i class="bi bi-flag"></i> Mark Group Complete</button>
        </div>
      </div>

      <!-- ── TAB: Dashboard (Buyer Profile + Consensus Dashboard, generic/live-computed) ── -->
      <div v-if="activeTab === 'dashboard'" class="tab-content">
        <div class="stage-info">
          <div class="si-title">Buyer Profile — Admin View Only</div>
          <div class="si-desc">Per-member anchor-alignment % across every open DB/MH/MI question. Not shown to buyers, not advice. Computed live, never cached.</div>
        </div>
        <div v-for="bp in buyer_profile" :key="bp.member_id" class="member-vote-row">
          <div class="mv-label">{{ bp.label }} ({{ bp.stake_pct }}%)</div>
          <div class="mv-votes">
            <span v-if="bp.alignment_pct === null" class="mv-pending">No votes yet</span>
            <span v-else :class="['mv-chip', { anchor: !bp.divergence_alert, regressed: bp.divergence_alert }]">
              Aligned on anchor for {{ bp.alignment_pct }}% of {{ bp.questions_voted }} question(s)
            </span>
            <span v-if="bp.divergence_alert" class="mv-pending">
              <i class="bi bi-exclamation-triangle"></i> Divergence Alert — review compatibility; consider stake rebalancing or pool expansion
            </span>
          </div>
        </div>

        <div class="section-label" style="margin-top: 24px">CONSENSUS DASHBOARD — ALL QUESTIONS, ACTION NEEDED</div>
        <div v-if="status_summary" class="mv-votes" style="margin-bottom: 12px">
          <span v-for="(count, key) in status_summary" :key="key" class="mv-chip">{{ key }}: {{ count }}</span>
        </div>
        <div v-for="cd in consensus_dashboard" :key="cd.code" class="member-vote-row">
          <div class="mv-label">{{ cd.code }} — {{ cd.label }}</div>
          <div class="mv-votes">
            <span :class="['mv-chip', { anchor: cd.status === 'RESOLVED', regressed: cd.status === 'DEAL-BLOCKED' || cd.status === 'INDETERMINATE' }]">
              {{ cd.status }} ({{ cd.kr_level || '—' }}) — Anchor {{ cd.anchor_pct }}% / Threshold {{ cd.threshold }}%
            </span>
            <span class="mv-chip">{{ cd.pivot_type }} — {{ cd.pivot_basis }}</span>
            <span v-if="cd.blocking_buyers" class="mv-pending">Blocking/Outlier: {{ cd.blocking_buyers }}</span>
            <span class="mv-pending">{{ cd.action }}</span>
          </div>
        </div>

        <div class="section-label" style="margin-top: 24px">MEMBER VOTE &amp; STAKE MOVEMENT — ROUND BY ROUND</div>
        <div class="si-desc" style="margin-bottom: 12px">
          Sea blue = at anchor. Green, darker with distance = positive deviance. Red, darker with distance = negative deviance. Grey = neutral/indeterminate. Each cell also shows the member's own stake % at that round, so a stake change (fill-in, exit absorption, etc.) between rounds is visible too.
        </div>
        <div v-if="!vote_matrices || !vote_matrices.length" class="mv-pending">No votes recorded yet for any question.</div>
        <div v-for="vm in vote_matrices" :key="vm.question_id" style="margin-bottom: 20px">
          <div class="mv-label" style="margin-bottom: 6px">{{ vm.question_code }} — {{ vm.question_label }}</div>
          <table class="matrix-table">
            <thead>
              <tr>
                <th>Member</th>
                <th v-for="r in vm.matrix.rounds" :key="r">Round {{ r }}</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="row in vm.matrix.rows" :key="row.member_id">
                <td class="matrix-member">{{ row.label }} <span class="matrix-stake">({{ row.current_stake_pct }}% now)</span></td>
                <td v-for="r in vm.matrix.rounds" :key="r">
                  <div v-if="row.cells[String(r)]" class="matrix-cell" :style="{ background: row.cells[String(r)].color }">
                    <div class="matrix-cell-opt">{{ row.cells[String(r)].option_code }}</div>
                    <div class="matrix-cell-stake">{{ row.cells[String(r)].stake_pct_at_round }}%</div>
                  </div>
                  <div v-else class="matrix-cell matrix-cell-empty">—</div>
                </td>
              </tr>
            </tbody>
          </table>
        </div>

        <div class="section-label" style="margin-top: 24px">MAQ RESPONSE NOTES — MEMBER-WRITTEN, OPTIONAL</div>
        <div v-if="!maq_comments || !maq_comments.length" class="mv-pending">No member has written a note with their MAQ response yet.</div>
        <div v-for="(mc, idx) in maq_comments" :key="idx" class="member-vote-row">
          <div class="mv-label">{{ mc.member_label }} — {{ mc.question_code }} ({{ mc.response === 'yes' ? 'Accepted' : 'Reserve List' }})</div>
          <div class="mv-votes">
            <span class="mv-pending">{{ mc.comment }}</span>
          </div>
        </div>

        <div class="section-label" style="margin-top: 24px">RESERVE LIST RISK — FORECAST, NOT YET DECIDED</div>
        <div class="si-desc" style="margin-bottom: 12px">
          Live preview of exactly what the MAQ deadline would do right now, if nothing changes before it hits. Real-time information to act on — reach out to a named member directly before this becomes final. Only shown while the group is at the MAQ stage.
        </div>
        <div v-if="group.status !== 'maq'" class="mv-pending">Not applicable — this group is not currently in the MAQ response window.</div>
        <div v-else-if="!reserve_list_risk_forecast || !reserve_list_risk_forecast.length" class="mv-pending">No question currently has a rigid (non-accepting) bloc to forecast.</div>
        <div v-for="f in reserve_list_risk_forecast" :key="f.question_id" class="member-vote-row">
          <div class="mv-label">{{ f.question_code }} — {{ f.question_label }}</div>
          <div class="mv-votes">
            <span :class="['mv-chip', { regressed: f.status === 'blocked_by_floor', anchor: f.status === 'would_reserve' }]">
              {{ f.status === 'blocked_by_floor' ? 'WOULD STALL — floor breached' : 'WOULD RESERVE at deadline' }}
            </span>
            <span class="mv-chip">Rigid stake: {{ f.rigid_stake }}% — Remaining if reserved: {{ f.remaining_pct }}% (floor {{ f.min_bloc_pct }}%)</span>
            <span v-if="f.status === 'would_reserve'" class="mv-chip">Would resolve at {{ f.achieved_pct_if_resolved }}%</span>
          </div>
          <div v-if="f.rigid_members.length" class="mv-votes">
            <span v-for="rm in f.rigid_members" :key="rm.id" class="mv-pending">At risk: {{ rm.label }} ({{ rm.stake_pct }}%)</span>
          </div>
        </div>

        <div class="section-label" style="margin-top: 24px">RESERVE LIST — REJOIN READY MEMBERS</div>
        <div v-if="!reserve_list_members || !reserve_list_members.length" class="mv-pending">No one is on the Reserve List right now.</div>
        <div v-for="rl in reserve_list_members" :key="rl.member_id" class="member-vote-row">
          <div class="mv-label">{{ rl.label }} ({{ rl.stake_pct }}%)</div>
          <div v-for="item in rl.items" :key="item.question_id" class="mv-votes">
            <span class="mv-chip">{{ item.question_code }} — {{ item.question_label }}</span>
            <span class="mv-chip">Current anchor: {{ item.anchor_option_name }}</span>
            <button class="btn-stage" @click="reinstate(rl.member_id, item.question_id, item.anchor_option_id)">
              Reinstate — agree with current anchor
            </button>
          </div>
        </div>
      </div>

    </div>
  </AppLayout>
</template>

<script setup>
import { ref } from 'vue'
import { router, useForm } from '@inertiajs/vue3'
import AppLayout from '@/Layouts/AppLayout.vue'

const props = defineProps({
  group: Object,
  members: Array,
  questions: Array,
  kr_texts: Array,
  property_links: Array,
  accord_record: Object,
  buyer_profile: { type: Array, default: () => [] },
  consensus_dashboard: { type: Array, default: () => [] },
  status_summary: { type: Object, default: null },
  reserve_list_members: { type: Array, default: () => [] },
  reserve_list_risk_forecast: { type: Array, default: () => [] },
  maq_comments: { type: Array, default: () => [] },
  vote_matrices: { type: Array, default: () => [] },
})

const activeTab = ref('setup')

const tabs = [
  { id:'setup',    label:'Setup' },
  { id:'kr1',      label:'KR1' },
  { id:'polis',    label:'Pol.is+Doodle' },
  { id:'kr2',      label:'KR2' },
  { id:'batna',    label:'BATNA' },
  { id:'maq',      label:'MAQ' },
  { id:'valuation',label:'Valuation' },
  { id:'purchase', label:'Purchase' },
  { id:'comms',    label:'Comms' },
  { id:'llp',      label:'LLP' },
  { id:'payment',  label:'Payment' },
  { id:'dashboard',label:'Dashboard' },
]

const krForm = ref({ member_id:'', question_id:'', kr_text_id:'' })

function postAction(action) {
  router.post(`/admin/groups/${props.group.id}/${action}`, {}, { preserveScroll: true })
}

function sendKr() {
  router.post(`/admin/groups/${props.group.id}/send-kr`, krForm.value, { preserveScroll: true })
}

function recordMaq(memberId, response) {
  router.post(`/admin/groups/${props.group.id}/maq-response`, { member_id: memberId, question_id: null, response }, { preserveScroll: true })
}

function reinstate(memberId, questionId, optionId) {
  router.post(`/admin/groups/${props.group.id}/reserve-list/reinstate`, { member_id: memberId, question_id: questionId, option_id: optionId }, { preserveScroll: true })
}

function stageLabel(s) {
  // 25 Nov 2026 -- kr2_pending/batna_pending/consensus_stalled added, same fix as
  // Admin/Dashboard.vue's identical copy.
  const map = { forming:'Forming', active:'KR1 Open', voting:'Voting', polis_shown:'Pol.is', doodle_shown:'Doodle', window_open:'48hr Window', window_closed:'GOAL Processing', goal_fired:'GOAL Fired', kr2_pending:'KR2 Starting Soon', kr2:'KR2', batna_pending:'BATNA Starting Soon', batna:'BATNA', maq:'MAQ', consensus_stalled:'Consensus Stalled', stake_reconciliation:'Stake Reconciliation', reserve_list:'Reserve List', valuation:'Valuation Q', purchase_vote:'Purchase Vote', communications:'Comms', llp_formation:'LLP', agreement:'Agreement', complete:'Complete' }
  return map[s] || s
}
function formatINR(n) { return new Intl.NumberFormat('en-IN',{maximumFractionDigits:0}).format(n) }
</script>

<style scoped>
.screen { min-height:calc(100vh - 60px); padding:16px 20px 80px; position:relative; }
.glow1 { position:absolute; width:300px; height:300px; border-radius:50%; background:radial-gradient(circle,rgba(15,118,110,0.06),transparent 70%); top:-80px; right:-80px; pointer-events:none; }
.admin-hdr { display:flex; align-items:center; gap:10px; margin-bottom:16px; flex-wrap:wrap; }
.back { font-size:13px; color:var(--text-2); cursor:pointer; flex-shrink:0; }
.back:hover { color:var(--primary-text); }
.admin-title { font-size:17px; font-weight: 700; color:var(--text); flex:1; letter-spacing:-.02em; }
.gc-status { font-size:12px; font-weight:700; padding:3px 10px; border-radius:20px; background:rgba(15,118,110,0.1); color:var(--primary-text); }
.flash { background:rgba(15,118,110,0.1); border:1px solid rgba(15,118,110,0.35); border-radius:8px; padding:10px 14px; font-size:13px; color:var(--primary-text); margin-bottom:16px; }
.tabs { display:flex; gap:4px; overflow-x:auto; scrollbar-width:none; margin-bottom:20px; padding-bottom:4px; }
.tabs::-webkit-scrollbar { display:none; }
.tab { flex-shrink:0; background:var(--surface); border:1px solid var(--border); color:var(--text-2); border-radius:8px; padding:6px 12px; font-size:13px; font-weight:700; cursor:pointer; white-space:nowrap; }
.tab.active { background:rgba(15,118,110,0.1); border-color:var(--primary); color:var(--primary-text); }
.tab-content { animation:fadeIn .2s ease; }
@keyframes fadeIn { from{opacity:0;transform:translateY(4px)} to{opacity:1;transform:translateY(0)} }
.section-label { font-size:12px; font-weight:700; color:var(--muted); letter-spacing:.1em; margin-bottom:10px; }
.info-grid { background:var(--surface); border:1px solid var(--border); border-radius:10px; overflow:hidden; margin-bottom:16px; }
.info-row { display:flex; justify-content:space-between; padding:10px 14px; border-bottom:1px solid var(--border); font-size:13px; }
.info-row:last-child { border-bottom:none; }
.info-row span:first-child { color:var(--text-2); }
.info-row span:last-child { color:var(--text); font-weight:600; }
.members-list { display:flex; flex-direction:column; gap:8px; margin-bottom:16px; }
.member-row { background:var(--surface); border:1px solid var(--border); border-radius:10px; padding:12px 14px; display:flex; align-items:center; gap:10px; }
.mr-label { font-size:13px; font-weight: 700; color:var(--primary-text); width:28px; flex-shrink:0; }
.mr-info { flex:1; }
.mr-name { font-size:14px; font-weight:700; color:var(--text); }
.mr-phone { font-size:13px; color:var(--text-2); }
.mr-stake { font-size:14px; font-weight:700; color:var(--primary-text); flex-shrink:0; }
.mr-status { font-size:12px; padding:2px 8px; border-radius:8px; background:rgba(15,118,110,0.1); color:var(--primary-text); flex-shrink:0; }
.mr-status.reserve_list { background:rgba(180,83,9,0.1); color:var(--warning); }
.q-block { background:var(--surface); border:1px solid var(--border); border-radius:12px; padding:14px; margin-bottom:10px; }
.q-top { display:flex; align-items:center; gap:8px; margin-bottom:12px; }
.q-code { font-size:12px; font-weight:700; color:var(--primary-text); background:rgba(15,118,110,0.1); padding:2px 7px; border-radius:4px; font-family:monospace; }
.q-label { font-size:14px; font-weight:700; color:var(--text); flex:1; }
.q-pct { font-size:13px; font-weight:700; }
.vote-bars { display:flex; flex-direction:column; gap:6px; }
.vote-bar-row { display:flex; align-items:center; gap:8px; }
.vb-code { font-size:12px; font-weight: 700; color:var(--text-2); width:18px; flex-shrink:0; font-family:monospace; }
.vb-code.anchor { color:var(--primary-text); }
.vb-name { font-size:13px; color:var(--text-2); width:160px; flex-shrink:0; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
.vb-count { font-size:12px; color:var(--text-2); width:30px; flex-shrink:0; text-align:right; }
.vb-bar-track { flex:1; height:4px; background:var(--surface); border-radius:2px; overflow:hidden; }
.vb-bar-fill { height:100%; border-radius:2px; transition:width .4s; }
.member-vote-row { background:var(--surface); border:1px solid var(--border); border-radius:10px; padding:10px 14px; display:flex; align-items:center; gap:10px; margin-bottom:8px; flex-wrap:wrap; }
.mv-label { font-size:13px; font-weight: 700; color:var(--primary-text); width:28px; flex-shrink:0; }
.mv-votes { display:flex; gap:6px; flex-wrap:wrap; flex:1; }
.mv-chip { font-size:12px; font-weight:700; padding:2px 8px; border-radius:6px; background:var(--surface); color:var(--text-2); }
.mv-chip.anchor { background:rgba(15,118,110,0.1); color:var(--primary-text); }
.mv-chip.regressed { background:rgba(185,28,28,0.1); color:var(--danger); }
.mv-pending { font-size:12px; color:var(--subtle); font-style:italic; }
.mv-actions { display:flex; gap:6px; }
.btn-mini-yes { background:rgba(15,118,110,0.15); border:1px solid var(--primary); color:var(--primary-text); border-radius:6px; padding:3px 10px; font-size:13px; font-weight:700; cursor:pointer; }
.btn-mini-no { background:rgba(185,28,28,0.1); border:1px solid var(--danger); color:var(--danger); border-radius:6px; padding:3px 10px; font-size:13px; font-weight:700; cursor:pointer; }
.action-block { margin-top:16px; }
.btn-action { width:100%; background:var(--primary); color:#fff; border:none; border-radius:10px; padding:13px; font-size:14px; font-weight: 700; cursor:pointer; margin-bottom:8px; }
.btn-action:disabled { opacity:.4; cursor:not-allowed; }
.btn-stage { width:100%; background:transparent; border:1px solid var(--primary); color:var(--primary-text); border-radius:10px; padding:12px; font-size:14px; font-weight:700; cursor:pointer; margin-bottom:8px; }
.btn-stage-warn { width:100%; background:transparent; border:1px solid var(--warning); color:var(--warning); border-radius:10px; padding:12px; font-size:14px; font-weight:700; cursor:pointer; }
.stage-info { background:rgba(15,118,110,0.04); border:1px solid rgba(15,118,110,0.35); border-radius:10px; padding:14px; margin-bottom:16px; }
.si-title { font-size:14px; font-weight:700; color:var(--primary-text); margin-bottom:6px; }
.si-desc { font-size:13px; color:var(--text-2); line-height:1.6; }
.select-input { width:100%; background:var(--surface); border:1px solid var(--border); color:var(--text); border-radius:8px; padding:10px 12px; font-size:13px; margin-bottom:8px; outline:none; }
.select-input:focus { border-color:var(--primary); }
.matrix-table { width:100%; border-collapse:collapse; font-size:13px; }
.matrix-table th { text-align:left; color:var(--muted); font-weight:700; padding:6px 8px; border-bottom:1px solid var(--border); white-space:nowrap; }
.matrix-table td { padding:4px 6px; border-bottom:1px solid var(--border); }
.matrix-member { color:var(--text); font-weight:700; white-space:nowrap; }
.matrix-stake { color:var(--subtle); font-weight:400; font-size:12px; }
.matrix-cell { border-radius:6px; padding:4px 8px; text-align:center; min-width:52px; }
.matrix-cell-opt { color:var(--text); font-weight: 700; font-size:13px; }
.matrix-cell-stake { color:var(--text); font-size:12px; opacity:.85; }
.matrix-cell-empty { background:var(--surface); color:var(--subtle); }
</style>
