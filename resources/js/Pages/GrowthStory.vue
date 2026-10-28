<template>
  <Head>
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link href="https://fonts.googleapis.com/css2?family=Exo+2:wght@500;600;700&family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet" />
  </Head>
  <div class="gs-page" ref="pageTop">
    <header class="gs-header">
      <div class="gs-brand" @click="router.visit('/')">
        <img src="/images/logo.jpg" alt="WeGrowTogetherr" class="gs-logo" />
        <span class="gs-brand-name">WeGrowTogetherr</span>
      </div>
      <a class="pill ghost" @click="router.visit('/')">Home</a>
    </header>

    <div class="gs-hero">
      <h1 class="gs-hero-title">{{ content.hero_headline || 'Create Your own World' }}</h1>
      <p class="gs-hero-sub">{{ content.hero_subtext || 'Discover the Ways to Grow' }}</p>
    </div>

    <div class="grid">
      <div
        v-for="p in visibleProducts"
        :key="p.index"
        class="card"
        :class="{ open: isOpen(p.index) }"
      >
        <div class="title-row">
          <h3 class="ptitle">{{ p.name }}</h3>
          <div class="ebox" role="img" :aria-label="`${p.name} icon`">{{ p.emoji }}</div>
        </div>

        <div v-if="!isOpen(p.index)" class="textrow">
          <p class="ptext">{{ p.body1 }}</p>
          <button
            type="button"
            class="chev"
            :aria-label="`Show more about ${p.name}`"
            @click="toggle(p.index)"
          >⌄</button>
        </div>

        <div v-else class="morebox">
          <p class="ptext">{{ p.body2 }}</p>
          <button
            type="button"
            class="chev"
            :aria-label="`Show less about ${p.name}`"
            @click="toggle(p.index)"
          >⌃</button>
        </div>

        <div class="actions">
          <a
            v-if="p.href"
            class="pill solid"
            :href="p.href"
            @click.prevent="router.visit(p.href)"
          >Proceed to Create</a>
          <span v-else class="pill solid inert" aria-disabled="true" title="Not yet available from here">Proceed to Create</span>

          <div class="tabs">
            <a v-if="page === 1" class="pill white" @click="goToPage(2)">Next</a>
            <a v-else class="pill white" @click="goToPage(1)">Back to Previous</a>
            <a class="pill ghost" @click="router.visit('/')">Home</a>
          </div>
        </div>
      </div>
    </div>

    <div class="page-nav">
      <a v-if="page === 1" class="pill white big" @click="goToPage(2)">Next</a>
      <a v-else class="pill white big" @click="goToPage(1)">Back to Previous</a>
      <a class="pill ghost big" @click="router.visit('/')">Home</a>
    </div>

    <footer class="gs-footer">© WeGrowTogetherr</footer>
  </div>
</template>

<script setup>
import { ref, computed, nextTick, onMounted, onBeforeUnmount } from 'vue'
import { Head, router, usePage } from '@inertiajs/vue3'

const props = defineProps({ content: { type: Object, default: () => ({}) } })

// 28 Oct 2026: this page had zero auth-awareness -- needed now specifically for Exit Your
// Investment's own literal spec item (i): a logged-out visitor goes to sign-up, a logged-in
// member goes straight into the real flow.
const inertiaPage = usePage()
const isAuthed = computed(() => !!inertiaPage.props.auth?.user)

// 8 products, in the agreed order. hrefs are hardcoded here (not DB content) matching this
// codebase's own convention (Landing.vue's exploreOptions/joinCta keep routing in script,
// copy text only in the DB).
//
// Product 7 (Exit Your Investment) -- rebuilt 28 Oct 2026 per the owner's own literal spec: a
// logged-in member exiting wants to "Sell" their share, so this now routes into the Seller
// Listing Pipeline's own Stage 1/2/3 pages ("Sell Your Share" heading) rather than the group
// picker -- the real in-group exit mechanism (GroupExitController's claim/distribute/penalty/
// sign flow) stays exactly as built, reachable on its own, deliberately not linked from here
// ("activation in his property group is his own activity, independent for the site as of now").
const PRODUCT_HREFS = computed(() => [
  '/properties',       // 1 Invest
  '/lease/new',        // 2 Create Value
  '/restructure/new',  // 3 Restructure Your Asset
  '/sell/new',         // 4 Free Up Investment
  '/form-group/new',   // 5 Form Your own Group
  '/divest/new',       // 6 Divest
  isAuthed.value ? '/exit-share/new' : '/register', // 7 Exit Your Investment
  '/properties',       // 8 Reinvest
])

const products = computed(() => {
  const list = []
  for (let n = 1; n <= 8; n++) {
    list.push({
      index: n - 1,
      name: props.content[`product_${n}_name`] || '[Product Name]',
      emoji: props.content[`product_${n}_emoji`] || '🏷️',
      body1: props.content[`product_${n}_body1`] || '',
      body2: props.content[`product_${n}_body2`] || '',
      href: PRODUCT_HREFS.value[n - 1],
    })
  }
  return list
})

const page = ref(1)
// 28 Oct 2026, owner's item 2(ii): only one card's second paragraph open at a time (opening a
// new one folds the previous), and clicking anywhere outside every card also folds it back to
// the normal one-paragraph look.
const openIndex = ref(null)
const pageTop = ref(null)

const visibleProducts = computed(() => page.value === 1 ? products.value.slice(0, 6) : products.value.slice(6, 8))

function isOpen(index) { return openIndex.value === index }

function toggle(index) {
  openIndex.value = openIndex.value === index ? null : index
}

