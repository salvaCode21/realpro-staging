<template>
  <AppLayout>
    <div class="screen">
      <!-- Header -->
      <div class="hdr">
        <div>
          <h1>Groups</h1>
          <p class="sub">Every property group, where it is in the journey, and what needs your attention.</p>
        </div>
        <div class="hdr-acts">
          <button class="btn ghost" @click="router.visit('/admin/property-links')"><i class="bi bi-link-45deg"></i> Add property listing</button>
          <button class="btn" @click="router.visit('/admin/groups/create')"><i class="bi bi-plus-lg"></i> Create group</button>
        </div>
      </div>

      <!-- KPI tiles -->
      <div class="kpis">
        <div v-for="k in kpis" :key="k.label" class="kpi">
          <div class="kpi-ic" :style="{ background: k.tint, color: k.color }"><i :class="['bi', k.icon]"></i></div>
          <div>
            <div class="kpi-val">{{ k.val }}</div>
            <div class="kpi-lbl">{{ k.label }}</div>
            <div v-if="k.sub" class="kpi-sub">{{ k.sub }}</div>
          </div>
        </div>
      </div>

      <!-- Needs attention -->
      <div v-if="attention.length" class="attn">
        <div class="attn-title"><i class="bi bi-exclamation-circle"></i> Needs attention</div>
        <div class="attn-list">
          <Link v-for="a in attention" :key="a.key" :href="a.href" :class="['attn-chip', { zero: !a.n }]">
            <i :class="['bi', a.icon]"></i> {{ a.label }} <b>{{ a.n }}</b>
          </Link>
        </div>
      </div>

      <!-- Pipeline -->
      <div class="section-label">PIPELINE</div>
      <div class="pipe">
        <button :class="['pipe-step all', { on: phase === 'all' }]" @click="phase = 'all'">
          <span class="pipe-n">{{ groups.length }}</span><span class="pipe-l">All groups</span>
        </button>
        <button v-for="(p, i) in PHASES" :key="p.key" :class="['pipe-step', { on: phase === p.key, zero: !phaseCounts[p.key] }]"
          :style="{ '--c': p.color }" @click="phase = phase === p.key ? 'all' : p.key">
          <span class="pipe-idx">{{ i + 1 }}</span>
          <span class="pipe-n">{{ phaseCounts[p.key] || 0 }}</span>
          <span class="pipe-l">{{ p.label }}</span>
          <span class="pipe-bar"><span :style="{ width: share(phaseCounts[p.key]) + '%' }"></span></span>
        </button>
      </div>

      <!-- Toolbar -->
      <div class="toolbar">
        <div class="search">
          <i class="bi bi-search"></i>
          <input v-model="q" placeholder="Search group, city or property reference" />
          <button v-if="q" class="clear" @click="q = ''"><i class="bi bi-x"></i></button>
        </div>
        <select v-model="sort" class="sel">
          <option value="new">Newest first</option>
          <option value="old">Oldest first</option>
          <option value="active">Recently active</option>
          <option value="stake">Most stake filled</option>
          <option value="members">Most members</option>
          <option value="name">Name A–Z</option>
        </select>
        <div class="seg">
          <button :class="{ on: view === 'cards' }" title="Cards" @click="view = 'cards'"><i class="bi bi-grid-3x2-gap"></i></button>
          <button :class="{ on: view === 'table' }" title="Table" @click="view = 'table'"><i class="bi bi-list-ul"></i></button>
        </div>
      </div>
      <div class="count-line">
        Showing {{ list.length }} of {{ groups.length }} groups<span v-if="phase !== 'all'"> · {{ phaseLabel(phase) }}</span>
        <button v-if="phase !== 'all' || q" class="link" @click="phase = 'all'; q = ''">Clear filters</button>
      </div>

      <div v-if="!groups.length" class="empty">
        <i class="bi bi-people"></i>
        <div>No groups yet. Groups are created when you approve investor interest in a property, or with <b>Create group</b>.</div>
      </div>
      <div v-else-if="!list.length" class="empty"><i class="bi bi-search"></i><div>No groups match these filters.</div></div>

      <!-- Cards -->
      <div v-else-if="view === 'cards'" class="cards">
        <div v-for="g in list" :key="g.id" class="card" @click="open(g)">
          <div class="c-top">
            <div class="thumb" :style="g.photo ? { backgroundImage: `url(${g.photo})` } : null"><i v-if="!g.photo" class="bi bi-buildings"></i></div>
            <div class="c-title">
              <div class="c-name-row">
                <span class="c-name">{{ g.name }}</span>
                <span class="pill" :style="pillStyle(g.phase)">{{ stageLabel(g.status) }}</span>
              </div>
              <div class="c-prop">
                <span v-if="g.property_title">{{ g.property_title }}</span>
                <span v-else class="muted">No property linked</span>
              </div>
              <div class="c-meta">
                <span v-if="g.property_ref" class="ref">{{ g.property_ref }}</span>
                <span v-if="g.portal">{{ g.portal }}</span>
                <span v-if="g.price_inr" class="price">{{ inrShort(g.price_inr) }}</span>
              </div>
            </div>
          </div>

          <!-- Journey stepper -->
          <div class="stepper" :title="`Stage ${phaseIndex(g.phase) + 1} of ${PHASES.length}: ${phaseLabel(g.phase)}`">
            <span v-for="(p, i) in PHASES" :key="p.key" :class="['st', { done: i < phaseIndex(g.phase), cur: i === phaseIndex(g.phase) }]" :style="{ '--c': PHASES[phaseIndex(g.phase)].color }"></span>
          </div>
          <div class="step-lbl">{{ phaseLabel(g.phase) }} <span class="muted">· step {{ phaseIndex(g.phase) + 1 }} of {{ PHASES.length }}</span></div>

          <div class="metrics">
            <div class="m">
              <div class="m-val">{{ g.member_count }}<small>/{{ g.max_members }}</small></div>
              <div class="m-lbl">Members</div>
            </div>
            <div class="m">
              <div class="m-val">{{ fmtPct(g.stake_pct) }}</div>
              <div class="m-lbl">Stake filled</div>
              <div class="mini"><span :class="{ full: g.stake_pct >= 100 }" :style="{ width: Math.min(g.stake_pct, 100) + '%' }"></span></div>
            </div>
            <div class="m">
              <div class="m-val">{{ g.voted_count }}<small>/{{ g.member_count }}</small></div>
              <div class="m-lbl">Voted KR1</div>
              <div class="mini"><span :style="{ width: ratio(g.voted_count, g.member_count) + '%' }"></span></div>
            </div>
            <div class="m">
              <div class="m-val">{{ g.questions_resolved }}<small>/{{ g.questions_total }}</small></div>
              <div class="m-lbl">Deal-breakers agreed</div>
              <div class="mini"><span :style="{ width: ratio(g.questions_resolved, g.questions_total) + '%' }"></span></div>
            </div>
          </div>

          <div v-if="flags(g).length" class="flags">
            <span v-for="f in flags(g)" :key="f.text" :class="['flag', f.kind]"><i :class="['bi', f.icon]"></i> {{ f.text }}</span>
          </div>

          <div class="c-foot">
            <span><i class="bi bi-calendar3"></i> Created {{ fmtDate(g.created_at) }}</span>
            <span><i class="bi bi-activity"></i> Active {{ ago(g.last_activity) }}</span>
            <span class="open">Open <i class="bi bi-arrow-right"></i></span>
          </div>
        </div>
      </div>

      <!-- Table -->
      <div v-else class="tbl-wrap">
        <table class="tbl">
          <thead>
            <tr><th>Group</th><th>Stage</th><th class="r">Members</th><th>Stake filled</th><th class="r">KR1 voted</th><th class="r">Deal-breakers</th><th>Flags</th><th>Last activity</th></tr>
          </thead>
          <tbody>
            <tr v-for="g in list" :key="g.id" @click="open(g)">
              <td>
                <div class="t-name">{{ g.name }}</div>
                <div class="t-sub">{{ g.property_title || 'No property linked' }}<span v-if="g.property_ref"> · {{ g.property_ref }}</span></div>
              </td>
              <td><span class="pill" :style="pillStyle(g.phase)">{{ stageLabel(g.status) }}</span></td>
              <td class="r">{{ g.member_count }}<span class="muted">/{{ g.max_members }}</span></td>
              <td>
                <div class="t-stake"><div class="mini wide"><span :class="{ full: g.stake_pct >= 100 }" :style="{ width: Math.min(g.stake_pct, 100) + '%' }"></span></div>{{ fmtPct(g.stake_pct) }}</div>
              </td>
              <td class="r">{{ g.voted_count }}/{{ g.member_count }}</td>
              <td class="r">{{ g.questions_resolved }}/{{ g.questions_total }}</td>
              <td><span v-for="f in flags(g)" :key="f.text" :class="['flag sm', f.kind]" :title="f.text"><i :class="['bi', f.icon]"></i></span></td>
              <td class="muted">{{ ago(g.last_activity) }}</td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>
  </AppLayout>
