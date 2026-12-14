<template>
  <AppLayout>
    <div class="screen">
      <div class="glow1"></div>

      <!-- Header -->
      <div class="group-hdr">
        <div class="back" @click="router.visit('/dashboard')">← Dashboard</div>
        <div class="group-name">{{ group.name }}</div>
        <div :class="['stage-badge', group.status]">{{ stageLabel }}</div>
      </div>

      <!-- Quest progress bar -->
      <div class="quest-bar">
        <div class="quest-label">CURRENT QUEST</div>
        <div class="quest-steps">
          <div v-for="(step, i) in questSteps" :key="i"
            :class="['qstep', { done: i < currentStepIndex, active: i === currentStepIndex }]">
            <div class="qstep-dot"></div>
            <div class="qstep-lbl">{{ step.label }}</div>
          </div>
        </div>
      </div>

      <!-- Members -->
      <div class="section-label">GROUP MEMBERS</div>
      <div class="members-grid">
        <div v-for="member in group.members" :key="member.id"
          :class="['member-card', { you: member.is_you }]">
          <div class="member-avatar">{{ member.label }}</div>
          <div class="member-info">
            <div class="member-label">{{ member.label }}<span v-if="member.is_you" class="you-tag"> — You</span></div>
            <div class="member-stake">{{ member.stake_pct }}% stake</div>
          </div>
          <div :class="['member-status', member.vote_status]">
            {{ member.vote_status === 'voted' ? '✓ Voted' : 'Pending' }}
          </div>
        </div>
      </div>

      <!-- Property -->
      <div class="section-label" style="margin-top:20px">PROPERTY</div>
      <div v-if="group.property_link" class="property-card">
        <div class="prop-portal">{{ group.property_link.portal_name }}</div>
        <div class="prop-title">{{ group.property_link.property_title }}</div>
        <div class="prop-price" v-if="group.property_link.listed_price_inr">
          ₹{{ formatINR(group.property_link.listed_price_inr) }}
        </div>
        <a :href="group.property_link.url" target="_blank" class="prop-link">View on portal →</a>
      </div>
      <!-- Found 19 Oct 2026, live testing: groups formed via the real "Want to Invest" flow
           (AdminController::approveInterest()) set groups.property_id, never a property_links
           row -- this block was missing entirely until now, so every such group wrongly showed
           "No property selected yet" despite a real property being attached the whole time. -->
      <div v-else-if="group.property" class="property-card">
        <div class="prop-portal">{{ group.property.reference_code }}</div>
        <div class="prop-title">
          {{ group.property.property_sub_type || group.property.property_type }} · {{ group.property.city }}
        </div>
        <div class="prop-price" v-if="group.property.price_lacs">
          ₹{{ group.property.price_lacs }}L
        </div>
        <a :href="`/properties/${group.property.id}`" class="prop-link">View property →</a>
      </div>
      <div v-else class="empty-prop">
        <div class="empty-prop-text">No property selected yet</div>
        <button class="btn-outline" @click="browseProperties">Browse properties →</button>
      </div>

      <!-- Form Your own Group, 25 Oct 2026: a founding member seeded by admin's approval of a
           self-formed-group proposal must explicitly confirm their pledged stake before the
           group can be permitted to vote. -->
      <div v-if="group.needs_stake_confirmation" class="confirm-stake-box">
        <div class="confirm-stake-text">Please confirm your pledged stake to help this group start voting.</div>
        <button class="btn-main" @click="router.post(`/groups/${group.id}/confirm-stake`)">Confirm My Pledged Stake →</button>
      </div>

      <!-- Action -->
      <div class="action-area">
        <button v-if="group.next_action && group.next_action.btn"
          class="btn-main"
          @click="router.visit(group.next_action.url)">
          {{ group.next_action.label }}
        </button>
        <div v-else-if="group.next_action" class="status-msg">
          {{ group.next_action.label }}
        </div>
        <button class="btn-outline" style="margin-top:10px" @click="router.visit(`/groups/${group.id}/chat`)">
          Group Chat →
        </button>
        <button class="btn-outline" style="margin-top:10px" @click="router.visit(`/groups/${group.id}/proposals`)">
          Propose a Question →
        </button>
        <button v-if="group.has_accord_record" class="btn-outline" style="margin-top:10px" @click="router.visit(`/groups/${group.id}/accord`)">
          Accord &amp; Documents →
        </button>
        <!-- Exit Your Investment, 26 Oct 2026 -- un-inerts GrowthStory.vue's Exit card. Shown
             on any group a member actually belongs to, since exiting requires knowing which
             group; GroupExitController itself works out whether DB6/DB3 are resolved enough
             to run the real matrix, or whether this has to route to Restructure instead. -->
        <button class="btn-outline" style="margin-top:10px" @click="router.visit(`/groups/${group.id}/exit`)">
          Request to Exit →
        </button>
      </div>

    </div>
  </AppLayout>
