<template>
  <section id="seven-steps" class="steps-deck-section">
    <div class="deck" ref="deckEl">
      <div class="deck-header">
        <div class="brand-row">
          <div class="logo-circle"><img src="/images/logo.jpg" alt="WeGrowTogetherr" /></div>
          <div class="brand-name">WeGrowTogetherr</div>
        </div>
        <div class="counter-pill">{{ step + 1 }}/{{ steps.length }}</div>
      </div>

      <div class="stack-wrap" ref="stackWrapEl" @pointerdown="onPointerDown" @pointermove="onPointerMove" @pointerup="onPointerUp" @pointercancel="onPointerUp">
        <div
          v-for="(s, i) in steps"
          :key="i"
          class="card"
          :style="cardStyle(i)"
          :aria-hidden="i === step ? 'false' : 'true'"
          :tabindex="i === step ? 0 : -1"
        >
          <div class="top-row">
            <div>
              <div class="step-word">Step</div>
              <div class="step-num">{{ i + 1 }}</div>
            </div>
            <div class="pic-tile"><img :src="s.svg" alt="" /></div>
          </div>
          <div>
            <div class="title">{{ s.title }}</div>
            <p class="desc">{{ s.desc }}</p>
          </div>
          <div class="sticker">{{ s.tag }}</div>
        </div>
      </div>

      <div class="rain" v-if="step === steps.length - 1">
        <div
          v-for="(n, i) in rainNotes"
          :key="i"
          class="note"
          :class="{ anim: !reducedMotion }"
          :style="noteStyle(n, i)"
        >
          <span>₹{{ n.v }}</span><span class="wm"></span><span>{{ n.v }}</span>
        </div>
      </div>

      <div class="pips">
        <div v-for="(s, i) in steps" :key="i" class="pip" :class="{ done: i <= step }"></div>
      </div>

      <div class="bottom-bar">
        <button class="back-btn" :disabled="step === 0" aria-label="Previous step" @click="prev">‹</button>
        <button v-if="step < steps.length - 1" class="next-btn" aria-label="Next step" @click="next">
          Swipe next <span class="arrow">→</span>
        </button>
        <button v-else class="next-btn congrats" @click="next">Congratulations!</button>
      </div>

      <div class="sr-only" aria-live="polite">{{ liveText }}</div>
    </div>
  </section>
</template>

<script setup>
import { computed, ref } from 'vue'

const props = defineProps({ content: { type: Object, default: () => ({}) } })

// Positions 5/6 deliberately carry the swapped SVG/colour pairing per the owner's own
// correction ("Step 5 and Step 6 are interchanged") -- the illustration/colour moved together
// with its content, not left behind at the old position. Text itself comes from
// content.seven_steps, which already holds the swapped values (see the 28 Oct 2026 migration).
const STEP_META = [
  { svg: '/images/steps/01-register.svg', color: '#D4FF3F' },
  { svg: '/images/steps/02-find-buddies.svg', color: '#FF9ECF' },
  { svg: '/images/steps/03-vote-align.svg', color: '#FFFFFF' },
  { svg: '/images/steps/04-consensus.svg', color: '#FF7A1A' },
  { svg: '/images/steps/06-blockchain-record.svg', color: '#C9B6FF' },
  { svg: '/images/steps/05-own-earn.svg', color: '#1DEFD3' },
  { svg: '/images/steps/07-earn-grow-exit.svg', color: '#FFE14D' },
]

const steps = computed(() => {
  const ss = props.content.seven_steps || {}
  return STEP_META.map((m, idx) => {
    const n = idx + 1
    return {
      title: ss[`step_${n}_sub`] || '',
      desc: ss[`step_${n}_caption`] || '',
      tag: ss[`step_${n}_tag`] || '',
      svg: m.svg,
      color: m.color,
    }
  })
})

const NOTES = [
  { v: 10, fill: '#C49A74', border: '#6E4A2C' },
  { v: 20, fill: '#CFD978', border: '#6F7A1E' },
  { v: 50, fill: '#97DCEC', border: '#2B7F94' },
  { v: 100, fill: '#C6B8E6', border: '#5B4A8C' },
  { v: 200, fill: '#F4C653', border: '#9A6E0B' },
  { v: 500, fill: '#C4C1B4', border: '#5F5C50' },
]
const rainNotes = computed(() => Array.from({ length: 16 }, (_, i) => NOTES[i % NOTES.length]))

const reducedMotion = typeof window !== 'undefined' && window.matchMedia
  ? window.matchMedia('(prefers-reduced-motion: reduce)').matches
  : false

const step = ref(0)
const liveText = computed(() => {
  const s = steps.value[step.value]
  return s ? `Step ${step.value + 1} of ${steps.value.length}: ${s.title} / ${s.desc}` : ''
})

