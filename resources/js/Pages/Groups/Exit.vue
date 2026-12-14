<template>
  <AppLayout>
    <div class="screen">
      <div class="hdr">
        <div class="back" @click="router.visit(`/groups/${group_id}`)">← {{ group_name }}</div>
        <div class="title">Exit Your Investment</div>
      </div>
      <div v-if="$page.props.flash?.status" class="flash">{{ $page.props.flash.status }}</div>

      <div class="my-stake">Your current stake: <strong>{{ my_stake_pct }}%</strong></div>

      <template v-if="!both_resolved">
        <div class="warn-box">
          This group hasn't resolved both the questions that govern exit yet — there's no
          agreed channel or price to run an exit against. Requesting to exit now routes your
          stake into <strong>Restructure Your Asset</strong> instead, to find new co-owners
          directly.
        </div>
      </template>
      <template v-else>
        <div class="terms-box">
          <div class="term-row"><span>DB6 Exit Channel resolved:</span> <strong>({{ channel_resolved }})</strong></div>
          <div class="term-row"><span>DB3 resolved:</span> <strong>({{ db3_resolved }})</strong></div>
          <div class="term-row"><span>Channel:</span> {{ terms.channel_label }}</div>
          <div class="price-split">
            <div class="price-col">
              <div class="price-label">Buyer always pays</div>
              <div class="price-val">{{ my_agreed_value_inr !== null ? '₹' + fmt(my_agreed_value_inr) : '—' }}</div>
              <div class="price-note">the full agreed value — never more, never less</div>
            </div>
            <div class="price-col">
              <div class="price-label">You would net</div>
              <div class="price-val" :class="{ penalty: my_seller_net_inr !== null && my_agreed_value_inr !== null && my_seller_net_inr < my_agreed_value_inr }">
                {{ my_seller_net_inr !== null ? '₹' + fmt(my_seller_net_inr) : (my_agreed_value_inr !== null ? '₹' + fmt(my_agreed_value_inr) : '—') }}
              </div>
              <div class="price-note">{{ terms.seller_net_label }}</div>
            </div>
          </div>
          <div v-if="my_agreed_value_inr === null" class="price-note" style="margin-top:8px;">
            No agreed property value is on file for this group yet, so an exact rupee figure can't be shown — the terms above still apply once one is.
          </div>
        </div>
      </template>

      <template v-if="!is_admin">
        <div v-if="my_open_exit" class="status-box">
          Your exit request is <strong>{{ my_open_exit.status.replaceAll('_', ' ') }}</strong>.
          <span v-if="my_open_exit.status === 'open_for_claim'">
            Waiting for a group member to claim it.
            <span v-if="my_open_exit.days_left !== null"> Claim window: <strong>{{ my_open_exit.days_left }} day{{ my_open_exit.days_left === 1 ? '' : 's' }} left</strong> — if nobody claims by then, it's distributed proportionately among the other active members automatically.</span>
          </span>

          <!-- Outside/Platform buyer relisting -- owner's own build spec: admin approval
               required before the vacated stake is offered to a non-group-member investor. -->
          <template v-if="my_open_exit.status === 'open_for_claim'">
            <div v-if="!my_open_exit.relisting_status" class="relist-row">
              <button class="btn-outline" @click="requestRelisting">Request an Outside Buyer (needs admin approval) →</button>
            </div>
            <div v-else-if="my_open_exit.relisting_status === 'requested'" class="relist-note">
              Admin has been asked to approve offering this to an outside buyer — awaiting decision.
            </div>
            <div v-else-if="my_open_exit.relisting_status === 'approved'" class="relist-note">
              Approved for outside listing. A new investor has until <strong>{{ fmtDate(my_open_exit.fixed_terms_deadline_at) }}</strong>
              to accept the group's existing terms as fixed — after that it opens to a normal vote.
            </div>
            <div v-else-if="my_open_exit.relisting_status === 'rejected'" class="relist-note">
              Admin declined the outside-buyer relisting — this exit stays open to internal claim/distribution only.
            </div>
          </template>
        </div>
        <button v-else class="btn-main" @click="requestExit">Request to Exit My {{ my_stake_pct }}% →</button>
      </template>

      <template v-if="!is_admin">
        <div class="section-label" v-if="claimable_exits.length">OTHER MEMBERS' OPEN EXITS — CLAIM ONE</div>
        <div v-for="e in claimable_exits" :key="e.id" class="row">
          <div class="row-top">
            <div class="name">{{ e.exiting_label }}'s exit</div>
            <div class="pct">{{ e.stake_pct }}%</div>
          </div>
          <div class="sub">{{ e.channel_label }}</div>
          <div class="sub" v-if="e.buyer_pays_inr !== null">
            You'd pay: <strong>₹{{ fmt(e.buyer_pays_inr) }}</strong> · {{ e.exiting_label }} nets ₹{{ fmt(e.seller_net_inr ?? e.buyer_pays_inr) }}
          </div>
          <div class="sub" v-if="e.days_left !== null">{{ e.days_left }} day{{ e.days_left === 1 ? '' : 's' }} left to claim</div>
          <button class="btn-outline" @click="claim(e.id)">Claim This Stake →</button>
        </div>
      </template>

      <template v-else>
        <div class="section-label" v-if="claimable_exits.length">UNCLAIMED EXITS — ADMIN ACTION</div>
        <div v-for="e in claimable_exits" :key="'admin-' + e.id" class="row">
          <div class="row-top"><div class="name">{{ e.exiting_label }}</div><div class="pct">{{ e.stake_pct }}%</div></div>
          <div class="sub">{{ e.channel_label }}</div>
          <div class="sub" v-if="e.days_left !== null">Auto-distributes in {{ e.days_left }} day{{ e.days_left === 1 ? '' : 's' }} if unclaimed — you may trigger it sooner below.</div>
          <button class="btn-outline" @click="distribute(e.id)">Distribute Proportionately Now →</button>
        </div>
      </template>

      <!-- Minutes of Sale -- terms determined, awaiting required signatures (or already
           completed). Shown to every member/admin in the group, since anyone may be a party
           to it (buyer and/or penalty recipient), not just the exiting member themselves. -->
      <div class="section-label" v-if="pending_exits.length">MINUTES OF SALE</div>
      <div v-for="e in pending_exits" :key="'doc-' + e.id" class="doc-card">
        <div class="doc-head">
          <div class="name">{{ e.exiting_label }}'s exit — {{ e.stake_pct }}%</div>
          <div :class="['doc-status', e.status]">{{ e.status === 'completed' ? 'Completed' : 'Pending signatures' }}</div>
        </div>
        <div class="sub">{{ e.channel_label }}</div>

        <div class="breakdown-title">BUYER BREAKDOWN</div>
        <div v-for="b in e.buyer_breakdown" :key="b.member_id" class="kv-row">
          <span>{{ b.label }} — {{ b.portion_of_vacated_stake_pct }}%</span>
          <span>{{ b.amount_owed_inr !== null ? '₹' + fmt(b.amount_owed_inr) : '—' }}</span>
        </div>

        <template v-if="e.penalty_breakdown.length">
          <div class="breakdown-title">PENALTY BREAKDOWN (owed by {{ e.exiting_label }})</div>
          <div v-for="p in e.penalty_breakdown" :key="p.member_id" class="kv-row">
            <span>{{ p.label }}</span>
            <span>{{ p.penalty_share_inr !== null ? '₹' + fmt(p.penalty_share_inr) : '—' }}</span>
          </div>
        </template>

        <div class="my-part" v-if="e.am_i_exiting || e.my_buyer_obligation_inr !== null || e.my_penalty_receipt_inr !== null">
          <div class="my-part-title">YOUR PART</div>
          <div v-if="e.am_i_exiting">You are exiting this stake.</div>
          <div v-if="e.my_buyer_obligation_inr !== null">You pay ₹{{ fmt(e.my_buyer_obligation_inr) }} for your portion.</div>
          <div v-if="e.my_penalty_receipt_inr !== null">You receive ₹{{ fmt(e.my_penalty_receipt_inr) }} in penalty.</div>
        </div>

        <div class="sign-block" v-if="e.status !== 'completed' && e.am_i_required_signer">
          <div v-if="e.have_i_signed" class="already-signed">✓ You have signed. Waiting on {{ e.required_signer_count - e.signed_count }} more signer{{ e.required_signer_count - e.signed_count === 1 ? '' : 's' }}.</div>
          <template v-else>
            <input v-model="signName[e.id]" type="text" placeholder="Type your full legal name" class="text-input" />
            <label class="agree-row"><input type="checkbox" v-model="signAgree[e.id]" /> I agree to the terms recorded in this document.</label>
            <button class="btn-main" :disabled="signing === e.id || !signAgree[e.id] || !signName[e.id]" @click="sign(e.id)">
              {{ signing === e.id ? 'Signing...' : 'Sign the Minutes of Sale' }}
            </button>
          </template>
        </div>
        <div class="sign-progress" v-else-if="e.status !== 'completed'">{{ e.signed_count }} of {{ e.required_signer_count }} required signatures so far.</div>

        <div v-if="e.signatures.length" class="sig-list">
          <div class="sig-list-title">SIGNED SO FAR ({{ e.signatures.length }})</div>
          <div v-for="(s, i) in e.signatures" :key="i" class="sig-list-row">{{ s.signed_name }}</div>
        </div>

        <a v-if="e.pdf_url" :href="e.pdf_url" target="_blank" class="btn-outline">Download Minutes of Sale PDF</a>
      </div>
    </div>
  </AppLayout>
