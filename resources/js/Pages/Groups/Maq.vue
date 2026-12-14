<template>
  <AppLayout>
    <div class="screen">
      <div class="glow1"></div>

      <div class="hdr">
        <div class="back" @click="router.visit(`/groups/${groupId}`)">← Group</div>
        <div class="title">MAQ — <em>Majority Acceptance</em></div>
        <div class="badge">{{ anonymousLabel }}</div>
      </div>

      <div v-if="$page.props.flash?.status" class="flash">✓ {{ $page.props.flash.status }}</div>

      <div class="info-block">
        <div class="info-icon"><i class="bi bi-check2-square"></i></div>
        <div class="info-text">
          The Majority Acceptance Question (MAQ) applies when a member has not reached the group consensus position after BATNA.
          A YES means you accept majority governance and remain an active member.
          A NO means you step to the Reserve List for that question only — you can re-join at any time.
        </div>
      </div>

      <div v-if="items.length === 0" class="empty">
        <div class="empty-icon">✓</div>
        <div class="empty-title">No MAQ required for you</div>
        <div class="empty-sub">You accepted the consensus position on all deal-breaker questions.</div>
      </div>

      <div v-else>
        <div v-for="item in items" :key="item.question_id" class="q-card">
          <div class="q-top">
            <div class="q-code">{{ item.question_code }}</div>
            <div class="q-label">{{ item.question_label }}</div>
          </div>

          <div class="maq-msg">
            <div class="maq-msg-label">MAQ NOTICE</div>
            <div class="maq-msg-text">{{ item.maq_text }}</div>
          </div>

          <div v-if="item.majority_option" class="majority-box">
            <div class="majority-label">GROUP MAJORITY POSITION</div>
            <div class="majority-val">{{ item.majority_option.name }}</div>
            <div v-if="item.majority_pct" class="majority-pct">{{ item.majority_pct }}% of group</div>
          </div>

          <div v-if="item.has_vote && item.responded" class="already-responded">
            <div v-if="item.responded === 'yes'" class="responded-yes">
              ✓ You accepted majority governance for {{ item.question_label }}
            </div>
            <div v-else class="responded-no">
              ↓ Reserve List for {{ item.question_label }}
            </div>
            <div v-if="item.comment" class="comment-display">
              <div class="comment-display-label">YOUR NOTE</div>
              <div class="comment-display-text">{{ item.comment }}</div>
            </div>
          </div>

          <div v-else-if="item.has_vote" class="choice-block">
            <div class="choice-label">YOUR DECISION</div>
            <div class="choice-row">
              <button
                :class="['btn-choice', 'btn-yes', { selected: selections[item.question_id] === 'yes' }]"
                @click="selections[item.question_id] = 'yes'">
                <div class="choice-icon"><i class="bi bi-check-lg"></i></div>
                <div class="choice-title">YES</div>
                <div class="choice-sub">I accept majority governance · Stay active</div>
              </button>
              <button
                :class="['btn-choice', 'btn-no', { selected: selections[item.question_id] === 'no' }]"
                @click="selections[item.question_id] = 'no'">
                <div class="choice-icon">↓</div>
                <div class="choice-title">NO</div>
                <div class="choice-sub">Reserve List · Re-join anytime</div>
              </button>
            </div>
            <div class="comment-block">
              <div class="comment-label">A NOTE FOR ADMIN, IF YOU WISH (optional)</div>
              <textarea
                v-model="comments[item.question_id]"
                class="comment-box"
                rows="2"
                maxlength="2000"
                placeholder="Anything you'd like admin to know about this decision..."
              ></textarea>
            </div>
          </div>

          <div v-if="item.consent" class="consent-block">
            <div class="consent-label">BACK-CONSENT NEEDED — RULE CHANGE FROM 90% TO {{ item.consent.trial_pct }}%</div>
            <div class="consent-text">
              Setting aside <strong>{{ item.consent.sidelined_labels.join(', ') }}</strong>'s stake would bring this
              question to {{ item.consent.trial_pct }}% — enough to resolve it on the group's diluted bar instead of
              the 90% everyone originally signed up for. This only happens if every remaining active member
              individually agrees. {{ item.consent.agreed_count }} of {{ item.consent.remaining_count }} have agreed
              so far. Nobody is forced — if you decline, nothing changes for you or anyone else.
            </div>
            <div v-if="item.consent.my_response === true" class="responded-yes">✓ You agreed to this exclusion</div>
            <div v-else-if="item.consent.my_response === false" class="responded-no"><i class="bi bi-x-circle"></i> You declined this exclusion</div>
            <div v-else class="choice-row">
              <button class="btn-choice btn-yes" @click="submitConsent(item.question_id, true)">
                <div class="choice-icon"><i class="bi bi-check-lg"></i></div>
                <div class="choice-title">AGREE</div>
                <div class="choice-sub">Run this question on the diluted bar</div>
              </button>
              <button class="btn-choice btn-no" @click="submitConsent(item.question_id, false)">
                <div class="choice-icon"><i class="bi bi-x-lg"></i></div>
                <div class="choice-title">DECLINE</div>
                <div class="choice-sub">Keep the original 90% rule</div>
              </button>
            </div>
          </div>
        </div>

        <button
          v-if="pendingItems.length > 0"
          class="btn-submit"
          :disabled="!allSelected || submitting"
          @click="submit">
          {{ submitting ? 'Submitting...' : 'Submit MAQ Responses →' }}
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
})