function next() {
  step.value = step.value < steps.value.length - 1 ? step.value + 1 : 0
}
function prev() {
  if (step.value > 0) step.value--
}

function cardTransform(d) {
  if (reducedMotion) return { t: 'translate(0,0)', o: d === 0 ? 1 : 0, z: d === 0 ? 10 : 1 }
  if (d < 0) return { t: 'translate(140%,-60px) rotate(30deg)', o: 0, z: 1 }
  if (d === 0) return { t: `translate(${dragOffset.value}px,0) rotate(${-2 + dragOffset.value / 20}deg)`, o: 1, z: 10 }
  if (d === 1) return { t: 'translateY(16px) scale(0.95) rotate(5deg)', o: 1, z: 9 }
  if (d === 2) return { t: 'translateY(32px) scale(0.90) rotate(-5deg)', o: 1, z: 8 }
  return { t: 'translateY(32px) scale(0.90) rotate(-5deg)', o: 0, z: 10 - d }
}

function cardStyle(i) {
  const d = i - step.value
  const t = cardTransform(d)
  return {
    background: steps.value[i]?.color,
    transform: t.t,
    opacity: t.o,
    zIndex: t.z,
    transition: dragging.value && d === 0 ? 'none' : undefined,
  }
}

function noteStyle(n, i) {
  const style = {
    background: n.fill,
    borderColor: n.border,
    left: ((i * 47 + 6) % 88) + '%',
  }
  if (!reducedMotion) {
    style.animationDelay = ((i * 0.41) % 3.4) + 's'
    style.animationDuration = (3 + (i % 4) * 0.35) + 's'
  } else {
    style.top = (20 + (i % 6) * 60) + 'px'
    style.transform = 'rotate(' + ((i % 2 === 0 ? 1 : -1) * (8 + (i % 5) * 6)) + 'deg)'
  }
  return style
}

// drag/swipe on the top card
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
  if (Math.abs(dx) > 90) {
    next()
  } else if (Math.abs(dx) < 4) {
    next() // treat as a tap
  }
}

function onKeydown(e) {
  if (e.key === 'ArrowRight') next()
  if (e.key === 'ArrowLeft') prev()
}
if (typeof window !== 'undefined') {
  window.addEventListener('keydown', onKeydown)
}
</script>

<style scoped>
.steps-deck-section {
  padding: 60px 20px;
  display: flex;
  justify-content: center;
  background: #3D5AFE;
}

.deck {
  --ink: #111111;
  --lime: #D4FF3F;
  --pink: #FF4FA3;
  width: 390px;
  max-width: 100%;
  background: #3D5AFE;
  border: 3px solid var(--ink);
  border-radius: 34px;
  padding: 24px 22px 34px;
  position: relative;
  overflow: hidden;
  box-shadow: 10px 10px 0 var(--ink);
  font-family: 'Space Grotesk', -apple-system, sans-serif;
}

