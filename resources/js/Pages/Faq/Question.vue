<template>
  <AppLayout>
    <div class="screen">
      <div class="hdr">
        <div class="back-row">
          <div class="back" @click="router.visit(`/faq/${fieldSlug}`)">← {{ fieldName }}</div>
          <!-- Owner's own landing-page link table: several why-invest cards' "Learn More"
               deep-link here and explicitly ask for "a return tab to Home" -- the FAQ pages are
               public/pre-login, so AppLayout's own auth-only bottom nav can't serve this. -->
          <div class="home-tab" @click="router.visit('/')">🏠 Home</div>
        </div>
        <div class="title">{{ question }}</div>
      </div>

      <div class="content-card">
        <p class="body">{{ body }}</p>

        <div class="page-dots" v-if="totalPages > 1">
          <span v-for="p in totalPages" :key="p" :class="['dot', { active: p === page }]"></span>
        </div>

        <div class="nav-row">
          <span v-if="!isLast" class="more-tab" @click="goPage(nextPage)">...more...</span>
          <span v-else-if="backTarget === 'home'" class="back-tab" @click="router.visit('/')">...back to home...</span>
          <span v-else class="back-tab" @click="router.visit(`/faq/${fieldSlug}`)">...back to {{ fieldName }}...</span>
        </div>
      </div>
    </div>
  </AppLayout>
</template>

<script setup>
import { router } from '@inertiajs/vue3'
import AppLayout from '@/Layouts/AppLayout.vue'

const props = defineProps({
  fieldSlug: String, fieldName: String, questionId: String, question: String,
  page: Number, nextPage: { type: Number, default: null }, totalPages: Number, body: String,
  isLast: Boolean, backTarget: { type: String, default: 'field' },
})

function goPage(p) {
  router.visit(`/faq/${props.fieldSlug}/${props.questionId}?page=${p}`)
}
</script>

<style scoped>
.screen { padding: 16px 20px 80px; }
.hdr { margin-bottom: 16px; }
.back-row { display: flex; align-items: center; justify-content: space-between; margin-bottom: 8px; }
.back { font-size: 12px; color: #444; cursor: pointer; }
.home-tab { font-size: 12px; color: #00f5d4; cursor: pointer; font-weight: 700; }
.home-tab:hover { text-decoration: underline; }
.back:hover { color: #00f5d4; }
.title { font-size: 17px; font-weight: 900; color: #fff; }
.content-card { background: #111; border: 1px solid #1e1e1e; border-radius: 14px; padding: 22px; max-width: 680px; }
.body { font-size: 13.5px; color: #ddd; line-height: 1.8; white-space: pre-line; margin: 0; }
.page-dots { display: flex; gap: 5px; margin-top: 20px; }
.dot { width: 6px; height: 6px; border-radius: 50%; background: #333; }
.dot.active { background: #00f5d4; }
.nav-row { margin-top: 24px; text-align: center; padding-top: 16px; border-top: 1px solid #1e1e1e; }
.more-tab, .back-tab { font-size: 12px; color: #00f5d4; cursor: pointer; font-weight: 700; }
.more-tab:hover, .back-tab:hover { text-decoration: underline; }
</style>
