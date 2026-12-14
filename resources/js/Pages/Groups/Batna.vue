<template>
  <AppLayout>
    <div class="screen">
      <div class="glow1"></div>

      <div class="hdr">
        <div class="back" @click="router.visit(`/groups/${groupId}`)">← Group</div>
        <div class="title">BATNA — <em>Final Dialogue</em></div>
        <div class="badge">{{ anonymousLabel }}</div>
      </div>

      <div v-if="$page.props.flash?.status" class="flash">✓ {{ $page.props.flash.status }}</div>

      <div class="info-block">
        <div class="info-icon"><i class="bi bi-signpost-split"></i></div>
        <div class="info-text">
          This is the final dialogue before the group locks in its position.
          For each question where your view differs from the group anchor, you decide: move toward consensus, or step to the Reserve List.
        </div>
      </div>

      <!-- 25 Nov 2026 -- the 3-day wait before BATNA actually triggers. -->
      <div v-if="batnaPending" class="empty">
        <div class="empty-icon"><i class="bi bi-hourglass-split"></i></div>
        <div class="empty-title">BATNA has not started yet</div>
        <div class="empty-sub">
          It begins automatically on {{ batnaWaitDeadline ? new Date(batnaWaitDeadline).toLocaleString() : 'soon' }},
          or any active member may request it now.
        </div>
        <button class="btn-primary" style="margin-top:12px" :disabled="requesting" @click="requestBatnaNow">
          {{ requesting ? 'Requesting…' : 'Request BATNA Now →' }}
        </button>
      </div>

      <div v-else-if="items.length === 0" class="empty">
        <div class="empty-icon">✓</div>
        <div class="empty-title">You're at anchor on all questions</div>
        <div class="empty-sub">No BATNA dialogue needed. The group can proceed.</div>
      </div>

      <div v-else>
        <div v-for="(item, idx) in items" :key="item.question_id" class="q-card">
          <div class="q-top">
            <div class="q-code">{{ item.question_code }}</div>
            <div class="q-label">{{ item.question_label }}</div>
          </div>

          <div v-if="item.batna_text" class="batna-msg">
            <div class="batna-msg-label">MESSAGE FROM GROUP ENGINE</div>
            <div class="batna-msg-text">{{ item.batna_text }}</div>
          </div>

          <div class="positions">
            <div class="pos-row">
              <div class="pos-label">Your current position</div>
              <div class="pos-val current">{{ item.current_option?.name }}</div>
            </div>
            <div class="pos-arrow">↓</div>
            <div class="pos-row">
              <div class="pos-label">Group anchor</div>
              <div class="pos-val anchor"><i class="bi bi-star-fill"></i> {{ item.anchor_option?.name }}</div>
            </div>
          </div>

          <div v-if="item.responded" class="already-responded">
            <div v-if="item.responded === 'yes'" class="responded-yes">
              ✓ You chose to move toward consensus
            </div>
            <div v-else class="responded-no">
              ↓ You chose Reserve List for this question
            </div>
          </div>

          <div v-else class="choice-block">
            <div class="choice-label">YOUR DECISION</div>
            <div class="choice-row">
              <button
                :class="['btn-choice', 'btn-yes', { selected: selections[item.question_id] === 'yes' }]"
                @click="select(item.question_id, 'yes', item.anchor_option?.id)">
                <div class="choice-icon">↑</div>
                <div class="choice-title">Move to Consensus</div>
                <div class="choice-sub">Accept group anchor · Stay active member</div>
              </button>
              <button
                :class="['btn-choice', 'btn-no', { selected: selections[item.question_id] === 'no' }]"
                @click="select(item.question_id, 'no', null)">
                <div class="choice-icon">↓</div>
                <div class="choice-title">Reserve List</div>
                <div class="choice-sub">Step aside · Re-join anytime</div>
              </button>
            </div>
          </div>
        </div>

        <button
          v-if="pendingItems.length > 0"
          class="btn-submit"
          :disabled="!allSelected || submitting"
          @click="submit">
          {{ submitting ? 'Submitting...' : 'Submit BATNA Responses →' }}
        </button>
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
  groupName: String,
  memberId: String,
  anonymousLabel: String,
  items: Array,
  alreadySubmitted: Boolean,
  batnaPending: { type: Boolean, default: false },
  batnaWaitDeadline: String,
})

const selections = ref({})
const chosenOptions = ref({})
const submitting = ref(false)
const requesting = ref(false)
function requestBatnaNow() {
  requesting.value = true
  router.post(`/groups/${props.groupId}/request-batna`, {}, { onFinish: () => { requesting.value = false } })
}

const pendingItems = computed(() => props.items.filter(i => !i.responded))

function select(questionId, response, optionId) {
  selections.value[questionId] = response
  chosenOptions.value[questionId] = optionId
}

const allSelected = computed(() =>
  pendingItems.value.every(i => selections.value[i.question_id])
)

