<template>
  <section class="steps" @keydown.right.prevent="next" @keydown.left.prevent="prev">
    <div class="steps-inner">
      <!-- Step list (desktop): click any step to jump to it -->
      <ol class="step-list" aria-label="Steps">
        <li v-for="(s, i) in steps" :key="i">
          <button
            type="button"
            class="step-item"
            :class="{ active: i === step, done: i < step }"
            :aria-current="i === step ? 'step' : undefined"
            @click="go(i)"
          >
            <span class="step-index">{{ pad(i + 1) }}</span>
            <span class="step-text">
              <span class="step-title">{{ s.title }}</span>
              <span v-if="i === step" class="step-desc">{{ s.desc }}</span>
            </span>
          </button>
        </li>
      </ol>

      <!-- Card stack: same swipe / tap / arrow-key pattern as before -->
      <div class="deck" tabindex="0" aria-roledescription="carousel" aria-label="Seven steps to grow">
        <div
          class="stack"
          @pointerdown="onPointerDown"
          @pointermove="onPointerMove"
          @pointerup="onPointerUp"
          @pointercancel="onPointerUp"
        >
          <article
            v-for="(s, i) in steps"
            :key="i"
            class="card"
            :style="cardStyle(i)"
            :aria-hidden="i === step ? 'false' : 'true'"
          >
            <div class="photo">
              <img :src="s.photo" alt="" draggable="false" loading="lazy" />
              <span class="photo-count">Step {{ pad(i + 1) }} / {{ pad(steps.length) }}</span>
            </div>
            <div class="body">
              <p v-if="s.tag" class="tag">{{ s.tag }}</p>
              <h3 class="title">{{ s.title }}</h3>
              <p class="desc">{{ s.desc }}</p>
            </div>
          </article>
        </div>

        <div class="progress" aria-hidden="true">
          <span v-for="(s, i) in steps" :key="i" :class="{ on: i <= step }"></span>
        </div>

        <div class="controls">
          <button type="button" class="ctrl-back" :disabled="step === 0" aria-label="Previous step" @click="prev">
            ←
          </button>
          <button type="button" class="ctrl-next" @click="next">
            <template v-if="step < steps.length - 1">Next step <span aria-hidden="true">→</span></template>
            <template v-else>Start again <span aria-hidden="true">↺</span></template>
          </button>
        </div>
        <p class="hint">Swipe the card or use the arrow keys</p>
      </div>
    </div>

    <div class="sr-only" aria-live="polite">{{ liveText }}</div>
  </section>
</template>

<script setup>
import { computed, ref } from 'vue'

const props = defineProps({ content: { type: Object, default: () => ({}) } })

// Real photographs (Unsplash licence, stored locally in public/images/home).
// Positions 5/6 keep the owner's earlier swap: text for both comes from content.seven_steps,
// which already holds the swapped values, so the photo order follows the same meaning:
// 5 = recorded/registered agreement, 6 = own & earn.
const PHOTOS = [
  '/images/home/lobby.webp',     // 1 register
  '/images/home/meeting.webp',   // 2 find co-owners
  '/images/home/team.webp',      // 3 vote & align
  '/images/home/handshake.webp', // 4 consensus
  '/images/home/office.webp',    // 5 record
  '/images/home/keys.webp',      // 6 own & earn
  '/images/home/villa.webp',     // 7 earn, grow, exit
]

const steps = computed(() => {
  const ss = props.content.seven_steps || {}
  return PHOTOS.map((photo, idx) => {
    const n = idx + 1
    return {
      title: ss[`step_${n}_sub`] || '',
      desc: ss[`step_${n}_caption`] || '',
      tag: ss[`step_${n}_tag`] || '',
      photo,
    }
  })
})

const reducedMotion = typeof window !== 'undefined' && window.matchMedia
  ? window.matchMedia('(prefers-reduced-motion: reduce)').matches
  : false

const step = ref(0)
const pad = (n) => String(n).padStart(2, '0')
const liveText = computed(() => {
  const s = steps.value[step.value]
  return s ? `Step ${step.value + 1} of ${steps.value.length}: ${s.title}. ${s.desc}` : ''
})

function next() {
  step.value = step.value < steps.value.length - 1 ? step.value + 1 : 0
}
function prev() {
  if (step.value > 0) step.value--
}
function go(i) {
  step.value = i
}

// Stack geometry: current card on top, the next two peek out underneath (no tilt).
function cardStyle(i) {
  const d = i - step.value
  let transform, opacity, z
  if (reducedMotion) {
    transform = 'none'; opacity = d === 0 ? 1 : 0; z = d === 0 ? 10 : 1
  } else if (d < 0) {
    transform = 'translateX(-115%) rotate(-4deg)'; opacity = 0; z = 1
  } else if (d === 0) {
    transform = `translateX(${dragOffset.value}px) rotate(${dragOffset.value / 40}deg)`; opacity = 1; z = 10
  } else if (d === 1) {
    transform = 'translateY(14px) scale(0.96)'; opacity = 1; z = 9
  } else if (d === 2) {
    transform = 'translateY(28px) scale(0.92)'; opacity = 1; z = 8
  } else {
    transform = 'translateY(28px) scale(0.92)'; opacity = 0; z = 10 - d
  }
  return {
    transform,
    opacity,
    zIndex: z,
    transition: dragging.value && d === 0 ? 'none' : undefined,
  }
}

// drag/swipe on the top card (tap also advances)
const dragging = ref(false)
const dragOffset = ref(0)
let startX = 0

