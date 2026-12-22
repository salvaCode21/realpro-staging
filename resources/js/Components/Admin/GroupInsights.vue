<template>
  <div class="gi">
    <!-- Intro -->
    <div class="gi-head">
      <div>
        <div class="gi-title">Group insights</div>
        <div class="gi-sub">How closely each member sits to the anchor answer, and where every DB / MH / MI question stands. Computed live from current votes.</div>
      </div>
      <span class="gi-badge"><i class="bi bi-eye-slash"></i> Admin view only</span>
    </div>

    <!-- KPIs -->
    <div class="kpis">
      <div class="kpi">
        <div class="ring" :style="ringStyle(avgAlignment)"><span>{{ avgAlignment === null ? '—' : Math.round(avgAlignment) + '%' }}</span></div>
        <div><div class="kpi-lbl">Avg alignment</div><div class="kpi-sub">Weighted by stake</div></div>
      </div>
      <div class="kpi" :class="{ warn: alerts.length }" @click="onlyAlerts = !!alerts.length; scrollTo('gi-members')">
        <div class="kpi-val">{{ alerts.length }}<small>/{{ buyerProfile.length }}</small></div>
        <div><div class="kpi-lbl">Members at risk</div><div class="kpi-sub">Below 40% alignment</div></div>
      </div>
      <div class="kpi" @click="statusFilter = 'RESOLVED'; scrollTo('gi-questions')">
        <div class="kpi-val ok">{{ count('RESOLVED') }}<small>/{{ consensus.length }}</small></div>
        <div><div class="kpi-lbl">Questions resolved</div><div class="kpi-sub">{{ dbResolved }}/{{ dbTotal }} deal-breakers</div></div>
      </div>
      <div class="kpi" :class="{ bad: count('DEAL-BLOCKED') }" @click="statusFilter = 'DEAL-BLOCKED'; scrollTo('gi-questions')">
        <div class="kpi-val">{{ count('DEAL-BLOCKED') }}</div>
        <div><div class="kpi-lbl">Deal-blocked</div><div class="kpi-sub">Need a DB-block notice</div></div>
      </div>
      <div class="kpi" :class="{ warn: awaiting }" @click="statusFilter = 'AWAITING'; scrollTo('gi-questions')">
        <div class="kpi-val">{{ awaiting }}</div>
        <div><div class="kpi-lbl">Awaiting votes</div><div class="kpi-sub">Questions with missing votes</div></div>
      </div>
    </div>

    <!-- Members -->
    <div id="gi-members" class="sec">
      <div class="sec-head">
        <div class="sec-title">Members <span class="muted">· alignment with the anchor answer</span></div>
        <div class="tools">
          <label class="chk"><input v-model="onlyAlerts" type="checkbox" /> Only at risk</label>
          <select v-model="memberSort" class="sel">
            <option value="low">Lowest alignment first</option>
            <option value="high">Highest alignment first</option>
            <option value="stake">Largest stake first</option>
            <option value="label">Member number</option>
          </select>
        </div>
      </div>
      <div v-if="!memberRows.length" class="empty">{{ onlyAlerts ? 'No members below 40% alignment.' : 'No active members.' }}</div>
      <div v-for="m in memberRows" :key="m.member_id" :class="['mrow', { open: openMember === m.member_id, risk: m.divergence_alert }]">
        <div class="mrow-main" @click="openMember = openMember === m.member_id ? null : m.member_id">
          <div class="av" :class="{ risk: m.divergence_alert }">{{ m.label }}</div>
          <div class="who">
            <div class="who-name">{{ nameOf(m.member_id) || m.label }}</div>
            <div class="who-sub">{{ fmtPct(m.stake_pct) }} stake · voted {{ m.questions_voted }}/{{ questions.length }}</div>
          </div>
          <div class="align">
            <div class="align-top">
              <span :class="['align-val', tone(m.alignment_pct)]">{{ m.alignment_pct === null ? 'No votes' : m.alignment_pct + '%' }}</span>
              <span class="muted small">{{ m.questions_at_anchor }} of {{ m.questions_voted }} at anchor</span>
            </div>
            <div class="bar">
              <span :class="tone(m.alignment_pct)" :style="{ width: (m.alignment_pct || 0) + '%' }"></span>
              <i class="mark" style="left: 40%" title="40% alert line"></i>
            </div>
          </div>
          <div class="baskets">
            <span v-for="b in BASKETS" :key="b" class="bk" :title="`${b}: ${basketStat(m.member_id, b).anchor} of ${basketStat(m.member_id, b).voted} voted at anchor (${basketStat(m.member_id, b).total} questions)`">
              <b>{{ b }}</b> {{ basketStat(m.member_id, b).anchor }}/{{ basketStat(m.member_id, b).voted }}
            </span>
          </div>
          <span v-if="m.divergence_alert" class="alert-pill"><i class="bi bi-exclamation-triangle"></i> At risk</span>
          <i :class="['bi', openMember === m.member_id ? 'bi-chevron-up' : 'bi-chevron-down', 'chev']"></i>
        </div>
        <div v-if="openMember === m.member_id" class="mrow-detail">
          <div v-if="m.divergence_alert" class="hint warn"><i class="bi bi-lightbulb"></i> Review compatibility with this member — consider a KR message, stake rebalancing or pool expansion.</div>
          <div v-for="b in BASKETS" :key="b" class="qgrid-wrap">
            <div class="qgrid-title">{{ BASKET_NAMES[b] }}</div>
            <div class="qgrid">
              <div v-for="q in questionsIn(b)" :key="q.id" :class="['qcell', cellTone(cell(m.member_id, q.id))]"
                :title="cellTitle(m, q)">
                <div class="qc-code">{{ q.code }}</div>
                <div class="qc-ans">{{ cell(m.member_id, q.id) ? cell(m.member_id, q.id).code : '—' }}</div>
              </div>
              <div v-if="!questionsIn(b).length" class="muted small">No questions</div>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Alignment map -->
    <div class="sec">
      <div class="sec-head">
        <div class="sec-title">Alignment map <span class="muted">· every member's current answer on every question</span></div>
        <div class="legend">
          <span><i class="sw anchor"></i> At anchor</span>
          <span><i class="sw pos"></i> Positive deviance</span>
          <span><i class="sw neg"></i> Negative deviance</span>
          <span><i class="sw ind"></i> Undecided</span>
          <span><i class="sw none"></i> No vote</span>
        </div>
      </div>
      <div v-if="!questions.length || !buyerProfile.length" class="empty">Nothing to map yet.</div>
      <div v-else class="hm-wrap">
        <table class="hm" @mouseleave="hover = { m: null, q: null }">
          <thead>
            <tr>
              <th class="hm-corner"></th>
              <th v-for="b in BASKETS.filter((x) => questionsIn(x).length)" :key="b" :colspan="questionsIn(b).length" class="hm-basket">{{ BASKET_NAMES[b] }}</th>
            </tr>
            <tr>
              <th class="hm-corner">Member</th>
              <th v-for="q in orderedQuestions" :key="q.id" :class="['hm-q', { hl: hover.q === q.id }]" :title="q.label" @click="focusQuestion(q.id)">{{ q.code }}</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="m in buyerProfile" :key="m.member_id">
              <th :class="['hm-m', { hl: hover.m === m.member_id }]">{{ m.label }} <span class="muted">{{ fmtPct(m.stake_pct) }}</span></th>
              <td v-for="q in orderedQuestions" :key="q.id" :class="['hm-c', cellTone(cell(m.member_id, q.id)), { hl: hover.m === m.member_id || hover.q === q.id, sel: picked && picked.m === m.member_id && picked.q === q.id }]"
                @mouseenter="hover = { m: m.member_id, q: q.id }" @click="picked = { m: m.member_id, q: q.id }">
                {{ cell(m.member_id, q.id)?.code || '' }}
              </td>
            </tr>
          </tbody>
        </table>
      </div>
      <div v-if="pickedInfo" class="picked">
        <b>{{ pickedInfo.member }}</b> on <b>{{ pickedInfo.q.code }}</b> ({{ pickedInfo.q.label }}):
        <span v-if="pickedInfo.c">option <b>{{ pickedInfo.c.code }}</b> — {{ pickedInfo.c.name }}<span v-if="pickedInfo.c.anchor"> · the anchor answer</span><span v-else-if="pickedInfo.c.deviance !== null"> · deviance {{ pickedInfo.c.deviance > 0 ? '+' : '' }}{{ pickedInfo.c.deviance }}</span> · round {{ pickedInfo.c.round }}</span>
        <span v-else>has not voted yet.</span>
        <button class="link" @click="focusQuestion(pickedInfo.q.id)">Open question</button>
      </div>
    </div>

    <!-- Questions -->
    <div id="gi-questions" class="sec">
      <div class="sec-head">
        <div class="sec-title">Questions <span class="muted">· consensus and next action</span></div>
      </div>
      <div class="filters">
        <div class="seg">
          <button v-for="b in ['ALL', ...BASKETS]" :key="b" :class="{ on: basketFilter === b }" @click="basketFilter = b">
            {{ b === 'ALL' ? 'All' : b }} <small>{{ b === 'ALL' ? consensus.length : consensus.filter((c) => c.basket === b).length }}</small>
          </button>
        </div>
        <div class="chips">
          <button v-for="s in STATUS_LIST" :key="s.key" :class="['chip', s.cls, { on: statusFilter === s.key }]" @click="statusFilter = statusFilter === s.key ? null : s.key">
            {{ s.label }} <b>{{ s.key === 'AWAITING' ? awaiting : count(s.key) }}</b>
          </button>
        </div>
      </div>
      <div v-if="!questionCards.length" class="empty">No questions match these filters. <button class="link" @click="basketFilter = 'ALL'; statusFilter = null">Clear filters</button></div>
      <div class="qcards">
        <div v-for="c in questionCards" :id="'giq-' + c.question_id" :key="c.code" :class="['qcard', { focus: focused === c.question_id }]">
          <div class="qc-top">
            <span class="code">{{ c.code }}</span>
            <span class="qc-label">{{ c.label }}</span>
            <span :class="['status', statusCls(c.status)]">{{ statusText(c.status) }}<span v-if="c.kr_level"> · {{ c.kr_level }}</span></span>
          </div>

          <div class="meter">
            <div class="meter-top">
              <span>Anchor support <b>{{ c.anchor_pct }}%</b></span>
              <span class="muted">needs {{ +c.threshold }}%</span>
            </div>
            <div class="bar tall">
              <span :class="c.anchor_pct >= +c.threshold ? 'ok' : 'mid'" :style="{ width: Math.min(c.anchor_pct, 100) + '%' }"></span>
              <i class="mark thr" :style="{ left: Math.min(+c.threshold, 100) + '%' }" :title="`Threshold ${+c.threshold}%`"></i>
            </div>
          </div>

          <div v-if="c.options && c.options.length" class="stack" :title="'Stake by option'">
            <span v-for="o in c.options.filter((x) => x.pct > 0)" :key="o.code" :class="['seg-o', optTone(o)]" :style="{ width: o.pct + '%' }" :title="`${o.code} — ${o.name}: ${o.pct}% of stake`">
              <em v-if="o.pct >= 12">{{ o.code }}</em>
            </span>
          </div>
          <div class="votes-line muted small">{{ c.voted_count }}/{{ c.member_total }} voted<span v-if="c.majority_pct !== null && c.majority_pct !== undefined"> · top option {{ c.majority_pct }}% of stake</span></div>

          <div v-if="c.blockers && c.blockers.length" class="people">
            <span class="ppl-lbl">Off anchor</span>
            <span v-for="b in c.blockers" :key="b.label" :class="['pp', b.deviance > 0 ? 'pos' : b.deviance < 0 ? 'neg' : 'ind']" :title="`Deviance ${b.deviance ?? '—'}`">{{ b.label }} · {{ fmtPct(b.stake_pct) }}</span>
          </div>
          <div v-if="c.non_respondents && c.non_respondents.length" class="people">
            <span class="ppl-lbl">Not voted</span>
            <span v-for="l in c.non_respondents" :key="l" class="pp none">{{ l }}</span>
          </div>

          <div :class="['action', statusCls(c.status)]"><i class="bi bi-arrow-right-circle"></i> {{ c.action }}</div>

          <button class="more" @click="openQ[c.code] = !openQ[c.code]">{{ openQ[c.code] ? 'Hide details' : 'Show details' }} <i :class="['bi', openQ[c.code] ? 'bi-chevron-up' : 'bi-chevron-down']"></i></button>
          <div v-if="openQ[c.code]" class="qdetail">
            <p v-if="c.question_text" class="qtext">{{ c.question_text }}</p>
            <table class="otbl">
              <thead><tr><th>Option</th><th class="r">Stake</th><th class="r">Deviance</th></tr></thead>
              <tbody>
                <tr v-for="o in c.options" :key="o.code" :class="{ anchor: o.is_anchor }">
                  <td><b>{{ o.code }}</b> {{ o.name }} <span v-if="o.is_anchor" class="tag">anchor</span></td>
                  <td class="r">{{ o.pct }}%</td>
                  <td class="r">{{ o.deviance ?? '—' }}</td>
                </tr>
              </tbody>
            </table>
            <div class="muted small">Pivot: {{ c.pivot_type }} — {{ c.pivot_basis }}<span v-if="c.pos_dev_pct || c.neg_dev_pct"> · positive deviance {{ c.pos_dev_pct }}% · negative {{ c.neg_dev_pct }}%</span></div>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
