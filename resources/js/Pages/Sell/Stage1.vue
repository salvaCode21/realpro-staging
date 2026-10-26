<template>
  <AppLayout>
    <div class="screen">
      <div class="hdr">
        <!-- Stage 1 is reachable by guests now (23 Oct 2026, owner's items 8/10) -- "My
             Sell"/"My Lease" is an authed-only page, so this always goes home instead. -->
        <div class="back" @click="router.visit('/')">← Home</div>
        <div class="title">{{ stageTitle }} — Step 1 of 3</div>
      </div>
      <div class="progress"><div class="bar" style="width:33%"></div></div>

      <div v-if="$page.props.flash?.status" class="flash">{{ $page.props.flash.status }}</div>

      <form @submit.prevent="submit">
        <template v-if="listingIntent === 'part_sale'">
          <div class="section-label">HOW MUCH WOULD YOU LIKE TO SELL?</div>
          <input v-model.number="form.restructure_sell_pct" class="input" type="number" min="1" max="99" placeholder="% of ownership you wish to sell *" />
        </template>

        <div class="section-label">TELL US ABOUT YOURSELF</div>
        <div class="row3">
          <input v-model="form.seller_name" class="input" placeholder="Full name *" />
          <input v-model="form.seller_email" class="input" type="email" placeholder="Email *" />
          <input v-model="form.seller_email_2" class="input" type="email" placeholder="Alternate email" />
        </div>
        <div class="row3">
          <input v-model="form.seller_phone" class="input" placeholder="Mobile *" />
          <input v-model="form.seller_mobile_2" class="input" placeholder="Alternate mobile" />
        </div>

        <div class="section-label">I AM *</div>
        <div class="pills">
          <button type="button" v-for="r in ['owner','agent','builder','other']" :key="r"
            :class="['pill', { active: form.seller_type === r }]" @click="form.seller_type = r">{{ r }}</button>
        </div>
        <input v-if="form.seller_type === 'other'" v-model="form.seller_role_other" class="input" placeholder="Please specify" />

        <div class="section-label">PROJECT / PROPERTY LOCATION</div>
        <div class="row3">
          <input v-model="form.project_name" class="input" placeholder="Property / project name" />
          <input v-model="form.builder_name" class="input" placeholder="Builder name" />
          <input v-model="form.locality" class="input" placeholder="Locality" />
        </div>

        <div class="section-label">TYPE OF PROPERTY *</div>
        <div class="pills">
          <button type="button" v-for="t in ['residential','commercial','industrial','others']" :key="t"
            :class="['pill', { active: form.property_type === t }]" @click="form.property_type = t">{{ t }}</button>
        </div>
        <div v-if="categoryOptions.length" class="check-grid">
          <label v-for="c in categoryOptions" :key="c" class="check">
            <input type="checkbox" :value="c" v-model="form.property_categories" /> {{ c }}
          </label>
        </div>

        <div class="section-label">OWNERSHIP PAPERS</div>
        <div class="pills">
          <button type="button" v-for="v in ['yes','no']" :key="v"
            :class="['pill', { active: form.ownership_papers_available === v }]" @click="form.ownership_papers_available = v">{{ v }}</button>
        </div>
        <input v-if="form.ownership_papers_available === 'yes'" v-model="form.title_document_type" class="input" placeholder="Document type (Registry / Power of Attorney / Sale Deed / Other)" />
        <textarea v-else-if="form.ownership_papers_available === 'no'" v-model="form.papers_unavailable_explanation" class="input" rows="2" placeholder="How will title be established?"></textarea>

        <div class="section-label">STATUS OF PROPERTY *</div>
        <select v-model="form.property_status" class="input">
          <option value="">Select status</option>
          <option value="under_construction">Under construction</option>
          <option value="possession_taken">Possession taken</option>
          <option value="on_lease">On lease</option>
          <option value="self_use">Self use</option>
          <option value="waiting_for_lease">Waiting for lease</option>
          <option value="launching_soon">Launching soon</option>
          <option value="launching">Launching</option>
        </select>
        <select v-if="form.property_status === 'under_construction'" v-model="form.possession_timeline" class="input">
          <option value="">Possession within</option>
          <option value="within_6m">Within 6 months</option>
          <option value="6_12m">6–12 months</option>
          <option value="1_2y">1–2 years</option>
          <option value="2_3y">2–3 years</option>
        </select>

        <div class="section-label">MULTI-LISTING / EXCLUSIVITY</div>
        <label class="check"><input type="checkbox" v-model="form.listed_elsewhere" /> Have you listed on other sites/agents?</label>
        <div v-if="form.listed_elsewhere" class="check-grid">
          <label v-for="s in ['Housing.com','99acres','Developer Listing','Underwriter Developer Listing','Offered Agent']" :key="s" class="check">
            <input type="checkbox" :value="s" v-model="form.multi_listing_sites" /> {{ s }}
          </label>
        </div>
        <select v-model.number="form.listing_open_days" class="input">
          <option value="">How long will you keep this offer open?</option>
          <option :value="45">45 days</option>
          <option :value="60">60 days</option>
          <option :value="90">90 days</option>
          <option :value="180">180 days</option>
        </select>
        <label class="check"><input type="checkbox" v-model="form.exclusivity_commitment" /> I agree to notify RealPra before entertaining another multi-listing agent once a buyer is in process</label>

        <div class="section-label">WILL YOU SELL THROUGH</div>
        <div class="pills">
          <button type="button" v-for="v in ['agent','broker','direct']" :key="v"
            :class="['pill', { active: form.sell_channel_preference === v }]" @click="form.sell_channel_preference = v">{{ v }}</button>
        </div>

        <label class="check" style="margin-top:16px"><input type="checkbox" v-model="agreed" /> I have read and agree to the Terms of Use and Privacy Policy</label>
        <button class="btn-main" :disabled="!agreed" type="submit">Continue →</button>
      </form>
    </div>
  </AppLayout>
</template>

<script setup>
import { ref, computed } from 'vue'
import { router } from '@inertiajs/vue3'
import AppLayout from '@/Layouts/AppLayout.vue'

const props = defineProps({ listingIntent: { type: String, default: 'sale' } })

const agreed = ref(false)

const stageTitle = computed(() => {
  if (props.listingIntent === 'lease') return 'Offer Your Property for Lease'
  if (props.listingIntent === 'part_sale') return 'Part Sell Your Property'
  return 'Sell Your Property'
})

const form = ref({
  listing_intent: props.listingIntent,
  restructure_sell_pct: null,
  seller_name: '', seller_email: '', seller_email_2: '', seller_phone: '', seller_mobile_2: '',
  seller_type: '', seller_role_other: '',
  project_name: '', builder_name: '', locality: '',
  property_type: '', property_categories: [],
  ownership_papers_available: '', title_document_type: '', papers_unavailable_explanation: '',
  property_status: '', possession_timeline: '',
  listed_elsewhere: false, multi_listing_sites: [], listing_open_days: '', exclusivity_commitment: false,
  sell_channel_preference: '',
})

const CATEGORY_MAP = {
  residential: ['Apartment/Flat','Studio Apartment','Row House','Villa/Independent House','Standalone Building','Independent Floor/Builder Floor','Service Apartment','Farm House','Plot','Co-Living Spaces'],
  commercial: ['Shops/Showrooms Retail','Virtual Shared Spaces (Office/IT/SEZ)','Shared Space (Co-Work)','Commercial Land','Other Retail','Restaurant/F&B Outlet','Land with Building','Office/Serviced Offices','Other Lease Earning Use'],
  industrial: ['Warehouse/Godown','Factory','Work-Shop','Signage Space','Light Industrial','Industrial Building','Advertisement Space'],
  others: ['Guest House/Holiday Home','Short Term Stay Lease'],
}
const categoryOptions = computed(() => CATEGORY_MAP[form.value.property_type] || [])

function submit() {
  const url = props.listingIntent === 'lease' ? '/lease/new'
    : props.listingIntent === 'part_sale' ? '/restructure/new'
    : '/sell/new'
  router.post(url, form.value)
}
</script>

<style scoped>
.screen { min-height:calc(100vh - 60px); padding:16px 20px 80px; }
.hdr { display:flex; align-items:center; gap:10px; margin-bottom:10px; flex-wrap:wrap; }
.back { font-size:12px; color:#444; cursor:pointer; }
.back:hover { color:#00f5d4; }
.title { font-size:16px; font-weight:900; color:#fff; flex:1; }
.progress { height:4px; background:#1e1e1e; border-radius:4px; margin-bottom:20px; overflow:hidden; }
.bar { height:100%; background:#00f5d4; }
.flash { background:rgba(0,245,212,.1); color:#00f5d4; padding:10px 14px; border-radius:8px; margin-bottom:16px; font-size:13px; }
.section-label { font-size:9px; font-weight:700; color:#444; letter-spacing:.1em; margin:18px 0 8px; }
.row3 { display:grid; grid-template-columns:repeat(auto-fit,minmax(160px,1fr)); gap:8px; margin-bottom:8px; }
.input { width:100%; background:#111; border:1px solid #1e1e1e; color:#fff; border-radius:8px; padding:10px 12px; font-size:13px; margin-bottom:8px; outline:none; box-sizing:border-box; font-family:inherit; }
.input:focus { border-color:#00f5d4; }
.pills { display:flex; gap:8px; flex-wrap:wrap; margin-bottom:10px; }
.pill { background:#111; border:1px solid #1e1e1e; color:#aaa; border-radius:20px; padding:7px 16px; font-size:12px; cursor:pointer; text-transform:capitalize; }
.pill.active { background:rgba(0,245,212,.1); border-color:#00f5d4; color:#00f5d4; }
.check-grid { display:grid; grid-template-columns:repeat(auto-fit,minmax(180px,1fr)); gap:6px; margin-bottom:10px; }
.check { font-size:12px; color:#ccc; display:flex; align-items:center; gap:6px; }
.btn-main { width:100%; background:#00f5d4; color:#0a0a0a; border:none; border-radius:10px; padding:14px; font-size:14px; font-weight:900; cursor:pointer; margin-top:20px; }
.btn-main:disabled { opacity:.4; cursor:not-allowed; }
</style>