function onPointerDown(e) {
  dragging.value = true
  startX = e.clientX
  dragOffset.value = 0
}
function onPointerMove(e) {
  if (!dragging.value) return
  dragOffset.value = e.clientX - startX
}
function onPointerUp() {
  if (!dragging.value) return
  const dx = dragOffset.value
  dragging.value = false
  dragOffset.value = 0
  if (dx > 90) prev()
  else if (dx < -90 || Math.abs(dx) < 4) next()
}
</script>

<style scoped>
.steps {
  --ink: #0b1f33;
  --muted: #5b6b7c;
  --line: #e2e8f0;
  --teal: #0f766e;
  padding: 0 24px 56px;
  font-family: 'Inter', ui-sans-serif, system-ui, sans-serif;
}
.steps-inner {
  max-width: 1120px;
  margin: 0 auto;
  display: grid;
  grid-template-columns: minmax(0, 1fr) 440px;
  gap: 64px;
  align-items: center;
}

/* ---- step list ---- */
.step-list { list-style: none; margin: 0; padding: 0; border-top: 1px solid var(--line); }
.step-list li { border-bottom: 1px solid var(--line); }
.step-item {
  width: 100%; display: flex; gap: 20px; align-items: flex-start; text-align: left;
  padding: 18px 4px; background: transparent; border: 0; cursor: pointer; font-family: inherit;
  color: var(--muted); transition: color .2s;
}
.step-item:hover { color: var(--ink); }
.step-index {
  flex-shrink: 0; width: 28px; padding-top: 2px; font-size: 13px; font-weight: 600;
  font-variant-numeric: tabular-nums; letter-spacing: .04em; color: #94a3b8;
}
.step-text { display: flex; flex-direction: column; gap: 6px; }
.step-title { font-size: 17px; font-weight: 600; line-height: 1.35; }
.step-desc { font-size: 15px; line-height: 1.6; color: var(--muted); max-width: 46ch; }
.step-item.done .step-index { color: var(--teal); }
.step-item.active { color: var(--ink); }
.step-item.active .step-index { color: var(--teal); }
.step-item.active .step-title { font-size: 20px; }

/* ---- deck ---- */
.deck { outline: none; }
.deck:focus-visible .stack { outline: 2px solid var(--teal); outline-offset: 8px; border-radius: 20px; }
.stack { position: relative; height: 500px; touch-action: pan-y; user-select: none; }
.card {
  position: absolute; inset: 0; display: flex; flex-direction: column; overflow: hidden;
  background: #fff; border: 1px solid var(--line); border-radius: 20px;
  box-shadow: 0 1px 2px rgba(11, 31, 51, .06), 0 12px 32px -12px rgba(11, 31, 51, .18);
  transform-origin: 50% 100%; cursor: grab;
  transition: transform .5s cubic-bezier(.2, .8, .2, 1), opacity .4s ease;
}
.card:active { cursor: grabbing; }
.photo { position: relative; height: 56%; flex-shrink: 0; background: #e2e8f0; }
.photo img { width: 100%; height: 100%; object-fit: cover; display: block; pointer-events: none; }
.photo-count {
  position: absolute; left: 16px; top: 16px; padding: 6px 10px; border-radius: 6px;
  background: rgba(255, 255, 255, .92); color: var(--ink); font-size: 12px; font-weight: 600;
  letter-spacing: .04em; font-variant-numeric: tabular-nums;
}
.body { padding: 24px 26px 28px; display: flex; flex-direction: column; gap: 10px; }
.tag {
  margin: 0; font-size: 12px; font-weight: 600; letter-spacing: .12em; text-transform: uppercase;
  color: var(--teal);
}
.title { margin: 0; font-size: 24px; font-weight: 700; line-height: 1.25; color: var(--ink); letter-spacing: -.01em; }
.desc {
  margin: 0; font-size: 15px; line-height: 1.6; color: var(--muted);
  display: -webkit-box; -webkit-line-clamp: 4; -webkit-box-orient: vertical; overflow: hidden;
}

.progress { display: flex; gap: 6px; margin-top: 44px; }
.progress span { flex: 1; height: 3px; border-radius: 2px; background: var(--line); transition: background .3s; }
.progress span.on { background: var(--teal); }

.controls { display: flex; gap: 12px; margin-top: 20px; }
.ctrl-back, .ctrl-next {
  height: 48px; border-radius: 8px; font-family: inherit; font-size: 15px; font-weight: 600;
  cursor: pointer; transition: background .2s, border-color .2s, color .2s;
}
.ctrl-back {
  width: 48px; flex-shrink: 0; background: #fff; color: var(--ink); border: 1px solid #cbd5e1;
}
.ctrl-back:hover:not(:disabled) { border-color: var(--ink); }
.ctrl-back:disabled { opacity: .4; cursor: default; }
.ctrl-next {
  flex: 1; display: inline-flex; align-items: center; justify-content: center; gap: 8px;
  background: var(--ink); color: #fff; border: 1px solid var(--ink);
}
.ctrl-next:hover { background: var(--teal); border-color: var(--teal); }
.hint { margin: 12px 0 0; text-align: center; font-size: 13px; color: #94a3b8; }

.sr-only { position: absolute; width: 1px; height: 1px; overflow: hidden; clip: rect(0, 0, 0, 0); white-space: nowrap; }

@media (max-width: 960px) {
  .steps-inner { grid-template-columns: 1fr; gap: 0; max-width: 440px; }
  .step-list { display: none; }
}
@media (max-width: 480px) {
  .steps { padding: 0 16px 48px; }
  .stack { height: 470px; }
  .title { font-size: 21px; }
}
</style>