// 22 Dec 2026 -- interactive replacement for the admin group page's Dashboard tab header
// sections (Buyer Profile + Consensus Dashboard): KPIs, sortable/expandable member rows, a
// member x question alignment heatmap, and filterable question cards with stake breakdowns.
import { computed, nextTick, reactive, ref } from 'vue'

const props = defineProps({
  buyerProfile: { type: Array, default: () => [] },
  consensus: { type: Array, default: () => [] },
  alignmentMap: { type: Object, default: () => ({ questions: [], cells: {} }) },
  members: { type: Array, default: () => [] },
})

const BASKETS = ['DB', 'MH', 'MI']
const BASKET_NAMES = { DB: 'Deal-breakers (DB)', MH: 'Must-haves (MH)', MI: 'Minor items (MI)' }
const STATUS_LIST = [
  { key: 'RESOLVED', label: 'Resolved', cls: 'ok' },
  { key: 'KR ACTIVE', label: 'KR active', cls: 'info' },
  { key: 'DIVERGENT', label: 'Divergent', cls: 'warn' },
  { key: 'DEAL-BLOCKED', label: 'Deal-blocked', cls: 'bad' },
  { key: 'INDETERMINATE', label: 'Undecided', cls: 'ind' },
  { key: 'AWAITING', label: 'Awaiting votes', cls: 'none' },
]

