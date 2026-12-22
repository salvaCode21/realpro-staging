<template>
  <AppLayout>
    <div class="pg">
      <div class="pg-head">
        <h1>Month-wise statement</h1>
        <p>Your share of each property's income and costs, month by month, with a running balance.</p>
      </div>

      <div class="note">
        <i class="bi bi-info-circle"></i>
        Figures are entered by the WeGrowTogetherr team from each property's accounts until payments
        run through the platform. Amounts shown are your share ({{ active ? active.stake_pct + '%' : 'your %' }} of the whole property).
      </div>

      <div v-if="!properties.length" class="empty">
        <i class="bi bi-calendar3"></i>
        <div>No statements yet. Statements start once you hold a share in a property group.</div>
        <Link href="/properties" class="ui-btn ui-btn-primary ui-btn-sm">Browse properties</Link>
      </div>

      <template v-else>
        <div v-if="properties.length > 1" class="tabs">
          <button v-for="(p, i) in properties" :key="p.group_id" :class="['tab', { on: i === sel }]" @click="pick(i)">
            {{ p.title }}<span v-if="p.exited" class="tag">Exited</span>
          </button>
        </div>

        <div class="head-card">
          <div>
            <div class="hc-title">{{ active.title }} <span v-if="active.ref" class="ref">{{ active.ref }}</span></div>
            <div class="hc-sub">{{ active.group_name }} · your share {{ active.stake_pct }}%</div>
          </div>
          <div class="hc-tots">
            <div><div class="t-lbl">Received</div><div class="t-num pos">{{ inr(active.totals.income) }}</div></div>
            <div><div class="t-lbl">Deducted</div><div class="t-num neg">{{ inr(active.totals.deductions) }}</div></div>
            <div><div class="t-lbl">Balance</div><div :class="['t-num', active.totals.balance < 0 ? 'neg' : 'bal']">{{ signed(active.totals.balance) }}</div></div>
          </div>
        </div>

        <div v-if="!active.months.length" class="empty small">
          <i class="bi bi-hourglass-split"></i>
          <div>No entries yet for this property. Rent and costs will appear here month by month.</div>
        </div>

        <template v-else>
          <div class="year-nav">
            <button class="yn-btn" :disabled="!years.includes(year - 1)" @click="year--" aria-label="Previous year"><i class="bi bi-chevron-left"></i></button>
            <span class="yn-year">{{ year }}</span>
            <button class="yn-btn" :disabled="!years.includes(year + 1)" @click="year++" aria-label="Next year"><i class="bi bi-chevron-right"></i></button>
          </div>

          <div class="cal">
            <button v-for="c in calendar" :key="c.key"
              :class="['mo', { has: c.data, sel: openKey === c.key, future: c.future }]"
              :disabled="!c.data" @click="openKey = openKey === c.key ? null : c.key">
              <div class="mo-name">{{ c.name }}</div>
              <template v-if="c.data">
                <div class="mo-row"><span>In</span><span class="pos">{{ inr(c.data.income) }}</span></div>
                <div class="mo-row"><span>Out</span><span class="neg">{{ inr(c.data.deductions) }}</span></div>
                <div class="mo-net"><span>Net</span><span :class="c.data.net < 0 ? 'neg' : 'pos'">{{ signed(c.data.net) }}</span></div>
                <div class="mo-bal">Bal {{ signed(c.data.balance) }}</div>
              </template>
              <div v-else class="mo-none">{{ c.future ? '' : 'No entries' }}</div>
            </button>
          </div>

          <div v-if="opened" class="detail">
            <div class="d-head">
              <span>{{ monthLabel(opened.month) }}</span>
              <button class="x" @click="openKey = null" aria-label="Close"><i class="bi bi-x-lg"></i></button>
            </div>
            <table class="d-table">
              <thead><tr><th>Item</th><th>Note</th><th class="r">Whole property</th><th class="r">Your share</th></tr></thead>
              <tbody>
                <tr v-for="(e, i) in opened.entries" :key="i">
                  <td><i :class="['bi', e.income ? 'bi-arrow-down-left pos' : 'bi-arrow-up-right neg']"></i> {{ e.label }}</td>
                  <td class="muted">{{ e.note || '—' }}</td>
                  <td class="r">{{ inr(e.whole_inr) }}</td>
                  <td :class="['r', e.income ? 'pos' : 'neg']">{{ e.income ? '+' : '−' }}{{ inr(e.mine_inr) }}</td>
                </tr>
              </tbody>
              <tfoot>
                <tr><td colspan="3">Net for the month</td><td :class="['r', opened.net < 0 ? 'neg' : 'pos']">{{ signed(opened.net) }}</td></tr>
                <tr><td colspan="3">Running balance</td><td class="r">{{ signed(opened.balance) }}</td></tr>
              </tfoot>
            </table>
          </div>

          <!-- Table view of every month, for reading or printing -->
          <details class="all">
            <summary>All months as a table</summary>
            <table class="d-table">
              <thead><tr><th>Month</th><th class="r">Received</th><th class="r">Deducted</th><th class="r">Net</th><th class="r">Balance</th></tr></thead>
              <tbody>
                <tr v-for="m in active.months" :key="m.month">
                  <td>{{ monthLabel(m.month) }}</td>
                  <td class="r pos">{{ inr(m.income) }}</td>
                  <td class="r neg">{{ inr(m.deductions) }}</td>
                  <td :class="['r', m.net < 0 ? 'neg' : 'pos']">{{ signed(m.net) }}</td>
                  <td class="r">{{ signed(m.balance) }}</td>
                </tr>
              </tbody>
            </table>
          </details>
        </template>
      </template>
    </div>
  </AppLayout>
