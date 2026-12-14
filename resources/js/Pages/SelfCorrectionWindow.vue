<template>
  <AppLayout>
    <div class="screen">
      <div class="glow1"></div>

      <!-- Header -->
      <div class="hdr">
        <div class="back" @click="router.visit(`/groups/${groupId}/position-map`)">← Position Map</div>
        <div class="hdr-title">{{ basket === 'DB' ? (round === 3 ? 'KR2' : '48hr') : basket }} <em>{{ basket === 'DB' ? (round === 3 ? 'Round' : 'Window') : 'Revision' }}</em></div>
      </div>

      <!-- 25 Nov 2026 -- the 3-day wait before KR2 actually triggers: nothing to revise yet. -->
      <div v-if="kr2Pending" class="intro-card">
        <div class="intro-icon"><i class="bi bi-hourglass-split"></i></div>
        <div class="intro-text">
          The group's self-correction window has closed. KR2 — the next real round of guidance —
          begins automatically on {{ kr2WaitDeadline ? new Date(kr2WaitDeadline).toLocaleString() : 'soon' }},
          or any active member may request it now.
        </div>
        <button class="btn-primary" style="margin-top:12px" :disabled="requesting" @click="requestKr2Now">
          {{ requesting ? 'Requesting…' : 'Request KR2 Now →' }}
        </button>
      </div>

      <!-- Timer -->
      <div v-if="!kr2Pending" class="timer-card">
        <div class="timer-display">{{ timerDisplay }}</div>
        <div class="timer-label">Window closes in</div>
        <div class="timer-bar-wrap">
          <div class="timer-bar-fill" :style="{ width: timerPct + '%' }"></div>
        </div>
        <div class="timer-note">
          Once closed, GOAL Engine fires and KR2 guidance is generated
        </div>
      </div>

      <!-- Intro -->
      <div v-if="!kr2Pending" class="intro-card">
        <div class="intro-icon"><i class="bi bi-stopwatch"></i></div>
        <div class="intro-text">
          No AI has weighed in yet. No admin has nudged you. This is purely your own moment —
          does your KR1 vote still represent your best thinking, given what you now know about the group?
          Revise freely — or hold firm. Both are valid.
        </div>
      </div>

      <!-- Questions with spread -->
      <div class="section-label">QUESTIONS AVAILABLE FOR SELF-CORRECTION</div>

      <div v-for="q in spreadQuestions" :key="q.code" class="q-card">
        <div class="q-top">
          <span class="q-code">{{ q.code }}</span>
          <span class="q-label">{{ q.label }}</span>
          <span class="spread-badge"><i class="bi bi-exclamation-triangle"></i> Spread</span>
        </div>

        <div class="vote-compare">
          <div class="vc-item yours">
            <div class="vc-lbl">Your KR1 vote</div>
            <div class="vc-val">{{ q.my_vote_code?.toUpperCase() }}. {{ q.my_vote_name }}</div>
          </div>
          <div class="vc-arrow">→</div>
          <div class="vc-item majority">
            <div class="vc-lbl">Group majority</div>
            <div class="vc-val">{{ q.majority_code?.toUpperCase() }}. {{ q.majority_name }}</div>
          </div>
        </div>

        <!-- Option selection -->
        <div class="options-list">
          <div v-for="opt in q.options" :key="opt.id"
            :class="['opt-row', {
              selected: revisions[q.id] === opt.id,
              current: !revisions[q.id] && opt.id === q.my_vote_id,
              anchor: opt.is_anchor,
            }]"
            @click="selectRevision(q.id, opt.id)">
            <div class="opt-row-code">{{ opt.code.toUpperCase() }}</div>
            <div class="opt-row-name">{{ opt.display_name }}</div>
            <div v-if="opt.id === q.my_vote_id" class="opt-tag your-tag">← your vote</div>
            <div v-if="opt.id === q.majority_option_id" class="opt-tag maj-tag">← majority</div>
            <div v-if="opt.is_anchor" class="opt-tag anchor-tag"><i class="bi bi-star-fill"></i> anchor</div>
          </div>
        </div>

        <div v-if="revisions[q.id] && revisions[q.id] !== q.my_vote_id" class="revision-note">
          ✓ Revision noted — will be recorded when you submit
        </div>
      </div>

      <!-- No spread message -->
      <div v-if="spreadQuestions.length === 0" class="no-spread">
        <div class="no-spread-icon"><i class="bi bi-check2-circle"></i></div>
        <div class="no-spread-title">All questions aligned!</div>
        <div class="no-spread-sub">Your group reached consensus in KR1. No revisions needed.</div>
      </div>

      <!-- Submit options -->
      <div class="submit-area">
        <div class="submit-note">
          Only revised votes go forward. Questions you did not touch stay as your KR1 vote.
        </div>
        <button class="btn-main" @click="submitRevisions" :disabled="submitting">
          {{ submitting ? 'Submitting...' : 'Submit Revisions → Open GOAL Guidance' }}
        </button>
        <button class="btn-hold" @click="holdAll" :disabled="submitting">
          Hold All Positions → GOAL Guidance
        </button>
      </div>

    </div>
  </AppLayout>
