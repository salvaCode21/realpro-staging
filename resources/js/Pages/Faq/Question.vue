<template>
  <AppLayout>
    <div class="screen">
      <div class="hdr">
        <div class="back-row">
          <div class="back" @click="router.visit(`/faq/${fieldSlug}`)">← {{ fieldName }}</div>
          <!-- Owner's own landing-page link table: several why-invest cards' "Learn More"
               deep-link here and explicitly ask for "a return tab to Home" -- the FAQ pages are
               public/pre-login, so AppLayout's own auth-only bottom nav can't serve this. -->
          <div class="home-tab" @click="router.visit('/')"><i class="bi bi-house"></i> Home</div>
        </div>
        <div class="title">{{ question }}</div>
      </div>

      <div class="content-card">
        <!-- 28 Nov 2026 -- owner's instruction: "more" no longer swaps to a new page. Every
             block revealed so far stacks below the one before it, each with its own standard
             +/- fold/unfold (collapsed state is purely local/client-side, no server round
             trip) -- only "...more..." (still a real Inertia request, since later blocks
             haven't been fetched yet) grows the stack. -->
        <div v-for="(blk, i) in blocks" :key="blk.position" class="block-row">
          <div class="block-head" @click="toggle(i)">
            <span class="fold-toggle">{{ collapsed[i] ? '+' : '−' }}</span>
          </div>
          <p v-show="!collapsed[i]" class="body">{{ blk.body }}</p>
        </div>

        <div class="page-dots" v-if="totalPages > 1">
          <span v-for="p in totalPages" :key="p" :class="['dot', { active: p <= revealedCount }]"></span>
        </div>

        <div class="nav-row">
          <span v-if="!isLast" class="more-tab" @click="goPage(nextPage)">...more...</span>
          <span v-else-if="backTarget === 'home'" class="back-tab" @click="router.visit(wiLabel ? '/#why' : '/')">{{ wiLabel ? `...back to Why Invest WeGrowTogetherr (${wiLabel})...` : '...back to home...' }}</span>
          <!-- When reached via a why-invest deep link, the breadcrumb row below already covers
               "back to field" on the last page -- skip the duplicate here (found and fixed
               23 Oct 2026: card 4's last page was showing "back to General" twice). -->
          <span v-else-if="!wiLabel" class="back-tab" @click="router.visit(`/faq/${fieldSlug}`)">...back to {{ fieldName }}...</span>
        </div>

        <!-- Items 4/5, 23 Oct 2026: on a page reached via a why-invest "Learn More" deep link,
             every page (not just the last) also shows this breadcrumb back to the field, to
             FAQ, and to the originating Why-Invest card. Skipped for the Seven-Steps special
             flow (backTarget 'home') above, which already has its own single purpose-built tab
             to the same destination. -->
        <div v-if="wiLabel && backTarget !== 'home'" class="wi-row">
          <span class="back-tab" @click="router.visit(`/faq/${fieldSlug}`)">...back to {{ fieldName }}...</span>
          <span class="back-tab" @click="router.visit('/faq')">...back to FAQ...</span>
          <span class="back-tab" @click="router.visit('/#why')">...back to Why Invest WeGrowTogetherr ({{ wiLabel }})...</span>
        </div>
      </div>
    </div>
  </AppLayout>
</template>

<script setup>
import { router } from '@inertiajs/vue3'
import { ref, watch } from 'vue'
import AppLayout from '@/Layouts/AppLayout.vue'

const props = defineProps({
  fieldSlug: String, fieldName: String, questionId: String, question: String,
  page: Number, nextPage: { type: Number, default: null }, totalPages: Number,
  blocks: { type: Array, default: () => [] }, revealedCount: { type: Number, default: 1 },
  isLast: Boolean, backTarget: { type: String, default: 'field' },
  wi: { type: String, default: null }, wiLabel: { type: String, default: null },
})

// Per-block fold state -- purely local, never sent to the server. Extended (never reset) as
// more blocks are revealed, so folding an earlier block stays folded while "...more..." grows
// the stack below it.
const collapsed = ref(props.blocks.map(() => false))
watch(() => props.blocks.length, (len) => {
  while (collapsed.value.length < len) collapsed.value.push(false)
})
function toggle(i) { collapsed.value[i] = !collapsed.value[i] }

function goPage(p) {
  // preserveScroll -- the whole point of this change is that revealed text stays in place and
  // grows below it, not a jarring jump back to the top of a "new" page.
  router.visit(`/faq/${props.fieldSlug}/${props.questionId}?page=${p}` + (props.wi ? `&wi=${props.wi}` : ''), { preserveScroll: true })
}
</script>

<style scoped>
.screen { padding: 16px 20px 80px; }
.hdr { margin-bottom: 16px; }
.back-row { display: flex; align-items: center; justify-content: space-between; margin-bottom: 8px; }
.back { font-size: 13px; color: var(--subtle); cursor: pointer; }
.home-tab { font-size: 13px; color: var(--primary-text); cursor: pointer; font-weight: 700; }
.home-tab:hover { text-decoration: underline; }
.back:hover { color: var(--primary-text); }
.title { font-size: 17px; font-weight: 700; color: var(--text); }
.content-card { background: var(--surface); border: 1px solid var(--border); border-radius: 14px; padding: 22px; max-width: 680px; }
/* item 6, 23 Oct 2026: FAQ body copy made larger/easier to read */
.body { font-size: 22px; color: var(--text); line-height: 1.85; white-space: pre-line; margin: 0; }
.block-row { margin-bottom: 8px; }
.block-row + .block-row { margin-top: 14px; padding-top: 14px; border-top: 1px solid var(--border); }
.block-head { display: flex; justify-content: flex-end; cursor: pointer; }
.fold-toggle { width: 22px; height: 22px; border-radius: 6px; background: var(--surface); border: 1px solid var(--border); color: var(--primary-text); font-weight: 700; display: flex; align-items: center; justify-content: center; font-size: 15px; }
.fold-toggle:hover { background: var(--surface-2); }
.page-dots { display: flex; gap: 5px; margin-top: 20px; }
.dot { width: 6px; height: 6px; border-radius: 50%; background: var(--surface-3); }
.dot.active { background: var(--primary); }
.nav-row { margin-top: 24px; text-align: center; padding-top: 16px; border-top: 1px solid var(--border); }
.more-tab, .back-tab { font-size: 14px; color: var(--primary-text); cursor: pointer; font-weight: 700; }
.more-tab:hover, .back-tab:hover { text-decoration: underline; }
.wi-row { margin-top: 12px; display: flex; flex-direction: column; gap: 6px; align-items: center; }
</style>
