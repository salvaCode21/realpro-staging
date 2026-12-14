<template>
  <AppLayout>
    <div class="screen">
      <div class="hdr">
        <div class="title">{{ stageTitle }} — Step 1 of 3</div>
        <!-- 28 Oct 2026, owner's spec: a prominent Home button top-right on every Step 1/2/3
             page -- the old "← Home" text link was "currently very light." Stage 1 is
             reachable by guests (23 Oct 2026, owner's items 8/10), so this always goes home. -->
        <a class="home-btn" @click="router.visit('/')"><i class="bi bi-house"></i> Home</a>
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

        <template v-if="listingIntent === 'divest'">
          <div class="section-label">IS THE PROPERTY ACQUIRED ON WEGROWTOGETHERR?</div>
          <div class="pills">
            <button type="button" v-for="v in ['yes','no']" :key="v"
              :class="['pill', { active: acquiredOnWgt === v }]" @click="acquiredOnWgt = v">{{ v }}</button>
          </div>
          <template v-if="acquiredOnWgt === 'yes'">
            <select v-if="eligibleProperties.length" v-model="form.source_property_id" class="input" @change="applySourceProperty">
              <option value="">Select the property *</option>
              <option v-for="p in eligibleProperties" :key="p.id" :value="p.id">
                {{ p.reference_code }} — {{ p.city }} · {{ p.property_type }}
              </option>
            </select>
            <p v-else class="hint-text">No WeGrowTogetherr property found under your own active
              group memberships — continue filling the form manually below.</p>
          </template>
        </template>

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
        <!-- 28 Oct 2026, owner's spec (item d): an explicit "No" box, not just an implicit
             unchecked state. -->
        <p class="hint-text">Have you listed on other sites/agents?</p>
        <div class="pills">
          <button type="button" v-for="v in [true, false]" :key="String(v)"
            :class="['pill', { active: form.listed_elsewhere === v }]" @click="form.listed_elsewhere = v">{{ v ? 'Yes' : 'No' }}</button>
        </div>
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

const props = defineProps({
  listingIntent: { type: String, default: 'sale' },
  eligibleProperties: { type: Array, default: () => [] },
})

const agreed = ref(false)
// 28 Oct 2026 -- Divest's own "Is the Property acquired on WeGrowTogetherr?" state.
const acquiredOnWgt = ref('')

const stageTitle = computed(() => {
  if (props.listingIntent === 'lease') return 'Offer Your Property for Lease'
  if (props.listingIntent === 'part_sale') return 'Part Sell Your Property'
  if (props.listingIntent === 'divest') return 'Divest Your Group Property'
  if (props.listingIntent === 'exit_share') return 'Sell Your Share'
  return 'Sell Your Property'
})

const form = ref({
  listing_intent: props.listingIntent,
  source_property_id: '',
  restructure_sell_pct: null,
  seller_name: '', seller_email: '', seller_email_2: '', seller_phone: '', seller_mobile_2: '',
  seller_type: '', seller_role_other: '',
  project_name: '', builder_name: '', locality: '',
  property_type: '', property_categories: [],
  ownership_papers_available: '', title_document_type: '', papers_unavailable_explanation: '',
  property_status: '', possession_timeline: '',
  listed_elsewhere: null, multi_listing_sites: [], listing_open_days: '', exclusivity_commitment: false,
  sell_channel_preference: '',
})

const CATEGORY_MAP = {
  residential: ['Apartment/Flat','Studio Apartment','Row House','Villa/Independent House','Standalone Building','Independent Floor/Builder Floor','Service Apartment','Farm House','Plot','Co-Living Spaces'],
  commercial: ['Shops/Showrooms Retail','Virtual Shared Spaces (Office/IT/SEZ)','Shared Space (Co-Work)','Commercial Land','Other Retail','Restaurant/F&B Outlet','Land with Building','Office/Serviced Offices','Other Lease Earning Use'],
  industrial: ['Warehouse/Godown','Factory','Work-Shop','Signage Space','Light Industrial','Industrial Building','Advertisement Space'],
  others: ['Guest House/Holiday Home','Short Term Stay Lease'],
}
const categoryOptions = computed(() => CATEGORY_MAP[form.value.property_type] || [])

// 28 Oct 2026, owner's spec: "the boxes shall auto fill ... when user reaches the Step pages"
// -- fills in the Stage 1 fields this page itself owns, the moment a real property is picked.
// The wider Stage 2/3 field set is copied server-side in stage1Store() once this same
// source_property_id rides along with the real submission.
function applySourceProperty() {
  const p = props.eligibleProperties.find(e => e.id === form.value.source_property_id)
  if (!p) return
  form.value.project_name = p.project_name || ''
  form.value.builder_name = p.builder_name || ''
  form.value.locality = p.locality || ''
  form.value.property_type = p.property_type || ''
  try { form.value.property_categories = JSON.parse(p.property_categories || '[]') } catch { form.value.property_categories = [] }
  form.value.ownership_papers_available = p.ownership_papers_available || ''
  form.value.title_document_type = p.title_document_type || ''
  form.value.property_status = p.property_status || ''
  form.value.possession_timeline = p.possession_timeline || ''
}

function submit() {
  const url = props.listingIntent === 'lease' ? '/lease/new'
    : props.listingIntent === 'part_sale' ? '/restructure/new'
    : props.listingIntent === 'divest' ? '/divest/new'
    : props.listingIntent === 'exit_share' ? '/exit-share/new'
    : '/sell/new'
  router.post(url, form.value)
}
</script>

<style scoped>
.screen { min-height:calc(100vh - 60px); padding:16px 20px 80px; }
.hdr { display:flex; align-items:center; justify-content:space-between; gap:10px; margin-bottom:10px; flex-wrap:wrap; }
.title { font-size:16px; font-weight: 700; color:var(--text); flex:1; }
.home-btn { font-size:14px; font-weight: 700; color:#fff; background:var(--primary); border-radius:999px; padding:9px 18px; cursor:pointer; flex-shrink:0; white-space:nowrap; }
.home-btn:hover { opacity:.9; }
.progress { height:4px; background:var(--surface-2); border-radius:4px; margin-bottom:20px; overflow:hidden; }
.bar { height:100%; background:var(--primary); }
.flash { background:rgba(15,118,110,0.1); color:var(--primary-text); padding:10px 14px; border-radius:8px; margin-bottom:16px; font-size:14px; }
.section-label { font-size:12px; font-weight:700; color:var(--subtle); letter-spacing:.1em; margin:18px 0 8px; }
.row3 { display:grid; grid-template-columns:repeat(auto-fit,minmax(160px,1fr)); gap:8px; margin-bottom:8px; }
.input { width:100%; background:var(--surface); border:1px solid var(--border); color:var(--text); border-radius:8px; padding:10px 12px; font-size:14px; margin-bottom:8px; outline:none; box-sizing:border-box; font-family: var(--font); }
.input:focus { border-color:var(--primary); }
.pills { display:flex; gap:8px; flex-wrap:wrap; margin-bottom:10px; }
.pill { background:var(--surface); border:1px solid var(--border); color:var(--text-2); border-radius:20px; padding:7px 16px; font-size:13px; cursor:pointer; text-transform:capitalize; }
.pill.active { background:rgba(15,118,110,0.1); border-color:var(--primary); color:var(--primary-text); }
.check-grid { display:grid; grid-template-columns:repeat(auto-fit,minmax(180px,1fr)); gap:6px; margin-bottom:10px; }
.hint-text { font-size:13px; color:var(--subtle); margin:0 0 12px; line-height:1.5; }
.check { font-size:13px; color:var(--text-2); display:flex; align-items:center; gap:6px; }
.btn-main { width:100%; background:var(--primary); color:#fff; border:none; border-radius:10px; padding:14px; font-size:15px; font-weight: 700; cursor:pointer; margin-top:20px; }
.btn-main:disabled { opacity:.4; cursor:not-allowed; }
</style>
