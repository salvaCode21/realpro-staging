<template>
  <AppLayout>
    <div class="screen">
      <div class="hdr">
        <div class="back" @click="router.visit(`/faq/${fieldSlug}`)">← {{ fieldName }}</div>
        <div class="title">{{ question }}</div>
      </div>

      <div class="content-card">
        <p class="body">{{ body }}</p>

        <div class="page-dots" v-if="totalPages > 1">
          <span v-for="p in totalPages" :key="p" :class="['dot', { active: p === page }]"></span>
        </div>

        <div class="nav-row">
          <span v-if="!isLast" class="more-tab" @click="goPage(page + 1)">...more...</span>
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
  page: Number, totalPages: Number, body: String, isLast: Boolean,
})

function goPage(p) {
  router.visit(`/faq/${props.fieldSlug}/${props.questionId}?page=${p}`)
}
</script>

<style scoped>
.screen { padding: 16px 20px 80px; }
.hdr { margin-bottom: 16px; }
.back { font-size: 12px; color: #444; cursor: pointer; margin-bottom: 8px; }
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
