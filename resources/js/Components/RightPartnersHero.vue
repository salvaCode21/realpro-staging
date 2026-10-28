<template>
  <section class="rph">
    <p class="narrative">{{ content.right_partners_hero?.narrative }}</p>

    <div class="group-gap"></div>

    <h2 class="headline">
      <span class="line">{{ content.right_partners_hero?.headline_line1 }}</span>
      <span class="line accent">{{ content.right_partners_hero?.headline_line2 }}</span>
    </h2>

    <p class="explain">{{ content.right_partners_hero?.para_spot }}</p>
    <p class="explain">{{ content.right_partners_hero?.para_wegrow }}</p>
    <p class="explain">{{ content.right_partners_hero?.para_every }}</p>

    <div class="cta-row">
      <button class="btn-primary" @click="router.visit('/create-your-growth-story')">{{ content.right_partners_hero?.cta_get_started_label }} →</button>
      <button class="btn-ghost" @click="scrollToWhy">{{ content.right_partners_hero?.cta_learn_more_label }}</button>
    </div>

    <div class="market">
      <h3 class="market-title">{{ content.market_comparison?.title }}</h3>
      <p class="market-sub">{{ content.market_comparison?.subtitle }}</p>

      <div class="compare-row" v-if="rows.length">
        <div class="cell market-cell">
          <span class="tag">{{ content.market_comparison?.tag_market }}</span>
          <p>{{ rows[slide].market }}</p>
        </div>
        <div class="cell ours-cell">
          <span class="tag ours">{{ content.market_comparison?.tag_ours }}</span>
          <p>{{ rows[slide].ours }}</p>
        </div>
      </div>

      <div class="market-nav">
        <button class="nav-btn" @click="prevSlide">‹ Back</button>
        <span class="slide-counter">{{ slide + 1 }} / {{ rows.length }}</span>
        <button class="nav-btn" @click="nextSlide">Next ›</button>
      </div>
    </div>
  </section>
</template>

<script setup>
import { computed, ref } from 'vue'
import { router } from '@inertiajs/vue3'

const props = defineProps({ content: { type: Object, default: () => ({}) } })

const rows = computed(() => {
  const mc = props.content.market_comparison || {}
  return [1, 2, 3, 4]
    .map(n => ({ market: mc[`row${n}_market`], ours: mc[`row${n}_ours`] }))
    .filter(r => r.market || r.ours)
})

const slide = ref(0)
function nextSlide() { slide.value = (slide.value + 1) % rows.value.length }
function prevSlide() { slide.value = (slide.value - 1 + rows.value.length) % rows.value.length }

function scrollToWhy() {
  document.querySelector('#why')?.scrollIntoView({ behavior: 'smooth' })
}
</script>

<style scoped>
.rph { max-width: 1100px; margin: 0 auto; padding: 56px 20px; }

.narrative { font-size: clamp(20px, 2.3vw, 25px); line-height: 1.75; color: #dcdcdc; max-width: 1040px; margin: 0 auto; }

.group-gap { width: 100%; max-width: 300px; margin: 34px auto; border-top: 1px solid #1e1e1e; }

.headline {
  font-size: clamp(22px, 3.7vw, 37px); font-weight: 800; line-height: 1.2; letter-spacing: -.01em;
  max-width: 1040px; margin: 0 auto 28px; text-align: right;
}
.headline .line { display: block; color: #fff; }
.headline .line.accent { color: #00f5d4; }

.explain { font-size: clamp(18px, 2.2vw, 22px); line-height: 1.7; color: #d6d6d6; max-width: 700px; margin: 0 auto 18px; text-align: left; }
.explain:last-of-type { margin-bottom: 0; }
.explain :deep(strong) { color: #00f5d4; font-weight: 700; }

.cta-row { display: flex; gap: 14px; flex-wrap: wrap; justify-content: center; margin-top: 40px; }
.btn-primary, .btn-ghost {
  border-radius: 999px; padding: 14px 28px; font-size: 14px; font-weight: 800; cursor: pointer;
  border: none; font-family: inherit;
}
.btn-primary { background: #00f5d4; color: #04110f; }
.btn-ghost { background: transparent; color: #fff; border: 1px solid rgba(255,255,255,.3); }
.btn-ghost:hover { border-color: #00f5d4; color: #00f5d4; }

.market {
  margin-top: 64px; padding: 36px 28px; border-radius: 20px;
  background: rgba(255,255,255,.015); border: 1px solid rgba(255,255,255,.06);
}
.market-title { font-size: clamp(22px, 3vw, 30px); font-weight: 800; text-align: center; margin: 0 0 10px; }
.market-sub { text-align: center; color: #9a9a9a; font-size: 15px; margin: 0 0 30px; }

.compare-row { display: grid; grid-template-columns: 1fr 1fr; gap: 14px; }
.cell { border: 1px solid #1e1e1e; border-radius: 14px; padding: 18px 20px; }
.cell.market-cell { background: #111; }
.cell.ours-cell { background: rgba(0,245,212,.06); border-color: rgba(0,245,212,.3); }
.cell .tag { display: block; font-size: 12px; font-weight: 800; letter-spacing: .08em; text-transform: uppercase; color: #9a9a9a; margin-bottom: 8px; }
.cell .tag.ours { color: #00f5d4; }
.cell p { margin: 0; font-size: 16px; line-height: 1.65; color: #c9c9c9; }
.cell.ours-cell p { color: #e8fffb; }

.market-nav { display: flex; align-items: center; justify-content: center; gap: 16px; margin-top: 22px; }
.nav-btn { background: #111; border: 1px solid #1e1e1e; color: #9a9a9a; font-family: inherit; font-size: 12px; font-weight: 700; border-radius: 999px; padding: 9px 18px; cursor: pointer; }
.nav-btn:hover { border-color: #00f5d4; color: #00f5d4; }
.slide-counter { font-size: 11px; color: #9a9a9a; letter-spacing: .06em; }

@media (max-width: 680px) {
  .compare-row { grid-template-columns: 1fr; }
}
@media (max-width: 620px) {
  .cta-row { flex-direction: column; }
  .cta-row .btn-primary, .cta-row .btn-ghost { width: 100%; text-align: center; }
}
</style>