</template>

<script setup>
// 22 Dec 2026 -- detailed Groups dashboard: KPI tiles, needs-attention queues, a pipeline by
// journey phase (click to filter), search / sort, and card or table views per group.
import { computed, ref, watch } from 'vue'
import { Link, router, usePage } from '@inertiajs/vue3'
import AppLayout from '@/Layouts/AppLayout.vue'

const props = defineProps({
  groups: { type: Array, default: () => [] },
  stats: { type: Object, default: () => ({}) },
  phaseCounts: { type: Object, default: () => ({}) },
  queues: { type: Object, default: () => ({}) },
})

const PHASES = [
  { key: 'forming', label: 'Forming', color: '#b45309' },
  { key: 'consensus', label: 'Consensus voting', color: '#2563eb' },
  { key: 'resolution', label: 'BATNA / MAQ', color: '#7c3aed' },
  { key: 'stake', label: 'Stake top-up', color: '#0891b2' },
  { key: 'buying', label: 'Buying', color: '#c2410c' },
  { key: 'agreement', label: 'Agreement', color: '#0f766e' },
  { key: 'complete', label: 'Complete', color: '#15803d' },
]
const phaseIndex = (k) => Math.max(0, PHASES.findIndex((p) => p.key === k))
const phaseLabel = (k) => PHASES.find((p) => p.key === k)?.label || k
function pillStyle(k) { const c = PHASES[phaseIndex(k)].color; return { color: c, background: c + '1a', borderColor: c + '40' } }