const questions = computed(() => props.alignmentMap?.questions || [])
const orderedQuestions = computed(() => BASKETS.flatMap((b) => questionsIn(b)))
const questionsIn = (b) => questions.value.filter((q) => q.basket === b)
const cell = (mid, qid) => props.alignmentMap?.cells?.[mid]?.[qid] || null
const nameOf = (mid) => props.members.find((m) => m.id === mid)?.user_name

function basketStat(mid, b) {
  const qs = questionsIn(b)
  let voted = 0, anchor = 0
  for (const q of qs) { const c = cell(mid, q.id); if (c) { voted++; if (c.anchor) anchor++ } }
  return { total: qs.length, voted, anchor }
}

const alerts = computed(() => props.buyerProfile.filter((m) => m.divergence_alert))
const avgAlignment = computed(() => {
  const voted = props.buyerProfile.filter((m) => m.alignment_pct !== null)
  const w = voted.reduce((s, m) => s + +m.stake_pct, 0)
  if (!voted.length) return null
  return w ? voted.reduce((s, m) => s + m.alignment_pct * +m.stake_pct, 0) / w : voted.reduce((s, m) => s + m.alignment_pct, 0) / voted.length
})
const count = (st) => props.consensus.filter((c) => c.status === st).length
const awaiting = computed(() => props.consensus.filter((c) => c.non_respondents?.length).length)
const dbTotal = computed(() => props.consensus.filter((c) => c.basket === 'DB').length)
const dbResolved = computed(() => props.consensus.filter((c) => c.basket === 'DB' && c.status === 'RESOLVED').length)

