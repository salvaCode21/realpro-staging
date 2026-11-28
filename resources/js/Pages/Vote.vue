<template>
  <AppLayout>
    <div class="screen">
      <div class="glow1"></div>

      <!-- Header -->
      <div class="vote-hdr">
        <div class="back" @click="router.visit(`/groups/${groupId}`)">← Group</div>
        <div class="vote-title">{{ basketLabel }} — <em>Vote</em></div>
        <div class="q-counter">{{ currentQ + 1 }} / {{ questions.length }}</div>
      </div>

      <div v-for="fp in finalPropositions" :key="fp.question_code" class="final-prop-banner">
        {{ fp.text }}
      </div>

      <!-- 26 Nov 2026 -- KR1/KR2 guidance messages: the only real delivery path for these,
           since WhatsApp was never wired up. Same banner pattern as the Final Proposition
           above, labeled by stage. -->
      <div v-for="gm in goalMessages" :key="gm.question_code + gm.stage" class="final-prop-banner">
        <strong>{{ gm.stage }} Guidance ({{ gm.question_code }} — GOAL-{{ gm.goal_code }}{{ gm.goal_label ? ': ' + gm.goal_label : '' }}):</strong>
        <div style="margin-top: 6px; white-space: pre-line">{{ gm.text }}</div>
      </div>

      <!-- Question progress -->
      <div class="q-progress">
        <div v-for="(q, i) in questions" :key="i"
          :class="['q-pip', { done: votes[q.code], active: i === currentQ }]">
        </div>
      </div>

      <!-- Question -->
      <div class="q-block" v-if="currentQuestion">
        <div class="q-code">{{ currentQuestion.code }}</div>
        <div class="q-text">{{ currentQuestion.question_text }}</div>

        <!-- Option cards -->
        <div class="options">
          <div v-for="opt in currentQuestion.options" :key="opt.id"
            :class="['opt-card', {
              selected: votes[currentQuestion.code] === opt.id,
              anchor: opt.is_anchor,
            }]"
            @click="selectOption(opt)">
            <div class="opt-top">
              <div class="opt-code">{{ opt.code.toUpperCase() }}</div>
              <div v-if="opt.is_anchor" class="anchor-badge">★ Anchor</div>
              <div class="opt-dev" :class="devClass(opt.deviance_score)">
                {{ opt.deviance_score > 0 ? '+' : '' }}{{ opt.deviance_score }}
              </div>
            </div>
            <div class="opt-name">{{ opt.display_name }}</div>
            <div class="opt-desc">{{ opt.description }}</div>
          </div>
        </div>

        <!-- Concern chips -->
        <div v-if="votes[currentQuestion.code] && !isAnchor" class="concern-section">
          <div class="concern-label">What is your main concern? (optional)</div>
          <div class="concern-chips">
            <div v-for="chip in concernChips" :key="chip.id"
              :class="['concern-chip', { selected: selectedConcerns.includes(chip.id) }]"
              @click="toggleConcern(chip.id)">
              {{ chip.label }}
            </div>
          </div>
          <textarea
            v-model="concernText"
            class="concern-text"
            placeholder="Or describe your concern..."
            rows="2"
          ></textarea>
        </div>
      </div>

      <!-- Navigation -->
      <div class="nav-row">
        <button class="btn-back" :disabled="currentQ === 0" @click="currentQ--">← Back</button>
        <button v-if="currentQ < questions.length - 1"
          class="btn-next"
          :disabled="!votes[currentQuestion?.code]"
          @click="nextQ">
          Next →
        </button>
        <button v-else
          class="btn-submit"
          :disabled="!allVoted || submitting"
          @click="submitVotes">
          {{ submitting ? 'Submitting...' : 'Submit KR1 Votes →' }}
        </button>
      </div>

      <!-- Vote summary -->
      <div class="summary" v-if="allVoted">
        <div class="summary-label">YOUR VOTES</div>
        <div class="summary-row" v-for="q in questions" :key="q.code">
          <span class="summary-q">{{ q.code }}</span>
          <span class="summary-v">{{ getVotedOptionName(q) }}</span>
        </div>
      </div>
    </div>
  </AppLayout>
</template>

<script setup>
import { ref, computed } from 'vue'
import { router } from '@inertiajs/vue3'
import AppLayout from '@/Layouts/AppLayout.vue'

const props = defineProps({
  groupId: String,
  basket: { type: String, default: 'DB' },
  questions: Array,
  memberId: String,
  finalPropositions: { type: Array, default: () => [] },
  goalMessages: { type: Array, default: () => [] },
})

