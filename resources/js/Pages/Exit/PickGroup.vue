<template>
  <AppLayout>
    <div class="screen">
      <div class="hdr">
        <div class="back" @click="router.visit('/dashboard')">← Dashboard</div>
        <div class="title">Exit Your Investment</div>
      </div>
      <p class="hint">Pick which of your groups you'd like to request an exit from.</p>

      <div class="list">
        <div v-for="g in groups" :key="g.id" class="row" @click="router.visit(`/groups/${g.id}/exit`)">
          <div class="row-top">
            <div class="name">{{ g.name }}</div>
            <div class="pct">{{ g.stake_pct }}%</div>
          </div>
          <div class="sub">{{ g.property_type }} · {{ g.property_city }}</div>
        </div>
        <div v-if="!groups.length" class="empty">You're not an active member of any group yet.</div>
      </div>
    </div>
  </AppLayout>
</template>

<script setup>
import { router } from '@inertiajs/vue3'
import AppLayout from '@/Layouts/AppLayout.vue'

defineProps({ groups: Array })
</script>

<style scoped>
.screen { min-height: calc(100vh - 60px); padding: 16px 20px 80px; }
.hdr { display: flex; align-items: center; gap: 10px; margin-bottom: 10px; }
.back { font-size: 13px; color: var(--subtle); cursor: pointer; }
.back:hover { color: var(--primary-text); }
.title { font-size: 16px; font-weight: 700; color: var(--text); flex: 1; }
.hint { font-size: 13px; color: var(--subtle); margin-bottom: 16px; }
.list { display: flex; flex-direction: column; gap: 10px; }
.row { background: var(--surface); border: 1px solid var(--border); border-radius: 12px; padding: 14px; cursor: pointer; }
.row:hover { border-color: var(--primary); }
.row-top { display: flex; justify-content: space-between; align-items: baseline; }
.name { font-size: 14px; font-weight: 700; color: var(--text); }
.pct { font-size: 15px; font-weight: 700; color: var(--primary-text); }
.sub { font-size: 13px; color: var(--muted); margin-top: 2px; }
.empty { text-align: center; padding: 40px; font-size: 14px; color: var(--subtle); background: var(--surface); border: 1px solid var(--border); border-radius: 12px; }
</style>
