<template>
  <AppLayout>
    <div class="fin">
      <div class="fin-head">
        <h1>Financials</h1>
        <p>Your share in each property, how each one is going, and what it could earn.</p>
      </div>

      <!-- Totals -->
      <div class="fin-totals">
        <div class="tot">
          <div class="tot-lbl">Pledged in shares</div>
          <div class="tot-num">{{ inr(totals.pledged_inr) }}</div>
          <div class="tot-sub">{{ totals.properties }} {{ totals.properties === 1 ? 'property' : 'properties' }}</div>
        </div>
        <div class="tot">
          <div class="tot-lbl">Projected yearly cash flow</div>
          <div :class="['tot-num', { neg: totals.annual_cashflow < 0 }]">{{ signed(totals.annual_cashflow) }}</div>
          <div class="tot-sub">Illustrative</div>
        </div>
        <div class="tot">
          <div class="tot-lbl">Projected value gain, 5 years</div>
          <div class="tot-num">{{ signed(totals.gain_5y) }}</div>
          <div class="tot-sub">Illustrative</div>
        </div>
        <div class="tot">
          <div class="tot-lbl">Projected value gain, 10 years</div>
          <div class="tot-num">{{ signed(totals.gain_10y) }}</div>
          <div class="tot-sub">Illustrative</div>
        </div>
      </div>

      <div v-if="!rows.length" class="fin-empty">
        <i class="bi bi-wallet2"></i>
        <div>No share interests yet.</div>
        <Link href="/properties" class="ui-btn ui-btn-primary ui-btn-sm">Browse properties</Link>
      </div>

      <!-- Per property -->
      <div v-for="(r, i) in rows" :key="i" class="fin-card">
        <div class="fc-top">
          <div>
            <div class="fc-title">{{ r.title }} <span v-if="r.ref" class="fc-ref">{{ r.ref }}</span></div>
            <div v-if="r.group_name" class="fc-group"><i class="bi bi-people"></i> {{ r.group_name }}</div>
          </div>
          <span :class="['badge', 'b-' + r.outcome.key]">{{ r.outcome.label }}</span>
        </div>

        <div class="fc-grid">
          <div class="fc-cell">
            <div class="fc-lbl">Your stake</div>
            <div class="fc-val">{{ pct(r.stake_pct) }}</div>
          </div>
          <div class="fc-cell">
            <div class="fc-lbl">Amount pledged</div>
            <div class="fc-val">{{ r.pledged_inr != null ? inr(r.pledged_inr) : '—' }}</div>
            <div v-if="r.pledged_is_estimate" class="fc-note">stake % × listed price</div>
          </div>
          <div class="fc-cell">
            <div class="fc-lbl">Listed price</div>
            <div class="fc-val">{{ r.price_inr ? inr(r.price_inr) : '—' }}</div>
          </div>
        </div>

        <div class="fc-proj">
          <div class="fc-proj-head">
            <span>Projected returns on your stake</span>
            <span class="fc-tag">Illustrative · not actual money</span>
          </div>
          <template v-if="r.projection">
            <div class="fc-proj-grid">
              <div><div class="fc-lbl">Net cash flow / month</div><div :class="['fc-val', { neg: r.projection.monthly_cashflow < 0 }]">{{ signed(r.projection.monthly_cashflow) }}</div></div>
              <div><div class="fc-lbl">Net cash flow / year</div><div :class="['fc-val', { neg: r.projection.annual_cashflow < 0 }]">{{ signed(r.projection.annual_cashflow) }}</div></div>
              <div v-for="y in [1, 3, 5, 10]" :key="y"><div class="fc-lbl">Value gain, {{ y }} yr</div><div class="fc-val">{{ signed(r.projection['gain_' + y + 'y']) }}</div></div>
            </div>
            <div class="fc-note">
              Based on the property's own calculator: {{ r.projection.appreciation_pct }}% yearly growth<span v-if="r.projection.gross_yield_pct">, {{ r.projection.gross_yield_pct }}% gross rental yield</span>, scaled to your {{ pct(r.stake_pct) }} share.
            </div>
          </template>
          <div v-else class="fc-note">No listed price yet, so returns can't be projected.</div>
        </div>

        <div class="fc-links">
          <Link v-if="r.property_url" :href="r.property_url" class="fc-link">Full calculator on the property page <i class="bi bi-arrow-right"></i></Link>
          <Link v-if="r.group_url" :href="r.group_url" class="fc-link">Open group <i class="bi bi-arrow-right"></i></Link>
        </div>
      </div>

      <!-- Realised money: not available yet -->
      <div class="fin-real">
        <i class="bi bi-info-circle"></i>
        <div>
          <b>Realised gains, rent received and payments</b>
          <p>These will show here once payments run through WeGrowTogetherr. No money moves on the platform yet, so the figures above are projections only.</p>
        </div>
      </div>
    </div>
  </AppLayout>
</template>

<script setup>
import { Link } from '@inertiajs/vue3'
import AppLayout from '@/Layouts/AppLayout.vue'

defineProps({
  rows: { type: Array, default: () => [] },
  totals: { type: Object, default: () => ({}) },
  tracker: { type: Array, default: () => [] },
})

