<template>
  <AppLayout>
    <div class="screen">
      <div class="hdr">
        <div class="back" @click="router.visit(`/resources/${type}`)">← Directory</div>
      </div>

      <div class="profile-card">
        <div class="header-row">
          <div class="photo-col">
            <div class="logo" :style="provider.logo_url ? { backgroundImage: `url(${provider.logo_url})` } : {}">
              <span v-if="!provider.logo_url">{{ (provider.company_name || '—')[0] }}</span>
            </div>
            <div class="sub-badge" v-if="provider.sub_type">{{ provider.sub_type }}</div>
          </div>

          <div class="details-col">
            <div class="name">{{ provider.company_name || 'Unnamed Provider' }}</div>
            <div class="field" v-if="provider.field_of_service">{{ provider.field_of_service }}</div>
            <div class="spec-dropdowns" v-if="serviceList.length">
              <div v-for="s in serviceList.slice(0, 2)" :key="s" class="spec-dd">{{ s }} <i class="bi bi-chevron-down"></i></div>
            </div>

            <div class="action-row">
              <button class="btn-outline" @click="router.visit(`/resources/${type}/${provider.id}/query`)">Contact Us</button>
              <button class="btn-outline" @click="router.visit(`/resources/${type}/${provider.id}/appointment`)">Fix an appointment</button>
            </div>
          </div>
        </div>

        <p class="bio" v-if="provider.bio">{{ provider.bio }}</p>

        <div class="services" v-if="serviceList.length">
          <span v-for="s in serviceList" :key="s" class="chip">{{ s }}</span>
        </div>

        <div class="btn-row">
          <button class="btn-inert">Our {{ provider.sub_type || typeLabel }}</button>
          <a v-if="provider.website" :href="provider.website" target="_blank" rel="noopener" class="btn-outline btn-link">Visit Our Site</a>
        </div>

        <div class="serve-in" v-if="areaList.length">
          <div class="serve-heading">WE SERVE IN</div>
          <div class="serve-tags">
            <span v-for="a in areaList" :key="a" class="serve-tag">{{ a }}</span>
          </div>
        </div>

        <div class="contact-grid">
          <div v-if="provider.contact_name" class="contact-row"><span>Name</span>{{ provider.contact_name }}</div>
          <div v-if="provider.email" class="contact-row"><span>Email</span>{{ provider.email }}</div>
          <div v-if="provider.phone" class="contact-row"><span>Phone</span>{{ provider.phone }}</div>
          <div v-if="provider.whatsapp" class="contact-row"><span>WhatsApp</span>{{ provider.whatsapp }}</div>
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
const typeLabel = { legal: 'Legal Agent', broker: 'Broker', finance: 'Finance Agent', developer: 'Developer', 'channel-partner': 'Channel Partner', 'financial-fund': 'Financial Fund', 'financial-institution': 'Financial Institution' }[props.type] || props.type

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
.back { font-size:13px; color:var(--subtle); cursor:pointer; }
.back:hover { color:var(--primary-text); }
.profile-card { background:var(--surface); border:1px solid var(--border); border-radius:16px; padding:24px; max-width:720px; margin:0 auto; }

.header-row { display:flex; gap:24px; flex-wrap:wrap; margin-bottom:18px; }
.photo-col { display:flex; flex-direction:column; align-items:center; gap:8px; flex-shrink:0; }
.logo { width:110px; height:110px; border-radius:50%; background:var(--surface) center/cover no-repeat; display:flex; align-items:center; justify-content:center; font-size:32px; font-weight: 700; color:var(--primary-text); }
.sub-badge { font-size:12px; font-weight:700; color:var(--text-2); border:1px solid var(--border); border-radius:20px; padding:3px 12px; }
.details-col { flex:1; min-width:220px; }
.name { font-size:19px; font-weight: 700; color:var(--text); }
.field { font-size:13px; color:var(--primary-text); margin-top:4px; }
.spec-dropdowns { display:flex; gap:8px; flex-wrap:wrap; margin-top:12px; }
.spec-dd { background:var(--bg); border:1px solid var(--border); color:var(--text-2); border-radius:8px; padding:8px 12px; font-size:13px; }
.action-row { display:flex; gap:10px; margin-top:14px; flex-wrap:wrap; }

.bio { font-size:14px; color:var(--text-2); line-height:1.6; margin:18px 0; text-align:left; }
.services { display:flex; gap:6px; flex-wrap:wrap; margin-bottom:16px; }
.chip { font-size:13px; color:var(--text-2); background:var(--surface); border-radius:6px; padding:4px 10px; }

.btn-row { display:flex; gap:10px; margin-bottom:20px; flex-wrap:wrap; }
.btn-outline { background:transparent; border:1px solid var(--primary); color:var(--primary-text); border-radius:8px; padding:9px 16px; font-size:13px; font-weight:700; cursor:pointer; white-space:nowrap; }
.btn-link { text-decoration:none; display:inline-flex; align-items:center; }
.btn-inert { background:var(--bg); border:1px solid var(--border); color:var(--subtle); border-radius:8px; padding:9px 16px; font-size:13px; font-weight:700; cursor:default; }

.serve-in { margin-bottom:18px; }
.serve-heading { font-size:12px; font-weight:700; color:var(--muted); letter-spacing:.06em; margin-bottom:8px; }
.serve-tags { display:flex; gap:6px; flex-wrap:wrap; }
.serve-tag { font-size:13px; color:var(--text-2); background:var(--surface); border-radius:6px; padding:4px 10px; }

.contact-grid { text-align:left; border-top:1px solid var(--border); padding-top:14px; }
.contact-row { font-size:13px; color:var(--text-2); padding:6px 0; display:flex; gap:10px; }
.contact-row span { color:var(--subtle); width:80px; flex-shrink:0; }
.contact-row a { color:var(--primary-text); }

@media (max-width: 560px) {
  .header-row { flex-direction:column; align-items:center; text-align:center; }
  .action-row, .spec-dropdowns { justify-content:center; }
}
</style>
