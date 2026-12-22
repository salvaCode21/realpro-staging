<template>
  <div class="bl">
    <div v-if="!rows.length || !total" class="none">{{ empty }}</div>
    <div v-for="(r, i) in rows" v-else :key="r.label" :class="['row', { click: clickable }]" tabindex="0"
      @click="clickable && $emit('pick', r)" @keydown.enter="clickable && $emit('pick', r)"
      @pointerenter="hi = i" @pointerleave="hi = null" @focus="hi = i" @blur="hi = null">
      <div class="lbl" :title="r.label">{{ r.label }}</div>
      <div class="track">
        <span class="fill" :style="{ width: Math.max(r.value ? 1.5 : 0, (r.value / max) * 100) + '%', background: r.color || color }"></span>
      </div>
      <div class="val">{{ format(r.value) }}</div>
      <div v-if="hi === i" class="tip"><b>{{ format(r.value) }}</b> {{ unit }} · {{ share(r.value) }}% of total<br /><span>{{ r.label }}</span><span v-if="r.note"> · {{ r.note }}</span></div>
    </div>
  </div>
</template>

<script setup>
// Ranked horizontal bars: label, thin bar from one baseline, one value at the tip.
import { computed, ref } from 'vue'
import { full } from './palette.js'

const props = defineProps({
  rows: { type: Array, default: () => [] }, // [{ label, value, color?, note? }]
  color: { type: String, default: '#257de0' },
  unit: { type: String, default: '' },
  empty: { type: String, default: 'No data yet' },
  clickable: { type: Boolean, default: false },
  format: { type: Function, default: full },
})
defineEmits(['pick'])
const hi = ref(null)
const max = computed(() => Math.max(1, ...props.rows.map((r) => r.value)))
const total = computed(() => props.rows.reduce((s, r) => s + r.value, 0))
const share = (v) => (total.value ? Math.round((v / total.value) * 1000) / 10 : 0)
</script>

<style scoped>
.bl { display: flex; flex-direction: column; gap: 6px; }
.none { font-size: 13px; color: var(--muted); padding: 12px 0; }
.row { position: relative; display: grid; grid-template-columns: minmax(90px, 34%) 1fr auto; gap: 10px; align-items: center; padding: 3px 4px; border-radius: 6px; outline: none; }
.row:hover, .row:focus-visible { background: var(--bg); }
.row.click { cursor: pointer; }
.lbl { font-size: 13px; color: var(--text); overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
.track { height: 10px; }
.fill { display: block; height: 10px; border-radius: 0 4px 4px 0; transition: width .4s ease; }
.val { font-size: 13px; font-weight: 700; color: var(--text); min-width: 28px; text-align: right; }
.tip { position: absolute; left: 36%; bottom: calc(100% + 2px); z-index: 5; pointer-events: none; background: var(--surface); border: 1px solid var(--border); border-radius: 8px; box-shadow: 0 6px 18px rgba(15,23,42,.12); padding: 6px 10px; font-size: 12px; color: var(--text-2); white-space: nowrap; }
.tip b { color: var(--text); }
</style>