</template>

<script setup>
import { reactive, ref } from 'vue'
import { router } from '@inertiajs/vue3'
import AppLayout from '@/Layouts/AppLayout.vue'

const props = defineProps({
  group_id: String,
  group_name: String,
  my_stake_pct: [String, Number],
  channel_resolved: String,
  db3_resolved: String,
  both_resolved: Boolean,
  terms: Object,
  my_agreed_value_inr: [String, Number],
  my_seller_net_inr: [String, Number],
  my_open_exit: Object,
  claimable_exits: Array,
  pending_exits: { type: Array, default: () => [] },
  is_admin: Boolean,
})

function fmt(n) {
  return Number(n).toLocaleString('en-IN', { maximumFractionDigits: 2 })
}
function fmtDate(d) {
  return d ? new Date(d).toLocaleDateString('en-IN', { day: '2-digit', month: 'short', year: 'numeric' }) : '—'
}

function requestExit() {
  router.post(`/groups/${props.group_id}/exit`)
}
function requestRelisting() {
  router.post(`/groups/${props.group_id}/exit/${props.my_open_exit.id}/request-relisting`)
}
function claim(exitId) {
  router.post(`/groups/${props.group_id}/exit/${exitId}/claim`)
}
function distribute(exitId) {
  router.post(`/groups/${props.group_id}/exit/${exitId}/distribute`)
}

