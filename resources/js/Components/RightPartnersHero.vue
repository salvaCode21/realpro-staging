<template>
  <section class="rph" ref="root">
    <p class="narrative">{{ content.right_partners_hero?.narrative }}</p>

    <div class="group-gap"></div>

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
      <button class="btn-primary" @click="router.visit('/create-your-growth-story')">{{ content.right_partners_hero?.cta_get_started_label }} →</button>
      <button class="btn-ghost" @click="scrollToWhy">{{ content.right_partners_hero?.cta_learn_more_label }}</button>
    </div>

    <div
      class="market reveal"
      :class="{ shown: visible.market }"
      data-reveal="market"
      @mouseenter="paused = true"
      @mouseleave="paused = false"
      @touchstart.passive="onTouchStart"
      @touchend.passive="onTouchEnd"
    >
      <h3 class="market-title">{{ content.market_comparison?.title }}</h3>
      <p class="market-sub">{{ content.market_comparison?.subtitle }}</p>

      <Transition :name="direction > 0 ? 'slide-next' : 'slide-prev'" mode="out-in">
        <div class="compare-row" v-if="rows.length" :key="slide">
          <div class="cell market-cell">
            <span class="tag"><i class="bi bi-graph-down-arrow"></i> {{ content.market_comparison?.tag_market }}</span>
            <p v-html="fmt(rows[slide].market, content.market_comparison?.tag_market)"></p>
          </div>
          <div class="vs" aria-hidden="true">VS</div>
          <div class="cell ours-cell">
            <span class="tag ours"><i class="bi bi-people-fill"></i> {{ content.market_comparison?.tag_ours }}</span>
            <p v-html="fmt(rows[slide].ours, content.market_comparison?.tag_ours)"></p>
          </div>
        </div>
      </Transition>

      <div class="market-nav" v-if="rows.length > 1">
        <button class="nav-btn" @click="prevSlide" aria-label="Previous comparison"><i class="bi bi-chevron-left"></i></button>
        <div class="dots">
          <button
            v-for="(r, i) in rows"
            :key="i"
            :class="['dot', { active: i === slide }]"
            :aria-label="`Show comparison ${i + 1}`"
            @click="goTo(i)"
          ><span v-if="i === slide && !paused && autoplay" class="dot-fill" :key="`f${slide}`"></span></button>
        </div>
        <button class="nav-btn" @click="nextSlide" aria-label="Next comparison"><i class="bi bi-chevron-right"></i></button>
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

// Comparison slider: arrows, dots, swipe, and auto-advance that pauses on hover/touch.
const AUTOPLAY_MS = 6000
const slide = ref(0)
const direction = ref(1)
const paused = ref(false)
const autoplay = ref(true)
let timer = null

function goTo(i) {
  if (!rows.value.length || i === slide.value) return
  direction.value = i > slide.value ? 1 : -1
  slide.value = (i + rows.value.length) % rows.value.length
  restartTimer()
}
function nextSlide() { direction.value = 1; slide.value = (slide.value + 1) % rows.value.length; restartTimer() }
function prevSlide() { direction.value = -1; slide.value = (slide.value - 1 + rows.value.length) % rows.value.length; restartTimer() }

function restartTimer() {
  clearInterval(timer)
  if (!autoplay.value || rows.value.length < 2) return
  timer = setInterval(() => {
    if (paused.value || document.hidden) return
    direction.value = 1
    slide.value = (slide.value + 1) % rows.value.length
  }, AUTOPLAY_MS)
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
  restartTimer()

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
  clearInterval(timer)
  observer?.disconnect()
})

function scrollToWhy() {
  document.querySelector('#why')?.scrollIntoView({ behavior: 'smooth' })
}

// Admin-written comparison copy uses light Markdown (**bold**, *italic*). Escape everything
// first, then allow only those two inline styles. A leading bold label that just repeats the
// card's own tag ("**The Market Way**") is dropped.
function fmt(text, tag) {
  if (!text) return ''
  let t = String(text).trim()
  const label = tag ? `**${tag.trim()}**` : null
  if (label && t.startsWith(label)) t = t.slice(label.length).trim()
  t = t.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;')
  return t.replace(/\*\*(.+?)\*\*/g, '<strong>$1</strong>').replace(/\*(.+?)\*/g, '<em>$1</em>')
}
</script>

<style scoped>
.rph { max-width: 1100px; margin: 0 auto; padding: 56px 20px; }

