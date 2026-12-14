<template>
  <AppLayout>
    <div class="screen">
      <div class="glow1"></div>

      <div class="hdr">
        <div class="back" @click="router.visit(`/groups/${groupId}`)">← Group</div>
        <div class="title">Guidance — <em>{{ questionLabel }}</em></div>
      </div>

      <div class="info-block">
        <div class="info-icon">ℹ️</div>
        <div class="info-text">{{ questionText }}</div>
      </div>

      <div class="disclaimer">
        This is reference knowledge only — legal, tax, financial and market facts to help
        you decide. The platform does not recommend one option over another.
      </div>

      <div v-for="opt in options" :key="opt.code" class="opt-card">
        <div class="opt-top">
          <div class="opt-code">{{ opt.code }}</div>
          <div class="opt-name">{{ opt.display_name }}</div>
          <div v-if="opt.is_anchor" class="anchor-badge"><i class="bi bi-star-fill"></i> Anchor</div>
        </div>

        <div v-if="Object.keys(opt.domains).length === 0" class="empty-domain">
          No guidance written for this option yet.
        </div>

        <div v-for="(facts, domain) in opt.domains" :key="domain" class="domain-block">
          <div class="domain-label"><i class="bi bi-bookmark"></i> {{ domain }}</div>

          <div
            v-for="fact in visibleFacts(opt.code, domain, facts)"
            :key="fact.id"
            class="fact-row"
            :class="{ specific: fact.content_class === 'specific' }"
          >
            <div v-if="fact.heading && isFirstInDomain(facts, fact)" class="fact-heading">
              {{ fact.heading }}
            </div>
            <div class="fact-text">{{ fact.fact_text }}</div>
          </div>

          <button
            v-if="hasMore(opt.code, domain, facts)"
            class="more-btn"
            @click="showMore(opt.code, domain)"
          >
            More ({{ facts.length - shownCount(opt.code, domain) }} more)
          </button>
        </div>
      </div>
    </div>
  </AppLayout>
</template>

<script setup>
import { reactive } from 'vue'
import { router } from '@inertiajs/vue3'
import AppLayout from '@/Layouts/AppLayout.vue'

defineProps({
  groupId: String,
  questionCode: String,
  questionLabel: String,
  questionText: String,
  options: Array,
})

// How many facts are shown per domain before "More" reveals the rest — per the
// project owner's own description: "2-3 liner two contents be shown with 'more'
// at its bottom side."
const PAGE_SIZE = 3
const shown = reactive({})

function keyFor(optCode, domain) {
  return `${optCode}__${domain}`
}

function shownCount(optCode, domain) {
  return shown[keyFor(optCode, domain)] ?? PAGE_SIZE
}

function visibleFacts(optCode, domain, facts) {
  return facts.slice(0, shownCount(optCode, domain))
}

function hasMore(optCode, domain, facts) {
  return facts.length > shownCount(optCode, domain)
}

function showMore(optCode, domain) {
  const key = keyFor(optCode, domain)
  shown[key] = (shown[key] ?? PAGE_SIZE) + PAGE_SIZE
}

function isFirstInDomain(facts, fact) {
  return facts[0]?.id === fact.id
}
</script>

<style scoped>
.screen {
  min-height: calc(100vh - 60px);
  padding: 24px 20px 60px;
  position: relative;
  background: var(--bg);
  color: var(--text);
}
.glow1 {
  position: absolute;
  width: 300px; height: 300px;
  border-radius: 50%;
  background: radial-gradient(circle, rgba(15,118,110,0.08), transparent 70%);
  top: -80px; right: -80px;
  pointer-events: none;
}
.hdr { display: flex; align-items: center; gap: 16px; margin-bottom: 16px; }
.back { color: var(--primary-text); cursor: pointer; font-size: 14px; }
.title { font-size: 20px; font-weight: 600; }
.title em { color: var(--primary-text); font-style: normal; }
.info-block {
  display: flex; gap: 10px;
  background: var(--surface); border: 1px solid var(--border); border-radius: 10px;
  padding: 14px 16px; margin-bottom: 10px;
}
.info-icon { font-size: 18px; }
.info-text { font-size: 15px; color: var(--text-2); line-height: 1.5; }
.disclaimer {
  font-size: 13px; color: var(--subtle); margin-bottom: 20px; padding: 0 2px;
}
.opt-card {
  background: var(--surface); border: 1px solid var(--border); border-radius: 12px;
  padding: 18px; margin-bottom: 16px;
}
.opt-top { display: flex; align-items: center; gap: 10px; margin-bottom: 12px; }
.opt-code { color: var(--primary-text); font-weight: 700; font-size: 15px; }
.opt-name { font-weight: 600; font-size: 15px; flex: 1; }
.anchor-badge {
  font-size: 13px; color: #fff; background: var(--primary);
  padding: 3px 8px; border-radius: 6px; font-weight: 700;
}
.empty-domain { color: var(--subtle); font-size: 14px; }
.domain-block { margin-top: 14px; padding-top: 12px; border-top: 1px solid var(--border); }
.domain-label { font-size: 13px; color: var(--primary-text); font-weight: 700; margin-bottom: 8px; letter-spacing: .03em; }
.fact-row { margin-bottom: 8px; }
.fact-row.specific { padding-left: 10px; border-left: 2px solid var(--border); }
.fact-heading { font-size: 14px; font-weight: 600; color: var(--text); margin-bottom: 2px; }
.fact-text { font-size: 14px; color: var(--text-2); line-height: 1.55; }
.more-btn {
  background: none; border: 1px solid var(--border); color: var(--primary-text);
  font-size: 13px; padding: 6px 12px; border-radius: 6px; margin-top: 6px; cursor: pointer;
}
.more-btn:hover { border-color: var(--primary); }
</style>
