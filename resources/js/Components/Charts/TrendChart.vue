<template>
  <div class="tc">
    <div v-if="series.length > 1" class="legend">
      <span v-for="s in series" :key="s.name"><i :style="{ background: s.color }"></i>{{ s.name }}</span>
    </div>
    <div v-if="!showTable" ref="box" class="plot" @pointermove="move" @pointerleave="hi = null">
      <svg v-if="w" :width="w" :height="height" role="img" :aria-label="ariaLabel">
        <!-- grid + y ticks -->
        <g v-for="t in ticks" :key="t">
          <line :x1="padL" :x2="w - padR" :y1="y(t)" :y2="y(t)" class="grid" />
          <text :x="padL - 8" :y="y(t) + 4" class="ytick">{{ compact(t) }}</text>
        </g>
        <!-- x labels -->
        <text v-for="i in xLabelIdx" :key="'x' + i" :x="x(i)" :y="height - 6" class="xtick" :text-anchor="i === 0 ? 'start' : i === labels.length - 1 ? 'end' : 'middle'">{{ labels[i] }}</text>
        <!-- area wash for single series -->
        <path v-if="series.length === 1" :d="area(series[0].data)" :fill="series[0].color" opacity="0.1" />
        <path v-for="s in series" :key="s.name" :d="line(s.data)" :stroke="s.color" fill="none" stroke-width="2" stroke-linejoin="round" stroke-linecap="round" />
        <!-- end dots -->
        <circle v-for="s in series" :key="'e' + s.name" :cx="x(labels.length - 1)" :cy="y(s.data[s.data.length - 1] || 0)" r="4" :fill="s.color" stroke="var(--surface, #fff)" stroke-width="2" />
        <!-- crosshair -->
        <g v-if="hi !== null">
          <line :x1="x(hi)" :x2="x(hi)" :y1="padT" :y2="height - padB" class="cross" />
          <circle v-for="s in series" :key="'h' + s.name" :cx="x(hi)" :cy="y(s.data[hi] || 0)" r="4.5" :fill="s.color" stroke="var(--surface, #fff)" stroke-width="2" />
        </g>
      </svg>
      <div v-if="hi !== null" class="tip" :style="tipStyle">
        <div class="tip-h">{{ labels[hi] }}<span v-if="bucket === 'week'"> (week)</span></div>
        <div v-for="s in series" :key="'t' + s.name" class="tip-r">
          <i :style="{ background: s.color }"></i><b>{{ full(s.data[hi]) }}</b><span>{{ s.name }}</span>
        </div>
      </div>
    </div>
    <table v-else class="tbl">
      <thead><tr><th>{{ bucket === 'month' ? 'Month' : bucket === 'week' ? 'Week of' : 'Day' }}</th><th v-for="s in series" :key="s.name" class="r">{{ s.name }}</th></tr></thead>
      <tbody><tr v-for="(l, i) in labels" :key="i"><td>{{ l }}</td><td v-for="s in series" :key="s.name" class="r">{{ full(s.data[i]) }}</td></tr></tbody>
    </table>
    <button class="tbl-toggle" @click="showTable = !showTable">{{ showTable ? 'Show chart' : 'View as table' }}</button>
  </div>
</template>

<script setup>
// Line chart (1-3 count series on one axis) with a crosshair tooltip listing every series.
import { computed, onBeforeUnmount, onMounted, ref } from 'vue'
import { compact, full } from './palette.js'

const props = defineProps({
  labels: { type: Array, default: () => [] },
  series: { type: Array, default: () => [] }, // [{ name, color, data: [] }]
  height: { type: Number, default: 240 },
  bucket: { type: String, default: 'day' },
})

const box = ref(null)
const w = ref(0)
const hi = ref(null)
const showTable = ref(false)
const padL = 44, padR = 14, padT = 12, padB = 26
let ro
onMounted(() => { ro = new ResizeObserver(([e]) => { w.value = Math.floor(e.contentRect.width) }); if (box.value) ro.observe(box.value) })
onBeforeUnmount(() => ro?.disconnect())