const signName = reactive({})
const signAgree = reactive({})
const signing = ref(null)
function sign(exitId) {
  signing.value = exitId
  router.post(`/groups/${props.group_id}/exit/${exitId}/sign`, {
    signed_name: signName[exitId], agreed: signAgree[exitId],
  }, { onFinish: () => { signing.value = null } })
}
</script>

<style scoped>
.screen { padding: 16px 20px 80px; }
.hdr { display: flex; align-items: center; gap: 10px; margin-bottom: 10px; }
.back { font-size: 13px; color: var(--subtle); cursor: pointer; }
.back:hover { color: var(--primary-text); }
.title { font-size: 16px; font-weight: 700; color: var(--text); flex: 1; }
.flash { background: rgba(15,118,110,0.1); color: var(--primary-text); padding: 10px 14px; border-radius: 8px; margin-bottom: 16px; font-size: 14px; }
.my-stake { font-size: 14px; color: var(--text-2); margin-bottom: 14px; }
.my-stake strong { color: var(--primary-text); }
.warn-box { background: rgba(180,83,9,0.08); border: 1px solid rgba(180,83,9,0.35); border-radius: 10px; padding: 12px 14px; font-size: 13px; color: var(--warning); line-height: 1.6; margin-bottom: 16px; }
.terms-box { background: var(--surface); border: 1px solid var(--border); border-radius: 12px; padding: 14px; margin-bottom: 16px; }
.term-row { font-size: 13px; color: var(--text-2); margin-bottom: 6px; line-height: 1.5; }
.term-row span { color: var(--muted); }
.term-row strong { color: var(--primary-text); }
.price-split { display: flex; gap: 10px; margin-top: 12px; }
.price-col { flex: 1; background: var(--bg); border: 1px solid var(--border); border-radius: 10px; padding: 10px 12px; }
.price-label { font-size: 12px; color: var(--muted); text-transform: uppercase; letter-spacing: .05em; margin-bottom: 4px; }
.price-val { font-size: 17px; font-weight: 700; color: var(--primary-text); }
.price-val.penalty { color: var(--warning); }
.price-note { font-size: 12px; color: var(--muted); margin-top: 4px; line-height: 1.5; }
.status-box { background: var(--surface); border: 1px solid var(--border); border-radius: 10px; padding: 12px 14px; font-size: 13px; color: var(--text-2); margin-bottom: 16px; }
.relist-row { margin-top: 10px; }
.relist-note { margin-top: 10px; font-size: 13px; color: var(--muted); line-height: 1.6; }
.relist-note strong { color: var(--primary-text); }
.btn-main { width: 100%; background: var(--primary); color: #fff; border: none; border-radius: 10px; padding: 14px; font-size: 15px; font-weight: 700; cursor: pointer; margin-bottom: 16px; }
.section-label { font-size: 12px; font-weight: 700; color: var(--subtle); letter-spacing: .1em; margin: 18px 0 10px; }
.row { background: var(--surface); border: 1px solid var(--border); border-radius: 12px; padding: 14px; margin-bottom: 10px; }
.row-top { display: flex; justify-content: space-between; align-items: baseline; }
.name { font-size: 14px; font-weight: 700; color: var(--text); }
.pct { font-size: 15px; font-weight: 700; color: var(--primary-text); }
.sub { font-size: 13px; color: var(--muted); margin-top: 4px; }
.btn-outline { margin-top: 10px; width: 100%; background: transparent; border: 1px solid var(--primary); color: var(--primary-text); border-radius: 8px; padding: 9px; font-size: 13px; font-weight: 700; cursor: pointer; text-align: center; text-decoration: none; display: block; }
.doc-card { background: var(--surface); border: 1px solid var(--border); border-radius: 12px; padding: 14px; margin-bottom: 14px; }
.doc-head { display: flex; justify-content: space-between; align-items: baseline; gap: 10px; margin-bottom: 4px; }
.doc-status { font-size: 13px; font-weight: 700; }
.doc-status.completed { color: var(--primary-text); }
.doc-status.pending_signatures { color: var(--warning); }
.breakdown-title { font-size: 12px; font-weight: 700; color: var(--subtle); letter-spacing: .08em; margin: 12px 0 6px; }
.kv-row { display: flex; justify-content: space-between; font-size: 13px; color: var(--text-2); padding: 5px 0; border-bottom: 1px solid var(--border); }
.kv-row:last-child { border-bottom: none; }
.my-part { background: rgba(15,118,110,0.06); border: 1px solid rgba(15,118,110,0.35); border-radius: 8px; padding: 10px 12px; margin-top: 12px; font-size: 13px; color: var(--text-2); line-height: 1.6; }
.my-part-title { font-size: 12px; font-weight: 700; color: var(--primary-text); letter-spacing: .08em; margin-bottom: 6px; }
.sign-block { margin-top: 12px; border-top: 1px solid var(--border); padding-top: 10px; }
.sign-progress { margin-top: 12px; border-top: 1px solid var(--border); padding-top: 10px; font-size: 13px; color: var(--muted); }
.already-signed { font-size: 13px; color: var(--primary-text); }
.text-input { width: 100%; background: var(--bg); border: 1px solid var(--border); border-radius: 8px; color: var(--text); padding: 10px; font-size: 14px; box-sizing: border-box; margin-bottom: 6px; }
.agree-row { display: flex; align-items: center; gap: 8px; font-size: 13px; color: var(--text-2); margin: 6px 0 10px; }
.sig-list { margin-top: 12px; border-top: 1px solid var(--border); padding-top: 10px; }
.sig-list-title { font-size: 12px; font-weight: 700; color: var(--subtle); letter-spacing: .1em; margin-bottom: 6px; }
.sig-list-row { font-size: 13px; color: var(--text-2); padding: 3px 0; }
</style>