</template>

<script setup>
// 22 Dec 2026 -- MONTH-WISE ACCOUNT / STATEMENT: calendar-style ledger per property
// (property_ledger_entries, entered by admin at /admin/ledger).
import { computed, ref, watch } from 'vue'
import { Link } from '@inertiajs/vue3'
import AppLayout from '@/Layouts/AppLayout.vue'

const props = defineProps({ properties: { type: Array, default: () => [] }, tracker: Array })

const sel = ref(Math.max(0, props.properties.findIndex((p) => p.months.length)))
const active = computed(() => props.properties[sel.value] || null)
const MONTHS = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec']

const byKey = computed(() => Object.fromEntries((active.value?.months || []).map((m) => [m.month, m])))
const years = computed(() => [...new Set((active.value?.months || []).map((m) => +m.month.slice(0, 4)))].sort())
const year = ref(new Date().getFullYear())
const openKey = ref(null)

function latestYear() {
  const ys = years.value
  return ys.length ? ys[ys.length - 1] : new Date().getFullYear()
}
function pick(i) { sel.value = i; openKey.value = null; year.value = latestYear() }
watch(() => props.properties, () => { year.value = latestYear() }, { immediate: true })

const now = new Date()
const calendar = computed(() => MONTHS.map((name, i) => {
  const key = `${year.value}-${String(i + 1).padStart(2, '0')}`
  return { key, name, data: byKey.value[key] || null, future: year.value > now.getFullYear() || (year.value === now.getFullYear() && i > now.getMonth()) }
}))
const opened = computed(() => (openKey.value ? byKey.value[openKey.value] : null))

function inr(n) { return '₹' + Math.abs(Math.round(n || 0)).toLocaleString('en-IN') }
function signed(n) { return (n < 0 ? '−' : n > 0 ? '+' : '') + inr(n) }
function monthLabel(k) { const [y, m] = k.split('-'); return `${MONTHS[+m - 1]} ${y}` }
</script>