// Filters persist in the URL-less session so coming back from a group keeps them.
const saved = JSON.parse(sessionStorage.getItem('adminGroupsView') || '{}')
const phase = ref(saved.phase || 'all')
const q = ref(saved.q || '')
const sort = ref(saved.sort || 'new')
const view = ref(saved.view || 'cards')
watch([phase, q, sort, view], () => sessionStorage.setItem('adminGroupsView', JSON.stringify({ phase: phase.value, q: q.value, sort: sort.value, view: view.value })))

const list = computed(() => {
  const term = q.value.trim().toLowerCase()
  let rows = props.groups.filter((g) => (phase.value === 'all' || g.phase === phase.value) &&
    (!term || [g.name, g.city, g.property_title, g.property_ref, g.portal].some((v) => v && v.toLowerCase().includes(term))))
  const t = (d) => (d ? new Date(d).getTime() : 0)
  const by = {
    new: (a, b) => t(b.created_at) - t(a.created_at),
    old: (a, b) => t(a.created_at) - t(b.created_at),
    active: (a, b) => t(b.last_activity) - t(a.last_activity),
    stake: (a, b) => b.stake_pct - a.stake_pct,
    members: (a, b) => b.member_count - a.member_count,
    name: (a, b) => a.name.localeCompare(b.name),
  }[sort.value]
  return [...rows].sort(by)
})