// Members
const onlyAlerts = ref(false)
const memberSort = ref('low')
const openMember = ref(null)
const memberRows = computed(() => {
  const rows = props.buyerProfile.filter((m) => !onlyAlerts.value || m.divergence_alert)
  const a = (m) => (m.alignment_pct === null ? -1 : m.alignment_pct)
  const num = (l) => parseInt(String(l).replace(/\D/g, '')) || 0
  const by = { low: (x, y) => a(x) - a(y), high: (x, y) => a(y) - a(x), stake: (x, y) => y.stake_pct - x.stake_pct, label: (x, y) => num(x.label) - num(y.label) }[memberSort.value]
  return [...rows].sort(by)
})

// Heatmap
const hover = ref({ m: null, q: null })
const picked = ref(null)
const pickedInfo = computed(() => {
  if (!picked.value) return null
  const m = props.buyerProfile.find((x) => x.member_id === picked.value.m)
  const q = questions.value.find((x) => x.id === picked.value.q)
  if (!m || !q) return null
  return { member: `${m.label}${nameOf(m.member_id) ? ' (' + nameOf(m.member_id) + ')' : ''}`, q, c: cell(m.member_id, q.id) }
})

// Questions
const basketFilter = ref('ALL')
const statusFilter = ref(null)
const openQ = reactive({})
const focused = ref(null)
const questionCards = computed(() => props.consensus.filter((c) =>
  (basketFilter.value === 'ALL' || c.basket === basketFilter.value) &&
  (!statusFilter.value || (statusFilter.value === 'AWAITING' ? c.non_respondents?.length : c.status === statusFilter.value))))

