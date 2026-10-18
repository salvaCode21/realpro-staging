<template>
  <AppLayout>
    <div class="screen">
      <div class="hdr">
        <div class="back" @click="router.visit('/dashboard')">← Dashboard</div>
        <div class="title">{{ typeLabel }} Profile</div>
        <div :class="['badge', provider.status]">{{ statusLabel }}</div>
      </div>
      <div v-if="$page.props.flash?.status" class="flash">{{ $page.props.flash.status }}</div>
      <div class="settings-link" @click="router.visit(`/resources/${type}/settings`)">Account Settings →</div>

      <form @submit.prevent="submit">
        <div class="section-label">COMPANY / PRACTICE</div>
        <input v-model="form.company_name" class="input" placeholder="Company / practice name" />
        <input v-model="form.field_of_service" class="input" placeholder="Field of service" />

        <div class="section-label">CONTACT</div>
        <div class="row2">
          <input v-model="form.email" class="input" type="email" placeholder="Email" />
          <input v-model="form.alt_email" class="input" type="email" placeholder="Alternate email" />
        </div>
        <div class="row3">
          <input v-model="form.phone" class="input" placeholder="Phone" />
          <input v-model="form.alt_phone" class="input" placeholder="Alternate phone" />
          <input v-model="form.whatsapp" class="input" placeholder="WhatsApp number" />
        </div>
        <input v-model="form.website" class="input" placeholder="Website" />
        <textarea v-model="form.address" class="input" rows="2" placeholder="Full address"></textarea>

        <div class="section-label">LOGO <span v-if="provider.logo_url" class="hint-sm">(current logo saved)</span></div>
        <input type="file" class="input file-input" accept=".jpg,.jpeg,.png,.webp" @change="e => form.logo = e.target.files[0]" />

        <div class="section-label">SERVICES OFFERED</div>
        <div class="check-grid">
          <label v-for="s in serviceOptions" :key="s" class="check">
            <input type="checkbox" :value="s" v-model="form.services" /> {{ s }}
          </label>
        </div>

        <div class="section-label">AREAS SERVED</div>
        <div class="check-grid">
          <label v-for="c in cityOptions" :key="c" class="check">
            <input type="checkbox" :value="c" v-model="form.areas_served" /> {{ c }}
          </label>
        </div>

        <div class="section-label">ABOUT</div>
        <textarea v-model="form.bio" class="input" rows="4" placeholder="Tell investors about your practice"></textarea>

        <button class="btn-main" type="submit">Save Changes</button>
      </form>
    </div>
  </AppLayout>
</template>

<script setup>
import { ref } from 'vue'
import { router } from '@inertiajs/vue3'
import AppLayout from '@/Layouts/AppLayout.vue'

const props = defineProps({ type: String, provider: Object })

const typeLabel = { legal: 'Legal Service Provider', broker: 'Broker / Agent', finance: 'Finance Agent' }[props.type] || props.type
const statusLabel = { pending: 'Pending Approval', approved: 'Approved', rejected: 'Rejected' }[props.provider.status] || props.provider.status

const SERVICE_OPTIONS = {
  finance: ['Home Loan', 'Loan Against Property', 'Mortgage Advisory', 'Investment Advisory', 'Tax Planning', 'Insurance', 'NRI Services', 'Wealth Management'],
  legal: ['Title Verification', 'Documentation', 'Dispute Resolution', 'RERA Compliance', 'LLP/SPV Formation'],
  broker: ['Residential Sales', 'Commercial Sales', 'Rentals/Leasing', 'Property Valuation'],
}
const serviceOptions = SERVICE_OPTIONS[props.type] || []
const cityOptions = ['Delhi NCR', 'Mumbai', 'Bengaluru', 'Pune', 'Hyderabad', 'Chennai', 'Kolkata', 'Ahmedabad']

function parseJson(v, fallback) {
  if (Array.isArray(v)) return v
  try { return JSON.parse(v ?? '') ?? fallback } catch { return fallback }
}

const form = ref({
  company_name: props.provider.company_name || '',
  field_of_service: props.provider.field_of_service || '',
  email: props.provider.email || '',
  alt_email: props.provider.alt_email || '',
  phone: props.provider.phone || '',
  alt_phone: props.provider.alt_phone || '',
  whatsapp: props.provider.whatsapp || '',
  website: props.provider.website || '',
  address: props.provider.address || '',
  logo: null,
  services: parseJson(props.provider.services, []),
  areas_served: parseJson(props.provider.areas_served, []),
  bio: props.provider.bio || '',
})

function submit() {
  router.post(`/resources/${props.type}/profile`, form.value, { forceFormData: true })
}
</script>

<style scoped>
.screen { min-height:calc(100vh - 60px); padding:16px 20px 80px; }
.hdr { display:flex; align-items:center; gap:10px; margin-bottom:10px; flex-wrap:wrap; }
.back { font-size:12px; color:#444; cursor:pointer; }
.back:hover { color:#00f5d4; }
.title { font-size:16px; font-weight:900; color:#fff; flex:1; }
.badge { font-size:10px; font-weight:700; padding:3px 10px; border-radius:10px; text-transform:capitalize; }
.badge.pending { background:rgba(245,158,11,.1); color:#f59e0b; }
.badge.approved { background:rgba(0,245,212,.1); color:#00f5d4; }
.badge.rejected { background:rgba(239,68,68,.1); color:#ef4444; }
.flash { background:rgba(0,245,212,.1); color:#00f5d4; padding:10px 14px; border-radius:8px; margin-bottom:16px; font-size:13px; }
.settings-link { font-size:11px; color:#00f5d4; cursor:pointer; margin-bottom:16px; text-align:right; }
.section-label { font-size:9px; font-weight:700; color:#444; letter-spacing:.1em; margin:18px 0 8px; }
.hint-sm { font-size:9px; color:#00f5d4; font-weight:400; letter-spacing:0; text-transform:none; }
.input { width:100%; background:#111; border:1px solid #1e1e1e; color:#fff; border-radius:8px; padding:10px 12px; font-size:13px; margin-bottom:8px; outline:none; box-sizing:border-box; font-family:inherit; }
.input:focus { border-color:#00f5d4; }
.file-input { padding:6px; font-size:11px; color:#888; }
.row2 { display:grid; grid-template-columns:1fr 1fr; gap:8px; }
.row3 { display:grid; grid-template-columns:1fr 1fr 1fr; gap:8px; }
.check-grid { display:grid; grid-template-columns:1fr 1fr; gap:8px; margin-bottom:8px; }
.check { font-size:12px; color:#ccc; display:flex; align-items:center; gap:6px; }
.btn-main { width:100%; background:#00f5d4; color:#0a0a0a; border:none; border-radius:10px; padding:14px; font-size:14px; font-weight:900; cursor:pointer; margin-top:20px; }
</style>
