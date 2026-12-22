<template>
  <AppLayout>
    <div class="pg">
      <div class="pg-head">
        <h1>Saved properties</h1>
        <p>Properties you liked or saved. Tap the heart on any property to add or remove it.</p>
      </div>

      <div v-if="$page.props.flash?.status" class="flash">{{ $page.props.flash.status }}</div>

      <div v-if="!list.length" class="empty">
        <i class="bi bi-heart"></i>
        <div>You haven't saved any properties yet.</div>
        <Link href="/properties" class="ui-btn ui-btn-primary ui-btn-sm">Browse properties</Link>
      </div>

      <div v-else class="grid">
        <div v-for="p in list" :key="p.id" class="card">
          <Link :href="`/properties/${p.id}`" class="photo" :style="p.photo ? { backgroundImage: `url(${p.photo})` } : null">
            <i v-if="!p.photo" class="bi bi-building"></i>
            <span v-if="!p.available" class="unavail">No longer listed</span>
          </Link>
          <SaveButton class="heart" :property-id="p.id" :saved="true" />
          <div class="body">
            <Link :href="`/properties/${p.id}`" class="title">{{ p.title }}</Link>
            <div class="meta">
              <span v-if="p.ref" class="ref">{{ p.ref }}</span>
              <span v-if="p.address">{{ p.address }}</span>
            </div>
            <div class="stats">
              <div><div class="s-num">{{ p.price_lacs !== null ? '₹' + fmtLacs(p.price_lacs) : '—' }}</div><div class="s-lbl">Price</div></div>
              <div><div class="s-num">{{ p.yield_pct !== null ? p.yield_pct + '%' : '—' }}</div><div class="s-lbl">Gross yield</div></div>
              <div><div class="s-num">{{ p.area_sqft ? Math.round(p.area_sqft).toLocaleString('en-IN') + ' sq.ft' : '—' }}</div><div class="s-lbl">Area</div></div>
            </div>
            <div class="bar" :title="`${p.taken_pct}% of shares taken or requested`">
              <div class="bar-fill" :style="{ width: Math.min(p.taken_pct, 100) + '%' }"></div>
            </div>
            <div class="bar-lbl">{{ p.taken_pct }}% taken · {{ Math.max(0, 100 - p.taken_pct).toFixed(0) }}% open</div>
            <div class="foot">
              <span v-if="p.my_interest !== null" class="mine"><i class="bi bi-check-circle"></i> Your interest: {{ p.my_interest }}%</span>
              <span v-else class="saved-on">Saved {{ when(p.saved_at) }}</span>
              <div class="acts">
                <Link :href="`/properties/${p.id}`" class="ui-btn ui-btn-ghost ui-btn-sm">View</Link>
                <Link v-if="p.available && p.my_interest === null && p.taken_pct < 100" :href="`/properties/${p.id}?invest=1`" class="ui-btn ui-btn-primary ui-btn-sm">Invest</Link>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </AppLayout>
</template>

<script setup>
// 22 Dec 2026 -- "interactive property that they have like or save" (dashboard sidebar).
import { computed } from 'vue'
import { Link } from '@inertiajs/vue3'
import AppLayout from '@/Layouts/AppLayout.vue'
import SaveButton from '@/Components/SaveButton.vue'

const props = defineProps({ properties: { type: Array, default: () => [] }, tracker: Array })
const list = computed(() => props.properties)

function fmtLacs(l) {
  return l >= 100 ? (l / 100).toFixed(2).replace(/\.?0+$/, '') + ' Cr' : (+l).toFixed(2).replace(/\.?0+$/, '') + ' L'
}
function when(iso) {
  return new Date(iso).toLocaleDateString('en-IN', { day: 'numeric', month: 'short', year: 'numeric' })
}
</script>

<style scoped>
.pg { max-width: 1040px; margin: 0 auto; padding: 28px 24px 48px; }
.pg-head h1 { font-size: 24px; font-weight: 700; color: var(--text); margin: 0; letter-spacing: -.02em; }
.pg-head p { margin: 4px 0 20px; color: var(--text-2); font-size: 14px; }
.flash { background: rgba(15,118,110,.08); border: 1px solid rgba(15,118,110,.25); color: var(--primary-text); padding: 10px 14px; border-radius: 10px; font-size: 13px; margin-bottom: 14px; }
.empty { text-align: center; padding: 36px; background: var(--surface); border: 1px dashed var(--border); border-radius: 14px; color: var(--text-2); display: grid; gap: 10px; justify-items: center; }
.empty .bi { font-size: 28px; color: var(--muted); }

.grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(300px, 1fr)); gap: 16px; }
.card { position: relative; background: var(--surface); border: 1px solid var(--border); border-radius: 14px; overflow: hidden; display: flex; flex-direction: column; transition: box-shadow .15s, transform .15s; }
.card:hover { box-shadow: 0 6px 20px rgba(15,23,42,.08); transform: translateY(-2px); }
.photo { height: 150px; background: linear-gradient(135deg, var(--surface-2), var(--bg)) center/cover no-repeat; display: flex; align-items: center; justify-content: center; color: var(--muted); font-size: 32px; position: relative; text-decoration: none; }
.unavail { position: absolute; left: 8px; bottom: 8px; background: rgba(15,23,42,.75); color: #fff; font-size: 11px; padding: 3px 8px; border-radius: 6px; }
.heart { position: absolute !important; top: 10px; right: 10px; }
.body { padding: 14px 16px 16px; display: flex; flex-direction: column; gap: 8px; flex: 1; }
.title { font-weight: 700; color: var(--text); font-size: 15px; text-decoration: none; }
.title:hover { color: var(--primary-text); }
.meta { display: flex; gap: 8px; flex-wrap: wrap; font-size: 12px; color: var(--text-2); }
.ref { font-family: var(--font-mono); color: var(--muted); }
.stats { display: grid; grid-template-columns: repeat(3, 1fr); gap: 8px; background: var(--bg); border: 1px solid var(--border); border-radius: 10px; padding: 8px 10px; }
.s-num { font-weight: 700; font-size: 14px; color: var(--text); }
.s-lbl { font-size: 11px; color: var(--muted); }
.bar { height: 6px; background: var(--surface-2); border-radius: 999px; overflow: hidden; }
.bar-fill { height: 100%; background: var(--primary); border-radius: 999px; }
.bar-lbl { font-size: 11px; color: var(--text-2); margin-top: -4px; }
.foot { display: flex; justify-content: space-between; align-items: center; gap: 8px; margin-top: auto; padding-top: 4px; }
.mine { font-size: 12px; font-weight: 600; color: #166534; }
.saved-on { font-size: 12px; color: var(--muted); }
.acts { display: flex; gap: 6px; }
</style>
