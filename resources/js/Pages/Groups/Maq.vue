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
        <div class="info-icon">🗳️</div>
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
                <div class="choice-icon">✓</div>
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
            <div v-else-if="item.consent.my_response === false" class="responded-no">✗ You declined this exclusion</div>
            <div v-else class="choice-row">
              <button class="btn-choice btn-yes" @click="submitConsent(item.question_id, true)">
                <div class="choice-icon">✓</div>
                <div class="choice-title">AGREE</div>
                <div class="choice-sub">Run this question on the diluted bar</div>
              </button>
              <button class="btn-choice btn-no" @click="submitConsent(item.question_id, false)">
                <div class="choice-icon">✗</div>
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
.glow1 { position: fixed; top: -100px; left: 50%; transform: translateX(-50%); width: 300px; height: 300px; background: radial-gradient(circle, rgba(0,245,212,.06) 0%, transparent 70%); pointer-events: none; }
.hdr { display: flex; align-items: center; gap: 10px; margin-bottom: 16px; }
.back { font-size: 12px; color: #aaa; cursor: pointer; }
.back:hover { color: #00f5d4; }
.title { font-size: 18px; font-weight: 900; color: #fff; flex: 1; }
.title em { font-style: normal; color: #00f5d4; }
.badge { font-size: 10px; font-weight: 700; color: #00f5d4; background: rgba(0,245,212,.1); border: 1px solid rgba(0,245,212,.2); border-radius: 6px; padding: 3px 8px; }
.flash { background: rgba(0,245,212,.1); border: 1px solid rgba(0,245,212,.3); border-radius: 8px; padding: 10px 14px; font-size: 12px; color: #00f5d4; margin-bottom: 16px; }
.info-block { display: flex; gap: 10px; background: #111; border: 1px solid #1e1e1e; border-radius: 12px; padding: 14px; margin-bottom: 16px; }
.info-icon { font-size: 20px; flex-shrink: 0; }
.info-text { font-size: 12px; color: #888; line-height: 1.6; }
.empty { text-align: center; padding: 40px 20px; }
.empty-icon { font-size: 36px; margin-bottom: 12px; }
.empty-title { font-size: 16px; font-weight: 700; color: #fff; margin-bottom: 6px; }
.empty-sub { font-size: 12px; color: #555; }
.q-card { background: #111; border: 1px solid #1e1e1e; border-radius: 14px; padding: 16px; margin-bottom: 14px; }
.q-top { display: flex; align-items: baseline; gap: 8px; margin-bottom: 12px; }
.q-code { font-size: 10px; font-family: monospace; font-weight: 700; color: #00f5d4; background: rgba(0,245,212,.1); border-radius: 4px; padding: 2px 6px; }
.q-label { font-size: 13px; font-weight: 700; color: #fff; }
.maq-msg { background: #0a0a0a; border-left: 2px solid #555; border-radius: 0 8px 8px 0; padding: 10px 12px; margin-bottom: 14px; }
.maq-msg-label { font-size: 8px; font-weight: 700; color: #555; letter-spacing: .1em; margin-bottom: 5px; }
.maq-msg-text { font-size: 11px; color: #888; line-height: 1.6; white-space: pre-line; }
.majority-box { background: rgba(0,245,212,.05); border: 1px solid rgba(0,245,212,.15); border-radius: 8px; padding: 10px 14px; margin-bottom: 14px; }
.majority-label { font-size: 8px; font-weight: 700; color: #00f5d4; letter-spacing: .1em; margin-bottom: 4px; }
.majority-val { font-size: 13px; font-weight: 700; color: #fff; }
.majority-pct { font-size: 10px; color: #00f5d4; margin-top: 3px; }
.already-responded { border-radius: 8px; padding: 10px 14px; font-size: 12px; font-weight: 700; }
.responded-yes { background: rgba(0,245,212,.08); color: #00f5d4; }
.responded-no { background: rgba(100,100,100,.1); color: #888; }
.choice-block { margin-top: 4px; }
.choice-label { font-size: 9px; font-weight: 700; color: #555; letter-spacing: .1em; margin-bottom: 8px; }
.choice-row { display: grid; grid-template-columns: 1fr 1fr; gap: 8px; }
.btn-choice { background: #0a0a0a; border: 1px solid #1e1e1e; border-radius: 10px; padding: 16px 10px; cursor: pointer; text-align: center; transition: all .2s; }
.btn-yes.selected { border-color: #00f5d4; background: rgba(0,245,212,.08); }
.btn-no.selected { border-color: #888; background: rgba(100,100,100,.1); }
.choice-icon { font-size: 20px; margin-bottom: 6px; color: #555; }
.btn-yes.selected .choice-icon { color: #00f5d4; }
.btn-no.selected .choice-icon { color: #aaa; }
.choice-title { font-size: 14px; font-weight: 900; color: #888; margin-bottom: 4px; }
.btn-yes.selected .choice-title { color: #00f5d4; }
.btn-no.selected .choice-title { color: #fff; }
.choice-sub { font-size: 10px; color: #444; line-height: 1.4; }
.btn-submit { width: 100%; background: #00f5d4; border: none; color: #0a0a0a; border-radius: 12px; padding: 15px; font-size: 14px; font-weight: 900; cursor: pointer; margin-top: 8px; }
.btn-submit:disabled { opacity: .4; cursor: not-allowed; }
.consent-block { margin-top: 14px; padding-top: 14px; border-top: 1px dashed #1e1e1e; }
.consent-label { font-size: 9px; font-weight: 700; color: #f59e0b; letter-spacing: .08em; margin-bottom: 8px; }
.consent-text { font-size: 11px; color: #aaa; line-height: 1.6; margin-bottom: 12px; }
.consent-text strong { color: #fff; }
.comment-block { margin-top: 12px; }
.comment-label { font-size: 9px; font-weight: 700; color: #555; letter-spacing: .08em; margin-bottom: 6px; }
.comment-box { width: 100%; background: #0a0a0a; border: 1px solid #1e1e1e; border-radius: 8px; padding: 10px 12px; font-size: 12px; color: #eee; font-family: inherit; resize: vertical; box-sizing: border-box; }
.comment-box:focus { outline: none; border-color: #00f5d4; }
.comment-display { margin-top: 10px; background: #0a0a0a; border: 1px solid #1e1e1e; border-radius: 8px; padding: 8px 12px; }
.comment-display-label { font-size: 8px; font-weight: 700; color: #555; letter-spacing: .1em; margin-bottom: 4px; }
.comment-display-text { font-size: 11px; color: #aaa; line-height: 1.6; white-space: pre-line; }
</style>