const kpis = computed(() => {
  const s = props.stats
  return [
    { label: 'Groups', val: s.total_groups, sub: `${s.active_groups} in progress · ${s.forming} forming`, icon: 'bi-people', tint: '#e0f2f1', color: '#0f766e' },
    { label: 'Members in groups', val: s.members, sub: `Avg stake filled ${s.avg_stake}%`, icon: 'bi-person-check', tint: '#dbeafe', color: '#1d4ed8' },
    { label: 'Registered users', val: s.total_users, sub: s.new_users_7d ? `+${s.new_users_7d} in the last 7 days` : 'No new sign-ups this week', icon: 'bi-person-plus', tint: '#ede9fe', color: '#6d28d9' },
    { label: 'Votes cast (KR1)', val: s.total_votes, sub: `${s.kr_sent} KR texts sent`, icon: 'bi-check2-square', tint: '#fef3c7', color: '#b45309' },
    { label: 'Property value', val: s.value_inr ? inrShort(s.value_inr) : '—', sub: 'Across all groups', icon: 'bi-currency-rupee', tint: '#ffedd5', color: '#c2410c' },
    { label: 'Completed', val: s.complete, sub: `${props.phaseCounts.agreement || 0} at agreement`, icon: 'bi-patch-check', tint: '#dcfce7', color: '#15803d' },
  ]
})

const page = usePage()
const can = (perm) => { const a = page.props.auth?.user?.admin; return !a || a.super || (a.permissions || []).includes(perm) }
const attention = computed(() => [
  { key: 'interests', label: 'Investor interests', icon: 'bi-hand-index', href: '/admin/property-interests', perm: 'manage_interests' },
  { key: 'listings', label: 'Listings to review', icon: 'bi-house-check', href: '/admin/property-listings', perm: 'manage_listings' },
  { key: 'visits', label: 'Visit requests', icon: 'bi-calendar-check', href: '/admin/visit-requests', perm: 'manage_visits' },
  { key: 'proposals', label: 'Questions to add', icon: 'bi-patch-question', href: '/admin/question-proposals', perm: 'manage_groups' },
  { key: 'providers', label: 'Partners to approve', icon: 'bi-briefcase', href: '/admin/resource-providers/legal', perm: 'manage_providers' },
  { key: 'testimonials', label: 'Testimonials', icon: 'bi-chat-quote', href: '/admin/testimonials', perm: 'manage_content' },
].filter((a) => can(a.perm)).map((a) => ({ ...a, n: props.queues[a.key] || 0 })).sort((a, b) => (b.n > 0) - (a.n > 0)))

function flags(g) {
  const f = []
  if (!g.permitted && g.phase === 'forming') f.push({ kind: 'warn', icon: 'bi-shield-exclamation', text: 'Needs permit' })
  if (g.status === 'consensus_stalled') f.push({ kind: 'bad', icon: 'bi-pause-circle', text: 'Consensus stalled' })
  if (g.pending_interests) f.push({ kind: 'info', icon: 'bi-hand-index', text: `${g.pending_interests} interest${g.pending_interests > 1 ? 's' : ''} waiting` })
  if (g.open_proposals) f.push({ kind: 'info', icon: 'bi-patch-question', text: `${g.open_proposals} question proposal${g.open_proposals > 1 ? 's' : ''}` })
  if (g.exit_pending) f.push({ kind: 'warn', icon: 'bi-box-arrow-right', text: `${g.exit_pending} exit request${g.exit_pending > 1 ? 's' : ''}` })
  if (g.reserve_count) f.push({ kind: 'muted', icon: 'bi-hourglass', text: `${g.reserve_count} on reserve` })
  if (g.stake_pct > 0 && g.stake_pct < 100 && g.phase !== 'forming') f.push({ kind: 'warn', icon: 'bi-pie-chart', text: `${fmtPct(100 - g.stake_pct)} stake open` })
  if (g.seller_admitted) f.push({ kind: 'good', icon: 'bi-person-check', text: 'Seller in chat' })
  return f
}

