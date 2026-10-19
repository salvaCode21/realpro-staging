<template>
  <AppLayout>
    <div class="screen">
      <div class="hdr">
        <div class="title">Browse <em>Properties</em></div>
        <div v-if="filterLabel" class="filter-chip">{{ filterLabel }}
          <a class="clear-filter" @click="router.visit('/properties')">✕ Clear</a>
        </div>
      </div>

      <div v-if="properties.length" class="grid">
        <div v-for="p in properties" :key="p.id" class="card" @click="router.visit(`/properties/${p.id}`)">
          <div class="photo"></div>
          <div class="body">
            <div class="top-row">
              <div class="price" v-if="p.expected_price_lacs">₹{{ p.expected_price_lacs }}L</div>
              <div class="area" v-if="p.area_sqft">{{ p.area_sqft }} sq.ft</div>
            </div>
            <div class="meta">{{ p.property_type }} · {{ p.city }}</div>
            <div class="stats">
              <span>{{ p.member_count }} joined</span>
              <span :class="{ over: p.total_bid_pct > 100 }">{{ p.total_bid_pct }}% bid</span>
            </div>
          </div>
        </div>
      </div>
      <div v-else class="empty-state">No properties listed yet.</div>
    </div>
  </AppLayout>
</template>

<script setup>
import { router } from '@inertiajs/vue3'
import AppLayout from '@/Layouts/AppLayout.vue'

defineProps({ properties: Array, filterLabel: { type: String, default: null } })
</script>

<style scoped>
.screen { min-height: calc(100vh - 60px); padding: 16px 20px 80px; }
.hdr { margin-bottom: 16px; }
.title { font-size: 20px; font-weight: 900; color: #fff; }
.title em { font-style: normal; color: #00f5d4; }
.filter-chip { margin-top: 8px; display: inline-flex; align-items: center; gap: 10px; background: rgba(0,245,212,.08); border: 1px solid rgba(0,245,212,.3); color: #00f5d4; font-size: 11.5px; font-weight: 700; padding: 6px 12px; border-radius: 20px; }
.clear-filter { color: #888; font-size: 11px; cursor: pointer; font-weight: 600; }
.clear-filter:hover { color: #fff; }
.grid { display: flex; flex-direction: column; gap: 12px; }
.card { background: #111; border: 1px solid #1e1e1e; border-radius: 14px; overflow: hidden; cursor: pointer; }
.card:hover { border-color: #00f5d4; }
.photo { height: 110px; background: linear-gradient(135deg, #1e1e1e, #0a0a0a); }
.body { padding: 12px 14px; }
.top-row { display: flex; justify-content: space-between; margin-bottom: 4px; }
.price { font-size: 16px; font-weight: 900; color: #fff; }
.area { font-size: 11px; color: #888; }
.meta { font-size: 12px; color: #aaa; margin-bottom: 8px; }
.stats { display: flex; gap: 14px; font-size: 11px; color: #00f5d4; }
.stats .over { color: #f59e0b; }
.empty-state { text-align: center; padding: 40px; font-size: 13px; color: #555; background: #111; border: 1px solid #1e1e1e; border-radius: 12px; }
</style>
