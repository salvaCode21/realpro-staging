<template>
  <AppLayout>
    <div class="screen">
      <div class="glow1"></div>

      <div class="hdr">
        <div class="back" @click="router.visit(`/groups/${groupId}`)">← Group</div>
        <div class="title">Purchase <em>Vote</em></div>
        <div class="badge">{{ anonymousLabel }}</div>
      </div>

      <div v-if="$page.props.flash?.status" class="flash">{{ $page.props.flash.status }}</div>

      <!-- Property summary -->
      <div class="property-card">
        <div class="property-header">
          <div class="property-icon">🏠</div>
          <div class="property-info">
            <div class="property-name">{{ groupName }}</div>
            <div class="property-meta">{{ propertyCityType }}</div>
          </div>
        </div>
        <div class="property-cost">{{ propertyCostFmt ?? '—' }}</div>
        <div class="property-cost-label">AGREED PROPERTY COST</div>
        <div class="property-stake">Your stake: <strong>{{ stakeLabel }}</strong></div>
      </div>

      <!-- Agreed terms -->
      <div v-if="agreedTerms.length" class="terms-card">
        <div class="terms-label">AGREED TERMS</div>
        <div v-for="term in agreedTerms" :key="term.label" class="term-row">
          <div class="term-label">{{ term.label }}</div>
          <div class="term-val">{{ term.value }}</div>
        </div>
      </div>

      <!-- Current tally -->
      <div class="tally-card">
        <div class="tally-label">PURCHASE VOTE TALLY</div>
        <div class="tally-progress">
          <div class="tally-bar-wrap">
            <div class="tally-bar-go" :style="{ width: goPct + '%' }"></div>
          </div>
          <div class="tally-numbers">
            <span class="tally-go">{{ goPct }}% GO</span>
            <span class="tally-threshold">Threshold: {{ threshold }}%</span>
            <span class="tally-no">{{ noPct }}% NO</span>
          </div>
          <div class="tally-count">{{ goCount }} / {{ totalActive }} members voted GO</div>
        </div>
      </div>

      <!-- Existing vote -->
      <div v-if="existingVote" class="voted-notice">
        <div :class="['voted-badge', existingVote === 'go' ? 'badge-go' : 'badge-no']">
          {{ existingVote === 'go' ? '✓ GO' : '✗ NO' }}
        </div>
        <div class="voted-text">
          You voted <strong>{{ existingVote.toUpperCase() }}</strong>.
          You may change your vote before the admin closes this round.
        </div>
      </div>

      <!-- Vote buttons -->
      <div class="vote-section">
        <div class="vote-label">YOUR VOTE</div>
        <div class="vote-row">
          <button
            :class="['btn-vote', 'btn-go', { selected: selectedVote === 'go' }]"
            @click="selectedVote = 'go'">
            <div class="vote-icon">✓</div>
            <div class="vote-title">GO</div>
            <div class="vote-sub">I want to proceed with this purchase</div>
          </button>
          <button
            :class="['btn-vote', 'btn-no', { selected: selectedVote === 'no' }]"
            @click="selectedVote = 'no'">
            <div class="vote-icon">✗</div>
            <div class="vote-title">NO</div>
            <div class="vote-sub">I wish to exit this group</div>
          </button>
        </div>

        <div v-if="selectedVote === 'no'" class="reason-block">
          <div class="reason-label">REASON (optional)</div>
          <textarea
            v-model="reason"
            class="reason-input"
            placeholder="Share why you're not proceeding..."
            rows="3"></textarea>
        </div>

        <button
          class="btn-submit"
          :disabled="!selectedVote || submitting"
          @click="submit">
          {{ submitting ? 'Submitting...' : `Cast ${selectedVote?.toUpperCase() ?? ''} Vote →` }}
        </button>
      </div>

      <div class="info-note">
        A 75% GO from all active members is required to proceed to the Accord & Charter stage.
      </div>
    </div>
  </AppLayout>
</template>

<script setup>
import { ref } from 'vue'
import { router } from '@inertiajs/vue3'
import AppLayout from '@/Layouts/AppLayout.vue'

const props = defineProps({
  groupId: String,
  groupName: String,
  memberId: String,
  anonymousLabel: String,
  stakeLabel: String,
  propertyCost: Number,
  propertyCostFmt: String,
  propertyCityType: String,
  agreedTerms: Array,
  existingVote: String,
  goCount: Number,
  totalActive: Number,
  goPct: Number,
  noPct: Number,
  threshold: Number,
})

const selectedVote = ref(props.existingVote ?? null)
const reason = ref(null)
const submitting = ref(false)

function submit() {
  submitting.value = true
  router.post(`/groups/${props.groupId}/purchase-vote`, {
    vote: selectedVote.value,
    reason: reason.value,
  }, {
    onFinish: () => { submitting.value = false },
  })
}
</script>