function onDocumentClick(e) {
  if (openIndex.value === null) return
  if (!e.target.closest('.card')) openIndex.value = null
}
onMounted(() => document.addEventListener('click', onDocumentClick))
onBeforeUnmount(() => document.removeEventListener('click', onDocumentClick))

async function goToPage(n) {
  page.value = n
  openIndex.value = null
  await nextTick()
  pageTop.value?.scrollIntoView({ behavior: 'smooth', block: 'start' })
}
</script>

<style scoped>
.gs-page { min-height: 100vh; background: #08161A; color: #EAF6F5; font-family: Manrope, system-ui, sans-serif; box-sizing: border-box; }
.gs-header, .gs-hero, .grid, .page-nav, .gs-footer { max-width: 1200px; margin: 0 auto; padding-left: 32px; padding-right: 32px; box-sizing: border-box; }

.gs-header { display: flex; align-items: center; justify-content: space-between; gap: 16px; padding-top: 28px; padding-bottom: 24px; border-bottom: 1px solid #16303A; }
.gs-brand { display: flex; align-items: center; gap: 16px; cursor: pointer; }
.gs-logo { flex: none; width: 56px; height: 56px; border-radius: 50%; object-fit: cover; }
.gs-brand-name { font-family: 'Exo 2', sans-serif; font-size: 24px; font-weight: 600; letter-spacing: 1px; color: #F4FBFA; }

.gs-hero { text-align: center; padding-top: 48px; padding-bottom: 48px; }
.gs-hero-title { margin: 0; font-family: 'Exo 2', sans-serif; font-size: 48px; font-weight: 600; color: #F4FBFA; }
.gs-hero-sub { margin: 14px 0 0; font-size: 20px; color: #A6BEC0; }

/* 28 Oct 2026, owner's item 2(i): exactly 2 cards per row at desktop widths. */
.grid { display: grid; grid-template-columns: repeat(2, 1fr); gap: 24px; align-items: start; padding-bottom: 48px; }
@media (max-width: 720px) {
  .grid { grid-template-columns: 1fr; }
}

.card { background: #0F2328; border: 1px solid #1E3A40; border-radius: 20px; padding: 26px; display: flex; flex-direction: column; gap: 16px; transition: transform .25s ease, border-color .25s ease; }
.card:hover { transform: translateY(-4px); }
.card.open { border-color: #1DEFD3; }

.title-row { display: flex; align-items: center; justify-content: space-between; gap: 12px; }
.ptitle { margin: 0; font-family: 'Exo 2', sans-serif; font-size: 26px; font-weight: 600; color: #F4FBFA; }
.ebox { flex: none; width: 56px; height: 56px; border-radius: 16px; background: #152F35; border: 1px solid #24454C; display: flex; align-items: center; justify-content: center; font-size: 28px; }

.textrow { display: flex; align-items: flex-end; gap: 12px; }
.ptext { flex: 1; min-width: 0; margin: 0; font-size: 15px; line-height: 1.6; color: #B7CDCE; }
.morebox { display: flex; align-items: flex-end; gap: 12px; padding: 14px 12px 12px 16px; border-radius: 14px; background: #132C32; border: 1px solid #1E3A40; }

.chev { flex: none; width: 44px; height: 44px; min-width: 44px; min-height: 44px; border-radius: 50%; border: 1px solid #2A4A51; background: #132C32; color: #1DEFD3; font-size: 18px; display: flex; align-items: center; justify-content: center; cursor: pointer; padding: 0; transition: background .2s ease; }
.chev:hover { background: #1B3A41; }

.actions { display: flex; flex-direction: column; gap: 12px; padding-top: 16px; border-top: 1px solid #1E3A40; }
/* item 2(iii): nowrap, so "Next"/"Back to Previous" and "Home" never drop onto separate
   lines on a narrower card -- that was the real cause of them reading "not at the same
   level." */
.tabs { display: flex; flex-wrap: nowrap; align-items: center; justify-content: space-between; gap: 10px; }

/* item 2(iii): all 3 TAB boxes (Proceed to Create / Next-Back / Home) at 0.85x the previous
   width and depth, uniformly, across all 8 cards. */
.pill { height: 39px; padding: 0 19px; border-radius: 999px; font: 700 13px Manrope, sans-serif; text-decoration: none; display: inline-flex; align-items: center; justify-content: center; box-sizing: border-box; cursor: pointer; transition: background .2s ease, filter .2s ease; min-height: 37px; }
.pill.solid { background: #1DEFD3; color: #04110F; font-weight: 800; align-self: flex-start; border: none; }
.pill.solid:hover { filter: brightness(1.08); }
.pill.solid.inert { background: #1E3A40; color: #5C7A7D; cursor: default; align-self: flex-start; }
.pill.solid.inert:hover { filter: none; }
.pill.white { background: #FFFFFF; color: #04110F; font-weight: 800; }
.pill.white:hover { background: #DDEBEA; color: #04110F; }
.pill.ghost { border: 1px solid #3A5A60; color: #EAF6F5; background: transparent; }
.pill.ghost:hover { background: rgba(255,255,255,0.08); color: #EAF6F5; }

.page-nav { display: flex; align-items: center; justify-content: center; gap: 14px; padding-bottom: 48px; flex-wrap: wrap; }
.pill.big { height: 52px; font-size: 16px; padding: 0 28px; }

.gs-footer { text-align: center; padding-bottom: 32px; font-size: 13px; color: #87A2A4; }

@media (max-width: 720px) {
  .gs-hero-title { font-size: 32px; }
  .gs-brand-name { font-size: 18px; }
}
</style>