.narrative { font-size: clamp(20px, 2.3vw, 25px); line-height: 1.75; color: var(--text); max-width: 1040px; margin: 0 auto; }

.group-gap { width: 100%; max-width: 300px; margin: 34px auto; border-top: 1px solid var(--border); }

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
.btn-primary { background: var(--primary); color: #fff; }
.btn-primary:hover { transform: translateY(-2px); box-shadow: 0 8px 20px rgba(15,118,110,.3); }
.btn-ghost { background: transparent; color: var(--text); border: 1px solid var(--border); }
.btn-ghost:hover { border-color: var(--primary); color: var(--primary-text); transform: translateY(-2px); }

.market {
  margin-top: 64px; padding: 36px 28px; border-radius: 20px;
  background: rgba(15,23,42,0.015); border: 1px solid var(--border); overflow: hidden;
}
.market-title { font-size: clamp(22px, 3vw, 30px); font-weight: 700; text-align: center; margin: 0 0 10px; }
.market-sub { text-align: center; color: var(--text-2); font-size: 15px; margin: 0 0 30px; }

.compare-row { display: grid; grid-template-columns: 1fr auto 1fr; gap: 14px; align-items: stretch; }
.vs {
  align-self: center; width: 40px; height: 40px; border-radius: 50%;
  display: flex; align-items: center; justify-content: center;
  background: var(--surface); border: 1px solid var(--border); font-size: 12px; font-weight: 800; color: var(--text-2);
}
.cell { border: 1px solid var(--border); border-radius: 14px; padding: 18px 20px; transition: transform .25s ease, box-shadow .25s ease; }
.cell:hover { transform: translateY(-3px); box-shadow: var(--shadow); }
.cell.market-cell { background: var(--surface); }
.cell.ours-cell { background: rgba(15,118,110,0.06); border-color: rgba(15,118,110,0.35); }
.cell .tag { display: flex; align-items: center; gap: 6px; font-size: 13px; font-weight: 700; letter-spacing: .08em; text-transform: uppercase; color: var(--text-2); margin-bottom: 8px; }
.cell .tag.ours { color: var(--primary-text); }
.cell p { margin: 0; font-size: 16px; line-height: 1.65; color: var(--text-2); }
.cell.ours-cell p { color: var(--text); }

.slide-next-enter-active, .slide-next-leave-active,
.slide-prev-enter-active, .slide-prev-leave-active { transition: opacity .3s ease, transform .3s ease; }
.slide-next-enter-from, .slide-prev-leave-to { opacity: 0; transform: translateX(40px); }
.slide-next-leave-to, .slide-prev-enter-from { opacity: 0; transform: translateX(-40px); }

.market-nav { display: flex; align-items: center; justify-content: center; gap: 16px; margin-top: 24px; }
.nav-btn {
  width: 38px; height: 38px; border-radius: 50%; display: inline-flex; align-items: center; justify-content: center;
  background: var(--surface); border: 1px solid var(--border); color: var(--text-2); font-size: 15px; cursor: pointer;
  transition: all .2s ease;
}
.nav-btn:hover { border-color: var(--primary); background: var(--primary); color: #fff; }
.dots { display: flex; gap: 8px; align-items: center; }
.dot {
  position: relative; overflow: hidden; width: 10px; height: 10px; border-radius: 999px; padding: 0;
  border: none; background: var(--border); cursor: pointer; transition: width .3s ease, background .3s ease;
}
.dot:hover { background: var(--subtle); }
.dot.active { width: 32px; background: var(--primary-soft); }
.dot-fill { position: absolute; inset: 0; width: 0; background: var(--primary); animation: dot-progress 6s linear forwards; }
.dot.active:not(:has(.dot-fill)) { background: var(--primary); }
@keyframes dot-progress { to { width: 100%; } }

@media (max-width: 860px) {
  .pillars { grid-template-columns: 1fr; max-width: 560px; }
}
@media (max-width: 680px) {
  .compare-row { grid-template-columns: 1fr; }
  .vs { justify-self: center; margin: -4px 0; }
  .market { padding: 28px 16px; }
}
@media (max-width: 620px) {
  .cta-row { flex-direction: column; }
  .cta-row .btn-primary, .cta-row .btn-ghost { width: 100%; text-align: center; }
}
@media (prefers-reduced-motion: reduce) {
  .reveal, .pillar, .cell, .headline .hl-underline { transition: none; }
  .pillar.shown { animation: none; opacity: 1; }
}
</style>