<style scoped>
.pg { max-width: 1040px; margin: 0 auto; padding: 28px 24px 48px; }
.pg-head h1 { font-size: 24px; font-weight: 700; color: var(--text); margin: 0; letter-spacing: -.02em; }
.pg-head p { margin: 4px 0 14px; color: var(--text-2); font-size: 14px; }
.note { display: flex; gap: 8px; align-items: flex-start; font-size: 12.5px; color: var(--text-2); background: var(--surface-2); border-radius: 10px; padding: 10px 12px; margin-bottom: 18px; }
.empty { text-align: center; padding: 36px; background: var(--surface); border: 1px dashed var(--border); border-radius: 14px; color: var(--text-2); display: grid; gap: 10px; justify-items: center; }
.empty.small { padding: 24px; }
.empty .bi { font-size: 28px; color: var(--muted); }
.pos { color: #166534; }
.neg { color: #b91c1c; }
.muted { color: var(--muted); }
.r { text-align: right; }

.tabs { display: flex; gap: 6px; flex-wrap: wrap; margin-bottom: 14px; }
.tab { border: 1px solid var(--border); background: var(--surface); color: var(--text-2); padding: 7px 14px; border-radius: 999px; font: inherit; font-size: 13px; cursor: pointer; }
.tab.on { background: var(--primary); border-color: var(--primary); color: #fff; }
.tag { margin-left: 6px; font-size: 10px; background: rgba(0,0,0,.12); padding: 1px 6px; border-radius: 6px; }

.head-card { display: flex; justify-content: space-between; align-items: center; gap: 16px; flex-wrap: wrap; background: var(--surface); border: 1px solid var(--border); border-left: 4px solid var(--primary); border-radius: 14px; padding: 16px 18px; margin-bottom: 16px; }
.hc-title { font-size: 16px; font-weight: 700; color: var(--text); }
.ref { font-family: var(--font-mono); font-size: 12px; color: var(--muted); font-weight: 400; margin-left: 6px; }
.hc-sub { font-size: 13px; color: var(--text-2); margin-top: 2px; }
.hc-tots { display: flex; gap: 24px; }
.t-lbl { font-size: 11px; color: var(--muted); }
.t-num { font-size: 18px; font-weight: 700; }
.t-num.bal { color: var(--text); }

.year-nav { display: flex; align-items: center; justify-content: center; gap: 14px; margin-bottom: 10px; }
.yn-btn { width: 32px; height: 32px; border-radius: 8px; border: 1px solid var(--border); background: var(--surface); color: var(--text); cursor: pointer; }
.yn-btn:disabled { opacity: .35; cursor: default; }
.yn-year { font-weight: 700; font-size: 18px; color: var(--text); min-width: 60px; text-align: center; }

.cal { display: grid; grid-template-columns: repeat(4, 1fr); gap: 10px; }
.mo { text-align: left; font: inherit; background: var(--bg); border: 1px solid var(--border); border-radius: 12px; padding: 10px 12px; min-height: 112px; display: flex; flex-direction: column; gap: 3px; color: var(--text-2); }
.mo.has { background: var(--surface); cursor: pointer; transition: border-color .15s, box-shadow .15s; }
.mo.has:hover { border-color: var(--primary); }
.mo.sel { border-color: var(--primary); box-shadow: 0 0 0 2px rgba(15,118,110,.2); }
.mo.future { opacity: .5; }
.mo-name { font-weight: 700; font-size: 13px; color: var(--text); margin-bottom: 2px; }
.mo-row, .mo-net { display: flex; justify-content: space-between; font-size: 12px; }
.mo-net { font-weight: 700; border-top: 1px dashed var(--border); padding-top: 3px; margin-top: 2px; }
.mo-bal { font-size: 11px; color: var(--muted); margin-top: auto; }
.mo-none { font-size: 11px; color: var(--muted); margin-top: auto; }

.detail { background: var(--surface); border: 1px solid var(--border); border-radius: 14px; padding: 14px 16px; margin-top: 14px; }
.d-head { display: flex; justify-content: space-between; align-items: center; font-weight: 700; color: var(--text); margin-bottom: 8px; }
.x { border: 0; background: none; color: var(--muted); cursor: pointer; font-size: 14px; }
.d-table { width: 100%; border-collapse: collapse; font-size: 13px; }
.d-table th { text-align: left; font-size: 11px; color: var(--muted); font-weight: 600; padding: 6px 8px; border-bottom: 1px solid var(--border); }
.d-table th.r { text-align: right; }
.d-table td { padding: 7px 8px; border-bottom: 1px solid var(--border); color: var(--text); }
.d-table tfoot td { font-weight: 700; border-bottom: 0; }
.all { margin-top: 16px; background: var(--surface); border: 1px solid var(--border); border-radius: 14px; padding: 12px 16px; }
.all summary { cursor: pointer; font-weight: 600; color: var(--text); font-size: 13px; }
.all .d-table { margin-top: 10px; }

@media (max-width: 760px) {
  .cal { grid-template-columns: repeat(2, 1fr); }
  .hc-tots { gap: 14px; }
}
</style>