<style scoped>
.screen { min-height: calc(100vh - 60px); padding: 16px 20px 80px; }
.glow1 { position: fixed; top: -80px; left: 50%; transform: translateX(-50%); width: 300px; height: 300px; background: radial-gradient(circle, rgba(0,245,212,.07) 0%, transparent 70%); pointer-events: none; }
.hdr { display: flex; align-items: center; gap: 10px; margin-bottom: 16px; }
.back { font-size: 12px; color: #aaa; cursor: pointer; }
.back:hover { color: #00f5d4; }
.title { font-size: 18px; font-weight: 900; color: #fff; flex: 1; }
.title em { font-style: normal; color: #00f5d4; }
.badge { font-size: 10px; font-weight: 700; color: #00f5d4; background: rgba(0,245,212,.1); border: 1px solid rgba(0,245,212,.2); border-radius: 6px; padding: 3px 8px; }
.flash { background: rgba(0,245,212,.1); border: 1px solid rgba(0,245,212,.3); border-radius: 8px; padding: 10px 14px; font-size: 12px; color: #00f5d4; margin-bottom: 16px; }
.property-card { background: #111; border: 1px solid #1e1e1e; border-radius: 14px; padding: 16px; margin-bottom: 14px; }
.property-header { display: flex; align-items: center; gap: 10px; margin-bottom: 14px; }
.property-icon { font-size: 24px; }
.property-name { font-size: 14px; font-weight: 700; color: #fff; }
.property-meta { font-size: 11px; color: #555; margin-top: 2px; text-transform: capitalize; }
.property-cost { font-size: 28px; font-weight: 900; color: #00f5d4; }
.property-cost-label { font-size: 9px; font-weight: 700; color: #555; letter-spacing: .1em; margin-top: 2px; margin-bottom: 8px; }
.property-stake { font-size: 12px; color: #888; }
.terms-card { background: #111; border: 1px solid #1e1e1e; border-radius: 12px; padding: 14px; margin-bottom: 14px; }
.terms-label { font-size: 9px; font-weight: 700; color: #555; letter-spacing: .1em; margin-bottom: 10px; }
.term-row { display: flex; align-items: baseline; justify-content: space-between; padding: 7px 0; border-bottom: 1px solid #0f0f0f; }
.term-row:last-child { border-bottom: none; }
.term-label { font-size: 11px; color: #888; }
.term-val { font-size: 12px; font-weight: 700; color: #fff; text-align: right; max-width: 55%; }
.tally-card { background: #111; border: 1px solid #1e1e1e; border-radius: 12px; padding: 14px; margin-bottom: 16px; }
.tally-label { font-size: 9px; font-weight: 700; color: #555; letter-spacing: .1em; margin-bottom: 10px; }
.tally-bar-wrap { height: 6px; background: #1a1a1a; border-radius: 3px; overflow: hidden; margin-bottom: 8px; }
.tally-bar-go { height: 100%; background: linear-gradient(90deg, #00f5d4, #00c4a8); border-radius: 3px; transition: width .6s ease; }
.tally-numbers { display: flex; justify-content: space-between; font-size: 11px; margin-bottom: 6px; }
.tally-go { color: #00f5d4; font-weight: 700; }
.tally-threshold { color: #444; }
.tally-no { color: #888; }
.tally-count { font-size: 11px; color: #555; text-align: center; }
.voted-notice { display: flex; align-items: center; gap: 10px; background: #0f0f0f; border: 1px solid #1e1e1e; border-radius: 10px; padding: 12px; margin-bottom: 16px; }
.voted-badge { font-size: 13px; font-weight: 900; border-radius: 6px; padding: 4px 10px; }
.badge-go { background: rgba(0,245,212,.12); color: #00f5d4; }
.badge-no { background: rgba(239,68,68,.1); color: #ef4444; }
.voted-text { font-size: 12px; color: #888; }
.vote-section { margin-bottom: 14px; }
.vote-label { font-size: 9px; font-weight: 700; color: #555; letter-spacing: .1em; margin-bottom: 10px; }
.vote-row { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; margin-bottom: 12px; }
.btn-vote { background: #0a0a0a; border: 1px solid #1e1e1e; border-radius: 12px; padding: 20px 10px; cursor: pointer; text-align: center; transition: all .2s; }
.btn-go.selected { border-color: #00f5d4; background: rgba(0,245,212,.08); }
.btn-no.selected { border-color: #ef4444; background: rgba(239,68,68,.08); }
.vote-icon { font-size: 22px; margin-bottom: 6px; color: #555; }
.btn-go.selected .vote-icon { color: #00f5d4; }
.btn-no.selected .vote-icon { color: #ef4444; }
.vote-title { font-size: 16px; font-weight: 900; color: #888; margin-bottom: 5px; }
.btn-go.selected .vote-title { color: #00f5d4; }
.btn-no.selected .vote-title { color: #ef4444; }
.vote-sub { font-size: 10px; color: #444; line-height: 1.4; }
.reason-block { margin-bottom: 12px; }
.reason-label { font-size: 9px; font-weight: 700; color: #555; letter-spacing: .1em; margin-bottom: 6px; }
.reason-input { width: 100%; background: #111; border: 1px solid #1e1e1e; border-radius: 8px; padding: 10px 12px; font-size: 12px; color: #888; outline: none; resize: none; font-family: inherit; box-sizing: border-box; }
.reason-input:focus { border-color: #333; color: #fff; }
.btn-submit { width: 100%; background: #00f5d4; border: none; color: #0a0a0a; border-radius: 12px; padding: 15px; font-size: 14px; font-weight: 900; cursor: pointer; }
.btn-submit:disabled { opacity: .4; cursor: not-allowed; }
.info-note { font-size: 11px; color: #444; text-align: center; margin-top: 14px; line-height: 1.5; }
</style>