const maxV = computed(() => Math.max(1, ...props.series.flatMap((s) => s.data)))
const ticks = computed(() => {
  const raw = maxV.value / 4
  const mag = Math.pow(10, Math.floor(Math.log10(raw)))
  const step = [1, 2, 2.5, 5, 10].map((m) => m * mag).find((s) => s >= raw) || raw
  const out = []
  for (let v = 0; v <= maxV.value + step * 0.001; v += step) out.push(Math.round(v * 100) / 100)
  if (out[out.length - 1] < maxV.value) out.push(out[out.length - 1] + step)
  return out.filter((t) => Number.isInteger(t) || step < 1)
})
const top = computed(() => ticks.value[ticks.value.length - 1] || 1)
const x = (i) => padL + (props.labels.length <= 1 ? 0 : (i / (props.labels.length - 1)) * (w.value - padL - padR))
const y = (v) => padT + (1 - v / top.value) * (props.height - padT - padB)
const line = (d) => d.map((v, i) => `${i ? 'L' : 'M'}${x(i).toFixed(1)},${y(v || 0).toFixed(1)}`).join('')
const area = (d) => `${line(d)}L${x(d.length - 1)},${y(0)}L${x(0)},${y(0)}Z`
const xLabelIdx = computed(() => {
  const n = props.labels.length
  if (!n || !w.value) return []
  const fit = Math.max(2, Math.floor((w.value - padL) / 70))
  const every = Math.ceil(n / fit)
  const out = []
  for (let i = 0; i < n; i += every) out.push(i)
  if (out[out.length - 1] !== n - 1) { if (n - 1 - out[out.length - 1] < every / 2) out.pop(); out.push(n - 1) }
  return out
})
function move(e) {
  if (!props.labels.length || !box.value) return
  const r = box.value.getBoundingClientRect()
  const px = e.clientX - r.left
  const i = Math.round(((px - padL) / (w.value - padL - padR)) * (props.labels.length - 1))
  hi.value = Math.max(0, Math.min(props.labels.length - 1, i))
}
const tipStyle = computed(() => {
  const left = x(hi.value)
  return left > w.value * 0.6 ? { right: `${w.value - left + 12}px`, top: '8px' } : { left: `${left + 12}px`, top: '8px' }
})
const ariaLabel = computed(() => props.series.map((s) => `${s.name}: ${s.data.reduce((a, b) => a + b, 0)} total`).join('; '))
</script>

<style scoped>
.tc { position: relative; }
.legend { display: flex; gap: 14px; flex-wrap: wrap; font-size: 12px; color: var(--text-2); margin-bottom: 6px; }
.legend span { display: inline-flex; gap: 6px; align-items: center; }
.legend i { width: 14px; height: 3px; border-radius: 2px; display: inline-block; }
.plot { position: relative; width: 100%; touch-action: pan-y; }
svg { display: block; overflow: visible; }
.grid { stroke: var(--border); stroke-width: 1; }
.cross { stroke: var(--muted); stroke-width: 1; }
.ytick { font-size: 11px; fill: var(--muted); text-anchor: end; }
.xtick { font-size: 11px; fill: var(--muted); }
.tip { position: absolute; pointer-events: none; background: var(--surface); border: 1px solid var(--border); border-radius: 8px; box-shadow: 0 6px 18px rgba(15,23,42,.12); padding: 8px 10px; font-size: 12px; min-width: 130px; z-index: 5; }
.tip-h { font-weight: 700; color: var(--text); margin-bottom: 4px; }
.tip-r { display: flex; gap: 6px; align-items: center; color: var(--text-2); }
.tip-r i { width: 8px; height: 8px; border-radius: 50%; display: inline-block; }
.tip-r b { color: var(--text); min-width: 28px; }
.tbl-toggle { position: absolute; top: -30px; right: 0; background: none; border: 0; color: var(--primary-text); font: inherit; font-size: 12px; cursor: pointer; }
.tbl { width: 100%; border-collapse: collapse; font-size: 12px; }
.tbl th, .tbl td { padding: 5px 8px; border-bottom: 1px solid var(--border); text-align: left; color: var(--text); }
.tbl th { color: var(--muted); font-weight: 700; }
.r { text-align: right !important; }
</style>
