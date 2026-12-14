<template>
  <AppLayout>
    <div class="screen">
      <div class="accord-glow"></div>

      <div class="hdr">
        <div class="back" @click="router.visit(`/groups/${groupId}`)">← Group</div>
        <div class="title">Accord <em>Card</em></div>
        <div class="badge go">✓ GO</div>
      </div>

      <div v-if="$page.props.flash?.status" class="flash">{{ $page.props.flash.status }}</div>

      <!-- Accord Banner -->
      <div class="accord-banner">
        <div class="accord-seal"><i class="bi bi-patch-check"></i></div>
        <div class="accord-headline">GROUP ACCORD REACHED</div>
        <div class="accord-group">{{ groupName }}</div>
        <div class="accord-meta">
          <span v-if="propertyCostFmt">{{ propertyCostFmt }}</span>
          <span v-if="propertyCityType"> · {{ propertyCityType }}</span>
        </div>
        <div v-if="referenceCode" class="accord-ref">Ref: {{ referenceCode }}</div>
        <div v-if="purchaseVotePct" class="accord-vote-pct">
          {{ purchaseVotePct }}% voted GO
        </div>
        <div v-if="accordReachedAt" class="accord-date">
          {{ formatDate(accordReachedAt) }}
        </div>
      </div>

      <!-- Agreed Terms -->
      <div class="terms-card">
        <div class="terms-title">AGREED CO-OWNERSHIP TERMS</div>
        <div v-for="term in terms" :key="term.code" class="term-row">
          <div class="term-label">{{ term.label }}</div>
          <div class="term-val">{{ term.value }}</div>
          <div v-if="term.rationale" class="term-rationale">{{ term.rationale }}</div>
          <div v-if="term.vote_basis" class="term-vote-basis">{{ term.vote_basis }}</div>
        </div>
        <div v-if="!terms.length" class="no-terms">Terms being finalised...</div>
      </div>

      <!-- Non-deal-breaker (group-added) question responses -->
      <div v-if="allResolvedTerms.length" class="terms-card">
        <div class="terms-title">OTHER RESOLVED QUESTIONS</div>
        <div v-for="(t, i) in allResolvedTerms" :key="i" class="term-row">
          <div class="term-label">{{ t.label }}</div>
          <div class="term-val">{{ t.option_label }} ({{ t.achieved_pct }}%)</div>
        </div>
      </div>

      <!-- Admin comment, fed at consensus-completion review -->
      <div v-if="adminComment" class="terms-card">
        <div class="terms-title">ADMIN COMMENT</div>
        <div class="admin-comment-text">{{ adminComment }}</div>
      </div>

      <!-- Member GO Board -->
      <div class="members-card">
        <div class="members-title">MEMBER VOTES</div>
        <div class="members-grid">
          <div
            v-for="m in members"
            :key="m.label"
            :class="['member-chip', m.vote === 'go' ? 'chip-go' : m.vote === 'no' ? 'chip-no' : 'chip-pending']">
            <div class="chip-label">{{ m.label }}</div>
            <div class="chip-stake">{{ m.stake_pct }}%</div>
            <div class="chip-vote"><i :class="['bi', m.vote === 'go' ? 'bi-check-lg' : m.vote === 'no' ? 'bi-x-lg' : 'bi-three-dots']"></i></div>
          </div>
        </div>
      </div>

      <!-- Blockchain stamp -->
      <div v-if="blockchainHash" class="blockchain-card">
        <div class="bc-icon"><i class="bi bi-link-45deg"></i></div>
        <div class="bc-info">
          <div class="bc-title">Blockchain Stamped</div>
          <div class="bc-hash">{{ blockchainHash.slice(0, 20) }}...{{ blockchainHash.slice(-8) }}</div>
          <div v-if="blockchainBlock" class="bc-block">Block #{{ blockchainBlock }}</div>
          <div v-if="blockchainStampedAt" class="bc-date">{{ formatDate(blockchainStampedAt) }}</div>
        </div>
      </div>
      <div v-else class="blockchain-pending">
        <div class="bc-pending-icon"><i class="bi bi-hourglass-split"></i></div>
        <div class="bc-pending-text">Blockchain stamp pending — all members must sign the charter</div>
      </div>

      <!-- Charter & Card downloads -->
      <div class="downloads-card">
        <div class="downloads-title">DOCUMENTS</div>
        <div class="download-row">
          <div class="dl-icon"><i class="bi bi-file-earmark-pdf"></i></div>
          <div class="dl-info">
            <div class="dl-name">Consensus Record PDF</div>
            <div class="dl-sub">Stage 1 of 3 · property, shares, agreed terms</div>
          </div>
          <a v-if="charterPdfUrl" :href="charterPdfUrl" target="_blank" class="dl-btn">Download</a>
          <div v-else class="dl-pending">Awaiting admin review</div>
        </div>
        <div class="download-row">
          <div class="dl-icon"><i class="bi bi-image"></i></div>
          <div class="dl-info">
            <div class="dl-name">Accord Card PNG</div>
            <div class="dl-sub">Share your group's milestone</div>
          </div>
          <a v-if="accordCardUrl" :href="accordCardUrl" target="_blank" class="dl-btn">Download</a>
          <div v-else class="dl-pending">Generating...</div>
        </div>
      </div>

      <!-- Sign-off: tick + typed name, not Aadhaar e-sign/blockchain (both deliberately deferred) -->
      <div class="sign-card">
        <div class="terms-title">YOUR SIGN-OFF</div>
        <div v-if="mySigned" class="already-signed">✓ You have signed this document.</div>
        <template v-else>
          <div v-if="!pdfGeneratedAt" class="no-terms">Document not generated yet — admin review pending.</div>
          <template v-else>
            <input v-model="signedName" type="text" placeholder="Type your full legal name" class="sign-input" />
            <label class="agree-row">
              <input type="checkbox" v-model="agreed" /> I agree to the terms recorded in this document.
            </label>
            <button class="btn-sign" @click="sign" :disabled="signing || !agreed || !signedName">
              {{ signing ? 'Signing...' : 'Sign the Consensus Record' }}
            </button>
          </template>
        </template>
        <div v-if="signatures.length" class="sig-list">
          <div class="sig-list-title">SIGNED SO FAR ({{ signatures.length }})</div>
          <div v-for="s in signatures" :key="s.id" class="sig-list-row">{{ s.signed_name }}</div>
        </div>
      </div>

      <button v-if="pdfGeneratedAt" class="btn-outline next-stage-btn" @click="router.visit(`/groups/${groupId}/deal-record`)">
        Next: Deal Record →
      </button>

      <div class="next-steps">
        <div class="next-title">WHAT HAPPENS NEXT</div>
        <div class="next-row"><div class="next-num">1</div><div class="next-text">LLP / SPV registration by legal team</div></div>
        <div class="next-row"><div class="next-num">2</div><div class="next-text">D1 payment of initial stake amounts</div></div>
        <div class="next-row"><div class="next-num">3</div><div class="next-text">Seller discussion & final price negotiation</div></div>
        <div class="next-row"><div class="next-num">4</div><div class="next-text">Property purchase & title transfer</div></div>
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
  propertyCost: Number,
  propertyCostFmt: String,
  propertyCityType: String,
  referenceCode: String,
  accordReachedAt: String,
  purchaseVotePct: Number,
  accordCardUrl: String,
  blockchainHash: String,
  blockchainBlock: String,
  blockchainStampedAt: String,
  charterPdfUrl: String,
  pdfGeneratedAt: String,
  adminComment: String,
  terms: Array,
  allResolvedTerms: { type: Array, default: () => [] },
  members: Array,
  myMemberId: String,
  signatures: { type: Array, default: () => [] },
  mySigned: Boolean,
  dealRecordExists: Boolean,
})