const basketLabel = computed(() => ({ DB: 'KR1', MH: 'Must-Have', MI: 'Lifecycle' }[props.basket] || props.basket))

const currentQ = ref(0)
const votes = ref({}) // { DB1: optionId, DB2: optionId, DB3: optionId }
const selectedConcerns = ref([])
const concernText = ref('')
const submitting = ref(false)

const concernChips = [
  { id: 1, label: 'Too costly' },
  { id: 2, label: 'Too risky' },
  { id: 3, label: 'Prefer simpler' },
  { id: 4, label: 'Need more flexibility' },
  { id: 5, label: 'Tax concern' },
  { id: 6, label: 'Legal complexity' },
  { id: 7, label: 'Market timing' },
  { id: 8, label: 'Exit concern' },
]

const currentQuestion = computed(() => props.questions[currentQ.value])

const isAnchor = computed(() => {
  const q = currentQuestion.value
  if (!q || !votes.value[q.code]) return false
  const opt = q.options.find(o => o.id === votes.value[q.code])
  return opt?.is_anchor || false
})

const allVoted = computed(() => {
  return props.questions.every(q => votes.value[q.code])
})

function selectOption(opt) {
  votes.value[currentQuestion.value.code] = opt.id
  selectedConcerns.value = []
  concernText.value = ''
}

function toggleConcern(id) {
  const idx = selectedConcerns.value.indexOf(id)
  if (idx >= 0) selectedConcerns.value.splice(idx, 1)
  else if (selectedConcerns.value.length < 2) selectedConcerns.value.push(id)
}

function nextQ() {
  if (currentQ.value < props.questions.length - 1) {
    currentQ.value++
    selectedConcerns.value = []
    concernText.value = ''
  }
}

function devClass(score) {
  if (score >= 3) return 'dev-high'
  if (score >= 1) return 'dev-mid'
  return 'dev-low'
}

function getVotedOptionName(q) {
  const optId = votes.value[q.code]
  if (!optId) return '—'
  const opt = q.options.find(o => o.id === optId)
  return opt ? `(${opt.code.toUpperCase()}) ${opt.display_name}` : '—'
}

