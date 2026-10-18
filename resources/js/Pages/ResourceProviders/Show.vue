<template>
  <AppLayout>
    <div class="screen">
      <div class="hdr">
        <div class="back" @click="router.visit(`/resources/${type}`)">← Directory</div>
      </div>

      <div class="profile-card">
        <div class="logo" :style="provider.logo_url ? { backgroundImage: `url(${provider.logo_url})` } : {}">
          <span v-if="!provider.logo_url">{{ (provider.company_name || '—')[0] }}</span>
        </div>
        <div class="name">{{ provider.company_name || 'Unnamed Provider' }}</div>
        <div class="field" v-if="provider.field_of_service">{{ provider.field_of_service }}</div>

        <p class="bio" v-if="provider.bio">{{ provider.bio }}</p>

        <div class="services" v-if="serviceList.length">
          <span v-for="s in serviceList" :key="s" class="chip">{{ s }}</span>
        </div>

        <div class="serve-in" v-if="areaList.length">WE SERVE IN: {{ areaList.join(', ') }}</div>

        <div class="contact-grid">
          <div v-if="provider.email" class="contact-row"><span>Email</span>{{ provider.email }}</div>
          <div v-if="provider.phone" class="contact-row"><span>Phone</span>{{ provider.phone }}</div>
          <div v-if="provider.whatsapp" class="contact-row"><span>WhatsApp</span>{{ provider.whatsapp }}</div>
          <div v-if="provider.website" class="contact-row"><span>Website</span><a :href="provider.website" target="_blank" rel="noopener">Visit Our Site</a></div>
          <div v-if="provider.address" class="contact-row"><span>Address</span>{{ provider.address }}</div>
        </div>
      </div>
    </div>
  </AppLayout>
</template>

<script setup>
import { computed } from 'vue'
import { router } from '@inertiajs/vue3'
import AppLayout from '@/Layouts/AppLayout.vue'

const props = defineProps({ type: String, provider: Object })

function parseJson(v) {
  if (Array.isArray(v)) return v
  try { return JSON.parse(v ?? '') ?? [] } catch { return [] }
}
const serviceList = computed(() => parseJson(props.provider.services))
const areaList = computed(() => parseJson(props.provider.areas_served))
</script>

<style scoped>
.screen { min-height:calc(100vh - 60px); padding:16px 20px 80px; }
.hdr { margin-bottom:16px; }
.back { font-size:12px; color:#444; cursor:pointer; }
.back:hover { color:#00f5d4; }
.profile-card { background:#111; border:1px solid #1e1e1e; border-radius:16px; padding:24px; max-width:520px; margin:0 auto; text-align:center; }
.logo { width:80px; height:80px; border-radius:16px; background:#1a1a1a center/cover no-repeat; display:flex; align-items:center; justify-content:center; font-size:28px; font-weight:900; color:#00f5d4; margin:0 auto 14px; }
.name { font-size:18px; font-weight:900; color:#fff; }
.field { font-size:12px; color:#00f5d4; margin-top:4px; }
.bio { font-size:13px; color:#ccc; line-height:1.5; margin:16px 0; text-align:left; }
.services { display:flex; gap:6px; flex-wrap:wrap; justify-content:center; margin-bottom:16px; }
.chip { font-size:11px; color:#ccc; background:#1a1a1a; border-radius:6px; padding:4px 10px; }
.serve-in { font-size:10px; font-weight:700; color:#888; letter-spacing:.06em; margin-bottom:18px; }
.contact-grid { text-align:left; border-top:1px solid #1e1e1e; padding-top:14px; }
.contact-row { font-size:12px; color:#ccc; padding:6px 0; display:flex; gap:10px; }
.contact-row span { color:#666; width:80px; flex-shrink:0; }
.contact-row a { color:#00f5d4; }
</style>
