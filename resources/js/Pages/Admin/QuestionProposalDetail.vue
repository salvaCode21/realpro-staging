<template>
  <AppLayout>
    <div class="screen">
      <div class="hdr">
        <div class="back" @click="router.visit('/admin/question-proposals')">← Question Proposals</div>
        <div class="title">{{ groupName }}</div>
      </div>

      <div v-if="$page.props.flash?.status" class="flash">✓ {{ $page.props.flash.status }}</div>

      <div class="card">
        <div class="card-top">
          <div class="card-title">{{ proposal.title }}</div>
          <div :class="['badge', proposal.status]">{{ proposal.status }}</div>
        </div>
        <div class="card-text">{{ proposal.question_text }}</div>
        <div class="card-meta">Floated by {{ proposal.proposed_by_name }} · group's own pinned threshold: {{ threshold }}%</div>
        <div v-if="proposal.decided_by_name" class="decided-note">
          Decided by {{ proposal.decided_by_name }} on {{ formatDate(proposal.decided_at) }}
          <template v-if="proposal.admin_remarks">— "{{ proposal.admin_remarks }}"</template>
        </div>
      </div>

      <div class="section-label">VOTING — {{ yesPct }}% YES SO FAR (NEEDS {{ threshold }}%)</div>
      <div class="vote-list">
        <div v-for="m in memberVotes" :key="m.label" class="vote-row">
          <span class="vote-label">{{ m.label }}</span>
          <span class="vote-stake">{{ m.stake_pct }}%</span>
          <span :class="['vote-val', m.vote]">{{ m.vote ? m.vote.toUpperCase() : 'no vote yet' }}</span>
        </div>
        <div v-if="!memberVotes.length" class="empty">No active members on this group.</div>
      </div>

      <div v-if="proposal.status === 'voting' || proposal.status === 'approved'" class="decision">
        <div class="section-label">ADMIN DECISION</div>

        <button v-if="proposal.status === 'approved'" class="btn-ok" @click="openPopulate">
          OK — Populate into consensus engine →
        </button>
        <div v-else class="not-ready-note">This proposal hasn't crossed the group's {{ threshold }}% threshold yet — it can still be rejected below, but not yet populated.</div>

        <div v-if="!rejecting" class="btn-no" @click="rejecting = true">No — reject with remarks</div>
        <div v-else class="reject-box">
          <textarea v-model="rejectRemarks" class="input textarea" placeholder="Required: why this proposal is being rejected"></textarea>
          <div class="modal-actions">
            <button class="btn-cancel" @click="rejecting = false; rejectRemarks = ''">Cancel</button>
            <button class="btn-reject-submit" :disabled="!rejectRemarks.trim() || submitting" @click="submitReject">
              {{ submitting ? 'Saving...' : 'Confirm Reject' }}
            </button>
          </div>
        </div>
      </div>

      <div v-if="populating" class="modal-backdrop" @click.self="populating = false">
        <div class="modal">
          <div class="modal-title">Populate "{{ proposal.title }}"</div>

          <div class="field-label">Consensus Threshold % (default 90)</div>
          <input v-model="form.consensus_threshold" type="number" class="input" placeholder="90" />

          <div class="field-label">Options</div>
          <div v-for="(opt, i) in form.options" :key="i" class="opt-row">
            <input v-model="opt.code" class="input small" placeholder="code (a,b,c)" maxlength="5" />
            <input v-model="opt.display_name" class="input" placeholder="Display name" />
            <label class="anchor-check">
              <input type="radio" name="anchor" :value="opt.code" v-model="form.anchor_option_code" />
              anchor
            </label>
            <span class="remove-opt" @click="form.options.splice(i, 1)"><i class="bi bi-x-lg"></i></span>
          </div>
          <button class="btn-outline" @click="form.options.push({ code: '', display_name: '' })">+ Add option</button>

          <div class="modal-actions">
            <button class="btn-cancel" @click="populating = false">Cancel</button>
            <button class="btn-submit" :disabled="submitting" @click="submitPopulate">
              {{ submitting ? 'Saving...' : 'Populate →' }}
            </button>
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
  proposal: Object,
  groupId: String,
  groupName: String,
  threshold: Number,
  yesPct: Number,
  memberVotes: Array,
})

const populating = ref(false)
const rejecting = ref(false)
const rejectRemarks = ref('')
const submitting = ref(false)
const form = ref({ consensus_threshold: 90, anchor_option_code: '', options: [{ code: 'a', display_name: '' }, { code: 'b', display_name: '' }] })

function openPopulate() {
  form.value = { consensus_threshold: 90, anchor_option_code: '', options: [{ code: 'a', display_name: '' }, { code: 'b', display_name: '' }] }
  populating.value = true
}

function submitPopulate() {
  submitting.value = true
  router.post(`/admin/proposals/${props.proposal.id}/populate`, form.value, {
    onFinish: () => { submitting.value = false; populating.value = false },
  })
}

function submitReject() {
  if (!rejectRemarks.value.trim()) return
  submitting.value = true
  router.post(`/admin/question-proposals/${props.proposal.id}/reject`, { admin_remarks: rejectRemarks.value }, {
    onFinish: () => { submitting.value = false; rejecting.value = false },
  })
}

function formatDate(d) {
  if (!d) return ''
  return new Date(d).toLocaleString()
}
</script>