const selections = ref({})
const comments = ref({})
const submitting = ref(false)

const pendingItems = computed(() => props.items.filter(i => i.has_vote && !i.responded))

const allSelected = computed(() =>
  pendingItems.value.every(i => selections.value[i.question_id])
)

function submit() {
  if (!allSelected.value) return
  submitting.value = true

  const responses = pendingItems.value.map(item => ({
    question_id: item.question_id,
    response: selections.value[item.question_id],
    comment: comments.value[item.question_id] || null,
  }))

  router.post(`/groups/${props.groupId}/maq`, { responses }, {
    onFinish: () => { submitting.value = false },
  })
}

function submitConsent(questionId, agreed) {
  router.post(`/groups/${props.groupId}/maq/${questionId}/consent`, { agreed })
}
</script>

<style scoped>
.screen { padding: 16px 20px 0; }
.glow1 { position: fixed; top: -100px; left: 50%; transform: translateX(-50%); width: 300px; height: 300px; background: radial-gradient(circle, rgba(15,118,110,0.06) 0%, transparent 70%); pointer-events: none; }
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
.maq-msg { background: var(--bg); border-left: 2px solid var(--border-strong); border-radius: 0 8px 8px 0; padding: 10px 12px; margin-bottom: 14px; }
.maq-msg-label { font-size: 12px; font-weight: 700; color: var(--subtle); letter-spacing: .1em; margin-bottom: 5px; }
.maq-msg-text { font-size: 13px; color: var(--muted); line-height: 1.6; white-space: pre-line; }
.majority-box { background: rgba(15,118,110,0.05); border: 1px solid rgba(15,118,110,0.35); border-radius: 8px; padding: 10px 14px; margin-bottom: 14px; }
.majority-label { font-size: 12px; font-weight: 700; color: var(--primary-text); letter-spacing: .1em; margin-bottom: 4px; }
.majority-val { font-size: 14px; font-weight: 700; color: var(--text); }
.majority-pct { font-size: 12px; color: var(--primary-text); margin-top: 3px; }
.already-responded { border-radius: 8px; padding: 10px 14px; font-size: 13px; font-weight: 700; }
.responded-yes { background: rgba(15,118,110,0.08); color: var(--primary-text); }
.responded-no { background: rgba(15,23,42,0.1); color: var(--muted); }
.choice-block { margin-top: 4px; }
.choice-label { font-size: 12px; font-weight: 700; color: var(--subtle); letter-spacing: .1em; margin-bottom: 8px; }
.choice-row { display: grid; grid-template-columns: 1fr 1fr; gap: 8px; }
.btn-choice { background: var(--bg); border: 1px solid var(--border); border-radius: 10px; padding: 16px 10px; cursor: pointer; text-align: center; transition: all .2s; }
.btn-yes.selected { border-color: var(--primary); background: rgba(15,118,110,0.08); }
.btn-no.selected { border-color: var(--border-strong); background: rgba(15,23,42,0.1); }
.choice-icon { font-size: 20px; margin-bottom: 6px; color: var(--subtle); }
.btn-yes.selected .choice-icon { color: var(--primary-text); }
.btn-no.selected .choice-icon { color: var(--text-2); }
.choice-title { font-size: 15px; font-weight: 700; color: var(--muted); margin-bottom: 4px; }
.btn-yes.selected .choice-title { color: var(--primary-text); }
.btn-no.selected .choice-title { color: var(--text); }
.choice-sub { font-size: 12px; color: var(--subtle); line-height: 1.4; }
.btn-submit { width: 100%; background: var(--primary); border: none; color: #fff; border-radius: 12px; padding: 15px; font-size: 15px; font-weight: 700; cursor: pointer; margin-top: 8px; }
.btn-submit:disabled { opacity: .4; cursor: not-allowed; }
.consent-block { margin-top: 14px; padding-top: 14px; border-top: 1px dashed var(--border); }
.consent-label { font-size: 12px; font-weight: 700; color: var(--warning); letter-spacing: .08em; margin-bottom: 8px; }
.consent-text { font-size: 13px; color: var(--text-2); line-height: 1.6; margin-bottom: 12px; }
.consent-text strong { color: var(--text); }
.comment-block { margin-top: 12px; }
.comment-label { font-size: 12px; font-weight: 700; color: var(--subtle); letter-spacing: .08em; margin-bottom: 6px; }
.comment-box { width: 100%; background: var(--bg); border: 1px solid var(--border); border-radius: 8px; padding: 10px 12px; font-size: 13px; color: var(--text); font-family: var(--font); resize: vertical; box-sizing: border-box; }
.comment-box:focus { outline: none; border-color: var(--primary); }
.comment-display { margin-top: 10px; background: var(--bg); border: 1px solid var(--border); border-radius: 8px; padding: 8px 12px; }
.comment-display-label { font-size: 12px; font-weight: 700; color: var(--subtle); letter-spacing: .1em; margin-bottom: 4px; }
.comment-display-text { font-size: 13px; color: var(--text-2); line-height: 1.6; white-space: pre-line; }
</style>