function submit() {
  if (!allSelected.value) return
  submitting.value = true

  const responses = pendingItems.value.map(item => ({
    question_id: item.question_id,
    response: selections.value[item.question_id],
    option_id: chosenOptions.value[item.question_id] ?? null,
  }))

  router.post(`/groups/${props.groupId}/batna`, { responses }, {
    onFinish: () => { submitting.value = false },
  })
}
</script>

<style scoped>
.screen { padding: 16px 20px 0; }
.glow1 { position: fixed; top: -100px; left: 50%; transform: translateX(-50%); width: 300px; height: 300px; background: radial-gradient(circle, rgba(15,118,110,0.08) 0%, transparent 70%); pointer-events: none; }
.hdr { display: flex; align-items: center; gap: 10px; margin-bottom: 16px; }
.back { font-size: 13px; color: var(--text-2); cursor: pointer; }
.back:hover { color: var(--primary-text); }
.title { font-size: 18px; font-weight: 700; color: var(--text); flex: 1; }
.title em { font-style: normal; color: var(--primary-text); }
.badge { font-size: 12px; font-weight: 700; color: var(--primary-text); background: rgba(15,118,110,0.1); border: 1px solid rgba(15,118,110,0.35); border-radius: 6px; padding: 3px 8px; }
.flash { background: rgba(15,118,110,0.1); border: 1px solid rgba(15,118,110,0.35); border-radius: 8px; padding: 10px 14px; font-size: 13px; color: var(--primary-text); margin-bottom: 16px; }
.info-block { display: flex; gap: 10px; background: var(--surface); border: 1px solid var(--border); border-radius: 12px; padding: 14px; margin-bottom: 16px; }
.info-icon { font-size: 20px; flex-shrink: 0; }
.info-text { font-size: 13px; color: var(--muted); line-height: 1.6; }
.empty { text-align: center; padding: 40px 20px; }
.empty-icon { font-size: 36px; margin-bottom: 12px; }
.empty-title { font-size: 16px; font-weight: 700; color: var(--text); margin-bottom: 6px; }
.empty-sub { font-size: 13px; color: var(--subtle); }
.q-card { background: var(--surface); border: 1px solid var(--border); border-radius: 14px; padding: 16px; margin-bottom: 14px; }
.q-top { display: flex; align-items: baseline; gap: 8px; margin-bottom: 12px; }
.q-code { font-size: 12px; font-family: monospace; font-weight: 700; color: var(--primary-text); background: rgba(15,118,110,0.1); border-radius: 4px; padding: 2px 6px; }
.q-label { font-size: 14px; font-weight: 700; color: var(--text); }
.batna-msg { background: var(--bg); border-left: 2px solid var(--primary); border-radius: 0 8px 8px 0; padding: 10px 12px; margin-bottom: 14px; }
.batna-msg-label { font-size: 12px; font-weight: 700; color: var(--primary-text); letter-spacing: .1em; margin-bottom: 5px; }
.batna-msg-text { font-size: 13px; color: var(--text-2); line-height: 1.6; white-space: pre-line; }
.positions { margin-bottom: 14px; }
.pos-row { display: flex; align-items: center; justify-content: space-between; padding: 8px 0; }
.pos-label { font-size: 12px; color: var(--subtle); }
.pos-val { font-size: 13px; font-weight: 700; }
.pos-val.current { color: var(--muted); }
.pos-val.anchor { color: var(--primary-text); }
.pos-arrow { text-align: center; color: var(--text); font-size: 15px; }
.already-responded { border-radius: 8px; padding: 10px 14px; font-size: 13px; font-weight: 700; }
.responded-yes { background: rgba(15,118,110,0.08); color: var(--primary-text); }
.responded-no { background: rgba(15,23,42,0.1); color: var(--muted); }
.choice-block { margin-top: 4px; }
.choice-label { font-size: 12px; font-weight: 700; color: var(--subtle); letter-spacing: .1em; margin-bottom: 8px; }
.choice-row { display: grid; grid-template-columns: 1fr 1fr; gap: 8px; }
.btn-choice { background: var(--bg); border: 1px solid var(--border); border-radius: 10px; padding: 14px 10px; cursor: pointer; text-align: center; transition: all .2s; }
.btn-choice:hover { border-color: var(--border); }
.btn-yes.selected { border-color: var(--primary); background: rgba(15,118,110,0.08); }
.btn-no.selected { border-color: var(--border-strong); background: rgba(15,23,42,0.1); }
.choice-icon { font-size: 18px; margin-bottom: 4px; color: var(--subtle); }
.btn-yes.selected .choice-icon { color: var(--primary-text); }
.btn-no.selected .choice-icon { color: var(--text-2); }
.choice-title { font-size: 13px; font-weight: 700; color: var(--muted); margin-bottom: 3px; }
.btn-yes.selected .choice-title { color: var(--primary-text); }
.btn-no.selected .choice-title { color: var(--text); }
.choice-sub { font-size: 12px; color: var(--subtle); line-height: 1.4; }
.btn-submit { width: 100%; background: var(--primary); border: none; color: #fff; border-radius: 12px; padding: 15px; font-size: 15px; font-weight: 700; cursor: pointer; margin-top: 8px; }
.btn-submit:disabled { opacity: .4; cursor: not-allowed; }
</style>
