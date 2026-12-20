<template>
  <!-- 20 Dec 2026: full-width photo band holding the story paragraph and the platform facts
       (layout reference supplied by the owner; all text is the site's own). -->
  <section ref="root" class="band" :style="{ '--p': progress, '--shift': shift + 'px' }">
    <div class="band-bg" aria-hidden="true">
      <img src="/images/home/ocean-villa.jpg" alt="" loading="lazy" />
    </div>

    <div class="band-inner">
      <p class="eyebrow" :class="{ in: shown }">Why WeGrowTogetherr</p>

      <!-- story: sentences brighten as you scroll; key phrases set in italic -->
      <p v-if="sentences.length" ref="storyEl" class="story" :class="{ in: shown }">
        <span v-for="(s, i) in sentences" :key="i" class="sent" :class="{ lit: i < litCount }">
          <template v-for="(seg, j) in s" :key="j"><em v-if="seg.key" class="key">{{ seg.t }}</em><template v-else>{{ seg.t }}</template></template>
        </span>
      </p>

      <div class="rule" :class="{ in: shown }" aria-hidden="true"></div>

      <!-- facts with count-up -->
      <dl ref="statsEl" class="stats">
        <div v-for="(s, i) in stats" :key="s.label" class="stat" :class="{ in: statsShown }" :style="{ '--d': i * 110 + 'ms' }"
             :tabindex="s.href ? 0 : -1" :role="s.href ? 'link' : null"
             @click="s.href && go(s.href)" @keydown.enter="s.href && go(s.href)">
          <i :class="['bi', s.icon, 'stat-icon']" aria-hidden="true"></i>
          <dt class="stat-num"><span class="tabular-nums">{{ counts[i] }}</span>{{ s.suffix }}</dt>
          <dd class="stat-label">{{ s.label }}</dd>
          <div v-if="s.viz === 'dots'" class="stat-dots" aria-hidden="true">
            <span v-for="n in s.to" :key="n" :class="{ on: counts[i] >= n }" :style="{ '--k': n }"></span>
          </div>
          <div v-else class="stat-bar" aria-hidden="true"><span :style="{ width: counts[i] + '%' }"></span></div>
          <p class="stat-more">{{ s.more }} <span v-if="s.href" aria-hidden="true">→</span></p>
        </div>
      </dl>
    </div>
  </section>
</template>

<script setup>
import { computed, reactive, ref, onMounted, onBeforeUnmount } from 'vue'

const props = defineProps({ content: { type: Object, default: () => ({}) } })

// Background: "A view of the pool and the ocean at dusk", Ahmet Cotur, Pexels License (pexels.com/photo/28054848).
// Facts about how the platform works (from the consensus engine's own rules) -- not marketing numbers.
const stats = [
  { to: 3, suffix: '', viz: 'dots', icon: 'bi-ui-checks', label: 'deal-breaker questions agreed before purchase',
    more: 'Ownership structure, early exit and distress exit, all agreed up front.' },
  { to: 90, suffix: '%', viz: 'bar', icon: 'bi-people', label: 'consensus needed on each deal-breaker',
    more: 'Weighted by stake, so every share counts in the decision.' },
  { to: 100, suffix: '%', viz: 'bar', icon: 'bi-pie-chart', label: 'of the stake filled before the property is bought',
    more: 'No purchase until every share of the property has an owner.' },
  { to: 7, suffix: '', viz: 'dots', icon: 'bi-signpost-split', label: 'clear steps from sign-up to ownership',
    more: 'See each step', href: '#seven-steps' },
]

// Story paragraph (admin text) split into sentences; phrases worth noticing are set in italic.
const KEY_PHRASES = ['Consensus Engine', 'like-minded partners', 'legal share', 'in your name', 'on the title', 'earns from the rent', 'shares in the growth']
const sentences = computed(() => {
  const text = (props.content.right_partners_hero?.narrative || '').trim()
  if (!text) return []
  const parts = text.match(/[^.!?]+[.!?]+["')\]]*\s*|[^.!?]+$/g) || [text]
  const rx = new RegExp(`(${KEY_PHRASES.map(p => p.replace(/[.*+?^${}()|[\]\\]/g, '\\$&')).join('|')})`, 'gi')
  return parts.map(p => p.split(rx).filter(Boolean).map(t => ({ t, key: KEY_PHRASES.some(k => k.toLowerCase() === t.toLowerCase()) })))
})

function go(href) {
  if (href.startsWith('#')) document.querySelector(href)?.scrollIntoView({ behavior: 'smooth' })
}

// ---- scroll: reading progress (lights sentences) + gentle background parallax ----
const root = ref(null)
const storyEl = ref(null)
const statsEl = ref(null)
const progress = ref(0)
const shift = ref(0)
const shown = ref(false)
const litCount = computed(() => Math.ceil(progress.value * sentences.value.length))
let rafId = 0
function measure() {
  rafId = 0
  const vh = window.innerHeight
  const band = root.value?.getBoundingClientRect()
  if (band) shift.value = Math.round((band.top + band.height / 2 - vh / 2) * -0.12)
  const r = storyEl.value?.getBoundingClientRect()
  if (r) {
    const start = vh * 0.9, end = vh * 0.55
    const p = (start - r.top) / ((start - end) + r.height)
    progress.value = Math.max(progress.value, Math.min(1, Math.max(0, p)))  // never un-lights
  }
}
const onScroll = () => { if (!rafId) rafId = requestAnimationFrame(measure) }

// ---- count-up once the facts row is in view ----
const counts = reactive(stats.map(() => 0))
const statsShown = ref(false)
let raf = 0
function runCounters() {
  const dur = 1600, start = performance.now()
  const tick = now => {
    let done = true
    stats.forEach((s, i) => {
      const t = Math.min(1, Math.max(0, (now - start - i * 150) / dur))
      counts[i] = Math.round(s.to * (1 - Math.pow(1 - t, 3)))
      if (t < 1) done = false
    })
    if (!done) raf = requestAnimationFrame(tick)
  }
  raf = requestAnimationFrame(tick)
}

let io
onMounted(() => {
  const reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches
  if (reduce || !('IntersectionObserver' in window)) {
    shown.value = statsShown.value = true; progress.value = 1
    stats.forEach((s, i) => { counts[i] = s.to })
    return
  }
  io = new IntersectionObserver(entries => {
    entries.forEach(en => {
      if (!en.isIntersecting) return
      if (en.target === root.value) shown.value = true
      if (en.target === statsEl.value) { statsShown.value = true; runCounters() }
      io.unobserve(en.target)
    })
  }, { threshold: 0.25 })
  if (root.value) io.observe(root.value)
  if (statsEl.value) io.observe(statsEl.value)
  window.addEventListener('scroll', onScroll, { passive: true })
  window.addEventListener('resize', onScroll, { passive: true })
  measure()
})
onBeforeUnmount(() => {
  io?.disconnect()
  window.removeEventListener('scroll', onScroll)
  window.removeEventListener('resize', onScroll)
  cancelAnimationFrame(rafId); cancelAnimationFrame(raf)
})
</script>

<style scoped>
.band {
  --cream: #fbf6ee; --sand: #ead9bf; --muted: rgba(251, 246, 238, .72);
  --serif: var(--font-serif);
  --mono: ui-monospace, 'SFMono-Regular', Menlo, Consolas, monospace;
  position: relative; isolation: isolate; overflow: hidden; color: var(--cream);
}
.band-bg { position: absolute; inset: -60px 0; z-index: -2; }
.band-bg img { width: 100%; height: 100%; object-fit: cover; object-position: center 55%; transform: translateY(var(--shift, 0)) scale(1.06); will-change: transform; }
.band::before {
  content: ''; position: absolute; inset: 0; z-index: -1;
  background:
    radial-gradient(120% 80% at 50% 30%, rgba(70, 42, 16, .32), rgba(28, 16, 6, .62) 72%),
    linear-gradient(to bottom, rgba(36, 22, 9, .5), rgba(60, 36, 14, .22) 45%, rgba(22, 13, 5, .8));
}

.band-inner { max-width: 1180px; margin: 0 auto; padding: clamp(64px, 8vw, 104px) 24px clamp(48px, 6vw, 72px); text-align: center; }

/* fade-up entrances */
.eyebrow, .story, .rule { opacity: 0; transform: translateY(18px); transition: opacity .9s ease, transform .9s cubic-bezier(.2,.7,.2,1); }
.eyebrow.in, .story.in, .rule.in { opacity: 1; transform: none; }
.story { transition-delay: .12s; }
.rule { transition-delay: .25s; }

.eyebrow { margin: 0 0 22px; font-family: var(--mono); font-size: 13px; letter-spacing: .38em; text-transform: uppercase; color: var(--muted); }

.story {
  max-width: 900px; margin: 0 auto; text-shadow: 0 2px 18px rgba(0, 0, 0, .35);
  font-family: var(--serif); font-size: clamp(19px, 1.9vw, 26px); line-height: 1.6; letter-spacing: -.005em;
}
.sent { color: rgba(251, 246, 238, .36); transition: color .7s ease, text-shadow .3s ease; }
.sent.lit { color: var(--cream); }
.sent:hover { text-shadow: 0 0 24px rgba(255, 236, 205, .45); }
.key { font-style: italic; color: rgba(234, 217, 191, .5); transition: color .7s ease; }
.sent.lit .key { color: var(--sand); }

.rule { height: 1px; max-width: 820px; margin: clamp(28px, 3.5vw, 44px) auto clamp(20px, 2.5vw, 28px); background: linear-gradient(90deg, transparent, rgba(251,246,238,.35), transparent); }

/* facts */
.stats { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); margin: 0; }
.stat {
  position: relative; padding: 22px 18px 24px; border-radius: 22px; outline: none;
  display: flex; flex-direction: column; align-items: center;
  opacity: 0; transform: translateY(22px);
  transition: opacity .8s ease var(--d), transform .8s cubic-bezier(.2,.7,.2,1) var(--d), background .35s ease, box-shadow .35s ease;
}
.stat.in { opacity: 1; transform: none; }
.stat + .stat::before { content: ''; position: absolute; left: 0; top: 18%; bottom: 18%; width: 1px; background: rgba(251, 246, 238, .22); }
.stat:hover, .stat:focus-visible {
  background: rgba(255, 255, 255, .07); box-shadow: inset 0 0 0 1px rgba(255, 255, 255, .14);
  backdrop-filter: blur(6px); -webkit-backdrop-filter: blur(6px); transform: translateY(-4px);
}
.stat[role='link'] { cursor: pointer; }
.stat-icon { font-size: 24px; color: var(--cream); margin-bottom: 12px; transition: transform .4s cubic-bezier(.2,.7,.2,1); }
.stat:hover .stat-icon { transform: translateY(-3px) scale(1.1); }
.stat-num { font-family: var(--serif); font-size: clamp(40px, 4.6vw, 60px); font-weight: 400; line-height: 1; color: var(--cream); letter-spacing: -.01em; }
.stat-label { margin: 14px 0 0; max-width: 230px; font-family: var(--mono); font-size: 11px; line-height: 1.6; letter-spacing: .18em; text-transform: uppercase; color: var(--muted); }

/* the animated line under each number (same teal as before) */
.stat-dots { margin-top: 16px; display: flex; gap: 6px; justify-content: center; }
.stat-dots span { width: 8px; height: 8px; border-radius: 999px; background: rgba(251, 246, 238, .22); transition: background .3s, transform .3s; }
.stat-dots span.on { background: #0d9488; transform: scale(1.15); }
.stat:hover .stat-dots span.on { animation: dot-pop .5s ease both; animation-delay: calc(var(--k) * 45ms); }
@keyframes dot-pop { 50% { transform: scale(1.55); } }
.stat-bar { margin-top: 16px; width: 100%; max-width: 180px; height: 6px; border-radius: 999px; overflow: hidden; background: rgba(251, 246, 238, .22); }
.stat-bar span { display: block; height: 100%; border-radius: 999px; background: linear-gradient(90deg, #14b8a6, #0f766e); }

.stat-more { margin: 0; max-width: 230px; font-size: 13px; line-height: 1.5; color: var(--cream); max-height: 0; opacity: 0; overflow: hidden; transition: max-height .4s ease, opacity .3s ease, margin .3s ease; }
.stat:hover .stat-more, .stat:focus-visible .stat-more { max-height: 4.5rem; opacity: 1; margin-top: 12px; }
.stat[role='link'] .stat-more { font-weight: 600; color: var(--sand); }

@media (max-width: 860px) {
  .stats { grid-template-columns: repeat(2, minmax(0, 1fr)); row-gap: 8px; }
  .stat:nth-child(3)::before { display: none; }
}
@media (hover: none) { .stat-more { max-height: 4.5rem; opacity: 1; margin-top: 12px; } }
@media (prefers-reduced-motion: reduce) {
  .band-bg img { transform: none; }
  .eyebrow, .story, .rule, .stat, .sent, .key { transition: none; opacity: 1; transform: none; }
}
</style>
