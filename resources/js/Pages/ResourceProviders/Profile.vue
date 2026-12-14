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
.back { font-size:13px; color:var(--subtle); cursor:pointer; }
.back:hover { color:var(--primary-text); }
.title { font-size:16px; font-weight: 700; color:var(--text); flex:1; }
.badge { font-size:12px; font-weight:700; padding:3px 10px; border-radius:10px; text-transform:capitalize; }
.badge.pending { background:rgba(180,83,9,0.1); color:var(--warning); }
.badge.approved { background:rgba(15,118,110,0.1); color:var(--primary-text); }
.badge.rejected { background:rgba(185,28,28,0.1); color:var(--danger); }
.flash { background:rgba(15,118,110,0.1); color:var(--primary-text); padding:10px 14px; border-radius:8px; margin-bottom:16px; font-size:14px; }
.settings-link { font-size:13px; color:var(--primary-text); cursor:pointer; margin-bottom:16px; text-align:right; }
.section-label { font-size:12px; font-weight:700; color:var(--subtle); letter-spacing:.1em; margin:18px 0 8px; }
.hint-sm { font-size:12px; color:var(--primary-text); font-weight:400; letter-spacing:0; text-transform:none; }
.input { width:100%; background:var(--surface); border:1px solid var(--border); color:var(--text); border-radius:8px; padding:10px 12px; font-size:14px; margin-bottom:8px; outline:none; box-sizing:border-box; font-family: var(--font); }
.input:focus { border-color:var(--primary); }
.file-input { padding:6px; font-size:13px; color:var(--muted); }
.row2 { display:grid; grid-template-columns:1fr 1fr; gap:8px; }
.row3 { display:grid; grid-template-columns:1fr 1fr 1fr; gap:8px; }
.check-grid { display:grid; grid-template-columns:1fr 1fr; gap:8px; margin-bottom:8px; }
.check { font-size:13px; color:var(--text-2); display:flex; align-items:center; gap:6px; }
.btn-main { width:100%; background:var(--primary); color:#fff; border:none; border-radius:10px; padding:14px; font-size:15px; font-weight: 700; cursor:pointer; margin-top:20px; }
</style>
