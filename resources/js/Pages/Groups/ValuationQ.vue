<template>
  <AppLayout>
    <div class="screen">
      <div class="glow1"></div>

      <div class="hdr">
        <div class="back" @click="router.visit(`/groups/${groupId}`)">← Group</div>
        <div class="title">Valuation <em>Question</em></div>
        <div class="badge">{{ anonymousLabel }}</div>
      </div>

      <div v-if="$page.props.flash?.status" class="flash">✓ {{ $page.props.flash.status }}</div>

      <div v-if="isRunoff" class="runoff-banner">
        <i class="bi bi-lightning-charge"></i> RUNOFF ROUND — no option cleared 80% in round 1. Choose between just these two options.
        If this round also ties, the more objective option is adopted automatically.
      </div>

      <div class="context-card">
        <div class="context-row">
          <div class="context-item">
            <div class="context-label">PROPERTY COST</div>
            <div class="context-val">{{ propertyCostFmt ?? '—' }}</div>
          </div>
          <div class="context-item">
            <div class="context-label">YOUR STAKE</div>
            <div class="context-val">{{ stakeWeight }}%</div>
          </div>
        </div>
        <div class="context-note">
          Weighted vote — your {{ stakeWeight }}% stake carries proportional weight.
          Decision requires 80% weighted majority. Tie-break: Option A (SDCR).
        </div>
      </div>

      <div class="tally-card" v-if="tally.length">
        <div class="tally-label">LIVE WEIGHTED TALLY</div>
        <div v-for="t in tally" :key="t.option_id" class="tally-row">
          <div class="tally-opt">{{ optionName(t.option_id) }}</div>
          <div class="tally-bar-wrap">
            <div class="tally-bar" :style="{ width: t.pct + '%' }"></div>
          </div>
          <div class="tally-pct">{{ t.pct }}%</div>
        </div>
      </div>

      <div v-if="existingVote" class="voted-notice">
        <div class="voted-icon">✓</div>
        <div>
          <div class="voted-title">Vote recorded: {{ optionName(existingVote.option_id) }}</div>
          <div class="voted-sub">You may change your vote below.</div>
        </div>
      </div>

      <div class="options-label">CHOOSE VALUATION METHOD</div>

      <div
        v-for="opt in options"
        :key="opt.id"
        :class="['opt-card', { selected: selected === opt.id, anchor: opt.is_anchor }]"
        @click="selected = opt.id">
        <div class="opt-top">
          <div class="opt-letter">{{ opt.code }}</div>
          <div v-if="opt.is_anchor" class="anchor-badge"><i class="bi bi-star-fill"></i> Anchor</div>
        </div>
        <div class="opt-name">{{ opt.display_name }}</div>
        <div class="opt-desc">{{ opt.description }}</div>

        <!-- Increment input for option D -->
        <div v-if="selected === opt.id && opt.code === 'D'" class="increment-block">
          <div class="increment-label">ANNUAL APPRECIATION %</div>
          <input
            type="number"
            v-model="incrementPct"
            class="increment-input"
            placeholder="e.g. 8"
            min="0"
            max="50"
            step="0.5"
          />
          <div class="increment-note">Group votes on the % — this is your proposal</div>
        </div>
      </div>

      <button class="btn-submit" :disabled="!selected || submitting" @click="submit">
        {{ submitting ? 'Casting vote...' : 'Cast Valuation Vote →' }}
      </button>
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
  stakeWeight: Number,
  propertyCost: Number,
  propertyCostFmt: String,
  options: Array,
  existingVote: Object,
  tally: Array,
  round: Number,
  isRunoff: Boolean,
})

const selected = ref(props.existingVote?.option_id ?? null)
const incrementPct = ref(props.existingVote?.increment_pct ?? null)
const submitting = ref(false)

function optionName(id) {
  return props.options.find(o => o.id === id)?.display_name ?? id
}

function submit() {
  submitting.value = true
  router.post(`/groups/${props.groupId}/valuation`, {
    option_id: selected.value,
    increment_pct: incrementPct.value,
  }, {
    onFinish: () => { submitting.value = false },
  })
}
</script>