</template>

<script setup>
import { computed } from 'vue'
import { router, usePage } from '@inertiajs/vue3'
import AppLayout from '@/Layouts/AppLayout.vue'

const props = defineProps({ group: Object })
const page = usePage()

// Built 15 Oct 2026 -- resolves the Discover.vue/Properties duplication (CLAUDE.md Still Open
// #15): routes by the member's own stored ui_flow_preference instead of hardcoding /discover,
// which previously sent everyone to the swipe screen regardless of whether /properties (the
// real, working one at the time) was what they actually wanted.
function browseProperties() {
  router.visit(page.props.auth?.user?.ui_flow_preference === 'classic' ? '/properties' : '/discover')
}

// 25 Nov 2026 -- kr2_pending/batna_pending added (the deadline-chain's own real waiting
// states, found missing here while confirming the new build is fully integrated rather than
// just added alongside the existing stepper). window_closed/consensus_stalled are
// deliberately left out of this forward-progress stepper (same as reserve_list already was) --
// see currentStepIndex's own fallback below for why an absent status no longer regresses the
// display to step 0.
const questSteps = [
  { label: 'Setup',    status: 'forming' },
  { label: 'KR1 Vote', status: 'voting' },
  { label: 'Pol.is',   status: 'polis_shown' },
  { label: 'Doodle',   status: 'doodle_shown' },
  { label: '48hr',     status: 'window_open' },
  { label: 'GOAL',     status: 'goal_fired' },
  { label: 'KR2 Wait', status: 'kr2_pending' },
  { label: 'KR2',      status: 'kr2' },
  { label: 'BATNA Wait', status: 'batna_pending' },
  { label: 'BATNA',    status: 'batna' },
  { label: 'MAQ',      status: 'maq' },
  { label: 'Val Q',    status: 'valuation' },
  { label: 'GO',       status: 'purchase_vote' },
  { label: 'Complete', status: 'complete' },
]

const currentStepIndex = computed(() => {
  const idx = questSteps.findIndex(s => s.status === props.group.status)
  // 25 Nov 2026 -- was `idx >= 0 ? idx : 0`, which silently regressed the stepper all the way
  // back to "Setup" for any status this list doesn't name (window_closed, reserve_list, and
  // now consensus_stalled) -- a real, visible bug for a group that's deep into the process but
  // currently sitting in one of those side-states. Falls back to the LAST step whose own
  // position in the real stage order is still <= the current status, not to 0.
  if (idx >= 0) return idx
  const order = ['forming','active','voting','polis_shown','doodle_shown','window_open','window_closed','goal_fired','kr2_pending','kr2','batna_pending','batna','maq','consensus_stalled','stake_reconciliation','valuation','purchase_vote','seller_discussion','llp_formation','agreement','complete']
  const pos = order.indexOf(props.group.status)
  if (pos < 0) return 0
  let best = 0
  questSteps.forEach((s, i) => { if (order.indexOf(s.status) <= pos) best = i })
  return best
})

const stageLabel = computed(() => {
  const map = {
    forming:        'Forming',
    active:         'Ready to Vote',
    voting:         'KR1 Voting',
    polis_shown:    'Pol.is Reveal',
    doodle_shown:   'Position Map',
    window_open:    '48hr Window',
    window_closed:  'GOAL Processing',
    goal_fired:     'GOAL Fired',
    kr2_pending:    'KR2 Starting Soon',
    kr2:            'KR2 Voting',
    batna_pending:  'BATNA Starting Soon',
    batna:          'BATNA',
    maq:            'MAQ',
    consensus_stalled: 'Consensus Stalled',
    stake_reconciliation: 'Stake Reconciliation',
    reserve_list:   'Reserve List',
    valuation:      'Valuation Q',
    purchase_vote:  'Purchase Vote',
    communications: 'Communications',
    llp_formation:  'LLP Formation',
    agreement:      'Agreement',
    complete:       'Complete',
  }
  return map[props.group.status] || props.group.status
})

function formatINR(amount) {
  return new Intl.NumberFormat('en-IN', { maximumFractionDigits: 0 }).format(amount)
}
</script>

<style scoped>
.screen {
  padding: 16px 20px 0;
  position: relative;
}
.glow1 {
  position: absolute;
  width: 300px; height: 300px;
  border-radius: 50%;
  background: radial-gradient(circle, rgba(15,118,110,0.06), transparent 70%);
  top: -80px; right: -80px;
  pointer-events: none;
}
.group-hdr {
  display: flex;
  align-items: center;
  gap: 10px;
  margin-bottom: 20px;
  flex-wrap: wrap;
}
.back { font-size: 13px; color: var(--subtle); cursor: pointer; flex-shrink: 0; }
.back:hover { color: var(--primary-text); }
.group-name { font-size: 18px; font-weight: 700; color: var(--text); flex: 1; letter-spacing: -.02em; }
.stage-badge {
  font-size: 12px; font-weight: 700;
  padding: 3px 10px; border-radius: 20px;
  background: rgba(15,118,110,0.1); color: var(--primary-text);
}

