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
.title { font-size:18px; font-weight: 700; color:var(--text); }
.btn-main-sm { background:var(--primary); color:#fff; border:none; border-radius:8px; padding:8px 14px; font-size:13px; font-weight: 700; cursor:pointer; }
.tabs { display:flex; gap:6px; margin-bottom:16px; }
.tab { flex:1; background:var(--surface); border:1px solid var(--border); color:var(--text-2); border-radius:8px; padding:8px; font-size:13px; font-weight:700; cursor:pointer; }
.tab.active { background:rgba(15,118,110,0.1); border-color:var(--primary); color:var(--primary-text); }
.list { display:flex; flex-direction:column; gap:10px; }
.card { background:var(--surface); border:1px solid var(--border); border-radius:12px; padding:14px; cursor:pointer; }
.card:hover { border-color:var(--primary); }
.card-top { display:flex; justify-content:space-between; align-items:center; margin-bottom:6px; }
.card-title { font-size:15px; font-weight:700; color:var(--text); text-transform:capitalize; }
.badge { font-size:12px; font-weight:700; padding:2px 10px; border-radius:10px; text-transform:capitalize; }
.badge.pending { background:rgba(180,83,9,0.1); color:var(--warning); }
.badge.approved { background:rgba(15,118,110,0.1); color:var(--primary-text); }
.badge.rejected { background:rgba(185,28,28,0.1); color:var(--danger); }
.card-price { font-size:14px; color:var(--primary-text); font-weight:700; }
.card-meta { font-size:13px; color:var(--subtle); margin-top:4px; }
.empty { text-align:center; padding:40px; font-size:14px; color:var(--subtle); background:var(--surface); border:1px solid var(--border); border-radius:12px; }
</style>
