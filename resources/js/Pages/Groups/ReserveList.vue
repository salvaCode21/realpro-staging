<template>
  <AppLayout>
    <div class="screen">
      <div class="hdr">
        <div class="back" @click="router.visit(`/groups/${groupId}`)">← Group</div>
        <div class="title">Reserve <em>List</em></div>
        <div class="badge">{{ anonymousLabel }}</div>
      </div>

      <div v-if="$page.props.flash?.status" class="flash">{{ $page.props.flash.status }}</div>

      <div class="status-card">
        <div class="status-icon"><i class="bi bi-clipboard-check"></i></div>
        <div class="status-info">
          <div class="status-title">You are on the Reserve List</div>
          <div class="status-sub">
            You've stepped aside on {{ reserveItems.length }} question{{ reserveItems.length !== 1 ? 's' : '' }}.
            The group has {{ activeCount }} active members proceeding.
            You can re-join at any time by accepting the current group consensus.
          </div>
        </div>
      </div>

      <div class="section-label">QUESTIONS ON RESERVE</div>

      <div v-for="item in reserveItems" :key="item.question_id" class="q-card">
        <div class="q-top">
          <div class="q-code">{{ item.question_code }}</div>
          <div class="q-label">{{ item.question_label }}</div>
        </div>

        <div v-if="item.current_consensus" class="consensus-box">
          <div class="consensus-label">CURRENT GROUP CONSENSUS</div>
          <div class="consensus-val">{{ item.current_consensus.name }}</div>
          <div v-if="item.consensus_pct" class="consensus-pct">{{ item.consensus_pct }}% at anchor</div>
        </div>

        <div v-if="item.anchor_option" class="anchor-note">
          <span class="anchor-star"><i class="bi bi-star-fill"></i></span>
          Anchor position: <strong>{{ item.anchor_option.name }}</strong>
        </div>

        <div class="rejoin-block">
          <div class="rejoin-text">
            Accept the current consensus and re-join as an active member for this question.
          </div>
          <button class="btn-rejoin" @click="rejoin(item.question_id)" :disabled="rejoining === item.question_id">
            {{ rejoining === item.question_id ? 'Processing...' : '↑ Accept Consensus & Re-join' }}
          </button>
        </div>
      </div>

      <div class="info-strip">
        <div class="info-row">
          <div class="info-icon"><i class="bi bi-lightbulb"></i></div>
          <div class="info-text">
            Being on the Reserve List does not remove you from the group. Your stake is preserved.
            The group's final agreement will reflect the majority consensus on each question.
          </div>
        </div>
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
  memberStatus: String,
  reserveItems: Array,
  activeCount: Number,
})

const rejoining = ref(null)

function rejoin(questionId) {
  rejoining.value = questionId
  router.post(`/groups/${props.groupId}/reserve-list/join`, { question_id: questionId }, {
    onFinish: () => { rejoining.value = null },
  })
}
</script>

<style scoped>
.screen { min-height: calc(100vh - 60px); padding: 16px 20px 80px; }
.hdr { display: flex; align-items: center; gap: 10px; margin-bottom: 16px; }
.back { font-size: 13px; color: var(--text-2); cursor: pointer; }
.back:hover { color: var(--primary-text); }
.title { font-size: 18px; font-weight: 700; color: var(--text); flex: 1; }
.title em { font-style: normal; color: var(--primary-text); }
.badge { font-size: 12px; font-weight: 700; color: var(--primary-text); background: rgba(15,118,110,0.1); border: 1px solid rgba(15,118,110,0.35); border-radius: 6px; padding: 3px 8px; }
.flash { background: rgba(15,118,110,0.1); border: 1px solid rgba(15,118,110,0.35); border-radius: 8px; padding: 10px 14px; font-size: 13px; color: var(--primary-text); margin-bottom: 16px; }
.status-card { display: flex; gap: 12px; background: var(--surface); border: 1px solid var(--border); border-radius: 14px; padding: 16px; margin-bottom: 20px; }
.status-icon { font-size: 28px; flex-shrink: 0; }
.status-title { font-size: 15px; font-weight: 700; color: var(--text); margin-bottom: 5px; }
.status-sub { font-size: 13px; color: var(--muted); line-height: 1.6; }
.section-label { font-size: 12px; font-weight: 700; color: var(--subtle); letter-spacing: .1em; margin-bottom: 10px; }
.q-card { background: var(--surface); border: 1px solid var(--border); border-radius: 14px; padding: 16px; margin-bottom: 14px; }
.q-top { display: flex; align-items: baseline; gap: 8px; margin-bottom: 12px; }
.q-code { font-size: 12px; font-family: monospace; font-weight: 700; color: var(--primary-text); background: rgba(15,118,110,0.1); border-radius: 4px; padding: 2px 6px; }
.q-label { font-size: 14px; font-weight: 700; color: var(--text); }
.consensus-box { background: rgba(15,118,110,0.05); border: 1px solid rgba(15,118,110,0.35); border-radius: 8px; padding: 10px 14px; margin-bottom: 10px; }
.consensus-label { font-size: 12px; font-weight: 700; color: var(--primary-text); letter-spacing: .1em; margin-bottom: 4px; }
.consensus-val { font-size: 14px; font-weight: 700; color: var(--text); }
.consensus-pct { font-size: 12px; color: var(--primary-text); margin-top: 3px; }
.anchor-note { font-size: 13px; color: var(--muted); margin-bottom: 14px; }
.anchor-star { color: var(--primary-text); margin-right: 4px; }
.rejoin-block { border-top: 1px solid var(--border); padding-top: 14px; }
.rejoin-text { font-size: 13px; color: var(--subtle); margin-bottom: 10px; line-height: 1.5; }
.btn-rejoin { width: 100%; background: transparent; border: 1px solid var(--primary); color: var(--primary-text); border-radius: 10px; padding: 12px; font-size: 14px; font-weight: 700; cursor: pointer; }
.btn-rejoin:disabled { opacity: .4; cursor: not-allowed; }
.info-strip { background: var(--surface); border: 1px solid var(--border); border-radius: 12px; padding: 14px; margin-top: 6px; }
.info-row { display: flex; gap: 10px; }
.info-icon { font-size: 18px; flex-shrink: 0; }
.info-text { font-size: 13px; color: var(--subtle); line-height: 1.6; }
</style>
