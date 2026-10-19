<template>
  <AppLayout>
    <div class="screen">
      <div class="hdr">
        <div class="title">{{ typeLabel }} <em>Directory</em></div>
        <!-- Found 19 Oct 2026, owner's own instruction: "complete these flows for legal
             agent" against the real reference screens, which show a Register button directly
             on this directory page. Scoped to type === 'legal' only -- Finance stays exactly
             as the owner just had it (buttons removed, no replacement), this doesn't touch
             that. -->
        <button v-if="type === 'legal'" class="btn-register" @click="router.visit('/resources/legal/register')">Register for Legal Service Provider →</button>
      </div>

      <div v-if="providers.data.length" class="grid">
        <div v-for="p in providers.data" :key="p.id" class="card">
          <div class="logo" :style="p.logo_url ? { backgroundImage: `url(${p.logo_url})` } : {}">
            <span v-if="!p.logo_url">{{ (p.company_name || '—')[0] }}</span>
          </div>
          <div class="body">
            <div class="name">{{ p.company_name || 'Unnamed Provider' }}</div>
            <div class="field" v-if="p.field_of_service">{{ p.field_of_service }}</div>
            <div class="contact">
              <span v-if="p.phone">{{ p.phone }}</span>
              <span v-if="p.whatsapp">WhatsApp: {{ p.whatsapp }}</span>
            </div>
            <div class="services" v-if="serviceList(p).length">
              <span v-for="s in serviceList(p).slice(0,3)" :key="s" class="chip">{{ s }}</span>
            </div>
            <button class="btn-outline" @click="router.visit(`/resources/${type}/${p.id}`)">More About Us →</button>
          </div>
        </div>
      </div>
      <div v-else class="empty">No approved {{ typeLabel.toLowerCase() }}s yet.</div>

      <div v-if="providers.links?.length > 3" class="pagination">
        <button v-for="(l, i) in providers.links" :key="i" :disabled="!l.url"
          :class="['page-btn', { active: l.active }]" @click="l.url && router.visit(l.url)" v-html="l.label"></button>
      </div>
    </div>
  </AppLayout>
</template>

<script setup>
import { router } from '@inertiajs/vue3'
import AppLayout from '@/Layouts/AppLayout.vue'

const props = defineProps({ type: String, providers: Object })
const typeLabel = { legal: 'Legal Service Provider', broker: 'Broker / Agent', finance: 'Finance Agent' }[props.type] || props.type

function serviceList(p) {
  if (Array.isArray(p.services)) return p.services
  try { return JSON.parse(p.services ?? '') ?? [] } catch { return [] }
}
</script>

<style scoped>
.screen { min-height:calc(100vh - 60px); padding:16px 20px 80px; }
.hdr { margin-bottom:16px; display:flex; align-items:center; justify-content:space-between; gap:10px; flex-wrap:wrap; }
.title { font-size:18px; font-weight:900; color:#fff; }
.btn-register { background:#00f5d4; color:#0a0a0a; border:none; border-radius:8px; padding:9px 14px; font-size:11px; font-weight:800; cursor:pointer; white-space:nowrap; }
.title em { font-style:normal; color:#00f5d4; }
.grid { display:flex; flex-direction:column; gap:12px; }
.card { background:#111; border:1px solid #1e1e1e; border-radius:14px; padding:14px; display:flex; gap:12px; }
.logo { width:52px; height:52px; border-radius:10px; background:#1a1a1a center/cover no-repeat; display:flex; align-items:center; justify-content:center; font-size:18px; font-weight:900; color:#00f5d4; flex-shrink:0; }
.body { flex:1; min-width:0; }
.name { font-size:14px; font-weight:700; color:#fff; }
.field { font-size:11px; color:#00f5d4; margin-top:2px; }
.contact { display:flex; gap:10px; font-size:11px; color:#aaa; margin-top:4px; flex-wrap:wrap; }
.services { display:flex; gap:6px; flex-wrap:wrap; margin-top:8px; }
.chip { font-size:10px; color:#ccc; background:#1a1a1a; border-radius:6px; padding:3px 8px; }
.btn-outline { margin-top:10px; background:transparent; border:1px solid #00f5d4; color:#00f5d4; border-radius:8px; padding:7px 14px; font-size:11px; font-weight:700; cursor:pointer; }
.empty { text-align:center; padding:40px; font-size:13px; color:#555; background:#111; border:1px solid #1e1e1e; border-radius:12px; }
.pagination { display:flex; gap:6px; justify-content:center; margin-top:20px; flex-wrap:wrap; }
.page-btn { background:#111; border:1px solid #1e1e1e; color:#aaa; border-radius:6px; padding:6px 10px; font-size:11px; cursor:pointer; }
.page-btn.active { background:rgba(0,245,212,.1); border-color:#00f5d4; color:#00f5d4; }
.page-btn:disabled { opacity:.3; cursor:default; }
</style>
