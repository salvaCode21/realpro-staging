<template>
  <AppLayout>
    <div class="pg">
      <div class="pg-head">
        <h1>History</h1>
        <p>Everything you've done across your properties: shares, votes, BATNA, MAQ and documents, newest first.</p>
      </div>

      <div v-if="!events.length" class="empty">
        <i class="bi bi-clock-history"></i>
        <div>Nothing recorded yet. Your shares, votes and signatures will appear here.</div>
      </div>

      <template v-else>
        <div class="filters">
          <div class="chips">
            <button v-for="c in categories" :key="c" :class="['chip', { on: cat === c }]" @click="cat = c">
              {{ c }}<span class="cnt">{{ counts[c] }}</span>
            </button>
          </div>
          <select v-if="properties.length > 1" v-model="prop" class="sel" aria-label="Filter by property">
            <option value="">All properties</option>
            <option v-for="p in properties" :key="p.group_id" :value="p.group_id">{{ p.title }}</option>
          </select>
        </div>

        <div v-if="!grouped.length" class="empty small">No events match these filters.</div>

        <div v-for="g in grouped" :key="g.day" class="day">
          <div class="day-lbl">{{ g.day }}</div>
          <div class="tl">
            <div v-for="(e, i) in g.items" :key="i" class="ev">
              <span :class="['dot', 'c-' + e.category.toLowerCase()]"><i :class="['bi', icon(e.category)]"></i></span>
              <div class="ev-body">
                <div class="ev-text">{{ e.text }}</div>
                <div class="ev-meta">
                  <span :class="['cat', 'c-' + e.category.toLowerCase()]">{{ e.category }}</span>
                  <Link :href="`/groups/${e.group_id}`" class="ev-prop">{{ e.property }}</Link>
                  <span class="ev-time">{{ time(e.at) }}</span>
                </div>
              </div>
            </div>
          </div>
        </div>
      </template>
    </div>
  </AppLayout>
</template>

<script setup>
// 22 Dec 2026 -- History (dashboard sidebar): the user's own vote_history + signatures.
import { computed, ref } from 'vue'
import { Link } from '@inertiajs/vue3'
import AppLayout from '@/Layouts/AppLayout.vue'

const props = defineProps({
  events: { type: Array, default: () => [] },
  properties: { type: Array, default: () => [] },
  tracker: Array,
})

const ORDER = ['All', 'Share', 'DB', 'MH', 'MI', 'BATNA', 'MAQ', 'Documents', 'Other']
const cat = ref('All')
const prop = ref('')

const byProp = computed(() => props.events.filter((e) => !prop.value || e.group_id === prop.value))
const counts = computed(() => {
  const c = { All: byProp.value.length }
  byProp.value.forEach((e) => { c[e.category] = (c[e.category] || 0) + 1 })
  return c
})
const categories = computed(() => ORDER.filter((c) => c === 'All' || counts.value[c]))

const grouped = computed(() => {
  const out = []
  byProp.value.filter((e) => cat.value === 'All' || e.category === cat.value).forEach((e) => {
    const day = new Date(e.at).toLocaleDateString('en-IN', { weekday: 'short', day: 'numeric', month: 'short', year: 'numeric' })
    let g = out[out.length - 1]
    if (!g || g.day !== day) { g = { day, items: [] }; out.push(g) }
    g.items.push(e)
  })
  return out
})

function time(iso) { return new Date(iso).toLocaleTimeString('en-IN', { hour: 'numeric', minute: '2-digit' }) }
function icon(c) {
  return { Share: 'bi-pie-chart', DB: 'bi-check2-square', MH: 'bi-star', MI: 'bi-arrow-repeat', BATNA: 'bi-signpost-split', MAQ: 'bi-people', Documents: 'bi-file-earmark-text' }[c] || 'bi-dot'
}
</script>

<style scoped>
.pg { max-width: 860px; margin: 0 auto; padding: 28px 24px 48px; }
.pg-head h1 { font-size: 24px; font-weight: 700; color: var(--text); margin: 0; letter-spacing: -.02em; }
.pg-head p { margin: 4px 0 18px; color: var(--text-2); font-size: 14px; }
.empty { text-align: center; padding: 36px; background: var(--surface); border: 1px dashed var(--border); border-radius: 14px; color: var(--text-2); display: grid; gap: 10px; justify-items: center; }
.empty.small { padding: 20px; }
.empty .bi { font-size: 28px; color: var(--muted); }

.filters { display: flex; justify-content: space-between; align-items: center; gap: 12px; flex-wrap: wrap; margin-bottom: 18px; }
.chips { display: flex; gap: 6px; flex-wrap: wrap; }
.chip { border: 1px solid var(--border); background: var(--surface); color: var(--text-2); padding: 6px 12px; border-radius: 999px; font: inherit; font-size: 13px; cursor: pointer; display: inline-flex; gap: 6px; align-items: center; }
.chip.on { background: var(--primary); border-color: var(--primary); color: #fff; }
.cnt { font-size: 11px; opacity: .75; }
.sel { border: 1px solid var(--border); background: var(--surface); color: var(--text); border-radius: 8px; padding: 7px 10px; font: inherit; font-size: 13px; }

.day { margin-bottom: 18px; }
.day-lbl { font-size: 12px; font-weight: 700; color: var(--muted); text-transform: uppercase; letter-spacing: .04em; margin-bottom: 8px; }
.tl { border-left: 2px solid var(--border); margin-left: 13px; padding-left: 0; }
.ev { display: flex; gap: 12px; align-items: flex-start; margin-left: -14px; padding: 6px 0; }
.dot { width: 26px; height: 26px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 12px; flex-shrink: 0; border: 2px solid var(--bg); background: var(--surface-2); color: var(--text-2); }
.ev-body { background: var(--surface); border: 1px solid var(--border); border-radius: 10px; padding: 9px 12px; flex: 1; }
.ev-text { font-size: 14px; color: var(--text); }
.ev-meta { display: flex; gap: 10px; align-items: center; flex-wrap: wrap; margin-top: 4px; font-size: 12px; }
.cat { font-weight: 700; font-size: 11px; padding: 1px 8px; border-radius: 999px; background: var(--surface-2); color: var(--text-2); }
.ev-prop { color: var(--text-2); text-decoration: none; }
.ev-prop:hover { color: var(--primary-text); text-decoration: underline; }
.ev-time { color: var(--muted); margin-left: auto; }

/* Category tints: icon + label always shown with the colour */
.c-share { background: #e0f2fe; color: #075985; }
.c-db { background: rgba(15,118,110,.12); color: var(--primary-text); }
.c-mh, .c-mi { background: #ede9fe; color: #5b21b6; }
.c-batna { background: #fef3c7; color: #92400e; }
.c-maq { background: #ffedd5; color: #9a3412; }
.c-documents { background: #dcfce7; color: #166534; }
</style>
