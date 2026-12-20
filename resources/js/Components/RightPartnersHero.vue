<template>
  <section class="rph" ref="root">
    <h2 class="headline reveal" :class="{ shown: visible.headline }" data-reveal="headline">
      <span class="line">{{ content.right_partners_hero?.headline_line1 }}</span>
      <span class="line accent"><span class="hl-underline">{{ content.right_partners_hero?.headline_line2 }}</span></span>
    </h2>

    <div class="pillars" data-reveal="pillars">
      <div
        v-for="(p, i) in pillars"
        :key="i"
        class="pillar"
        :class="{ shown: visible.pillars }"
        :style="{ '--d': `${i * 120}ms` }"
      >
        <div class="pillar-top">
          <span class="pillar-icon"><i :class="['bi', p.icon]"></i></span>
          <span class="pillar-num">0{{ i + 1 }}</span>
        </div>
        <p class="pillar-text">{{ p.text }}</p>
      </div>
    </div>

    <div class="cta-row reveal" :class="{ shown: visible.pillars }">
      <button class="btn-primary fx-btn" @click="router.visit('/create-your-growth-story')">{{ content.right_partners_hero?.cta_get_started_label }} →</button>
      <button class="btn-ghost fx-btn" @click="scrollToWhy">{{ content.right_partners_hero?.cta_learn_more_label }}</button>
    </div>

    <!-- 20 Dec 2026: comparison redesigned -- dark stage, story-style progress, tilt cards, animated VS.
         All text comes from the admin content (market_comparison), unchanged. -->
    <div
      class="market reveal"
      :class="{ shown: visible.market, paused }"
      data-reveal="market"
      tabindex="0"
      aria-roledescription="carousel"
      :aria-label="content.market_comparison?.title"
      @mouseenter="paused = true"
      @mouseleave="paused = false; resetTilt()"
      @keydown.left.prevent="prevSlide"
      @keydown.right.prevent="nextSlide"
      @touchstart.passive="onTouchStart"
      @touchend.passive="onTouchEnd"
    >
      <span class="glow g1" aria-hidden="true"></span>
      <span class="glow g2" aria-hidden="true"></span>
      <div class="market-bg" aria-hidden="true"></div>

      <div class="market-inner">

      <h3 class="market-title">{{ content.market_comparison?.title }}</h3>
      <p class="market-sub">{{ content.market_comparison?.subtitle }}</p>

      <!-- story-style progress: one segment per comparison, click to jump -->
      <div v-if="rows.length > 1" class="segments" role="tablist">
        <button v-for="(r, i) in rows" :key="i" role="tab" :aria-selected="i === slide"
                :aria-label="`Show comparison ${i + 1}`"
                :class="['seg', { done: i < slide, active: i === slide }]" @click="goTo(i)">
          <span v-if="i === slide" :key="`s${slide}`" class="seg-fill" :class="{ still: !autoplay }" @animationend="onSegmentDone"
                :style="{ animationDuration: AUTOPLAY_MS + 'ms' }"></span>
        </button>
      </div>

      <Transition name="cmp" mode="out-in">
        <div v-if="rows.length" :key="slide" class="stage" :class="direction > 0 ? 'dir-next' : 'dir-prev'"
             @mousemove="tilt">
          <article class="card card-market" :class="{ dim: focus === 'ours' }" @mouseenter="focus = 'market'" @mouseleave="focus = null">
            <figure class="card-img"><img :src="pics[slide % pics.length].market" alt="" loading="lazy" /></figure>
            <header class="card-head">
              <span class="tag"><i class="bi bi-graph-down-arrow"></i> {{ content.market_comparison?.tag_market }}</span>
              <span v-if="topic(rows[slide].market, content.market_comparison?.tag_market)" class="chip">
                {{ topic(rows[slide].market, content.market_comparison?.tag_market) }}
              </span>
            </header>
            <p class="card-text" v-html="fmt(rows[slide].market, content.market_comparison?.tag_market)"></p>
          </article>

          <div class="vs" aria-hidden="true"><span>VS</span></div>

          <article class="card card-ours" :class="{ dim: focus === 'market' }" @mouseenter="focus = 'ours'" @mouseleave="focus = null">
            <span class="badge" aria-hidden="true"><i class="bi bi-check-lg"></i></span>
            <figure class="card-img"><img :src="pics[slide % pics.length].ours" alt="" loading="lazy" /></figure>
            <header class="card-head">
              <span class="tag ours"><i class="bi bi-people-fill"></i> {{ content.market_comparison?.tag_ours }}</span>
              <span v-if="topic(rows[slide].ours, content.market_comparison?.tag_ours)" class="chip ours">
                {{ topic(rows[slide].ours, content.market_comparison?.tag_ours) }}
              </span>
            </header>
            <p class="card-text" v-html="fmt(rows[slide].ours, content.market_comparison?.tag_ours)"></p>
          </article>
        </div>
      </Transition>

      <div class="market-nav" v-if="rows.length > 1">
        <button class="nav-btn" @click="prevSlide" aria-label="Previous comparison"><i class="bi bi-arrow-left"></i></button>
        <span class="counter" aria-live="polite"><b>{{ String(slide + 1).padStart(2, '0') }}</b> / {{ String(rows.length).padStart(2, '0') }}</span>
        <button class="nav-btn" @click="nextSlide" aria-label="Next comparison"><i class="bi bi-arrow-right"></i></button>
      </div>
      </div>
    </div>
  </section>