.deck-header { display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 4px; }
.brand-row { display: flex; align-items: center; gap: 10px; }
.logo-circle { width: 42px; height: 42px; border-radius: 50%; background: #fff; border: 3px solid var(--ink); flex-shrink: 0; overflow: hidden; }
.logo-circle img { width: 100%; height: 100%; object-fit: cover; }
.brand-name { font-family: 'Bricolage Grotesque', sans-serif; font-weight: 800; font-size: 22px; color: #fff; }
.counter-pill { flex-shrink: 0; background: var(--ink); color: var(--lime); font-family: 'Bricolage Grotesque', sans-serif; font-weight: 800; font-size: 18px; border-radius: 999px; padding: 8px 16px; font-variant-numeric: tabular-nums; }

.stack-wrap { position: relative; width: 330px; max-width: 100%; height: 470px; margin: 40px auto 0; touch-action: pan-y; }
.card {
  position: absolute; inset: 0; width: 330px; max-width: 100%; height: 470px;
  border: 3px solid var(--ink); border-radius: 30px; box-shadow: 10px 10px 0 var(--ink);
  padding: 24px; display: flex; flex-direction: column; justify-content: space-between;
  transition: transform .55s cubic-bezier(.2,.9,.3,1.1), opacity .45s ease;
}
.card .top-row { display: flex; justify-content: space-between; align-items: flex-start; }
.card .step-word { font-family: 'Bricolage Grotesque', sans-serif; font-weight: 800; font-size: 34px; color: var(--ink); line-height: 1; margin-bottom: 4px; }
.card .step-num { font-family: 'Bricolage Grotesque', sans-serif; font-weight: 800; font-size: 112px; line-height: .85; color: transparent; -webkit-text-stroke: 3px var(--ink); }
.pic-tile { width: 156px; height: 156px; flex-shrink: 0; background: #fff; border: 3px solid var(--ink); border-radius: 28px; box-shadow: 5px 5px 0 var(--ink); transform: rotate(5deg); display: flex; align-items: center; justify-content: center; overflow: hidden; }
.pic-tile img { width: 146px; height: 146px; }
.card .title { font-family: 'Bricolage Grotesque', sans-serif; font-weight: 800; font-size: 30px; line-height: 1.02; color: var(--ink); margin: 0 0 10px; }
.card .desc { font-family: 'Space Grotesk', sans-serif; font-weight: 500; font-size: 17px; line-height: 1.45; color: var(--ink); margin: 0; }

.sticker {
  position: absolute; right: -14px; bottom: -14px; z-index: 11;
  background: var(--pink); color: #fff; border: 3px solid var(--ink); border-radius: 10px;
  padding: 6px 12px; font-family: 'Bricolage Grotesque', sans-serif; font-weight: 800; font-size: 15px;
  box-shadow: 5px 5px 0 var(--ink);
}
@media (prefers-reduced-motion: no-preference) {
  .sticker { animation: wiggle 2.6s ease-in-out infinite; }
}
@keyframes wiggle { 0%, 100% { transform: rotate(-6deg); } 50% { transform: rotate(6deg); } }

.pips { display: flex; gap: 6px; width: 330px; max-width: 100%; margin: 28px auto 0; }
.pip { flex: 1; height: 8px; border-radius: 4px; background: #fff; border: 2px solid var(--ink); }
.pip.done { background: var(--ink); }

.bottom-bar { display: flex; align-items: center; gap: 14px; margin-top: 22px; }
.back-btn { flex-shrink: 0; width: 64px; height: 64px; border-radius: 50%; background: #fff; border: 3px solid var(--ink); box-shadow: 5px 5px 0 var(--ink); display: flex; align-items: center; justify-content: center; font-size: 24px; cursor: pointer; transition: transform .12s; font-family: inherit; }
.back-btn:hover { transform: translate(-2px,-2px); }
.back-btn:active { transform: translate(4px,4px); box-shadow: 0 0 0 var(--ink); }
.back-btn:disabled { opacity: .4; cursor: default; }
.back-btn:disabled:hover { transform: none; }
.next-btn {
  flex: 1; height: 64px; border-radius: 999px; border: 3px solid var(--ink); box-shadow: 5px 5px 0 var(--ink);
  font-family: 'Bricolage Grotesque', sans-serif; font-weight: 800; font-size: 20px; cursor: pointer;
  display: flex; align-items: center; justify-content: center; gap: 10px; transition: transform .12s;
  background: var(--lime); color: var(--ink);
}
.next-btn:hover { transform: translate(-2px,-2px); }
.next-btn:active { transform: translate(4px,4px); box-shadow: 0 0 0 var(--ink); }
.next-btn .arrow { display: inline-block; }
.next-btn.congrats { background: var(--pink); color: #fff; }
@media (prefers-reduced-motion: no-preference) {
  .next-btn .arrow { animation: nudge 1.4s ease-in-out infinite; }
  .next-btn.congrats { animation: pulse 1.2s ease-in-out infinite; }
}
@keyframes nudge { 0%, 100% { transform: translateX(0); } 50% { transform: translateX(5px); } }
@keyframes pulse { 0%, 100% { transform: scale(1); } 50% { transform: scale(1.04); } }

.sr-only { position: absolute; width: 1px; height: 1px; overflow: hidden; clip: rect(0,0,0,0); white-space: nowrap; }

.rain { position: absolute; left: 0; right: 0; top: 170px; bottom: 0; overflow: hidden; pointer-events: none; z-index: 20; }
.note {
  position: absolute; top: 0; width: 68px; height: 32px; border-radius: 3px; border-width: 2px; border-style: solid;
  box-shadow: 2px 2px 0 rgba(0,0,0,.25);
  display: flex; align-items: center; justify-content: space-between; padding: 0 6px;
  font-family: 'Bricolage Grotesque', sans-serif; font-weight: 700; font-size: 11px; color: var(--ink);
}
.note .wm { width: 12px; height: 12px; border-radius: 50%; background: rgba(17,17,17,.18); }
@media (prefers-reduced-motion: no-preference) {
  .note.anim { animation: fall linear infinite; }
}
@keyframes fall {
  0% { transform: translate(0,-70px) rotate(0deg) rotateX(0); }
  25% { transform: translate(20px,170px) rotate(28deg) rotateX(60deg); }
  50% { transform: translate(-16px,410px) rotate(-22deg) rotateX(0); }
  75% { transform: translate(18px,640px) rotate(32deg) rotateX(60deg); }
  100% { transform: translate(-8px,920px) rotate(-12deg) rotateX(0); }
}

@media (max-width: 420px) {
  .deck { padding: 20px 16px 28px; }
  .stack-wrap, .card, .pips { width: 100%; }
}
</style>