function open(g) { router.visit('/admin/groups/' + g.id) }
function stageLabel(s) {
  const map = { forming:'Forming', active:'KR1 Open', voting:'Voting', polis_shown:'Pol.is', doodle_shown:'Doodle', window_open:'48hr Window', window_closed:'GOAL Processing', goal_fired:'GOAL Fired', kr2_pending:'KR2 Starting Soon', kr2:'KR2', batna_pending:'BATNA Starting Soon', batna:'BATNA', maq:'MAQ', consensus_stalled:'Consensus Stalled', stake_reconciliation:'Stake Reconciliation', valuation:'Valuation Q', purchase_vote:'Purchase Vote', seller_discussion:'Seller Discussion', llp_formation:'LLP Formation', agreement:'Agreement', complete:'Complete' }
  return map[s] || s
}
const share = (n) => (props.groups.length ? Math.round(((n || 0) / props.groups.length) * 100) : 0)
const ratio = (a, b) => (b ? Math.min(100, Math.round((a / b) * 100)) : 0)
const fmtPct = (n) => `${Number.isInteger(+n) ? +n : (+n).toFixed(1)}%`
function inrShort(n) {
  if (n >= 1e7) return `₹${(n / 1e7).toFixed(n >= 1e8 ? 0 : 2).replace(/\.?0+$/, '')} Cr`
  if (n >= 1e5) return `₹${(n / 1e5).toFixed(1).replace(/\.0$/, '')} L`
  return '₹' + new Intl.NumberFormat('en-IN', { maximumFractionDigits: 0 }).format(n)
}
function fmtDate(d) { return d ? new Date(d).toLocaleDateString('en-IN', { day: 'numeric', month: 'short', year: 'numeric' }) : '—' }
function ago(d) {
  if (!d) return '—'
  const s = (Date.now() - new Date(d).getTime()) / 1000
  if (s < 60) return 'just now'
  if (s < 3600) return `${Math.floor(s / 60)}m ago`
  if (s < 86400) return `${Math.floor(s / 3600)}h ago`
  if (s < 86400 * 30) return `${Math.floor(s / 86400)}d ago`
  return fmtDate(d)
}
</script>