</template>

<script setup>
import { ref, computed, onMounted, onUnmounted } from 'vue'
import { router } from '@inertiajs/vue3'
import AppLayout from '@/Layouts/AppLayout.vue'

const props = defineProps({
  groupId: String,
  basket: { type: String, default: 'DB' },
  round: { type: Number, default: 2 },
  memberId: String,
  questions: Array,
  windowDeadline: String,
  kr2Pending: { type: Boolean, default: false },
  kr2WaitDeadline: String,
})

const requesting = ref(false)
function requestKr2Now() {
  requesting.value = true
  router.post(`/groups/${props.groupId}/request-kr2`, {}, { onFinish: () => { requesting.value = false } })
}

const submitUrl = computed(() => props.basket === 'DB'
  ? `/groups/${props.groupId}/window-submit`
  : `/groups/${props.groupId}/window-submit/${props.basket.toLowerCase()}`)

const revisions = ref({})
const submitting = ref(false)
const secondsLeft = ref(48 * 3600)
let timerInterval = null

const spreadQuestions = computed(() => props.questions.filter(q => q.has_spread))

const timerDisplay = computed(() => {
  const h = Math.floor(secondsLeft.value / 3600)
  const m = Math.floor((secondsLeft.value % 3600) / 60)
  const s = secondsLeft.value % 60
  return `${String(h).padStart(2,'0')}:${String(m).padStart(2,'0')}:${String(s).padStart(2,'0')}`
})

const timerPct = computed(() => {
  const elapsed = 48 * 3600 - secondsLeft.value
  return Math.min(100, (elapsed / (48 * 3600)) * 100)
})

onMounted(() => {
  if (props.windowDeadline) {
    const deadline = new Date(props.windowDeadline).getTime()
    timerInterval = setInterval(() => {
      const now = Date.now()
      secondsLeft.value = Math.max(0, Math.floor((deadline - now) / 1000))
      if (secondsLeft.value === 0) {
        clearInterval(timerInterval)
        submitRevisions()
      }
    }, 1000)
  }
})

onUnmounted(() => {
  if (timerInterval) clearInterval(timerInterval)
})

function selectRevision(questionId, optionId) {
  revisions.value = { ...revisions.value, [questionId]: optionId }
}

function submitRevisions() {
  submitting.value = true
  router.post(submitUrl.value, {
    revisions: revisions.value,
  }, {
    onError: () => { submitting.value = false },
    onFinish: () => { submitting.value = false },
  })
}