async function focusQuestion(qid) {
  const c = props.consensus.find((x) => x.question_id === qid)
  if (!c) return
  basketFilter.value = 'ALL'; statusFilter.value = null; openQ[c.code] = true; focused.value = qid
  await nextTick()
  document.getElementById('giq-' + qid)?.scrollIntoView({ behavior: 'smooth', block: 'center' })
  setTimeout(() => { if (focused.value === qid) focused.value = null }, 2000)
}
async function scrollTo(id) { await nextTick(); document.getElementById(id)?.scrollIntoView({ behavior: 'smooth', block: 'start' }) }

// Display helpers
const fmtPct = (n) => { const v = +n; return (Number.isInteger(v) ? v : v.toFixed(1)) + '%' }
const tone = (p) => (p === null ? 'none' : p >= 70 ? 'ok' : p >= 40 ? 'mid' : 'bad')
function ringStyle(p) {
  const v = p === null ? 0 : Math.round(p)
  const c = p === null ? '#cbd5e1' : p >= 70 ? '#0f766e' : p >= 40 ? '#d97706' : '#dc2626'
  return { background: `conic-gradient(${c} ${v * 3.6}deg, var(--surface-2) 0)` }
}
function cellTone(c) {
  if (!c) return 'none'
  if (c.indeterminate) return 'ind'
  if (c.anchor) return 'anchor'
  return (c.deviance || 0) > 0 ? 'pos' : (c.deviance || 0) < 0 ? 'neg' : 'ind'
}
function cellTitle(m, q) {
  const c = cell(m.member_id, q.id)
  return `${q.code} — ${q.label}\n` + (c ? `Answer ${c.code}: ${c.name}${c.anchor ? ' (anchor)' : ''}` : 'No vote yet')
}
const optTone = (o) => (o.is_anchor ? 'anchor' : (o.deviance || 0) > 0 ? 'pos' : (o.deviance || 0) < 0 ? 'neg' : 'ind')
const statusCls = (s) => ({ RESOLVED: 'ok', 'KR ACTIVE': 'info', DIVERGENT: 'warn', 'DEAL-BLOCKED': 'bad', INDETERMINATE: 'ind' }[s] || 'none')
const statusText = (s) => ({ RESOLVED: 'Resolved', 'KR ACTIVE': 'KR active', DIVERGENT: 'Divergent', 'DEAL-BLOCKED': 'Deal-blocked', INDETERMINATE: 'Undecided' }[s] || s)
</script>

<style scoped>
.gi { display: flex; flex-direction: column; gap: 18px; }
.gi-head { display: flex; justify-content: space-between; gap: 12px; align-items: flex-start; background: var(--surface); border: 1px solid var(--border); border-radius: 12px; padding: 14px 16px; }
.gi-title { font-size: 17px; font-weight: 700; color: var(--text); }
.gi-sub { font-size: 13px; color: var(--text-2); margin-top: 2px; }
.gi-badge { font-size: 11px; font-weight: 700; color: var(--primary-text); background: rgba(15,118,110,.08); border: 1px solid rgba(15,118,110,.25); border-radius: 999px; padding: 4px 10px; white-space: nowrap; }
.muted { color: var(--muted); font-weight: 400; }
.small { font-size: 12px; }
.empty { background: var(--surface); border: 1px dashed var(--border); border-radius: 10px; padding: 16px; text-align: center; color: var(--text-2); font-size: 13px; }
.link { background: none; border: 0; color: var(--primary-text); font: inherit; font-size: 12px; cursor: pointer; padding: 0 0 0 6px; font-weight: 600; }