function submitVotes() {
  submitting.value = true
  const payload = props.questions.map(q => ({
    question_id: q.id,
    option_id: votes.value[q.code],
    concern_chip_ids: selectedConcerns.value,
    concern_text: concernText.value,
    round: 1,
  }))

  const url = props.basket === 'DB' ? `/groups/${props.groupId}/votes` : `/groups/${props.groupId}/votes/${props.basket.toLowerCase()}`
  router.post(url, { votes: payload }, {
    onError: () => { submitting.value = false },
    onFinish: () => { submitting.value = false },
  })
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
  background: radial-gradient(circle, rgba(0,245,212,.07), transparent 70%);
  top: -80px; right: -80px;
  pointer-events: none;
}
.vote-hdr {
  display: flex;
  align-items: center;
  gap: 10px;
  margin-bottom: 14px;
}
.back { font-size: 12px; color: #aaa; cursor: pointer; flex-shrink: 0; }
.back:hover { color: #00f5d4; }
.vote-title {
  font-size: 18px;
  font-weight: 900;
  color: #fff;
  flex: 1;
  letter-spacing: -.02em;
}
.vote-title em { font-style: normal; color: #00f5d4; }
.q-counter { font-size: 12px; color: #aaa; font-family: monospace; }

.final-prop-banner { background: rgba(245,158,11,.1); border: 1px solid rgba(245,158,11,.3); border-radius: 8px; padding: 12px 14px; font-size: 12px; color: #f59e0b; line-height: 1.6; margin-bottom: 14px; white-space: pre-line; }
.q-progress {
  display: flex;
  gap: 6px;
  margin-bottom: 20px;
}
.q-pip {
  flex: 1;
  height: 3px;
  border-radius: 2px;
  background: #1e1e1e;
  transition: background .3s;
}
.q-pip.done { background: #00a898; }
.q-pip.active { background: #00f5d4; }

.q-block { margin-bottom: 20px; }
.q-code {
  font-size: 10px;
  font-weight: 700;
  color: #00f5d4;
  letter-spacing: .1em;
  margin-bottom: 6px;
}
.q-text {
  font-size: 16px;
  font-weight: 700;
  color: #fff;
  line-height: 1.4;
  margin-bottom: 16px;
  letter-spacing: -.01em;
}

.options {
  display: flex;
  flex-direction: column;
  gap: 8px;
  margin-bottom: 16px;
}
.opt-card {
  background: #111;
  border: 1px solid #1e1e1e;
  border-radius: 12px;
  padding: 14px;
  cursor: pointer;
  transition: border-color .2s, background .2s;
}
.opt-card:hover { border-color: #888; }
.opt-card.selected {
  border-color: #00f5d4;
  background: rgba(0,245,212,.06);
}
.opt-card.anchor { border-color: #1a3330; }
.opt-card.anchor.selected { border-color: #00f5d4; }

.opt-top {
  display: flex;
  align-items: center;
  gap: 8px;
  margin-bottom: 6px;
}
.opt-code {
  font-size: 10px;
  font-weight: 900;
  color: #aaa;
  font-family: monospace;
  background: #1a1a1a;
  padding: 2px 7px;
  border-radius: 4px;
}
.opt-card.selected .opt-code { color: #00f5d4; background: rgba(0,245,212,.1); }
.anchor-badge {
  font-size: 9px;
  font-weight: 700;
  color: #00f5d4;
  background: rgba(0,245,212,.1);
  padding: 2px 7px;
  border-radius: 4px;
}
.opt-dev {
  margin-left: auto;
  font-size: 10px;
  font-weight: 700;
  font-family: monospace;
}
.dev-high { color: #00f5d4; }
.dev-mid { color: #888; }
.dev-low { color: #ef4444; }

.opt-name {
  font-size: 13px;
  font-weight: 700;
  color: #fff;
  margin-bottom: 3px;
}
.opt-card.selected .opt-name { color: #00f5d4; }
.opt-desc { font-size: 11px; color: #aaa; line-height: 1.4; }

.concern-section { margin-bottom: 16px; }
.concern-label { font-size: 11px; color: #bbb; margin-bottom: 8px; }
.concern-chips { display: flex; flex-wrap: wrap; gap: 6px; margin-bottom: 10px; }
.concern-chip {
  font-size: 11px;
  padding: 4px 10px;
  border-radius: 20px;
  border: 1px solid #222;
  color: #bbb;
  cursor: pointer;
  transition: all .15s;
}
.concern-chip.selected {
  border-color: #00f5d4;
  color: #00f5d4;
  background: rgba(0,245,212,.08);
}
.concern-text {
  width: 100%;
  background: #111;
  border: 1px solid #1e1e1e;
  border-radius: 8px;
  padding: 10px 12px;
  font-size: 12px;
  color: #888;
  outline: none;
  resize: none;
  font-family: inherit;
}
.concern-text:focus { border-color: #00f5d4; color: #fff; }

.nav-row {
  display: flex;
  gap: 10px;
  margin-bottom: 20px;
  position: sticky;
  bottom: 16px;
}
.btn-back {
  background: #111;
  border: 1px solid #1e1e1e;
  color: #bbb;
  border-radius: 10px;
  padding: 13px 20px;
  font-size: 13px;
  font-weight: 700;
  cursor: pointer;
}
.btn-back:disabled { opacity: .3; cursor: not-allowed; }
.btn-next {
  flex: 1;
  background: #111;
  border: 1px solid #00f5d4;
  color: #00f5d4;
  border-radius: 10px;
  padding: 13px;
  font-size: 13px;
  font-weight: 900;
  cursor: pointer;
}
.btn-next:disabled { opacity: .3; cursor: not-allowed; border-color: #1e1e1e; color: #aaa; }
.btn-submit {
  flex: 1;
  background: #00f5d4;
  border: none;
  color: #0a0a0a;
  border-radius: 10px;
  padding: 13px;
  font-size: 13px;
  font-weight: 900;
  cursor: pointer;
}
.btn-submit:disabled { opacity: .4; cursor: not-allowed; }

.summary {
  background: #111;
  border: 1px solid #1e1e1e;
  border-radius: 12px;
  padding: 14px;
}
.summary-label {
  font-size: 9px;
  font-weight: 700;
  color: #888;
  letter-spacing: .1em;
  margin-bottom: 10px;
}
.summary-row {
  display: flex;
  align-items: baseline;
  gap: 10px;
  margin-bottom: 6px;
  font-size: 12px;
}
.summary-q {
  font-family: monospace;
  color: #00f5d4;
  font-weight: 700;
  flex-shrink: 0;
  width: 32px;
}
.summary-v { color: #888; }
</style>