</template>

<script setup>
import { computed, ref, reactive, onMounted, onBeforeUnmount } from 'vue'
import { router } from '@inertiajs/vue3'

const props = defineProps({ content: { type: Object, default: () => ({}) } })

const rows = computed(() => {
  const mc = props.content.market_comparison || {}
  return [1, 2, 3, 4]
    .map(n => ({ market: mc[`row${n}_market`], ours: mc[`row${n}_ours`] }))
    .filter(r => r.market || r.ours)
})

// The three admin-written explainer paragraphs, shown as numbered cards.
const pillars = computed(() => {
  const h = props.content.right_partners_hero || {}
  return [
    { icon: 'bi-search', text: h.para_spot },
    { icon: 'bi-people', text: h.para_wegrow },
    { icon: 'bi-shield-check', text: h.para_every },
  ].filter(p => p.text)
})

// Comparison slider: progress segments, arrows, keys, swipe. Auto-advance is driven by the
// active segment's fill animation (animationend), so it pauses exactly when the fill pauses.
const AUTOPLAY_MS = 7000

// Card photos per comparison (site's own photos, decorative): market side vs our side.
const pics = [
  { market: '/images/home/office.webp',  ours: '/images/home/house.webp' },     // REITs fund slice vs your chosen property
  { market: '/images/home/lobby.webp',   ours: '/images/home/keys.webp' },      // company wrapper vs owning the actual place
  { market: '/images/home/meeting.webp', ours: '/images/home/team.webp' },      // promoter decides vs partners decide
  { market: '/images/home/tower.webp',   ours: '/images/home/handshake.webp' }, // big scheme vs a small group
]
const slide = ref(0)
const direction = ref(1)
const paused = ref(false)
const autoplay = ref(true)

function goTo(i) {
  if (!rows.value.length || i === slide.value) return
  direction.value = i > slide.value ? 1 : -1
  slide.value = (i + rows.value.length) % rows.value.length
}
function nextSlide() { direction.value = 1; slide.value = (slide.value + 1) % rows.value.length }
function prevSlide() { direction.value = -1; slide.value = (slide.value - 1 + rows.value.length) % rows.value.length }
function onSegmentDone() { if (autoplay.value && !document.hidden) nextSlide() }

// Hover focus (the other card dims) and a gentle 3D tilt that follows the pointer.
const focus = ref(null)
function tilt(e) {
  const card = e.target.closest?.('.card')
  if (!card) return
  const r = card.getBoundingClientRect()
  card.style.setProperty('--ry', (((e.clientX - r.left) / r.width - 0.5) * 8).toFixed(2) + 'deg')
  card.style.setProperty('--rx', (((e.clientY - r.top) / r.height - 0.5) * -8).toFixed(2) + 'deg')
  card.style.setProperty('--mx', ((e.clientX - r.left) / r.width * 100).toFixed(1) + '%')
  card.style.setProperty('--my', ((e.clientY - r.top) / r.height * 100).toFixed(1) + '%')
}
function resetTilt() {
  focus.value = null
  root.value?.querySelectorAll('.market .card').forEach(c => { c.style.removeProperty('--rx'); c.style.removeProperty('--ry') })
}

let touchX = null
function onTouchStart(e) { touchX = e.changedTouches[0].clientX; paused.value = true }
function onTouchEnd(e) {
  paused.value = false
  if (touchX === null) return
  const dx = e.changedTouches[0].clientX - touchX
  touchX = null
  if (Math.abs(dx) > 40) dx < 0 ? nextSlide() : prevSlide()
}

