<template>
  <AppLayout>
    <div class="screen">
      <div class="hdr">
        <div class="back" @click="router.visit('/dashboard')">← Dashboard</div>
        <div class="title">Register as a {{ typeLabel }}</div>
      </div>
      <div v-if="$page.props.flash?.status" class="flash">{{ $page.props.flash.status }}</div>

      <form @submit.prevent="submit">
        <div class="section-label">LISTED AS</div>
        <div class="check-grid">
          <label v-for="s in subTypeOptions" :key="s" class="check">
            <input type="radio" :value="s" v-model="form.sub_type" /> {{ s }}
          </label>
        </div>

        <div class="section-label">COMPANY / PRACTICE</div>
        <input v-model="form.contact_name" class="input" placeholder="Your name" />
        <input v-model="form.company_name" class="input" placeholder="Company / practice name" />
        <input v-model="form.field_of_service" class="input" placeholder="Field of service (e.g. Home Loans, Wealth Management)" />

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
        <input v-model="form.website" class="input" placeholder="Website (optional)" />
        <textarea v-model="form.address" class="input" rows="2" placeholder="Full address"></textarea>

        <div class="section-label">LOGO</div>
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

        <button class="btn-main" type="submit">Register Now →</button>
      </form>
    </div>
  </AppLayout>
</template>

<script setup>
import { ref } from 'vue'
import { router } from '@inertiajs/vue3'
import AppLayout from '@/Layouts/AppLayout.vue'

const props = defineProps({ type: String })

const typeLabel = { legal: 'Legal Service Provider', broker: 'Broker / Agent', finance: 'Finance Agent', developer: 'Developer', 'channel-partner': 'Channel Partner', 'financial-fund': 'Financial Fund', 'financial-institution': 'Financial Institution' }[props.type] || props.type

// 22 Oct 2026: 4 more provider types added per the owner's own "More ▾" dropdown instruction
// (Developers/Channel Partners/Financial Funds/Financial Institutions), "same format" as the
// 3 built earlier -- same generic Register/Directory/Show/Query/Appointment pages, just their
// own service/sub-type options below.
const SERVICE_OPTIONS = {
  finance: ['Home Loan', 'Loan Against Property', 'Mortgage Advisory', 'Investment Advisory', 'Tax Planning', 'Insurance', 'NRI Services', 'Wealth Management'],
  legal: ['Title Verification', 'Documentation', 'Dispute Resolution', 'RERA Compliance', 'LLP/SPV Formation'],
  broker: ['Residential Sales', 'Commercial Sales', 'Rentals/Leasing', 'Property Valuation'],
  developer: ['Residential Projects', 'Commercial Projects', 'Plotted Development', 'Redevelopment'],
  'channel-partner': ['Project Marketing', 'Lead Generation', 'Sales Closure', 'Channel Sales'],
  'financial-fund': ['Private Equity', 'Debt Fund', 'REIT/SM-REIT', 'Structured Finance'],
  'financial-institution': ['Housing Finance', 'Construction Finance', 'Loan Against Property', 'NBFC Lending'],
}
const serviceOptions = SERVICE_OPTIONS[props.type] || []
const cityOptions = ['Delhi NCR', 'Mumbai', 'Bengaluru', 'Pune', 'Hyderabad', 'Chennai', 'Kolkata', 'Ahmedabad']

// "Attorney"/"Law Company" badge from the reference screenshots -- free-form per type since
// the options differ, not a fixed enum.
const SUB_TYPE_OPTIONS = {
  legal: ['Attorney', 'Law Company'],
  finance: ['Individual Advisor', 'Finance Company'],
  // Owner's own correction on the Broker reference screenshots (which were recycled from the
  // Legal set): "the screen pages at some places use attorney but we have to write 'Property
  // Consultant'" -- added as a real broker sub-type option, not just a label swap on Legal's.
  broker: ['Property Consultant', 'Individual Agent', 'Brokerage Firm'],
  developer: ['Individual Developer', 'Development Company'],
  'channel-partner': ['Individual Partner', 'Channel Partner Firm'],
  'financial-fund': ['Fund Manager', 'Fund House'],
  'financial-institution': ['Bank', 'NBFC'],
}
const subTypeOptions = SUB_TYPE_OPTIONS[props.type] || []

const form = ref({
  sub_type: '', company_name: '', contact_name: '', field_of_service: '', email: '', alt_email: '',
  phone: '', alt_phone: '', whatsapp: '', website: '', address: '',
  logo: null, services: [], areas_served: [], bio: '',
})

function submit() {
  router.post(`/resources/${props.type}/register`, form.value, { forceFormData: true })
}
</script>

<style scoped>
.screen { min-height:calc(100vh - 60px); padding:16px 20px 80px; }
.hdr { display:flex; align-items:center; gap:10px; margin-bottom:16px; flex-wrap:wrap; }
.back { font-size:13px; color:var(--subtle); cursor:pointer; }
.back:hover { color:var(--primary-text); }
.title { font-size:16px; font-weight: 700; color:var(--text); flex:1; }
.flash { background:rgba(15,118,110,0.1); color:var(--primary-text); padding:10px 14px; border-radius:8px; margin-bottom:16px; font-size:14px; }
.section-label { font-size:12px; font-weight:700; color:var(--subtle); letter-spacing:.1em; margin:18px 0 8px; }
.input { width:100%; background:var(--surface); border:1px solid var(--border); color:var(--text); border-radius:8px; padding:10px 12px; font-size:14px; margin-bottom:8px; outline:none; box-sizing:border-box; font-family: var(--font); }
.input:focus { border-color:var(--primary); }
.file-input { padding:6px; font-size:13px; color:var(--muted); }
.row2 { display:grid; grid-template-columns:1fr 1fr; gap:8px; }
.row3 { display:grid; grid-template-columns:1fr 1fr 1fr; gap:8px; }
.check-grid { display:grid; grid-template-columns:1fr 1fr; gap:8px; margin-bottom:8px; }
.check { font-size:13px; color:var(--text-2); display:flex; align-items:center; gap:6px; }
.btn-main { width:100%; background:var(--primary); color:#fff; border:none; border-radius:10px; padding:14px; font-size:15px; font-weight: 700; cursor:pointer; margin-top:20px; }
</style>
