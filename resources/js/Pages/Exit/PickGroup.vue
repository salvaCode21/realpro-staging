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
.back { font-size: 12px; color: #444; cursor: pointer; }
.back:hover { color: #00f5d4; }
.title { font-size: 16px; font-weight: 900; color: #fff; flex: 1; }
.hint { font-size: 12px; color: #666; margin-bottom: 16px; }
.list { display: flex; flex-direction: column; gap: 10px; }
.row { background: #111; border: 1px solid #1e1e1e; border-radius: 12px; padding: 14px; cursor: pointer; }
.row:hover { border-color: #00f5d4; }
.row-top { display: flex; justify-content: space-between; align-items: baseline; }
.name { font-size: 13px; font-weight: 700; color: #fff; }
.pct { font-size: 15px; font-weight: 900; color: #00f5d4; }
.sub { font-size: 11px; color: #888; margin-top: 2px; }
.empty { text-align: center; padding: 40px; font-size: 13px; color: #555; background: #111; border: 1px solid #1e1e1e; border-radius: 12px; }
</style>