// Fade each block in the first time it scrolls into view.
const root = ref(null)
const visible = reactive({ headline: false, pillars: false, market: false })
let observer = null

onMounted(() => {
  const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches
  if (reduceMotion) autoplay.value = false


  const targets = root.value?.querySelectorAll('[data-reveal]') || []
  if (reduceMotion || !('IntersectionObserver' in window)) {
    Object.keys(visible).forEach(k => { visible[k] = true })
    return
  }
  observer = new IntersectionObserver(entries => {
    entries.forEach(entry => {
      if (!entry.isIntersecting) return
      visible[entry.target.dataset.reveal] = true
      observer.unobserve(entry.target)
    })
  }, { threshold: 0.2 })
  targets.forEach(t => observer.observe(t))
})

onBeforeUnmount(() => {

  observer?.disconnect()
})

function scrollToWhy() {
  document.querySelector('#why')?.scrollIntoView({ behavior: 'smooth' })
}

// Admin-written comparison copy uses light Markdown (**bold**, *italic*). Escape everything
// first, then allow only those two inline styles. A leading bold label that just repeats the
// card's own tag ("**The Market Way**") is dropped; "**The Market Way: SM REITs**" is shown
// as a chip ("SM REITs") instead of inline, so nothing is lost or repeated.
function leadOf(text, tag) {
  if (!text || !tag) return null
  const m = String(text).trim().match(/^\*\*(.+?)\*\*/)
  if (!m) return null
  const lead = m[1].trim(), base = tag.trim()
  if (lead.toLowerCase() === base.toLowerCase()) return { len: m[0].length, topic: '' }
  if (lead.toLowerCase().startsWith(base.toLowerCase() + ':')) return { len: m[0].length, topic: lead.slice(base.length + 1).trim() }
  return null
}
function topic(text, tag) { return leadOf(text, tag)?.topic || '' }
function fmt(text, tag) {
  if (!text) return ''
  let t = String(text).trim()
  const lead = leadOf(t, tag)
  if (lead) t = t.slice(lead.len).trim()
  t = t.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;')
  return t.replace(/\*\*(.+?)\*\*/g, '<strong>$1</strong>').replace(/\*(.+?)\*/g, '<em>$1</em>')
}
</script>

<style scoped>
.rph { max-width: 1100px; margin: 0 auto; padding: 56px 20px; }

/* Scroll-in reveal */
.reveal { opacity: 0; transform: translateY(18px); transition: opacity .6s ease, transform .6s ease; }
.reveal.shown { opacity: 1; transform: none; }

.headline {
  font-size: clamp(24px, 3.7vw, 40px); font-weight: 700; line-height: 1.25; letter-spacing: -.01em;
  max-width: 900px; margin: 0 auto 36px; text-align: center;
}
.headline .line { display: block; color: var(--text); }
.headline .line.accent { color: var(--primary-text); margin-top: 4px; }
.headline .hl-underline {
  background-image: linear-gradient(var(--primary-soft), var(--primary-soft));
  background-repeat: no-repeat; background-position: 0 88%; background-size: 0% .35em;
  transition: background-size .9s ease .35s; padding: 0 .1em;
}
.headline.shown .hl-underline { background-size: 100% .35em; }

