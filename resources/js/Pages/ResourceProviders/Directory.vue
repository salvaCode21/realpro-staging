<template>
  <AppLayout>
    <div class="screen">
      <!-- Found 19 Oct 2026, owner's own instruction: "complete these flows for legal agent"
           against the real reference screens, which showed a hero register block directly on
           the directory page -- built for Legal only at the time. 22 Oct 2026: the owner
           uploaded the matching Finance/Broker reference screenshots and asked for "same
           format" -- the directory/show/query/appointment pages were already fully generic
           (parameterized by `type`), so this hero block is the only piece that was still
           Legal-only; extended to all 3 with each type's own reference copy. This is separate
           from the earlier, still-standing Dashboard decision to drop the Finance-agent
           register/browse buttons there -- that was about Dashboard specifically, not this
           directory page. -->
      <div class="register-hero">
        <div class="register-hero-title">{{ heroTitle }}</div>
        <button class="btn-register" @click="router.visit(`/resources/${type}/register`)">{{ heroButtonLabel }}</button>
      </div>

      <div class="hdr">
        <div class="title">{{ typeLabel }} <em>Directory</em></div>
      </div>

      <div v-if="providers.data.length" class="grid">
        <div v-for="p in providers.data" :key="p.id" class="card">
          <div class="photo-col">
            <div class="logo" :style="p.logo_url ? { backgroundImage: `url(${p.logo_url})` } : {}">
              <span v-if="!p.logo_url">{{ (p.company_name || '—')[0] }}</span>
            </div>
            <div class="sub-badge" v-if="p.sub_type">{{ p.sub_type }}</div>
          </div>

          <div class="info-col">
            <div class="name">{{ p.company_name || 'Unnamed Provider' }}</div>
            <div class="fact-row"><span class="fact-label">Name</span>{{ p.contact_name || '—' }}</div>
            <div class="fact-row"><span class="fact-label">Mobile</span>{{ p.phone || '—' }}</div>
            <div class="fact-row"><span class="fact-label">E-Mail</span>{{ p.email || '—' }}</div>
            <div class="fact-row"><span class="fact-label">WhatsApp</span>{{ p.whatsapp || '—' }}</div>
            <div class="social-row">
              <a v-if="socials(p).twitter" :href="socials(p).twitter" target="_blank" rel="noopener" class="social-icon">𝕏</a>
              <span v-else class="social-icon inert">𝕏</span>
              <a v-if="socials(p).facebook" :href="socials(p).facebook" target="_blank" rel="noopener" class="social-icon">f</a>
              <span v-else class="social-icon inert">f</span>
              <a v-if="socials(p).instagram" :href="socials(p).instagram" target="_blank" rel="noopener" class="social-icon"><i class="bi bi-instagram"></i></a>
              <span v-else class="social-icon inert"><i class="bi bi-instagram"></i></span>
            </div>
          </div>

          <div class="spec-col">
            <div class="spec-heading">Field of Operations / Specialisations</div>
            <ul class="spec-list">
              <li v-for="s in serviceList(p)" :key="s">{{ s }}</li>
            </ul>
          </div>

          <div class="action-col">
            <button class="btn-outline" @click="router.visit(`/resources/${type}/${p.id}`)">More About Us</button>
            <button class="btn-outline" @click="router.visit(`/resources/${type}/${p.id}/query`)">Query / Consultation</button>
            <button class="btn-outline" @click="router.visit(`/resources/${type}/${p.id}/appointment`)">Fix an appointment</button>
          </div>
        </div>
      </div>
      <div v-else class="empty">No approved {{ typeLabel.toLowerCase() }}s yet.</div>

      <div v-if="providers.links?.length > 3" class="pagination">
        <button v-for="(l, i) in providers.links" :key="i" :disabled="!l.url"
          :class="['page-btn', { active: l.active }]" @click="l.url && router.visit(l.url)" v-html="l.label"></button>
      </div>

      <!-- Item 19(iv), 23 Oct 2026: the Financial Funds directory specifically gets a cross-
           link to its sibling Financial Institutions directory, besides the normal back-home
           nav AppLayout already gives every page. -->
      <div v-if="type === 'financial-fund'" class="cross-link-row">
        <a class="cross-link" @click="router.visit('/resources/financial-institution')">Go to Financial Institutions →</a>
      </div>
    </div>
  </AppLayout>
</template>

<script setup>
import { router } from '@inertiajs/vue3'
import AppLayout from '@/Layouts/AppLayout.vue'

