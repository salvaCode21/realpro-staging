<template>
  <AppLayout>
    <div class="screen">
      <div class="hdr">
        <div class="title">My Sell</div>
        <button class="btn-main-sm" @click="router.visit('/sell/new')">+ List a Property</button>
      </div>

      <div class="tabs">
        <button :class="['tab',{active:tab==='phase1'}]" @click="tab='phase1'">Phase 1 ({{ phase1.length }})</button>
        <button :class="['tab',{active:tab==='phase2'}]" @click="tab='phase2'">Phase 2 ({{ phase2.length }})</button>
        <button :class="['tab',{active:tab==='live'}]" @click="tab='live'">Live ({{ live.length }})</button>
      </div>

      <div class="list">
        <div v-for="p in current" :key="p.id" class="card" @click="openRow(p)">
          <div class="card-top">
            <div class="card-title">{{ p.property_type }} — {{ p.city || 'No city yet' }}</div>
            <div :class="['badge', p.admin_status]">{{ p.admin_status }}</div>
          </div>
          <div class="card-price" v-if="p.expected_price_lacs">₹{{ p.expected_price_lacs }}L</div>
          <div class="card-meta">Stage {{ p.submission_stage }} of 3 · {{ p.live_status }}</div>
        </div>
        <div v-if="!current.length" class="empty">No properties here yet.</div>
      </div>
    </div>
  </AppLayout>
</template>

<script setup>
import { ref, computed } from 'vue'
import { router } from '@inertiajs/vue3'
import AppLayout from '@/Layouts/AppLayout.vue'

const props = defineProps({ phase1: Array, phase2: Array, live: Array })
const tab = ref('phase1')
const current = computed(() => ({ phase1: props.phase1, phase2: props.phase2, live: props.live }[tab.value]))

function openRow(p) {
  if (p.submission_stage === 1) router.visit(`/sell/${p.id}/stage2`)
  else if (p.submission_stage === 2) router.visit(`/sell/${p.id}/stage3`)
  else router.visit(`/properties/${p.id}`)
}
</script>

<style scoped>
.screen { min-height:calc(100vh - 60px); padding:16px 20px 80px; }
.hdr { display:flex; align-items:center; justify-content:space-between; margin-bottom:16px; gap:10px; flex-wrap:wrap; }
.title { font-size:18px; font-weight:900; color:#fff; }
.btn-main-sm { background:#00f5d4; color:#0a0a0a; border:none; border-radius:8px; padding:8px 14px; font-size:12px; font-weight:900; cursor:pointer; }
.tabs { display:flex; gap:6px; margin-bottom:16px; }
.tab { flex:1; background:#111; border:1px solid #1e1e1e; color:#aaa; border-radius:8px; padding:8px; font-size:12px; font-weight:700; cursor:pointer; }
.tab.active { background:rgba(0,245,212,.1); border-color:#00f5d4; color:#00f5d4; }
.list { display:flex; flex-direction:column; gap:10px; }
.card { background:#111; border:1px solid #1e1e1e; border-radius:12px; padding:14px; cursor:pointer; }
.card:hover { border-color:#00f5d4; }
.card-top { display:flex; justify-content:space-between; align-items:center; margin-bottom:6px; }
.card-title { font-size:14px; font-weight:700; color:#fff; text-transform:capitalize; }
.badge { font-size:10px; font-weight:700; padding:2px 10px; border-radius:10px; text-transform:capitalize; }
.badge.pending { background:rgba(245,158,11,.1); color:#f59e0b; }
.badge.approved { background:rgba(0,245,212,.1); color:#00f5d4; }
.badge.rejected { background:rgba(239,68,68,.1); color:#ef4444; }
.card-price { font-size:13px; color:#00f5d4; font-weight:700; }
.card-meta { font-size:11px; color:#555; margin-top:4px; }
.empty { text-align:center; padding:40px; font-size:13px; color:#555; background:#111; border:1px solid #1e1e1e; border-radius:12px; }
</style>
