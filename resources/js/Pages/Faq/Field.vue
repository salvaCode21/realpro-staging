<template>
  <AppLayout>
    <div class="screen">
      <div class="hdr">
        <div class="back-row">
          <div class="back" @click="router.visit('/faq')">← FAQ</div>
          <div class="home-tab" @click="router.visit('/')"><i class="bi bi-house"></i> Home</div>
        </div>
        <div class="title">{{ fieldName }}</div>
      </div>

      <div v-if="!homeQuestions.length && !appendedQuestions.length" class="empty">
        No questions here yet.
      </div>

      <div v-else class="list">
        <div v-for="q in homeQuestions" :key="q.id" class="q-row" @click="goQuestion(q.id)">
          {{ q.question }}
        </div>
        <!-- Cross-tagged questions appended after the home list, per the owner's own rule. -->
        <div v-for="q in appendedQuestions" :key="q.id" class="q-row appended" @click="goQuestion(q.id)">
          {{ q.question }}
        </div>
      </div>

      <div class="back-row">
        <span class="back-tab" @click="router.visit('/faq')">...back to FAQ...</span>
        <!-- Items 4/5, 23 Oct 2026: only shown when this page was reached via a why-invest
             "Learn More" deep link. -->
        <span v-if="wiLabel" class="back-tab" @click="router.visit('/#why')">...back to Why Invest WeGrowTogetherr ({{ wiLabel }})...</span>
      </div>
    </div>
  </AppLayout>
</template>

<script setup>
import { router } from '@inertiajs/vue3'
import AppLayout from '@/Layouts/AppLayout.vue'

const props = defineProps({ fieldSlug: String, fieldName: String, homeQuestions: Array, appendedQuestions: Array, wi: { type: String, default: null }, wiLabel: { type: String, default: null } })

function goQuestion(id) {
  router.visit(`/faq/${props.fieldSlug}/${id}` + (props.wi ? `?wi=${props.wi}` : ''))
}
</script>

<style scoped>
.screen { padding: 16px 20px 80px; }
.hdr { margin-bottom: 16px; }
.back-row { display: flex; align-items: center; justify-content: space-between; margin-bottom: 8px; }
.back { font-size: 17px; color: var(--subtle); cursor: pointer; }
.home-tab { font-size: 17px; color: var(--primary-text); cursor: pointer; font-weight: 700; }
.home-tab:hover { text-decoration: underline; }
.back:hover { color: var(--primary-text); }
.title { font-size: 19px; font-weight: 700; color: var(--text); }
.empty { text-align: center; padding: 40px; font-size: 14px; color: var(--subtle); background: var(--surface); border: 1px solid var(--border); border-radius: 12px; }
.list { max-width: 680px; }
.q-row {
  background: var(--surface); border: 1px solid var(--border); border-radius: 10px;
  padding: 14px 16px; margin-bottom: 8px; font-size: 21px; color: var(--text); cursor: pointer;
}
.q-row:hover { border-color: var(--primary); color: var(--text); }
.q-row.appended { border-left: 2px solid var(--primary); }
.back-row { margin-top: 24px; text-align: center; display: flex; flex-direction: column; gap: 8px; }
.back-tab { font-size: 14px; color: var(--primary-text); cursor: pointer; font-weight: 700; }
.back-tab:hover { text-decoration: underline; }
</style>