const props = defineProps({ type: String, providers: Object })
const typeLabel = { legal: 'Legal Service Provider', broker: 'Broker / Agent', finance: 'Finance Agent', developer: 'Developer', 'channel-partner': 'Channel Partner', 'financial-fund': 'Financial Fund', 'financial-institution': 'Financial Institution' }[props.type] || props.type
const heroTitle = {
  legal: 'Register for Legal Service in RealPra',
  finance: 'Register for Financing service provide in RealPra',
  broker: 'Register for Agent / Broker in RealPra',
}[props.type] || `Register for ${typeLabel} in RealPra`
const heroButtonLabel = {
  legal: 'Register for Legal Service Provider →',
  finance: 'Register For Financing Service Provider',
  broker: 'Register For Broker',
}[props.type] || `Register for ${typeLabel} →`

function serviceList(p) {
  if (Array.isArray(p.services)) return p.services
  try { return JSON.parse(p.services ?? '') ?? [] } catch { return [] }
}
function socials(p) {
  if (p.social_links && typeof p.social_links === 'object' && !Array.isArray(p.social_links)) return p.social_links
  try { return JSON.parse(p.social_links ?? '') ?? {} } catch { return {} }
}
</script>

<style scoped>
.screen { min-height:calc(100vh - 60px); padding:16px 20px 80px; }
.hdr { margin-bottom:16px; display:flex; align-items:center; justify-content:space-between; gap:10px; flex-wrap:wrap; }
.title { font-size:18px; font-weight: 700; color:var(--text); }
.btn-register { background:var(--primary); color:#fff; border:none; border-radius:8px; padding:9px 14px; font-size:13px; font-weight: 700; cursor:pointer; white-space:nowrap; }
.register-hero { background:var(--surface); border:1px solid var(--border); border-radius:14px; padding:28px 20px; text-align:center; margin-bottom:20px; }
.register-hero-title { font-size:17px; font-weight: 700; color:var(--text); margin-bottom:16px; }
.register-hero .btn-register { padding:12px 24px; font-size:14px; border-radius:10px; }
.title em { font-style:normal; color:var(--primary-text); }
.grid { display:flex; flex-direction:column; gap:12px; }
.card { background:var(--surface); border:1px solid var(--border); border-radius:14px; padding:16px; display:flex; gap:18px; flex-wrap:wrap; }

.photo-col { display:flex; flex-direction:column; align-items:center; gap:8px; flex-shrink:0; width:90px; }
.logo { width:80px; height:80px; border-radius:50%; background:var(--surface) center/cover no-repeat; display:flex; align-items:center; justify-content:center; font-size:24px; font-weight: 700; color:var(--primary-text); }
.sub-badge { font-size:12px; font-weight:700; color:var(--text-2); border:1px solid var(--border); border-radius:20px; padding:3px 10px; white-space:nowrap; }

.info-col { flex:1; min-width:160px; }
.name { font-size:15px; font-weight: 700; color:var(--text); margin-bottom:6px; }
.fact-row { font-size:13px; color:var(--text-2); padding:2px 0; display:flex; gap:8px; }
.fact-label { color:var(--subtle); width:62px; flex-shrink:0; }
.social-row { display:flex; gap:8px; margin-top:8px; }
.social-icon { width:24px; height:24px; border-radius:50%; border:1px solid var(--border); display:flex; align-items:center; justify-content:center; font-size:13px; color:var(--primary-text); text-decoration:none; }
.social-icon.inert { color:var(--subtle); cursor:default; }

.spec-col { flex:1; min-width:180px; }
.spec-heading { font-size:13px; font-weight: 700; color:var(--text); margin-bottom:6px; }
.spec-list { margin:0; padding-left:16px; font-size:13px; color:var(--text-2); line-height:1.7; }
.spec-list li { color:var(--text-2); }
.spec-list li::marker { color:var(--primary-text); }

.action-col { display:flex; flex-direction:column; gap:8px; justify-content:center; flex-shrink:0; }
.btn-outline { background:transparent; border:1px solid var(--primary); color:var(--primary-text); border-radius:8px; padding:8px 16px; font-size:13px; font-weight:700; cursor:pointer; white-space:nowrap; }
.btn-outline:hover { background:rgba(15,118,110,0.08); }
.empty { text-align:center; padding:40px; font-size:14px; color:var(--subtle); background:var(--surface); border:1px solid var(--border); border-radius:12px; }
.pagination { display:flex; gap:6px; justify-content:center; margin-top:20px; flex-wrap:wrap; }
.page-btn { background:var(--surface); border:1px solid var(--border); color:var(--text-2); border-radius:6px; padding:6px 10px; font-size:13px; cursor:pointer; }
.page-btn.active { background:rgba(15,118,110,0.1); border-color:var(--primary); color:var(--primary-text); }
.cross-link-row { text-align:center; margin-top:24px; }
.cross-link { font-size:14px; color:var(--primary-text); cursor:pointer; font-weight:700; }
.cross-link:hover { text-decoration:underline; }
.page-btn:disabled { opacity:.3; cursor:default; }
</style>
