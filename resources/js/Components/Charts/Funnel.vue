<template>
  <div class="fn">
    <div v-for="(s, i) in steps" :key="s.label" class="step" @pointerenter="hi = i" @pointerleave="hi = null">
      <div class="top">
        <span class="name"><span class="n">{{ i + 1 }}</span>{{ s.label }}</span>
        <span class="v">{{ full(s.value) }}</span>
      </div>
      <div class="track"><span :style="{ width: Math.max(s.value ? 1.5 : 0, (s.value / max) * 100) + '%', background: shade(i) }"></span></div>
      <div v-if="i > 0" :class="['conv', { low: rate(i) !== null && rate(i) < 30 }]">
        {{ rate(i) === null ? '—' : rate(i) + '%' }} of previous step<span v-if="hi === i"> · {{ overall(i) }}% of the first step</span>
      </div>
    </div>
  </div>
</template>

<script setup>
// Ordered stages, one hue stepped light->dark (ordinal ramp), with step conversion.
import { computed, ref } from 'vue'
import { full } from './palette.js'

const props = defineProps({ steps: { type: Array, default: () => [] } })
const RAMP = ['#84b9f3', '#519ced', '#257de0', '#1b64be', '#0f4a96', '#0e3d7e']
const hi = ref(null)
const max = computed(() => Math.max(1, ...props.steps.map((s) => s.value)))
const shade = (i) => RAMP[Math.min(RAMP.length - 1, Math.round((i / Math.max(1, props.steps.length - 1)) * (RAMP.length - 1)))]
const rate = (i) => (props.steps[i - 1].value ? Math.round((props.steps[i].value / props.steps[i - 1].value) * 1000) / 10 : null)
const overall = (i) => (props.steps[0].value ? Math.round((props.steps[i].value / props.steps[0].value) * 1000) / 10 : 0)
</script>

<style scoped>
.fn { display: flex; flex-direction: column; gap: 10px; }
.top { display: flex; justify-content: space-between; gap: 8px; font-size: 13px; margin-bottom: 4px; }
.name { color: var(--text); display: inline-flex; gap: 8px; align-items: center; }
.n { width: 18px; height: 18px; border-radius: 50%; background: var(--surface-2); color: var(--text-2); font-size: 11px; font-weight: 700; display: inline-flex; align-items: center; justify-content: center; }
.v { font-weight: 700; color: var(--text); }
.track { height: 12px; background: var(--surface-2); border-radius: 4px; overflow: hidden; }
.track span { display: block; height: 100%; border-radius: 0 4px 4px 0; transition: width .4s ease; }
.conv { font-size: 11px; color: var(--muted); margin-top: 3px; }
.conv.low { color: #b45309; }
</style>