<style scoped>
.screen { min-height: calc(100vh - 60px); padding: 16px 20px 80px; }
.hdr { display: flex; align-items: center; gap: 10px; margin-bottom: 16px; }
.back { font-size: 13px; color: var(--text-2); cursor: pointer; }
.back:hover { color: var(--primary-text); }
.title { font-size: 18px; font-weight: 700; color: var(--text); }
.flash { background: rgba(15,118,110,0.1); border: 1px solid rgba(15,118,110,0.35); border-radius: 8px; padding: 10px 14px; font-size: 13px; color: var(--primary-text); margin-bottom: 16px; }
.card { background: var(--surface); border: 1px solid var(--border); border-radius: 14px; padding: 16px; margin-bottom: 20px; }
.card-top { display: flex; justify-content: space-between; align-items: baseline; margin-bottom: 8px; }
.card-title { font-size: 15px; font-weight: 700; color: var(--text); }
.card-text { font-size: 14px; color: var(--text-2); line-height: 1.6; margin-bottom: 8px; }
.card-meta { font-size: 13px; color: var(--subtle); }
.decided-note { font-size: 13px; color: var(--warning); margin-top: 10px; }
.badge { font-size: 12px; font-weight: 700; border-radius: 6px; padding: 3px 9px; white-space: nowrap; text-transform: uppercase; }
.badge.voting { background: rgba(180,83,9,0.1); color: var(--warning); }
.badge.approved { background: rgba(15,118,110,0.1); color: var(--primary-text); }
.badge.populated { background: rgba(15,23,42,0.1); color: var(--muted); }
.badge.rejected { background: rgba(185,28,28,0.1); color: var(--danger); }
.section-label { font-size: 12px; font-weight: 700; color: var(--subtle); letter-spacing: .08em; margin-bottom: 10px; }
.vote-list { display: flex; flex-direction: column; gap: 6px; margin-bottom: 20px; }
.vote-row { display: flex; gap: 10px; align-items: center; background: var(--surface); border: 1px solid var(--border); border-radius: 8px; padding: 8px 12px; font-size: 13px; }
.vote-label { font-weight: 700; color: var(--text); width: 30px; }
.vote-stake { color: var(--muted); width: 50px; }
.vote-val { font-weight: 700; color: var(--subtle); }
.vote-val.yes { color: var(--primary-text); }
.vote-val.no { color: var(--danger); }
.empty { text-align: center; padding: 20px; font-size: 13px; color: var(--subtle); }
.decision { margin-top: 10px; }
.btn-ok { width: 100%; background: var(--primary); color: #fff; border: none; border-radius: 8px; padding: 12px; font-size: 14px; font-weight: 700; cursor: pointer; margin-bottom: 10px; }
.not-ready-note { font-size: 13px; color: var(--muted); margin-bottom: 10px; }
.btn-no { text-align: center; color: var(--danger); border: 1px solid rgba(185,28,28,0.35); border-radius: 8px; padding: 10px; font-size: 13px; font-weight: 700; cursor: pointer; }
.reject-box { margin-top: 4px; }
.input { width: 100%; background: var(--bg); border: 1px solid var(--border); color: var(--text); border-radius: 8px; padding: 9px 11px; font-size: 13px; margin-bottom: 8px; outline: none; box-sizing: border-box; font-family: var(--font); }
.input:focus { border-color: var(--primary); }
.textarea { min-height: 90px; resize: vertical; }
.modal-actions { display: flex; gap: 8px; margin-top: 6px; }
.btn-cancel { flex: 1; background: var(--bg); border: 1px solid var(--border); color: var(--muted); border-radius: 8px; padding: 10px; font-size: 13px; cursor: pointer; }
.btn-reject-submit { flex: 1; background: var(--danger); color: #fff; border: none; border-radius: 8px; padding: 10px; font-size: 13px; font-weight: 700; cursor: pointer; }
.btn-reject-submit:disabled { opacity: .4; cursor: not-allowed; }
.modal-backdrop { position: fixed; inset: 0; background: rgba(0,0,0,.7); display: flex; align-items: center; justify-content: center; z-index: 50; padding: 20px; }
.modal { background: var(--surface); border: 1px solid var(--border); border-radius: 14px; padding: 20px; width: 100%; max-width: 420px; max-height: 90vh; overflow-y: auto; }
.modal-title { font-size: 15px; font-weight: 700; color: var(--text); margin-bottom: 14px; }
.field-label { font-size: 12px; font-weight: 700; color: var(--subtle); letter-spacing: .08em; margin-bottom: 6px; margin-top: 10px; }
.input.small { width: 70px; flex-shrink: 0; }
.opt-row { display: flex; gap: 6px; align-items: center; margin-bottom: 6px; }
.anchor-check { font-size: 12px; color: var(--muted); display: flex; align-items: center; gap: 4px; white-space: nowrap; }
.remove-opt { color: var(--danger); cursor: pointer; font-size: 13px; padding: 0 4px; }
.btn-outline { background: transparent; border: 1px dashed var(--border); color: var(--muted); border-radius: 8px; padding: 8px; font-size: 13px; cursor: pointer; width: 100%; margin-bottom: 10px; }
.btn-submit { flex: 1; background: var(--primary); color: #fff; border: none; border-radius: 8px; padding: 10px; font-size: 13px; font-weight: 700; cursor: pointer; }
.btn-submit:disabled { opacity: .4; cursor: not-allowed; }
</style>