.pillars { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 18px; max-width: 1040px; margin: 0 auto; }
.pillar {
  background: var(--surface); border: 1px solid var(--border); border-radius: var(--radius-lg);
  padding: 22px 22px 24px; text-align: left; box-shadow: var(--shadow-sm); opacity: 0;
  transition: transform .35s ease, box-shadow .25s ease, border-color .25s ease;
}
.pillar.shown { animation: rise .6s ease var(--d, 0ms) both; }
@keyframes rise { from { opacity: 0; translate: 0 18px; } to { opacity: 1; translate: 0 0; } }
.pillar.shown:hover { transform: translateY(-6px); box-shadow: var(--shadow-lg); border-color: var(--primary); }
.pillar-top { display: flex; align-items: center; justify-content: space-between; margin-bottom: 14px; }
.pillar-icon {
  width: 46px; height: 46px; border-radius: 12px; display: inline-flex; align-items: center; justify-content: center;
  background: var(--primary-soft); color: var(--primary-text); font-size: 21px;
  transition: background .25s ease, color .25s ease, transform .35s ease;
}
.pillar:hover .pillar-icon { background: var(--primary); color: #fff; transform: rotate(-6deg) scale(1.05); }
.pillar-num { font-size: 28px; font-weight: 800; color: var(--border); letter-spacing: -.02em; transition: color .25s ease; }
.pillar:hover .pillar-num { color: var(--primary-soft); }
.pillar-text { margin: 0; font-size: 16px; line-height: 1.65; color: var(--text-2); }

.cta-row { display: flex; gap: 14px; flex-wrap: wrap; justify-content: center; margin-top: 40px; transition-delay: .4s; }
.btn-primary, .btn-ghost {
  border-radius: 999px; padding: 14px 28px; font-size: 15px; font-weight: 700; cursor: pointer;
  border: none; font-family: var(--font); transition: transform .2s ease, box-shadow .2s ease, background .2s ease, border-color .2s, color .2s;
}
.btn-primary { background: var(--primary); color: #fff; --fx-fill: var(--brand-navy); }
.btn-primary:hover { transform: translateY(-2px); box-shadow: 0 8px 20px rgba(15,118,110,.3); }
.btn-ghost { background: transparent; color: var(--text); border: 1px solid var(--border); --fx-fill: var(--primary-soft); }
.btn-ghost:hover { border-color: var(--primary); color: var(--primary-text); transform: translateY(-2px); }

/* ===== Comparison (20 Dec 2026 redesign) ===== */
.market {
  --ink: #0b1f33; --cream: #f8fafc; --muted: rgba(226, 232, 240, .72);
  position: relative; isolation: isolate; overflow: hidden; outline: none;
  margin-top: 72px; padding: clamp(48px, 6vw, 84px) 0 clamp(40px, 5vw, 64px); border-radius: 0;
  width: 100vw; margin-left: calc(50% - 50vw);
  background: linear-gradient(160deg, #0b1f33 0%, #0d2a3f 55%, #0b3b3a 100%); color: var(--cream);
  box-shadow: 0 40px 80px -40px rgba(11, 31, 51, .55);
}
.market:focus-visible { box-shadow: inset 0 0 0 3px rgba(45, 212, 191, .6); }
.market-inner { position: relative; max-width: 1240px; margin: 0 auto; padding: 0 clamp(18px, 4vw, 48px); }
.market-bg {
  position: absolute; inset: 0; z-index: -2; opacity: .16; mix-blend-mode: luminosity;
  background: url("/images/home/mumbai.webp") center / cover no-repeat;
  mask-image: linear-gradient(to bottom, #000 0%, transparent 85%); -webkit-mask-image: linear-gradient(to bottom, #000 0%, transparent 85%);
}
/* card photo: muted for the market side, full colour for ours; slow zoom on every change and on hover */
.card-img { position: relative; height: 190px; margin: 0 0 18px; overflow: hidden; }
.card-img img { width: 100%; height: 100%; object-fit: cover; display: block; animation: kenburns 7s ease-out backwards; transition: transform .6s ease; }
.card:hover .card-img img { transform: scale(1.08); }
.card-img::after { content: ""; position: absolute; inset: 0; background: linear-gradient(to bottom, transparent 45%, rgba(11, 31, 51, .55)); }
.card-market .card-img img { filter: grayscale(.65) brightness(.75) contrast(.95); }
.card-ours .card-img::after { background: linear-gradient(to bottom, transparent 55%, rgba(255, 255, 255, .9)); }
.card-head, .card-text { padding: 0 26px; }
@keyframes kenburns { from { transform: scale(1.12); } }
.glow { position: absolute; z-index: -1; border-radius: 50%; filter: blur(60px); opacity: .55; pointer-events: none; }
.glow.g1 { width: 380px; height: 380px; background: #0f766e; top: -140px; right: -80px; animation: drift 14s ease-in-out infinite alternate; }
.glow.g2 { width: 300px; height: 300px; background: #1e3a8a; bottom: -140px; left: -60px; opacity: .35; animation: drift 18s ease-in-out infinite alternate-reverse; }
@keyframes drift { to { transform: translate(-60px, 40px) scale(1.15); } }

.market-title { font-size: clamp(26px, 3.4vw, 40px); font-weight: 700; text-align: center; margin: 0 0 10px; color: #fff; letter-spacing: -.01em; }
.market-sub { text-align: center; color: var(--muted); font-size: 16px; margin: 0 auto 28px; max-width: 640px; }

/* story-style progress segments */
.segments { display: flex; gap: 8px; max-width: 420px; margin: 0 auto 30px; }
.seg { flex: 1; height: 4px; padding: 0; border: 0; border-radius: 4px; background: rgba(255, 255, 255, .16); cursor: pointer; position: relative; overflow: hidden; transition: background .2s, transform .2s; }
.seg:hover { background: rgba(255, 255, 255, .3); transform: scaleY(1.6); }
.seg.done { background: #2dd4bf; }
.seg-fill { position: absolute; inset: 0; width: 0; background: #2dd4bf; animation: seg-fill linear forwards; }
.seg-fill.still { width: 100%; animation: none; }
.market.paused .seg-fill { animation-play-state: paused; }
@keyframes seg-fill { to { width: 100%; } }

/* stage */
.stage { display: grid; grid-template-columns: 1fr auto 1fr; gap: 18px; align-items: stretch; perspective: 1200px; }
.cmp-leave-active { transition: opacity .22s ease, transform .22s ease; }
.cmp-leave-to { opacity: 0; transform: scale(.98); }

.card {
  --rx: 0deg; --ry: 0deg;
  position: relative; border-radius: 22px; padding: 0 0 24px; text-align: left; overflow: hidden;
  transform: rotateX(var(--rx)) rotateY(var(--ry)); transform-style: preserve-3d;
  transition: transform .2s ease-out, opacity .3s ease, filter .3s ease, box-shadow .3s ease;
}
.card::after { /* soft light that follows the pointer */
  content: ''; position: absolute; inset: 0; border-radius: inherit; pointer-events: none; opacity: 0; transition: opacity .3s;
  background: radial-gradient(400px circle at var(--mx, 50%) var(--my, 50%), rgba(255, 255, 255, .12), transparent 45%);
}
.card:hover::after { opacity: 1; }
.card.dim { opacity: .55; filter: saturate(.7); }

.card-market { background: rgba(255, 255, 255, .05); border: 1px solid rgba(255, 255, 255, .12); backdrop-filter: blur(6px); }
.card-ours {
  background: linear-gradient(180deg, #ffffff, #f1fbf9); color: var(--ink);
  border: 1px solid rgba(45, 212, 191, .6);
  box-shadow: 0 0 0 6px rgba(45, 212, 191, .08), 0 24px 50px -20px rgba(45, 212, 191, .45);
}
.card-ours::after { background: radial-gradient(400px circle at var(--mx, 50%) var(--my, 50%), rgba(45, 212, 191, .14), transparent 45%); }
.badge {
  position: absolute; top: 14px; right: 14px; z-index: 2; width: 32px; height: 32px; border-radius: 50%;
  background: #0f766e; color: #fff; display: grid; place-items: center; font-size: 17px;
  box-shadow: 0 8px 18px -6px rgba(15, 118, 110, .7);
}

.card-head { display: flex; align-items: center; justify-content: space-between; gap: 10px; flex-wrap: wrap; margin-bottom: 12px; }
.tag { display: inline-flex; align-items: center; gap: 8px; font-size: 13px; font-weight: 700; letter-spacing: .1em; text-transform: uppercase; color: var(--muted); }
.tag .bi { font-size: 15px; color: #fda4af; }
.tag.ours { color: #0f766e; }
.tag.ours .bi { color: #0f766e; }
.chip { font-size: 12px; font-weight: 700; padding: 4px 10px; border-radius: 999px; background: rgba(253, 164, 175, .14); color: #fecdd3; border: 1px solid rgba(253, 164, 175, .3); }
.chip.ours { background: rgba(15, 118, 110, .1); color: #0f766e; border-color: rgba(15, 118, 110, .3); }
.card-text { margin: 0; font-size: 17px; line-height: 1.7; color: rgba(241, 245, 249, .86); }
.card-ours .card-text { color: #1e293b; }
.card-text :deep(strong) { color: inherit; }

/* entrance: cards slide in from opposite sides; reversed when going back */
.stage .card-market { animation: in-left .6s cubic-bezier(.2, .7, .2, 1) backwards; }
.stage .card-ours { animation: in-right .6s cubic-bezier(.2, .7, .2, 1) .08s backwards; }
.stage.dir-prev .card-market { animation-name: in-right; }
.stage.dir-prev .card-ours { animation-name: in-left; }
@keyframes in-left { from { opacity: 0; transform: translateX(-40px) rotateY(8deg); } }
@keyframes in-right { from { opacity: 0; transform: translateX(40px) rotateY(-8deg); } }

/* VS badge: navy disc, serif italic "vs", slow orbiting teal arc, hairline divider through it */
.vs { align-self: stretch; position: relative; width: 64px; display: flex; align-items: center; justify-content: center; }
.vs::before { /* divider line between the two cards */
  content: ''; position: absolute; left: 50%; top: 6%; bottom: 6%; width: 1px; transform: translateX(-50%);
  background: linear-gradient(to bottom, transparent, rgba(255, 255, 255, .28) 30%, rgba(255, 255, 255, .28) 70%, transparent);
}
.vs span {
  position: relative; z-index: 1; width: 56px; height: 56px; border-radius: 50%; display: grid; place-items: center;
  background: radial-gradient(circle at 35% 30%, #16324a, #0b1f33 70%); color: #fff;
  border: 1px solid rgba(255, 255, 255, .18);
  font-family: var(--font-serif); font-style: italic; font-size: 20px; font-weight: 400; letter-spacing: .02em; text-transform: lowercase;
  box-shadow: 0 10px 24px -10px rgba(0, 0, 0, .6), 0 0 0 6px rgba(11, 31, 51, .9);
  animation: vs-pop .55s cubic-bezier(.2, .8, .2, 1.2) both;
}
.vs span::before { /* orbiting arc */
  content: ''; position: absolute; inset: -5px; border-radius: 50%;
  background: conic-gradient(from 0deg, #2dd4bf 0deg, rgba(45, 212, 191, 0) 110deg, rgba(45, 212, 191, 0) 360deg);
  -webkit-mask: radial-gradient(farthest-side, transparent calc(100% - 2px), #000 calc(100% - 1.5px));
          mask: radial-gradient(farthest-side, transparent calc(100% - 2px), #000 calc(100% - 1.5px));
  animation: vs-orbit 3.2s linear infinite;
}
.market.paused .vs span::before { animation-duration: 1.6s; }
@keyframes vs-pop { from { transform: scale(.6); opacity: 0; } }
@keyframes vs-orbit { to { transform: rotate(360deg); } }
.market-nav { display: flex; align-items: center; justify-content: center; gap: 18px; margin-top: 30px; }
.nav-btn {
  width: 44px; height: 44px; border-radius: 50%; display: inline-flex; align-items: center; justify-content: center;
  background: transparent; border: 1px solid rgba(255, 255, 255, .25); color: #fff; font-size: 16px; cursor: pointer;
  transition: background .25s, border-color .25s, color .25s, transform .25s;
}
.nav-btn:hover { background: #fff; border-color: #fff; color: var(--ink); }
.nav-btn:first-child:hover .bi { transform: translateX(-3px); }
.nav-btn:last-child:hover .bi { transform: translateX(3px); }
.nav-btn .bi { transition: transform .25s; }
.nav-btn:active { transform: scale(.92); }
.counter { font-size: 14px; color: var(--muted); letter-spacing: .12em; font-variant-numeric: tabular-nums; min-width: 64px; text-align: center; }
.counter b { color: #fff; font-size: 18px; }

@media (max-width: 860px) {
  .pillars { grid-template-columns: 1fr; max-width: 560px; }
}
@media (max-width: 760px) {
  .stage { grid-template-columns: 1fr; gap: 14px; }
  .vs { width: 100%; height: 56px; margin: -4px 0; }
  .vs::before { left: 8%; right: 8%; top: 50%; bottom: auto; width: auto; height: 1px; transform: translateY(-50%); background: linear-gradient(to right, transparent, rgba(255, 255, 255, .28) 30%, rgba(255, 255, 255, .28) 70%, transparent); }
  .vs span { width: 48px; height: 48px; font-size: 18px; }
  .market { padding-left: 0; padding-right: 0; }
  .card { padding: 0 0 20px; }
  .card-img { height: 150px; }
  .card-text { font-size: 16px; }
}
@media (max-width: 620px) {
  .cta-row { flex-direction: column; }
  .cta-row .btn-primary, .cta-row .btn-ghost { width: 100%; text-align: center; }
}
@media (prefers-reduced-motion: reduce) {
  .reveal, .pillar, .headline .hl-underline, .card { transition: none; }
  .pillar.shown { animation: none; opacity: 1; }
  .stage .card-market, .stage .card-ours, .vs span, .vs span::before, .glow, .card-img img { animation: none; }
}
</style>
