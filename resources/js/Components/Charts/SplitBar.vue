<template>
  <div class="sb">
    <div v-if="!total" class="none">{{ empty }}</div>
    <template v-else>
      <div class="bar" @pointerleave="hi = null">
        <span v-for="(r, i) in shown" :key="r.label" class="seg" tabindex="0"
          :style="{ width: (r.value / total) * 100 + '%', background: colorOf(r, i), opacity: hi === null || hi === i ? 1 : 0.35 }"
          @pointerenter="hi = i" @focus="hi = i" @blur="hi = null"></span>
      </div>
      <div class="legend">
        <span v-for="(r, i) in shown" :key="r.label" :class="{ dim: hi !== null && hi !== i }" @pointerenter="hi = i" @pointerleave="hi = null">
          <i :style="{ background: colorOf(r, i) }"></i>{{ r.label }} <b>{{ full(r.value) }}</b> <small>{{ pct(r.value) }}%</small>
        </span>
      </div>
    </template>
  </div>
</template>

<script setup>
// 100% split of one whole into parts (2px surface gaps), with a legend that carries every value.
import { computed, ref } from 'vue'
import { SERIES, full } from './palette.js'

const props = defineProps({
  rows: { type: Array, default: () => [] }, // [{ label, value, color? }]
  empty: { type: String, default: 'No data yet' },
})
const hi = ref(null)
const shown = computed(() => props.rows.filter((r) => r.value > 0))
const total = computed(() => shown.value.reduce((s, r) => s + r.value, 0))
const pct = (v) => Math.round((v / total.value) * 1000) / 10
const colorOf = (r, i) => r.color || SERIES[i % SERIES.length]
</script>

<style scoped>
.none { font-size: 13px; color: var(--muted); padding: 8px 0; }
.bar { display: flex; gap: 2px; height: 14px; border-radius: 4px; overflow: hidden; }
.seg { display: block; height: 100%; min-width: 3px; transition: opacity .15s; outline: none; }
.legend { display: flex; flex-wrap: wrap; gap: 6px 14px; margin-top: 8px; font-size: 12px; color: var(--text-2); }
.legend span { display: inline-flex; gap: 5px; align-items: center; cursor: default; transition: opacity .15s; }
.legend span.dim { opacity: .45; }
.legend i { width: 10px; height: 10px; border-radius: 3px; display: inline-block; }
.legend b { color: var(--text); }
.legend small { color: var(--muted); }
</style>
