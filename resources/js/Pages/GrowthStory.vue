<template>
  <AppLayout :fullBleed="true">
  <div class="gs-page" ref="pageTop">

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
          <div class="ebox" role="img" :aria-label="`${p.name} icon`"><ContentIcon :name="p.emoji" fallback="bi-tag" /></div>
        </div>

        <div v-if="!isOpen(p.index)" class="textrow">
          <p class="ptext">{{ p.body1 }}</p>
          <button
            type="button"
            class="chev"
            :aria-label="`Show more about ${p.name}`"
            @click="toggle(p.index)"
          ><i class="bi bi-chevron-down"></i></button>
        </div>

        <div v-else class="morebox">
          <p class="ptext">{{ p.body2 }}</p>
          <button
            type="button"
            class="chev"
            :aria-label="`Show less about ${p.name}`"
            @click="toggle(p.index)"
          ><i class="bi bi-chevron-up"></i></button>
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

  </div>
  </AppLayout>
</template>

<script setup>
import ContentIcon from '@/Components/ContentIcon.vue'
import AppLayout from '@/Layouts/AppLayout.vue'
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
      emoji: props.content[`product_${n}_emoji`] || 'bi-tag',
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
.gs-page { min-height: 100vh; background: var(--surface); color: var(--text); font-family: var(--font); box-sizing: border-box; }
.gs-header, .gs-hero, .grid, .page-nav, .gs-footer { max-width: 1200px; margin: 0 auto; padding-left: 32px; padding-right: 32px; box-sizing: border-box; }

.gs-header { display: flex; align-items: center; justify-content: space-between; gap: 16px; padding-top: 28px; padding-bottom: 24px; border-bottom: 1px solid var(--border); }
.gs-brand { display: flex; align-items: center; gap: 16px; cursor: pointer; }
.gs-logo { flex: none; width: 56px; height: 56px; border-radius: 50%; object-fit: cover; }
.gs-brand-name { font-family: var(--font); font-size: 24px; font-weight: 600; letter-spacing: 1px; color: var(--text); }

.gs-hero { text-align: center; padding-top: 48px; padding-bottom: 48px; }
.gs-hero-title { margin: 0; font-family: var(--font); font-size: 48px; font-weight: 600; color: var(--text); }
.gs-hero-sub { margin: 14px 0 0; font-size: 20px; color: var(--text-2); }

/* 28 Oct 2026, owner's item 2(i): exactly 2 cards per row at desktop widths. */
.grid { display: grid; grid-template-columns: repeat(2, 1fr); gap: 24px; align-items: start; padding-bottom: 48px; }
@media (max-width: 720px) {
  .grid { grid-template-columns: 1fr; }
}

.card { background: var(--surface); border: 1px solid var(--border); border-radius: var(--radius-lg); box-shadow: var(--shadow-sm); padding: 26px; display: flex; flex-direction: column; gap: 16px; transition: transform .25s ease, border-color .25s ease; }
.card:hover { transform: translateY(-3px); box-shadow: var(--shadow); }
.card.open { border-color: var(--primary); }

.title-row { display: flex; align-items: center; justify-content: space-between; gap: 12px; }
.ptitle { margin: 0; font-family: var(--font); font-size: 26px; font-weight: 600; color: var(--text); }
.ebox { flex: none; width: 56px; height: 56px; border-radius: 12px; background: var(--primary-soft); border: 1px solid var(--primary-border); color: var(--primary); display: flex; align-items: center; justify-content: center; font-size: 28px; }

.textrow { display: flex; align-items: flex-end; gap: 12px; }
.ptext { flex: 1; min-width: 0; margin: 0; font-size: 15px; line-height: 1.6; color: var(--text-2); }
.morebox { display: flex; align-items: flex-end; gap: 12px; padding: 14px 12px 12px 16px; border-radius: 14px; background: var(--surface-2); border: 1px solid var(--border); }

.chev { flex: none; width: 44px; height: 44px; min-width: 44px; min-height: 44px; border-radius: 50%; border: 1px solid var(--border); background: var(--surface); color: var(--primary-text); font-size: 18px; display: flex; align-items: center; justify-content: center; cursor: pointer; padding: 0; transition: background .2s ease; }
.chev:hover { background: var(--surface-2); }

.actions { display: flex; flex-direction: column; gap: 12px; padding-top: 16px; border-top: 1px solid var(--border); }
/* item 2(iii): nowrap, so "Next"/"Back to Previous" and "Home" never drop onto separate
   lines on a narrower card -- that was the real cause of them reading "not at the same
   level." */
.tabs { display: flex; flex-wrap: nowrap; align-items: center; justify-content: space-between; gap: 10px; }

/* item 2(iii): all 3 TAB boxes (Proceed to Create / Next-Back / Home) at 0.85x the previous
   width and depth, uniformly, across all 8 cards. */
.pill { height: 39px; padding: 0 19px; border-radius: 999px; font: 700 13px Manrope, sans-serif; text-decoration: none; display: inline-flex; align-items: center; justify-content: center; box-sizing: border-box; cursor: pointer; transition: background .2s ease, filter .2s ease; min-height: 37px; }
.pill.solid { background: var(--primary); color: #fff; font-weight: 700; align-self: flex-start; border: none; }
.pill.solid:hover { filter: brightness(1.08); }
.pill.solid.inert { background: var(--surface-2); color: var(--muted); cursor: default; align-self: flex-start; }
.pill.solid.inert:hover { filter: none; }
.pill.white { background: var(--surface); color: var(--text); font-weight: 700; }
.pill.white:hover { background: var(--surface); color: var(--text); }
.pill.ghost { border: 1px solid var(--primary); color: var(--text); background: transparent; }
.pill.ghost:hover { background: rgba(15,23,42,0.06); color: var(--text); }

.page-nav { display: flex; align-items: center; justify-content: center; gap: 14px; padding-bottom: 48px; flex-wrap: wrap; }
.pill.big { height: 52px; font-size: 16px; padding: 0 28px; }

.gs-footer { text-align: center; padding-bottom: 32px; font-size: 14px; color: var(--text-2); }

@media (max-width: 720px) {
  .gs-hero-title { font-size: 32px; }
  .gs-brand-name { font-size: 18px; }
}
</style>