const trim = (x) => x.toFixed(2).replace(/\.?0+$/, '')
function inr(v) {
  const n = Math.abs(Number(v) || 0)
  if (n >= 1e7) return `₹${trim(n / 1e7)} Cr`
  if (n >= 1e5) return `₹${trim(n / 1e5)} L`
  return '₹' + Math.round(n).toLocaleString('en-IN')
}
const signed = (v) => (Number(v) < 0 ? '−' : Number(v) > 0 ? '+' : '') + inr(v)
const pct = (v) => trim(Number(v) || 0) + '%'
</script>

<style scoped>
.fin { max-width: 1040px; margin: 0 auto; padding: 28px 24px 48px; }
.fin-head h1 { font-size: 24px; font-weight: 700; color: var(--text); margin: 0; letter-spacing: -.02em; }
.fin-head p { margin: 4px 0 20px; color: var(--text-2); font-size: 14px; }

.fin-totals { display: grid; grid-template-columns: repeat(4, 1fr); gap: 12px; margin-bottom: 22px; }
.tot { background: var(--surface); border: 1px solid var(--border); border-radius: 12px; padding: 14px 16px; }
.tot:first-child { border-left: 4px solid var(--primary); }
.tot-lbl { font-size: 12px; color: var(--text-2); }
.tot-num { font-size: 22px; font-weight: 700; color: var(--text); margin-top: 4px; letter-spacing: -.02em; }
.tot-sub { font-size: 11px; color: var(--muted); margin-top: 2px; }
.neg { color: #b91c1c !important; }

.fin-empty { text-align: center; padding: 36px; background: var(--surface); border: 1px dashed var(--border); border-radius: 14px; color: var(--text-2); display: grid; gap: 10px; justify-items: center; }
.fin-empty .bi { font-size: 28px; color: var(--muted); }

.fin-card { background: var(--surface); border: 1px solid var(--border); border-radius: 14px; padding: 18px; margin-bottom: 14px; }
.fc-top { display: flex; justify-content: space-between; align-items: flex-start; gap: 12px; }
.fc-title { font-size: 16px; font-weight: 700; color: var(--text); }
.fc-ref { font-family: var(--font-mono); font-size: 12px; color: var(--muted); font-weight: 400; margin-left: 6px; }
.fc-group { font-size: 13px; color: var(--text-2); margin-top: 2px; }
.badge { font-size: 12px; font-weight: 700; padding: 4px 12px; border-radius: 999px; white-space: nowrap; }
.b-progress { background: #e0f2fe; color: #075985; }
.b-succeeded { background: #dcfce7; color: #166534; }
.b-reserved { background: #fef3c7; color: #92400e; }
.b-exited { background: #e2e8f0; color: #334155; }
.b-exiting { background: #ffedd5; color: #9a3412; }
.b-interest { background: rgba(15,118,110,.1); color: var(--primary-text); }

.fc-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 12px; margin: 14px 0; }
.fc-cell { background: var(--bg); border: 1px solid var(--border); border-radius: 10px; padding: 10px 12px; }
.fc-lbl { font-size: 12px; color: var(--text-2); }
.fc-val { font-size: 17px; font-weight: 700; color: var(--text); margin-top: 2px; }
.fc-note { font-size: 12px; color: var(--muted); margin-top: 4px; }

.fc-proj { border: 1px dashed var(--border); border-radius: 10px; padding: 12px 14px; }
.fc-proj-head { display: flex; justify-content: space-between; gap: 10px; flex-wrap: wrap; font-size: 13px; font-weight: 700; color: var(--text); margin-bottom: 10px; }
.fc-tag { font-size: 11px; font-weight: 700; color: #92400e; background: #fef3c7; padding: 2px 8px; border-radius: 999px; }
.fc-proj-grid { display: grid; grid-template-columns: repeat(6, 1fr); gap: 10px; }
.fc-proj-grid .fc-val { font-size: 15px; }

.fc-links { display: flex; gap: 18px; flex-wrap: wrap; margin-top: 12px; }
.fc-link { font-size: 13px; font-weight: 700; color: var(--primary-text); text-decoration: none; }
.fc-link:hover { text-decoration: underline; }

.fin-real { display: flex; gap: 12px; align-items: flex-start; background: var(--surface-2); border: 1px solid var(--border); border-radius: 12px; padding: 14px 16px; margin-top: 18px; }
.fin-real .bi { font-size: 18px; color: var(--primary); margin-top: 1px; }
.fin-real b { font-size: 14px; color: var(--text); }
.fin-real p { margin: 3px 0 0; font-size: 13px; color: var(--text-2); }

@media (max-width: 900px) {
  .fin { padding: 20px 16px 40px; }
  .fin-totals { grid-template-columns: 1fr 1fr; }
  .fc-proj-grid { grid-template-columns: repeat(3, 1fr); }
}
@media (max-width: 520px) {
  .fc-grid { grid-template-columns: 1fr 1fr; }
  .fc-proj-grid { grid-template-columns: 1fr 1fr; }
}
</style>