<style scoped>
.screen { min-height: calc(100vh - 60px); padding: 20px 24px 80px; max-width: 1280px; }
.hdr { display: flex; justify-content: space-between; align-items: flex-end; gap: 16px; flex-wrap: wrap; margin-bottom: 18px; }
.hdr h1 { margin: 0; font-size: 24px; font-weight: 700; color: var(--text); letter-spacing: -.02em; }
.sub { margin: 4px 0 0; font-size: 14px; color: var(--text-2); }
.hdr-acts { display: flex; gap: 8px; flex-wrap: wrap; }
.btn { background: var(--primary); color: #fff; border: 1px solid var(--primary); border-radius: 9px; padding: 9px 14px; font: inherit; font-size: 13px; font-weight: 700; cursor: pointer; display: inline-flex; gap: 6px; align-items: center; }
.btn.ghost { background: var(--surface); color: var(--primary-text); border-color: var(--border); }
.btn:hover { filter: brightness(1.05); }

.kpis { display: grid; grid-template-columns: repeat(6, minmax(0, 1fr)); gap: 10px; margin-bottom: 14px; }
@media (max-width: 1500px) { .kpis { grid-template-columns: repeat(3, minmax(0, 1fr)); } }
@media (max-width: 640px) { .kpis { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
.kpi { background: var(--surface); border: 1px solid var(--border); border-radius: 12px; padding: 14px; display: flex; gap: 12px; align-items: flex-start; }
.kpi-ic { width: 38px; height: 38px; border-radius: 10px; display: flex; align-items: center; justify-content: center; font-size: 18px; flex-shrink: 0; }
.kpi > div:last-child { min-width: 0; }
.kpi-val { font-size: 22px; font-weight: 700; color: var(--text); line-height: 1.1; letter-spacing: -.02em; }
.kpi-lbl { font-size: 12px; font-weight: 600; color: var(--text-2); margin-top: 2px; }
.kpi-sub { font-size: 11px; color: var(--muted); margin-top: 3px; }

.attn { background: var(--surface); border: 1px solid var(--border); border-radius: 12px; padding: 10px 12px; display: flex; gap: 12px; align-items: center; flex-wrap: wrap; margin-bottom: 20px; }
.attn-title { font-size: 13px; font-weight: 700; color: var(--text); display: flex; gap: 6px; align-items: center; }
.attn-title .bi { color: #d97706; }
.attn-list { display: flex; gap: 6px; flex-wrap: wrap; }
.attn-chip { display: inline-flex; gap: 6px; align-items: center; font-size: 12px; padding: 5px 10px; border-radius: 999px; background: #fff7ed; border: 1px solid #fed7aa; color: #9a3412; text-decoration: none; font-weight: 600; }
.attn-chip b { background: #ea580c; color: #fff; border-radius: 999px; padding: 0 7px; font-size: 11px; }
.attn-chip.zero { background: var(--bg); border-color: var(--border); color: var(--muted); font-weight: 500; }
.attn-chip.zero b { background: var(--surface-2); color: var(--muted); }
.attn-chip:hover { filter: brightness(.97); }

.section-label { font-size: 12px; font-weight: 700; color: var(--muted); letter-spacing: .1em; margin-bottom: 8px; }
.pipe { display: grid; grid-template-columns: 1fr repeat(7, 1fr); gap: 6px; margin-bottom: 18px; }
@media (max-width: 1000px) { .pipe { grid-template-columns: repeat(4, 1fr); } }
.pipe-step { position: relative; background: var(--surface); border: 1px solid var(--border); border-radius: 10px; padding: 10px 10px 12px; text-align: left; cursor: pointer; font: inherit; display: flex; flex-direction: column; justify-content: flex-start; align-items: flex-start; gap: 2px; overflow: hidden; min-height: 74px; }
.pipe-step:hover { border-color: var(--c, var(--primary)); }
.pipe-step.on { border-color: var(--c, var(--primary)); box-shadow: 0 0 0 2px color-mix(in srgb, var(--c, var(--primary)) 25%, transparent); }
.pipe-step.all.on { background: var(--primary); }
.pipe-step.all.on .pipe-n, .pipe-step.all.on .pipe-l { color: #fff; }
.pipe-step.zero .pipe-n { color: var(--muted); }
.pipe-idx { position: absolute; top: 8px; right: 9px; font-size: 10px; font-weight: 700; color: var(--muted); }
.pipe-n { font-size: 20px; font-weight: 700; color: var(--c, var(--text)); line-height: 1.1; }
.pipe-l { font-size: 12px; color: var(--text-2); font-weight: 600; }
.pipe-bar { position: absolute; left: 0; right: 0; bottom: 0; height: 3px; background: var(--surface-2); }
.pipe-bar span { display: block; height: 100%; background: var(--c); }

.toolbar { display: flex; gap: 8px; align-items: center; flex-wrap: wrap; margin-bottom: 6px; }
.search { flex: 1; min-width: 240px; position: relative; display: flex; align-items: center; }
.search .bi-search { position: absolute; left: 11px; color: var(--muted); font-size: 13px; }
.search input { width: 100%; height: 38px; box-sizing: border-box; border: 1px solid var(--border); background: var(--surface); color: var(--text); border-radius: 9px; padding: 0 32px 0 32px; font: inherit; font-size: 13px; }
.search input:focus { outline: none; border-color: var(--primary); }
.clear { position: absolute; right: 6px; background: none; border: 0; color: var(--muted); cursor: pointer; font-size: 16px; }
.sel { height: 38px; border: 1px solid var(--border); background: var(--surface); color: var(--text); border-radius: 9px; padding: 0 10px; font: inherit; font-size: 13px; }
.seg { display: flex; border: 1px solid var(--border); border-radius: 9px; overflow: hidden; }
.seg button { background: var(--surface); border: 0; width: 38px; height: 36px; cursor: pointer; color: var(--muted); font-size: 15px; }
.seg button.on { background: var(--primary); color: #fff; }
.count-line { font-size: 12px; color: var(--muted); margin: 4px 0 12px; display: flex; gap: 10px; align-items: center; }
.link { background: none; border: 0; color: var(--primary-text); font: inherit; font-size: 12px; cursor: pointer; padding: 0; }

.empty { background: var(--surface); border: 1px dashed var(--border); border-radius: 12px; padding: 36px; text-align: center; color: var(--text-2); font-size: 14px; display: grid; gap: 8px; justify-items: center; }
.empty .bi { font-size: 26px; color: var(--muted); }

.cards { display: grid; grid-template-columns: repeat(auto-fill, minmax(420px, 1fr)); gap: 12px; }
@media (max-width: 520px) { .cards { grid-template-columns: 1fr; } }
.card { background: var(--surface); border: 1px solid var(--border); border-radius: 14px; padding: 14px; cursor: pointer; display: flex; flex-direction: column; gap: 10px; transition: box-shadow .15s, border-color .15s; }
.card:hover { border-color: var(--primary); box-shadow: 0 6px 20px rgba(15,23,42,.07); }
.c-top { display: flex; gap: 12px; }
.thumb { width: 64px; height: 64px; border-radius: 10px; background: var(--surface-2) center/cover no-repeat; display: flex; align-items: center; justify-content: center; color: var(--muted); font-size: 22px; flex-shrink: 0; }
.c-title { min-width: 0; flex: 1; }
.c-name-row { display: flex; justify-content: space-between; gap: 8px; align-items: flex-start; }
.c-name { font-size: 15px; font-weight: 700; color: var(--text); overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
.pill { font-size: 11px; font-weight: 700; padding: 3px 9px; border-radius: 999px; border: 1px solid; white-space: nowrap; }
.c-prop { font-size: 13px; color: var(--text-2); margin-top: 3px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
.c-meta { display: flex; gap: 8px; font-size: 12px; color: var(--muted); margin-top: 3px; flex-wrap: wrap; }
.ref { font-family: var(--font-mono, monospace); }
.price { color: var(--text); font-weight: 700; }
.muted { color: var(--muted); }

.stepper { display: grid; grid-template-columns: repeat(7, 1fr); gap: 3px; }
.st { height: 6px; border-radius: 999px; background: var(--surface-2); }
.st.done { background: color-mix(in srgb, var(--c) 45%, transparent); }
.st.cur { background: var(--c); }
.step-lbl { font-size: 12px; font-weight: 600; color: var(--text-2); margin-top: -4px; }

.metrics { display: grid; grid-template-columns: repeat(4, 1fr); gap: 6px; background: var(--bg); border: 1px solid var(--border); border-radius: 10px; padding: 8px 10px; }
.m-val { font-size: 15px; font-weight: 700; color: var(--text); }
.m-val small { font-size: 11px; color: var(--muted); font-weight: 600; }
.m-lbl { font-size: 11px; color: var(--muted); }
.mini { height: 4px; background: var(--surface-2); border-radius: 999px; overflow: hidden; margin-top: 4px; }
.mini span { display: block; height: 100%; background: var(--primary); border-radius: 999px; }
.mini span.full { background: #15803d; }
.mini.wide { width: 80px; margin: 0; }

.flags { display: flex; gap: 6px; flex-wrap: wrap; }
.flag { display: inline-flex; gap: 4px; align-items: center; font-size: 11px; font-weight: 600; padding: 3px 8px; border-radius: 6px; }
.flag.sm { padding: 3px 6px; margin-right: 3px; }
.flag.warn { background: #fef3c7; color: #92400e; }
.flag.bad { background: #fee2e2; color: #991b1b; }
.flag.info { background: #dbeafe; color: #1e40af; }
.flag.good { background: #dcfce7; color: #166534; }
.flag.muted { background: var(--surface-2); color: var(--text-2); }

.c-foot { display: flex; gap: 14px; font-size: 12px; color: var(--muted); border-top: 1px solid var(--border); padding-top: 9px; align-items: center; }
.c-foot .bi { margin-right: 3px; }
.open { margin-left: auto; color: var(--primary-text); font-weight: 700; }

.tbl-wrap { overflow-x: auto; background: var(--surface); border: 1px solid var(--border); border-radius: 12px; }
.tbl { width: 100%; border-collapse: collapse; font-size: 13px; }
.tbl th { text-align: left; font-size: 11px; font-weight: 700; color: var(--muted); padding: 10px 12px; border-bottom: 1px solid var(--border); white-space: nowrap; letter-spacing: .03em; }
.tbl td { padding: 10px 12px; border-bottom: 1px solid var(--border); color: var(--text); vertical-align: middle; }
.tbl tbody tr { cursor: pointer; }
.tbl tbody tr:hover { background: var(--bg); }
.tbl tbody tr:last-child td { border-bottom: 0; }
.t-name { font-weight: 700; }
.t-sub { font-size: 12px; color: var(--muted); margin-top: 2px; }
.t-stake { display: flex; gap: 8px; align-items: center; white-space: nowrap; }
.r { text-align: right !important; }
</style>