.kpis { display: grid; grid-template-columns: repeat(5, minmax(0, 1fr)); gap: 10px; }
@media (max-width: 1100px) { .kpis { grid-template-columns: repeat(3, minmax(0, 1fr)); } }
.kpi { background: var(--surface); border: 1px solid var(--border); border-radius: 12px; padding: 12px 14px; display: flex; gap: 12px; align-items: center; cursor: pointer; transition: border-color .15s; }
.kpi:hover { border-color: var(--primary); }
.kpi.warn { border-color: #fcd34d; background: #fffbeb; }
.kpi.bad { border-color: #fca5a5; background: #fef2f2; }
.kpi-val { font-size: 24px; font-weight: 700; color: var(--text); min-width: 44px; letter-spacing: -.02em; }
.kpi-val small { font-size: 13px; color: var(--muted); }
.kpi-val.ok { color: #0f766e; }
.kpi-lbl { font-size: 13px; font-weight: 700; color: var(--text); }
.kpi-sub { font-size: 11px; color: var(--muted); }
.ring { width: 48px; height: 48px; border-radius: 50%; display: flex; align-items: center; justify-content: center; flex-shrink: 0; }
.ring span { width: 38px; height: 38px; border-radius: 50%; background: var(--surface); display: flex; align-items: center; justify-content: center; font-size: 12px; font-weight: 700; color: var(--text); }

.sec { background: var(--surface); border: 1px solid var(--border); border-radius: 12px; padding: 14px 16px; scroll-margin-top: 80px; }
.sec-head { display: flex; justify-content: space-between; align-items: center; gap: 10px; flex-wrap: wrap; margin-bottom: 12px; }
.sec-title { font-size: 15px; font-weight: 700; color: var(--text); }
.tools { display: flex; gap: 10px; align-items: center; }
.chk { font-size: 13px; color: var(--text-2); display: flex; gap: 6px; align-items: center; cursor: pointer; }
.sel { height: 34px; border: 1px solid var(--border); background: var(--surface); color: var(--text); border-radius: 8px; padding: 0 8px; font: inherit; font-size: 13px; }

.mrow { border: 1px solid var(--border); border-radius: 10px; margin-bottom: 8px; background: var(--surface); overflow: hidden; }
.mrow.risk { border-left: 3px solid #dc2626; }
.mrow.open { border-color: var(--primary); }
.mrow-main { display: grid; grid-template-columns: 40px minmax(140px, 1.1fr) minmax(180px, 1.6fr) auto auto 16px; gap: 14px; align-items: center; padding: 10px 12px; cursor: pointer; }
.mrow-main:hover { background: var(--bg); }
@media (max-width: 900px) { .mrow-main { grid-template-columns: 40px 1fr 16px; } .align, .baskets, .alert-pill { grid-column: 2 / 3; } }
.av { width: 40px; height: 40px; border-radius: 50%; background: rgba(15,118,110,.1); color: var(--primary-text); display: flex; align-items: center; justify-content: center; font-weight: 700; font-size: 13px; }
.av.risk { background: #fee2e2; color: #b91c1c; }
.who-name { font-weight: 700; color: var(--text); font-size: 14px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
.who-sub { font-size: 12px; color: var(--muted); }
.align-top { display: flex; justify-content: space-between; gap: 8px; align-items: baseline; margin-bottom: 4px; }
.align-val { font-weight: 700; font-size: 14px; }
.align-val.ok { color: #0f766e; } .align-val.mid { color: #b45309; } .align-val.bad { color: #b91c1c; } .align-val.none { color: var(--muted); }
.bar { position: relative; height: 7px; background: var(--surface-2); border-radius: 999px; }
.bar.tall { height: 10px; }
.bar > span { display: block; height: 100%; border-radius: 999px; }
.bar > span.ok { background: #0f766e; } .bar > span.mid { background: #d97706; } .bar > span.bad { background: #dc2626; } .bar > span.none { background: transparent; }
.mark { position: absolute; top: -3px; bottom: -3px; width: 2px; background: #94a3b8; border-radius: 2px; }
.mark.thr { background: #0b1f33; }
.baskets { display: flex; gap: 4px; }
.bk { font-size: 11px; background: var(--bg); border: 1px solid var(--border); border-radius: 6px; padding: 2px 6px; color: var(--text-2); white-space: nowrap; }
.bk b { color: var(--text); }
.alert-pill { font-size: 11px; font-weight: 700; color: #b91c1c; background: #fee2e2; border-radius: 999px; padding: 3px 9px; white-space: nowrap; }
.chev { color: var(--muted); }
.mrow-detail { border-top: 1px solid var(--border); padding: 12px; background: var(--bg); display: flex; flex-direction: column; gap: 10px; }
.hint { font-size: 12px; border-radius: 8px; padding: 7px 10px; }
.hint.warn { background: #fef3c7; color: #92400e; }
.qgrid-title { font-size: 11px; font-weight: 700; color: var(--muted); letter-spacing: .05em; margin-bottom: 5px; text-transform: uppercase; }
.qgrid { display: flex; flex-wrap: wrap; gap: 5px; }
.qcell { width: 54px; border-radius: 7px; padding: 4px 0; text-align: center; border: 1px solid transparent; cursor: default; }
.qc-code { font-size: 10px; font-weight: 700; opacity: .8; }
.qc-ans { font-size: 14px; font-weight: 700; }

/* shared answer tones */
.anchor { background: #ccfbf1; color: #115e59; }
.pos { background: #dcfce7; color: #166534; }
.neg { background: #fee2e2; color: #991b1b; }
.ind { background: #e2e8f0; color: #334155; }
.none { background: var(--surface); color: var(--muted); border-color: var(--border) !important; }

.legend { display: flex; gap: 12px; flex-wrap: wrap; font-size: 12px; color: var(--text-2); }
.legend span { display: inline-flex; gap: 5px; align-items: center; }
.sw { width: 12px; height: 12px; border-radius: 3px; display: inline-block; border: 1px solid transparent; }
.sw.anchor { background: #5eead4; } .sw.pos { background: #86efac; } .sw.neg { background: #fca5a5; } .sw.ind { background: #cbd5e1; } .sw.none { background: var(--surface); border-color: var(--border); }
.hm-wrap { overflow-x: auto; }
.hm { border-collapse: separate; border-spacing: 3px; font-size: 12px; }
.hm th { font-weight: 700; color: var(--text-2); }
.hm-corner { text-align: left; min-width: 90px; }
.hm-basket { font-size: 10px; letter-spacing: .05em; color: var(--muted); text-transform: uppercase; border-bottom: 2px solid var(--border); padding-bottom: 3px; }
.hm-q { min-width: 34px; cursor: pointer; padding: 3px 2px; border-radius: 4px; }
.hm-q:hover, .hm-q.hl { background: var(--surface-2); color: var(--text); }
.hm-m { text-align: left; white-space: nowrap; padding-right: 8px; border-radius: 4px; }
.hm-m.hl { background: var(--surface-2); }
.hm-c { width: 34px; height: 28px; text-align: center; font-weight: 700; border-radius: 5px; cursor: pointer; border: 1px solid transparent; transition: transform .08s; }
.hm-c.anchor { background: #5eead4; color: #134e4a; } .hm-c.pos { background: #86efac; color: #14532d; } .hm-c.neg { background: #fca5a5; color: #7f1d1d; } .hm-c.ind { background: #cbd5e1; color: #1e293b; }
.hm-c.hl { filter: brightness(.94); }
.hm-c:hover, .hm-c.sel { transform: scale(1.12); box-shadow: 0 0 0 2px #0b1f33; }
.picked { margin-top: 10px; font-size: 13px; color: var(--text); background: var(--bg); border: 1px solid var(--border); border-radius: 8px; padding: 8px 12px; }

.filters { display: flex; gap: 10px; flex-wrap: wrap; align-items: center; margin-bottom: 12px; }
.seg { display: flex; border: 1px solid var(--border); border-radius: 8px; overflow: hidden; }
.seg button { background: var(--surface); border: 0; padding: 6px 12px; font: inherit; font-size: 13px; font-weight: 600; color: var(--text-2); cursor: pointer; }
.seg button small { color: var(--muted); font-weight: 400; margin-left: 3px; }
.seg button.on { background: var(--primary); color: #fff; }
.seg button.on small { color: rgba(255,255,255,.8); }
.chips { display: flex; gap: 6px; flex-wrap: wrap; }
.chip { font: inherit; font-size: 12px; font-weight: 600; padding: 5px 10px; border-radius: 999px; border: 1px solid var(--border); background: var(--surface); color: var(--text-2); cursor: pointer; display: inline-flex; gap: 6px; align-items: center; }
.chip b { font-size: 11px; background: var(--surface-2); border-radius: 999px; padding: 0 6px; }
.chip.on.ok { background: #0f766e; color: #fff; border-color: #0f766e; }
.chip.on.info { background: #2563eb; color: #fff; border-color: #2563eb; }
.chip.on.warn { background: #d97706; color: #fff; border-color: #d97706; }
.chip.on.bad { background: #dc2626; color: #fff; border-color: #dc2626; }
.chip.on.ind { background: #475569; color: #fff; border-color: #475569; }
.chip.on.none { background: #0b1f33; color: #fff; border-color: #0b1f33; }
.chip.on b { background: rgba(255,255,255,.25); }

.qcards { display: grid; grid-template-columns: repeat(auto-fill, minmax(360px, 1fr)); gap: 10px; align-items: start; }
.qcard { border: 1px solid var(--border); border-radius: 12px; padding: 12px 14px; display: flex; flex-direction: column; gap: 9px; background: var(--surface); scroll-margin-top: 90px; transition: box-shadow .3s, border-color .3s; }
.qcard.focus { border-color: var(--primary); box-shadow: 0 0 0 3px rgba(15,118,110,.2); }
.qc-top { display: flex; gap: 8px; align-items: center; }
.code { font-size: 12px; font-weight: 700; background: #0b1f33; color: #fff; border-radius: 6px; padding: 2px 7px; }
.qc-label { font-weight: 700; color: var(--text); font-size: 14px; flex: 1; min-width: 0; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
.status { font-size: 11px; font-weight: 700; padding: 3px 9px; border-radius: 999px; white-space: nowrap; }
.status.ok { background: #dcfce7; color: #166534; } .status.info { background: #dbeafe; color: #1e40af; } .status.warn { background: #fef3c7; color: #92400e; } .status.bad { background: #fee2e2; color: #991b1b; } .status.ind, .status.none { background: #e2e8f0; color: #334155; }
.meter-top { display: flex; justify-content: space-between; font-size: 12px; color: var(--text-2); margin-bottom: 4px; }
.stack { display: flex; height: 18px; border-radius: 6px; overflow: hidden; gap: 2px; background: var(--surface-2); }
.seg-o { display: flex; align-items: center; justify-content: center; font-size: 10px; font-weight: 700; min-width: 3px; }
.seg-o em { font-style: normal; }
.seg-o.anchor { background: #5eead4; color: #134e4a; } .seg-o.pos { background: #86efac; color: #14532d; } .seg-o.neg { background: #fca5a5; color: #7f1d1d; } .seg-o.ind { background: #cbd5e1; color: #1e293b; }
.votes-line { margin-top: -4px; }
.people { display: flex; gap: 5px; flex-wrap: wrap; align-items: center; }
.ppl-lbl { font-size: 11px; font-weight: 700; color: var(--muted); margin-right: 2px; }
.pp { font-size: 11px; font-weight: 700; padding: 2px 7px; border-radius: 6px; border: 1px solid transparent; }
.action { font-size: 12px; font-weight: 600; border-radius: 8px; padding: 7px 10px; display: flex; gap: 6px; align-items: flex-start; }
.action.ok { background: #f0fdf4; color: #166534; } .action.info { background: #eff6ff; color: #1e40af; } .action.warn { background: #fffbeb; color: #92400e; } .action.bad { background: #fef2f2; color: #991b1b; } .action.ind, .action.none { background: var(--bg); color: var(--text-2); }
.more { align-self: flex-start; background: none; border: 0; color: var(--primary-text); font: inherit; font-size: 12px; font-weight: 600; cursor: pointer; padding: 0; }
.qdetail { display: flex; flex-direction: column; gap: 8px; border-top: 1px dashed var(--border); padding-top: 8px; }
.qtext { margin: 0; font-size: 13px; color: var(--text-2); line-height: 1.5; }
.otbl { width: 100%; border-collapse: collapse; font-size: 12px; }
.otbl th { text-align: left; color: var(--muted); font-weight: 700; padding: 4px 6px; border-bottom: 1px solid var(--border); }
.otbl td { padding: 5px 6px; border-bottom: 1px solid var(--border); color: var(--text); }
.otbl tr.anchor td { background: #f0fdfa; }
.otbl .r { text-align: right; }
.tag { font-size: 10px; font-weight: 700; background: #ccfbf1; color: #115e59; border-radius: 4px; padding: 1px 5px; margin-left: 4px; }
</style>