.quest-bar {
  background: var(--surface); border: 1px solid var(--border);
  border-radius: 12px; padding: 14px; margin-bottom: 20px;
}
.quest-label { font-size: 12px; font-weight: 700; color: var(--subtle); letter-spacing: .1em; margin-bottom: 12px; }
.quest-steps { display: flex; gap: 0; overflow-x: auto; scrollbar-width: none; }
.quest-steps::-webkit-scrollbar { display: none; }
.qstep {
  display: flex; flex-direction: column; align-items: center;
  gap: 5px; flex-shrink: 0; min-width: 48px; position: relative;
}
.qstep:not(:last-child)::after {
  content: ''; position: absolute; top: 5px; left: 50%;
  width: 100%; height: 2px; background: var(--surface-2);
}
.qstep.done::after { background: var(--primary); }
.qstep-dot {
  width: 12px; height: 12px; border-radius: 50%;
  background: var(--surface-2); border: 2px solid var(--border);
  position: relative; z-index: 1; flex-shrink: 0;
}
.qstep.done .qstep-dot { background: var(--primary); border-color: var(--primary); }
.qstep.active .qstep-dot { background: var(--primary); border-color: var(--primary); box-shadow: 0 0 8px rgba(15,118,110,0.18); }
.qstep-lbl { font-size: 12px; color: var(--text); text-align: center; }
.qstep.done .qstep-lbl { color: var(--primary-text); }
.qstep.active .qstep-lbl { color: var(--primary-text); font-weight: 700; }

.section-label { font-size: 12px; font-weight: 700; color: var(--text); letter-spacing: .1em; margin-bottom: 10px; }

.members-grid { display: flex; flex-direction: column; gap: 8px; margin-bottom: 8px; }
.member-card {
  background: var(--surface); border: 1px solid var(--border);
  border-radius: 10px; padding: 12px 14px;
  display: flex; align-items: center; gap: 12px;
}
.member-card.you { border-color: rgba(15,118,110,0.35); }
.member-avatar {
  width: 36px; height: 36px; border-radius: 50%;
  background: rgba(15,118,110,0.1); border: 1px solid rgba(15,118,110,0.35);
  display: flex; align-items: center; justify-content: center;
  font-size: 13px; font-weight: 700; color: var(--primary-text); flex-shrink: 0;
}
.member-info { flex: 1; }
.member-label { font-size: 14px; font-weight: 700; color: var(--text); }
.you-tag { font-size: 13px; color: var(--primary-text); font-weight: 400; }
.member-stake { font-size: 12px; color: var(--subtle); }
.member-status { font-size: 12px; font-weight: 700; padding: 2px 8px; border-radius: 10px; }
.member-status.voted { background: rgba(15,118,110,0.1); color: var(--primary-text); }
.member-status.pending { background: rgba(180,83,9,0.1); color: var(--warning); }

.property-card {
  background: var(--surface); border: 1px solid var(--border);
  border-radius: 12px; padding: 14px; margin-bottom: 20px;
}
.prop-portal { font-size: 12px; color: var(--subtle); margin-bottom: 4px; }
.prop-title { font-size: 15px; font-weight: 700; color: var(--text); margin-bottom: 4px; }
.prop-price { font-size: 14px; color: var(--primary-text); font-weight: 700; margin-bottom: 8px; }
.prop-link { font-size: 13px; color: var(--primary-text); text-decoration: none; }

.empty-prop {
  background: var(--surface); border: 1px solid var(--border);
  border-radius: 12px; padding: 20px; text-align: center; margin-bottom: 20px;
}
.empty-prop-text { font-size: 14px; color: var(--subtle); margin-bottom: 10px; }
.btn-outline {
  background: transparent; border: 1px solid var(--primary);
  color: var(--primary-text); border-radius: 8px; padding: 8px 16px;
  font-size: 13px; font-weight: 700; cursor: pointer;
}

.confirm-stake-box {
  background: rgba(180,83,9,0.08); border: 1px solid rgba(180,83,9,0.35);
  border-radius: 12px; padding: 14px; margin-bottom: 20px;
}
.confirm-stake-text { font-size: 13px; color: var(--warning); margin-bottom: 10px; }

.action-area { margin-top: 8px; }
.btn-main {
  width: 100%; background: var(--primary); color: #fff;
  border: none; border-radius: 10px; padding: 14px;
  font-size: 15px; font-weight: 700; cursor: pointer;
}
.status-msg {
  font-size: 13px; color: var(--subtle); text-align: center;
  padding: 14px; background: var(--surface); border-radius: 10px;
  border: 1px solid var(--border);
}
</style>