<style scoped>
.screen { min-height: calc(100vh - 60px); padding: 16px 20px 80px; }
.glow1 { position: fixed; top: -80px; left: 50%; transform: translateX(-50%); width: 300px; height: 300px; background: radial-gradient(circle, rgba(15,118,110,0.07) 0%, transparent 70%); pointer-events: none; }
.hdr { display: flex; align-items: center; gap: 10px; margin-bottom: 16px; }
.back { font-size: 13px; color: var(--text-2); cursor: pointer; }
.back:hover { color: var(--primary-text); }
.title { font-size: 18px; font-weight: 700; color: var(--text); flex: 1; }
.title em { font-style: normal; color: var(--primary-text); }
.badge { font-size: 12px; font-weight: 700; color: var(--primary-text); background: rgba(15,118,110,0.1); border: 1px solid rgba(15,118,110,0.35); border-radius: 6px; padding: 3px 8px; }
.flash { background: rgba(15,118,110,0.1); border: 1px solid rgba(15,118,110,0.35); border-radius: 8px; padding: 10px 14px; font-size: 13px; color: var(--primary-text); margin-bottom: 16px; }
.runoff-banner { background: rgba(180,83,9,0.1); border: 1px solid rgba(180,83,9,0.35); border-radius: 8px; padding: 10px 14px; font-size: 13px; color: var(--warning); margin-bottom: 14px; line-height: 1.5; }
.context-card { background: var(--surface); border: 1px solid var(--border); border-radius: 12px; padding: 14px; margin-bottom: 14px; }
.context-row { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; margin-bottom: 10px; }
.context-label { font-size: 12px; font-weight: 700; color: var(--subtle); letter-spacing: .1em; margin-bottom: 3px; }
.context-val { font-size: 18px; font-weight: 700; color: var(--primary-text); }
.context-note { font-size: 13px; color: var(--subtle); line-height: 1.5; }
.tally-card { background: var(--surface); border: 1px solid var(--border); border-radius: 12px; padding: 14px; margin-bottom: 16px; }
.tally-label { font-size: 12px; font-weight: 700; color: var(--subtle); letter-spacing: .1em; margin-bottom: 10px; }
.tally-row { display: flex; align-items: center; gap: 8px; margin-bottom: 8px; }
.tally-opt { font-size: 13px; color: var(--muted); width: 140px; flex-shrink: 0; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.tally-bar-wrap { flex: 1; height: 4px; background: var(--surface); border-radius: 2px; overflow: hidden; }
.tally-bar { height: 100%; background: var(--primary); border-radius: 2px; transition: width .5s ease; }
.tally-pct { font-size: 13px; font-family: monospace; color: var(--primary-text); width: 40px; text-align: right; }
.voted-notice { display: flex; align-items: center; gap: 10px; background: rgba(15,118,110,0.06); border: 1px solid rgba(15,118,110,0.35); border-radius: 10px; padding: 12px; margin-bottom: 16px; }
.voted-icon { font-size: 18px; color: var(--primary-text); }
.voted-title { font-size: 14px; font-weight: 700; color: var(--primary-text); }
.voted-sub { font-size: 13px; color: var(--subtle); margin-top: 2px; }
.options-label { font-size: 12px; font-weight: 700; color: var(--subtle); letter-spacing: .1em; margin-bottom: 10px; }
.opt-card { background: var(--surface); border: 1px solid var(--border); border-radius: 12px; padding: 14px; margin-bottom: 10px; cursor: pointer; transition: all .2s; }
.opt-card:hover { border-color: var(--border); }
.opt-card.selected { border-color: var(--primary); background: rgba(15,118,110,0.06); }
.opt-card.anchor { border-color: rgba(15,118,110,0.35); }
.opt-top { display: flex; align-items: center; gap: 8px; margin-bottom: 8px; }
.opt-letter { font-size: 13px; font-family: monospace; font-weight: 700; color: var(--primary-text); background: rgba(15,118,110,0.1); border-radius: 4px; padding: 2px 7px; }
.anchor-badge { font-size: 12px; color: var(--primary-text); font-weight: 700; }
.opt-name { font-size: 14px; font-weight: 700; color: var(--text); margin-bottom: 4px; }
.opt-card.selected .opt-name { color: var(--primary-text); }
.opt-desc { font-size: 13px; color: var(--muted); line-height: 1.5; }
.increment-block { margin-top: 12px; border-top: 1px solid rgba(15,118,110,0.35); padding-top: 12px; }
.increment-label { font-size: 12px; font-weight: 700; color: var(--primary-text); letter-spacing: .1em; margin-bottom: 6px; }
.increment-input { width: 100%; background: var(--bg); border: 1px solid rgba(15,118,110,0.35); border-radius: 8px; padding: 10px 12px; font-size: 16px; font-weight: 700; color: var(--primary-text); outline: none; box-sizing: border-box; }
.increment-note { font-size: 12px; color: var(--subtle); margin-top: 5px; }
.btn-submit { width: 100%; background: var(--primary); border: none; color: #fff; border-radius: 12px; padding: 15px; font-size: 15px; font-weight: 700; cursor: pointer; margin-top: 10px; }
.btn-submit:disabled { opacity: .4; cursor: not-allowed; }
</style>