const signing = ref(false)
const signedName = ref('')
const agreed = ref(false)

function formatDate(dt) {
  if (!dt) return ''
  return new Date(dt).toLocaleDateString('en-IN', {
    day: 'numeric', month: 'short', year: 'numeric',
  })
}

function sign() {
  signing.value = true
  router.post(`/groups/${props.groupId}/documents/consensus_record/sign`, {
    signed_name: signedName.value,
    agreed: agreed.value,
  }, {
    onFinish: () => { signing.value = false },
  })
}
</script>

<style scoped>
.screen { min-height: calc(100vh - 60px); padding: 16px 20px 80px; }
.accord-glow { position: fixed; top: -60px; left: 50%; transform: translateX(-50%); width: 400px; height: 400px; background: radial-gradient(circle, rgba(15,118,110,0.12) 0%, transparent 65%); pointer-events: none; }
.hdr { display: flex; align-items: center; gap: 10px; margin-bottom: 16px; }
.back { font-size: 13px; color: var(--text-2); cursor: pointer; }
.back:hover { color: var(--primary-text); }
.title { font-size: 18px; font-weight: 700; color: var(--text); flex: 1; }
.title em { font-style: normal; color: var(--primary-text); }
.badge { font-size: 12px; font-weight: 700; border-radius: 6px; padding: 3px 10px; }
.badge.go { background: rgba(15,118,110,0.15); color: var(--primary-text); border: 1px solid rgba(15,118,110,0.35); }
.flash { background: rgba(15,118,110,0.1); border: 1px solid rgba(15,118,110,0.35); border-radius: 8px; padding: 10px 14px; font-size: 13px; color: var(--primary-text); margin-bottom: 16px; }
.accord-banner { background: linear-gradient(135deg, var(--surface) 0%, var(--surface) 100%); border: 1px solid rgba(15,118,110,0.35); border-radius: 16px; padding: 24px; text-align: center; margin-bottom: 16px; }
.accord-seal { font-size: 40px; margin-bottom: 10px; }
.accord-headline { font-size: 12px; font-weight: 700; color: var(--primary-text); letter-spacing: .15em; margin-bottom: 8px; }
.accord-group { font-size: 20px; font-weight: 700; color: var(--text); margin-bottom: 6px; }
.accord-meta { font-size: 14px; color: var(--muted); margin-bottom: 6px; }
.accord-vote-pct { font-size: 24px; font-weight: 700; color: var(--primary-text); margin-bottom: 4px; }
.accord-date { font-size: 13px; color: var(--subtle); }
.accord-ref { font-size: 12px; color: var(--primary-text); margin-top: 4px; letter-spacing: .05em; }
.terms-card { background: var(--surface); border: 1px solid var(--border); border-radius: 12px; padding: 14px; margin-bottom: 14px; }
.terms-title { font-size: 12px; font-weight: 700; color: var(--subtle); letter-spacing: .1em; margin-bottom: 12px; }
.term-row { display: flex; align-items: baseline; justify-content: space-between; padding: 8px 0; border-bottom: 1px solid var(--border); }
.term-row:last-child { border-bottom: none; }
.term-label { font-size: 13px; color: var(--muted); }
.term-val { font-size: 13px; font-weight: 700; color: var(--primary-text); text-align: right; max-width: 55%; }
.no-terms { font-size: 13px; color: var(--subtle); text-align: center; padding: 10px; }
.term-rationale { font-size: 13px; color: var(--muted); line-height: 1.5; margin-top: 4px; }
.term-vote-basis { font-size: 12px; color: var(--primary-text); margin-top: 4px; }
.admin-comment-text { font-size: 13px; color: var(--text-2); line-height: 1.5; }
.sign-card { background: var(--surface); border: 1px solid var(--border); border-radius: 12px; padding: 14px; margin-bottom: 14px; }
.already-signed { font-size: 13px; color: var(--primary-text); padding: 10px 0; }
.sign-input { width: 100%; background: var(--bg); border: 1px solid var(--border); border-radius: 8px; color: var(--text); padding: 10px; font-size: 14px; margin-bottom: 10px; box-sizing: border-box; }
.agree-row { display: flex; align-items: center; gap: 8px; font-size: 13px; color: var(--text-2); margin-bottom: 12px; }
.sig-list { margin-top: 12px; border-top: 1px solid var(--border); padding-top: 10px; }
.sig-list-title { font-size: 12px; font-weight: 700; color: var(--subtle); letter-spacing: .1em; margin-bottom: 6px; }
.sig-list-row { font-size: 13px; color: var(--text-2); padding: 3px 0; }
.next-stage-btn { width: 100%; margin-bottom: 16px; }
.btn-outline { display: block; background: transparent; border: 1px solid var(--primary); color: var(--primary-text); border-radius: 10px; padding: 14px; font-size: 14px; font-weight: 700; cursor: pointer; text-align: center; }
.members-card { background: var(--surface); border: 1px solid var(--border); border-radius: 12px; padding: 14px; margin-bottom: 14px; }
.members-title { font-size: 12px; font-weight: 700; color: var(--subtle); letter-spacing: .1em; margin-bottom: 12px; }
.members-grid { display: grid; grid-template-columns: repeat(5, 1fr); gap: 8px; }
.member-chip { border-radius: 10px; padding: 10px 6px; text-align: center; border: 1px solid var(--border); }
.chip-go { background: rgba(15,118,110,0.08); border-color: rgba(15,118,110,0.35); }
.chip-no { background: rgba(185,28,28,0.06); border-color: rgba(185,28,28,0.35); }
.chip-pending { background: var(--bg); }
.chip-label { font-size: 12px; font-weight: 700; color: var(--text); }
.chip-stake { font-size: 12px; color: var(--subtle); margin-top: 2px; }
.chip-vote { font-size: 15px; margin-top: 4px; }
.chip-go .chip-vote { color: var(--primary-text); }
.chip-no .chip-vote { color: var(--danger); }
.chip-pending .chip-vote { color: var(--subtle); }
.blockchain-card { display: flex; gap: 12px; background: var(--surface); border: 1px solid rgba(15,118,110,0.35); border-radius: 12px; padding: 14px; margin-bottom: 14px; }
.bc-icon { font-size: 22px; flex-shrink: 0; }
.bc-title { font-size: 13px; font-weight: 700; color: var(--primary-text); margin-bottom: 4px; }
.bc-hash { font-size: 12px; font-family: monospace; color: var(--muted); word-break: break-all; }
.bc-block { font-size: 12px; color: var(--subtle); margin-top: 3px; }
.bc-date { font-size: 12px; color: var(--subtle); margin-top: 2px; }
.blockchain-pending { display: flex; align-items: center; gap: 10px; background: var(--surface); border: 1px dashed var(--border); border-radius: 12px; padding: 14px; margin-bottom: 14px; }
.bc-pending-icon { font-size: 18px; }
.bc-pending-text { font-size: 13px; color: var(--subtle); }
.downloads-card { background: var(--surface); border: 1px solid var(--border); border-radius: 12px; padding: 14px; margin-bottom: 16px; }
.downloads-title { font-size: 12px; font-weight: 700; color: var(--subtle); letter-spacing: .1em; margin-bottom: 12px; }
.download-row { display: flex; align-items: center; gap: 10px; padding: 10px 0; border-bottom: 1px solid var(--border); }
.download-row:last-child { border-bottom: none; }
.dl-icon { font-size: 20px; flex-shrink: 0; }
.dl-info { flex: 1; }
.dl-name { font-size: 13px; font-weight: 700; color: var(--text); }
.dl-sub { font-size: 12px; color: var(--subtle); margin-top: 2px; }
.dl-btn { font-size: 13px; font-weight: 700; color: var(--primary-text); border: 1px solid rgba(15,118,110,0.35); border-radius: 6px; padding: 4px 12px; text-decoration: none; }
.dl-pending { font-size: 13px; color: var(--subtle); }
.btn-sign { width: 100%; background: var(--primary); border: none; color: #fff; border-radius: 12px; padding: 16px; font-size: 15px; font-weight: 700; cursor: pointer; margin-bottom: 20px; }
.btn-sign:disabled { opacity: .4; cursor: not-allowed; }
.next-steps { background: var(--surface); border: 1px solid var(--border); border-radius: 12px; padding: 14px; }
.next-title { font-size: 12px; font-weight: 700; color: var(--subtle); letter-spacing: .1em; margin-bottom: 12px; }
.next-row { display: flex; align-items: flex-start; gap: 10px; margin-bottom: 10px; }
.next-num { width: 20px; height: 20px; border-radius: 50%; background: rgba(15,118,110,0.1); border: 1px solid rgba(15,118,110,0.35); color: var(--primary-text); font-size: 12px; font-weight: 700; display: flex; align-items: center; justify-content: center; flex-shrink: 0; }
.next-text { font-size: 13px; color: var(--muted); padding-top: 2px; }
</style>