function holdAll() {
  submitting.value = true
  router.post(submitUrl.value, {
    revisions: {},
  }, {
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
  background: radial-gradient(circle, rgba(15,118,110,0.07), transparent 70%);
  top: -80px; right: -80px;
  pointer-events: none;
}
.hdr { display: flex; align-items: center; gap: 12px; margin-bottom: 16px; }
.back { font-size: 13px; color: var(--text-2); cursor: pointer; }
.back:hover { color: var(--primary-text); }
.hdr-title { font-size: 18px; font-weight: 700; color: var(--text); letter-spacing: -.02em; }
.hdr-title em { font-style: normal; color: var(--primary-text); }

.timer-card {
  background: var(--bg);
  border: 1px solid var(--border);
  border-radius: 14px;
  padding: 20px;
  text-align: center;
  margin-bottom: 14px;
}
.timer-display {
  font-size: 42px;
  font-weight: 700;
  color: var(--primary-text);
  font-family: monospace;
  letter-spacing: .05em;
  margin-bottom: 6px;
}
.timer-label { font-size: 13px; color: var(--text-2); margin-bottom: 10px; }
.timer-bar-wrap {
  height: 4px;
  background: var(--surface);
  border-radius: 2px;
  overflow: hidden;
  margin-bottom: 8px;
}
.timer-bar-fill {
  height: 100%;
  border-radius: 2px;
  background: linear-gradient(90deg, var(--primary), var(--warning));
  transition: width 1s linear;
}
.timer-note { font-size: 12px; color: var(--muted); }

.intro-card {
  background: rgba(15,118,110,0.06);
  border: 1px solid rgba(15,118,110,0.35);
  border-radius: 12px;
  padding: 14px;
  display: flex;
  gap: 12px;
  align-items: flex-start;
  margin-bottom: 16px;
}
.intro-icon { font-size: 24px; flex-shrink: 0; }
.intro-text { font-size: 13px; color: var(--muted); line-height: 1.6; }

.section-label {
  font-size: 12px; font-weight: 700; color: var(--muted);
  letter-spacing: .1em; margin-bottom: 10px;
}

.q-card {
  background: var(--surface);
  border: 1px solid var(--border);
  border-radius: 12px;
  padding: 14px;
  margin-bottom: 12px;
}
.q-top { display: flex; align-items: center; gap: 8px; margin-bottom: 12px; flex-wrap: wrap; }
.q-code {
  font-size: 12px; font-weight: 700; color: var(--primary-text);
  background: rgba(15,118,110,0.1); padding: 2px 7px; border-radius: 4px; font-family: monospace;
}
.q-label { font-size: 14px; font-weight: 700; color: var(--text); flex: 1; }
.spread-badge {
  font-size: 12px; font-weight: 700; padding: 2px 8px; border-radius: 10px;
  background: rgba(180,83,9,0.1); color: var(--warning);
}

.vote-compare {
  display: flex; align-items: center; gap: 10px;
  background: var(--bg); border-radius: 8px; padding: 10px 12px;
  margin-bottom: 12px; flex-wrap: wrap;
}
.vc-item { flex: 1; min-width: 100px; }
.vc-lbl { font-size: 12px; color: var(--text-2); margin-bottom: 3px; font-weight: 700; letter-spacing: .06em; }
.vc-val { font-size: 13px; color: var(--text); font-weight: 600; }
.vc-item.yours .vc-val { color: var(--info); }
.vc-item.majority .vc-val { color: var(--primary-text); }
.vc-arrow { color: var(--muted); font-size: 16px; flex-shrink: 0; }

.options-list { display: flex; flex-direction: column; gap: 6px; margin-bottom: 10px; }
.opt-row {
  display: flex; align-items: center; gap: 10px;
  background: var(--bg); border: 1px solid var(--border);
  border-radius: 8px; padding: 10px 12px; cursor: pointer;
  transition: border-color .15s;
}
.opt-row:hover { border-color: var(--border-strong); }
.opt-row.selected { border-color: var(--primary); background: rgba(15,118,110,0.06); }
.opt-row.current { border-color: var(--info); background: rgba(29,78,216,0.06); }
.opt-row.anchor { border-color: var(--primary); }
.opt-row-code {
  font-size: 12px; font-weight: 700; color: var(--text-2);
  font-family: monospace; width: 18px; flex-shrink: 0;
}
.opt-row.selected .opt-row-code { color: var(--primary-text); }
.opt-row.current .opt-row-code { color: var(--info); }
.opt-row-name { font-size: 13px; color: var(--muted); flex: 1; }
.opt-row.selected .opt-row-name { color: var(--text); }
.opt-tag {
  font-size: 12px; font-weight: 700; padding: 1px 6px;
  border-radius: 4px; flex-shrink: 0;
}
.your-tag { background: rgba(29,78,216,0.15); color: var(--info); }
.maj-tag { background: rgba(15,118,110,0.1); color: var(--primary-text); }
.anchor-tag { background: rgba(15,118,110,0.08); color: var(--primary-text); }

.revision-note {
  font-size: 13px; color: var(--primary-text);
  background: rgba(15,118,110,0.06); border-radius: 6px;
  padding: 8px 10px;
}

.no-spread {
  text-align: center; padding: 30px 20px;
  background: var(--surface); border: 1px solid var(--border);
  border-radius: 12px; margin-bottom: 16px;
}
.no-spread-icon { font-size: 32px; margin-bottom: 10px; }
.no-spread-title { font-size: 15px; font-weight: 700; color: var(--text); margin-bottom: 6px; }
.no-spread-sub { font-size: 13px; color: var(--text-2); }

.submit-area { margin-top: 8px; }
.submit-note { font-size: 13px; color: var(--text-2); margin-bottom: 12px; line-height: 1.5; }
.btn-main {
  width: 100%; background: var(--primary); color: #fff;
  border: none; border-radius: 10px; padding: 14px;
  font-size: 15px; font-weight: 700; cursor: pointer; margin-bottom: 10px;
}
.btn-main:disabled { opacity: .4; cursor: not-allowed; }
.btn-hold {
  width: 100%; background: transparent;
  border: 1px solid var(--border); color: var(--text-2);
  border-radius: 10px; padding: 12px;
  font-size: 14px; font-weight: 700; cursor: pointer;
}
.btn-hold:hover { border-color: var(--border-strong); color: var(--subtle); }
.btn-hold:disabled { opacity: .4; cursor: not-allowed; }
</style>
