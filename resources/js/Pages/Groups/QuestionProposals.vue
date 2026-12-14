<template>
  <AppLayout>
    <div class="screen">
      <div class="hdr">
        <div class="back" @click="router.visit(`/groups/${groupId}`)">← Group</div>
        <div class="title">{{ groupName }} — <em>Propose a Question</em></div>
      </div>

      <div v-if="$page.props.flash?.status" class="flash">✓ {{ $page.props.flash.status }}</div>

      <div class="info-block">
        <div class="info-text">
          Any member or admin can float a question for this group — e.g. a term beyond DB1/DB2/
          DB3 your group wants to decide on. If {{ threshold }}% of the group's stake votes yes,
          admin populates it into the live consensus engine.
        </div>
      </div>

      <div v-if="proposals.length === 0" class="empty">No proposals yet — float the first one below.</div>

      <div v-for="p in proposals" :key="p.id" class="p-card">
        <div class="p-top">
          <div class="p-title">{{ p.title }}</div>
          <div :class="['p-status', p.status]">{{ p.status }}</div>
        </div>
        <div class="p-text">{{ p.question_text }}</div>
        <div class="p-meta">Floated by {{ p.proposed_by_name }}</div>

        <div class="p-tally">
          <div class="p-tally-lbl"><span>{{ p.yes_pct }}% yes</span><span>needs {{ threshold }}%</span></div>
          <div class="p-tally-track"><div class="p-tally-fill" :style="{ width: Math.min(100, p.yes_pct) + '%' }"></div></div>
        </div>

        <div v-if="p.status === 'voting' && isMember" class="p-vote-row">
          <button :class="['p-vote-btn', 'yes', { selected: p.my_vote === 'yes' }]" @click="vote(p.id, 'yes')">Yes</button>
          <button :class="['p-vote-btn', 'no', { selected: p.my_vote === 'no' }]" @click="vote(p.id, 'no')">No</button>
        </div>
        <div v-else-if="p.my_vote" class="p-voted">You voted {{ p.my_vote.toUpperCase() }}</div>
      </div>

      <div class="float-block">
        <div class="section-label">FLOAT A NEW QUESTION</div>
        <input v-model="form.title" class="input" placeholder="Short title" maxlength="100" />
        <textarea v-model="form.question_text" class="input" placeholder="Full question text" rows="3"></textarea>
        <button class="btn-submit" :disabled="!form.title || !form.question_text || submitting" @click="submit">
          {{ submitting ? 'Submitting...' : 'Float Question →' }}
        </button>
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
  threshold: Number,
  proposals: Array,
  isMember: Boolean,
})

const form = ref({ title: '', question_text: '' })
const submitting = ref(false)

function submit() {
  submitting.value = true
  router.post(`/groups/${props.groupId}/proposals`, form.value, {
    onFinish: () => { submitting.value = false; form.value = { title: '', question_text: '' } },
  })
}

function vote(proposalId, choice) {
  router.post(`/groups/${props.groupId}/proposals/${proposalId}/vote`, { vote: choice })
}
</script>

<style scoped>
.screen { min-height: calc(100vh - 60px); padding: 16px 20px 80px; }
.hdr { display: flex; align-items: center; gap: 10px; margin-bottom: 16px; }
.back { font-size: 13px; color: var(--text-2); cursor: pointer; }
.back:hover { color: var(--primary-text); }
.title { font-size: 18px; font-weight: 700; color: var(--text); }
.title em { font-style: normal; color: var(--primary-text); }
.flash { background: rgba(15,118,110,0.1); border: 1px solid rgba(15,118,110,0.35); border-radius: 8px; padding: 10px 14px; font-size: 13px; color: var(--primary-text); margin-bottom: 16px; }
.info-block { background: var(--surface); border: 1px solid var(--border); border-radius: 12px; padding: 14px; margin-bottom: 16px; }
.info-text { font-size: 13px; color: var(--muted); line-height: 1.6; }
.empty { color: var(--subtle); font-size: 13px; text-align: center; padding: 24px 0; }
.p-card { background: var(--surface); border: 1px solid var(--border); border-radius: 14px; padding: 16px; margin-bottom: 14px; }
.p-top { display: flex; justify-content: space-between; align-items: baseline; margin-bottom: 8px; }
.p-title { font-size: 15px; font-weight: 700; color: var(--text); }
.p-status { font-size: 12px; font-weight: 700; letter-spacing: .08em; text-transform: uppercase; padding: 2px 8px; border-radius: 6px; color: var(--muted); background: rgba(15,23,42,0.1); }
.p-status.approved, .p-status.populated { color: var(--primary-text); background: rgba(15,118,110,0.1); }
.p-text { font-size: 13px; color: var(--text-2); line-height: 1.5; margin-bottom: 6px; }
.p-meta { font-size: 12px; color: var(--subtle); margin-bottom: 12px; }
.p-tally-lbl { display: flex; justify-content: space-between; font-size: 12px; color: var(--muted); margin-bottom: 4px; }
.p-tally-track { height: 5px; background: var(--surface-2); border-radius: 3px; overflow: hidden; }
.p-tally-fill { height: 100%; background: var(--primary); }
.p-vote-row { display: grid; grid-template-columns: 1fr 1fr; gap: 8px; margin-top: 12px; }
.p-vote-btn { background: var(--bg); border: 1px solid var(--border); border-radius: 8px; padding: 10px; font-size: 13px; font-weight: 700; color: var(--muted); cursor: pointer; }
.p-vote-btn.yes.selected { border-color: var(--primary); color: var(--primary-text); background: rgba(15,118,110,0.08); }
.p-vote-btn.no.selected { border-color: var(--border-strong); color: var(--text); background: rgba(15,23,42,0.1); }
.p-voted { margin-top: 10px; font-size: 13px; color: var(--subtle); }
.float-block { background: var(--surface); border: 1px solid var(--border); border-radius: 14px; padding: 16px; margin-top: 20px; }
.section-label { font-size: 12px; font-weight: 700; color: var(--subtle); letter-spacing: .1em; margin-bottom: 10px; }
.input { width: 100%; background: var(--bg); border: 1px solid var(--border); color: var(--text); border-radius: 8px; padding: 10px 12px; font-size: 14px; margin-bottom: 10px; outline: none; box-sizing: border-box; font-family: var(--font); resize: vertical; }
.input:focus { border-color: var(--primary); }
.btn-submit { width: 100%; background: var(--primary); color: #fff; border: none; border-radius: 8px; padding: 12px; font-size: 14px; font-weight: 700; cursor: pointer; }
.btn-submit:disabled { opacity: .4; cursor: not-allowed; }
</style>
