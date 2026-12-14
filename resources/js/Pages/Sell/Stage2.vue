<template>
  <AppLayout>
    <div class="screen">
      <div class="hdr">
        <div class="back" @click="router.visit('/sell')">← My Sell</div>
        <div class="title">{{ stageTitle }} — Step 2 of 3</div>
        <!-- 28 Oct 2026, owner's spec: a prominent Home button top-right on every Step 1/2/3
             page -- the old light text links were too easy to miss. -->
        <a class="home-btn" @click="router.visit('/')"><i class="bi bi-house"></i> Home</a>
      </div>
      <div class="progress"><div class="bar" style="width:66%"></div></div>
      <div v-if="$page.props.flash?.status" class="flash">{{ $page.props.flash.status }}</div>

      <form @submit.prevent="submit">
        <div class="section-label">LOCATION</div>
        <div class="row2">
          <input v-model="form.city" class="input" placeholder="City *" />
          <input v-model="form.landmark" class="input" placeholder="Nearest landmark" />
        </div>
        <textarea v-model="form.property_address" class="input" rows="2" placeholder="Full address *"></textarea>
        <div class="row2">
          <label class="check"><input type="checkbox" v-model="form.on_road" /> Situated on NH/SH/City Road</label>
        </div>
        <div class="row2">
          <input v-model.number="form.distance_from_main_road_km" class="input" type="number" step="0.1" placeholder="Distance from main road (km)" />
          <input v-model.number="form.distance_from_highway_km" class="input" type="number" step="0.1" placeholder="Distance from highway (km)" />
        </div>
        <!-- Lightweight "select location on map" proxy -- a pasted map link, same honest-
             capture convention as the Finance-Agent Appointment Form's own Google Location
             field, not a real interactive map widget (no maps API has been set up for this
             app). -->
        <input v-model="form.google_maps_url" class="input" placeholder="Paste Google Maps location link" />

        <div class="section-label">OWNERSHIP</div>
        <label class="check"><input type="checkbox" v-model="form.is_first_owner" /> I am the first/original owner</label>
        <label class="check"><input type="checkbox" v-model="form.chain_of_ownership_docs" /> Entire chain of ownership documents available in original</label>
        <div class="row2">
          <input v-model.number="form.ownership_changes_count" class="input" type="number" placeholder="No. of ownership changes" />
          <input v-model="form.current_owner_purchase_date" class="input" type="date" placeholder="Your purchase date" />
        </div>
        <div class="row2">
          <input v-model.number="form.last_registered_sale_value_lacs" class="input" type="number" placeholder="Last registered sale value (₹ Lacs)" />
          <input v-model="form.last_registered_sale_date" class="input" type="date" />
        </div>
        <label class="check"><input type="checkbox" v-model="form.registry_possible" /> Registry possible <span class="esc-hint">(optional here — flagged for follow-up if left blank)</span></label>
        <input v-if="form.registry_possible === false" v-model="form.registry_blocker_reason" class="input" placeholder="Why not? (completion not given / No NOC / dispute / revenue rule / other)" />
        <select v-model="form.signing_of_sale_agreement" class="input">
          <option value="">Signing of Sale Agreement</option>
          <option value="online">Online</option>
          <option value="physical_presence">Physical Presence</option>
          <option value="group_rep">Group Representative</option>
          <option value="not_applicable">Not applicable</option>
        </select>
        <input v-model="form.signing_of_registry_office" class="input" placeholder="Signing of Registry / Notarification Office" />

        <div class="section-label">CASES RELATED TO PROPERTY</div>
        <div class="pills">
          <button type="button" v-for="v in [true, false]" :key="String(v)"
            :class="['pill', { active: form.has_dispute_or_court_case === v }]" @click="form.has_dispute_or_court_case = v">{{ v ? 'Yes' : 'No' }}</button>
        </div>
        <textarea v-if="form.has_dispute_or_court_case" v-model="form.dispute_case_details" class="input" rows="2" placeholder="Case detail"></textarea>

        <div class="section-label">LOAN STATUS</div>
        <label class="check"><input type="checkbox" v-model="form.property_on_loan" /> Property is currently on loan/mortgage</label>
        <div v-if="form.property_on_loan" class="row2">
          <input v-model.number="form.loan_amount_lacs" class="input" type="number" placeholder="Loan amount (₹ Lacs)" />
          <input v-model="form.loan_from" class="input" placeholder="Loan from (bank / NBFC / friends)" />
        </div>
        <template v-else>
          <label class="check"><input type="checkbox" v-model="form.qualifies_for_loan" /> Property qualifies for a fresh loan</label>
          <input v-if="form.qualifies_for_loan === false" v-model="form.loan_ineligible_reason" class="input" placeholder="Reason (registration not permitted / virtual space / unauthorised / etc.)" />
        </template>

        <div class="section-label">RERA</div>
        <label class="check"><input type="checkbox" v-model="form.rera_certified" /> RERA certified <span class="esc-hint">(optional here — flagged for follow-up if left blank)</span></label>
        <input v-if="form.rera_certified" v-model="form.rera_number" class="input" placeholder="RERA number" />
        <input v-else-if="form.rera_certified === false" v-model="form.rera_not_certified_reason" class="input" placeholder="Reason (pre-RERA / applied / not applicable / applicable but not applied)" />

        <div class="section-label">PRICE</div>
        <div class="row3">
          <input v-model.number="form.minimum_price_lacs" class="input" type="number" placeholder="Minimum price (₹ Lacs)" />
          <input v-model.number="form.expected_price_lacs" class="input" type="number" placeholder="Target price (₹ Lacs) *" />
          <input v-model.number="form.area_circle_rate_lacs" class="input" type="number" placeholder="Area circle rate for registry (₹ Lacs)" />
        </div>
        <!-- Owner's item 9(b), 23 Oct 2026: a real dropdown (was free text), with a distinct
             option set for the Lease variant. -->
        <select v-model="form.price_basis" class="input">
          <option value="">Basis for expectation</option>
          <option v-for="o in priceBasisOptions" :key="o" :value="o">{{ o }}</option>
        </select>
        <label class="check"><input type="checkbox" v-model="form.price_negotiable" /> Price negotiable</label>

        <!-- Lease sub-section -- shown only when Stage 1 marked the property as on_lease. All
             these columns already existed (lease_rent_per_month, security_deposit, etc.) but
             this form never collected any of them until now. -->
        <template v-if="property.property_status === 'on_lease'">
          <div class="section-label">LEASE DETAILS</div>
          <div class="row3">
            <input v-model.number="form.lease_rent_per_month" class="input" type="number" placeholder="Lease rent (₹/month)" />
            <input v-model.number="form.security_deposit" class="input" type="number" placeholder="Security amount (₹)" />
            <input v-model.number="form.lease_total_years" class="input" type="number" placeholder="Total years on lease approx" />
          </div>
          <div class="row2">
            <input v-model.number="form.min_lease_potential_price_lacs" class="input" type="number" placeholder="Minimum lease potential (₹ Lacs)" />
            <input v-model.number="form.max_lease_potential_price_lacs" class="input" type="number" placeholder="Maximum lease potential (₹ Lacs)" />
          </div>
          <textarea v-model="form.tenant_name" class="input" rows="2" placeholder="Tenant details"></textarea>
          <div class="row3">
            <input v-model="form.lease_from_date" class="input" type="date" />
            <input v-model="form.lease_to_date" class="input" type="date" />
            <label class="check"><input type="checkbox" v-model="form.lease_renewal_provision" /> Lease renewal provision</label>
          </div>
          <select v-model="form.lease_escalation_terms" class="input">
            <option value="">Lease escalation terms on renewal</option>
            <option value="same_rate_increase">Same rate of interest increase</option>
            <option value="negotiate_reduce_rate">Negotiate to reduce rate</option>
            <option value="negotiate_reduce_period">Negotiate to reduce total lease period</option>
            <option value="unlikely_future_leasing">Unlikely for future leasing</option>
          </select>
        </template>

        <!-- Construction sub-section -- shown only when Stage 1 marked under_construction.
             Same gap as Lease above: real columns, never collected. -->
        <template v-if="property.property_status === 'under_construction'">
          <div class="section-label">CONSTRUCTION DETAILS</div>
          <div class="row3">
            <input v-model="form.construction_start_date" class="input" type="date" placeholder="Start date" />
            <input v-model="form.construction_period_text" class="input" placeholder="Construction period" />
            <select v-model.number="form.construction_phase" class="input"><option value="">Construction phase</option>
              <option v-for="n in [1,2,3,4,5]" :key="n" :value="n">{{ n }}</option></select>
          </div>
          <div class="row3">
            <input v-model="form.expected_completion_date" class="input" type="date" placeholder="Target completion date" />
            <input v-model="form.construction_progress_pct" class="input" placeholder="Progress in %" />
            <label class="check"><input type="checkbox" v-model="form.delay_possible" /> Delay possible</label>
          </div>
        </template>

        <div class="section-label">SIZE & GENERAL</div>
        <div class="row3">
          <input v-model.number="form.year_built" class="input" type="number" placeholder="Year of built" />
          <select v-model.number="form.property_condition" class="input"><option value="">Property condition rating</option>
            <option v-for="n in [1,2,3,4,5]" :key="n" :value="n">{{ n }} / 5</option></select>
          <select v-model="form.other_possible_usage" class="input"><option value="">Other possible usage</option>
            <option value="farm_house">Farm house</option><option value="guest_house">Guest house</option>
            <option value="industry_factory">Industry/factory</option><option value="office">Office</option></select>
        </div>
        <div class="row3">
          <input v-model.number="form.plot_size_sqyard" class="input" type="number" placeholder="Plot size (sq yd)" />
          <input v-model.number="form.carpet_area_sqft" class="input" type="number" placeholder="Carpet area (sq ft)" />
          <input v-model.number="form.built_up_area_sqft" class="input" type="number" placeholder="Built-up area (sq ft)" />
        </div>
        <div class="row3">
          <input v-model.number="form.saleable_area_sqft" class="input" type="number" placeholder="Saleable area (sq ft)" />
          <input v-model.number="form.total_floors_in_building" class="input" type="number" placeholder="Total floors in building" />
          <input v-model.number="form.floor_no" class="input" type="number" placeholder="Floor no." />
        </div>
        <div class="row3">
          <input v-model.number="form.bedrooms" class="input" type="number" placeholder="Bedrooms" />
          <select v-model="form.open_sides" class="input"><option value="">Open sides</option><option v-for="n in [0,1,2,3,4]" :key="n" :value="n">{{ n }}</option></select>
          <!-- 28 Oct 2026, owner's spec: the full 8-point compass, not just the 4 cardinals. -->
          <select v-model="form.facing_direction" class="input"><option value="">Facing direction</option><option v-for="d in ['N','NE','E','SE','S','SW','W','NW']" :key="d" :value="d">{{ d }}</option></select>
        </div>
        <label class="check"><input type="checkbox" v-model="form.has_stilt" /> Stilt</label>
        <label class="check"><input type="checkbox" v-model="form.has_basement" /> Basement</label>
        <label class="check"><input type="checkbox" v-model="form.vastu_amenable" /> Vastu amenable</label>
        <select v-model="form.furnish_status" class="input">
          <option value="">Furnish status</option>
          <option value="fully_furnished">Fully furnished</option>
          <option value="semi_furnished">Semi furnished</option>
          <option value="unfurnished">Unfurnished</option>
          <option value="to_be_done">To be done by user</option>
        </select>

        <div class="section-label">AMENITIES</div>
        <div class="check-grid">
          <label v-for="a in AMENITIES" :key="a.key" class="check">
            <input type="checkbox" :value="a.key" v-model="selectedAmenities" /> {{ a.label }}
          </label>
        </div>

        <DynamicCategoryFields :categories="selectedCategories" v-model="form.category_specific_data" />

        <div class="btn-row">
          <button class="btn-save" type="button" @click="save">Save</button>
          <button class="btn-main" type="submit">Continue →</button>
        </div>
      </form>
    </div>
  </AppLayout>
</template>

<script setup>
import { ref, computed } from 'vue'
import { router } from '@inertiajs/vue3'
import AppLayout from '@/Layouts/AppLayout.vue'
import DynamicCategoryFields from './DynamicCategoryFields.vue'

const props = defineProps({ property: Object })

function parseJson(v, fallback) {
  if (v == null) return fallback
  if (typeof v === 'object') return v
  try { return JSON.parse(v) } catch { return fallback }
}

const selectedCategories = computed(() => parseJson(props.property.property_categories, []))

const stageTitle = computed(() => {
  if (props.property.listing_intent === 'lease') return 'Offer Your Property for Lease'
  if (props.property.listing_intent === 'part_sale') return 'Part Sell Your Property'
  if (props.property.listing_intent === 'divest') return 'Divest Your Group Property'
  if (props.property.listing_intent === 'exit_share') return 'Sell Your Share'
  return 'Sell Your Property'
})

// Item 9(b), 23 Oct 2026: distinct option set for the Lease variant.
const priceBasisOptions = computed(() => props.property.listing_intent === 'lease'
  ? ['Valuation got done', 'Basis of price of property', 'Similar Property on lease']
  : ['Valuation got done', 'Sale of similar property', 'Basis of purchase price', 'Similar property on sale'])

const form = ref({
  city: props.property.city || '', landmark: props.property.landmark || '',
  property_address: props.property.property_address || '', on_road: !!props.property.on_road,
  distance_from_main_road_km: props.property.distance_from_main_road_km,
  distance_from_highway_km: props.property.distance_from_highway_km,
  is_first_owner: props.property.is_first_owner, chain_of_ownership_docs: props.property.chain_of_ownership_docs,
  ownership_changes_count: props.property.ownership_changes_count,
  current_owner_purchase_date: props.property.current_owner_purchase_date,
  last_registered_sale_value_lacs: props.property.last_registered_sale_value_lacs,
  last_registered_sale_date: props.property.last_registered_sale_date,
  registry_possible: props.property.registry_possible, registry_blocker_reason: props.property.registry_blocker_reason || '',
  signing_of_sale_agreement: props.property.signing_of_sale_agreement || '',
  signing_of_registry_office: props.property.signing_of_registry_office || '',
  has_dispute_or_court_case: props.property.has_dispute_or_court_case,
  dispute_case_details: props.property.dispute_case_details || '',
  google_maps_url: props.property.google_maps_url || '',
  property_on_loan: props.property.property_on_loan, loan_amount_lacs: props.property.loan_amount_lacs,
  loan_from: props.property.loan_from || '', qualifies_for_loan: props.property.qualifies_for_loan,
  loan_ineligible_reason: props.property.loan_ineligible_reason || '',
  rera_certified: props.property.rera_certified, rera_number: props.property.rera_number || '',
  rera_not_certified_reason: props.property.rera_not_certified_reason || '',
  expected_price_lacs: props.property.expected_price_lacs, minimum_price_lacs: props.property.minimum_price_lacs,
  area_circle_rate_lacs: props.property.area_circle_rate_lacs, price_basis: props.property.price_basis || '',
  price_negotiable: props.property.price_negotiable,
  lease_rent_per_month: props.property.lease_rent_per_month, security_deposit: props.property.security_deposit,
  lease_total_years: props.property.lease_total_years,
  min_lease_potential_price_lacs: props.property.min_lease_potential_price_lacs,
  max_lease_potential_price_lacs: props.property.max_lease_potential_price_lacs,
  tenant_name: props.property.tenant_name || '', lease_from_date: props.property.lease_from_date,
  lease_to_date: props.property.lease_to_date, lease_renewal_provision: props.property.lease_renewal_provision,
  lease_escalation_terms: props.property.lease_escalation_terms || '',
  construction_start_date: props.property.construction_start_date,
  construction_period_text: props.property.construction_period_text || '',
  construction_phase: props.property.construction_phase ?? '',
  expected_completion_date: props.property.expected_completion_date,
  construction_progress_pct: props.property.construction_progress_pct || '',
  delay_possible: props.property.delay_possible,
  year_built: props.property.year_built, property_condition: props.property.property_condition ?? '',
  other_possible_usage: props.property.other_possible_usage || '',
  plot_size_sqyard: props.property.plot_size_sqyard, carpet_area_sqft: props.property.carpet_area_sqft,
  built_up_area_sqft: props.property.built_up_area_sqft, saleable_area_sqft: props.property.saleable_area_sqft,
  total_floors_in_building: props.property.total_floors_in_building, floor_no: props.property.floor_no,
  bedrooms: props.property.bedrooms, open_sides: props.property.open_sides ?? '',
  facing_direction: props.property.facing_direction || '',
  has_stilt: props.property.has_stilt, has_basement: props.property.has_basement,
  vastu_amenable: props.property.vastu_amenable, furnish_status: props.property.furnish_status || '',
  floor_allowed_construction: props.property.floor_allowed_construction || '',
  road_width: props.property.road_width || '', visitor_parking: props.property.visitor_parking || '',
  category_specific_data: parseJson(props.property.category_specific_data, {}),
  contact_preference: parseJson(props.property.contact_preference, {}),
  custom_amenities: parseJson(props.property.custom_amenities, []),
})

const AMENITIES = [
  {key:'cctv',label:'CCTV'},{key:'water_supply_24hr',label:'24hr Water'},{key:'atm_nearby',label:'ATM'},
  {key:'wheelchair_friendly',label:'Wheelchair Friendly'},{key:'gymnasium',label:'Gym'},{key:'piped_gas',label:'Piped Gas'},
  {key:'kids_play_area',label:'Kids Play Area'},{key:'swimming_pool',label:'Swimming Pool'},{key:'conference_hall',label:'Conference Hall'},
  {key:'park_garden',label:'Park/Garden'},{key:'waste_disposal',label:'Waste Disposal'},{key:'lift',label:'Lift'},
  {key:'service_lift',label:'Service Lift'},{key:'security',label:'Security'},{key:'entertainment_room',label:'Entertainment Room'},
  {key:'cafeteria',label:'Cafeteria'},{key:'food_court',label:'Food Court'},{key:'health_club',label:'Health Club'},
  {key:'central_cooling',label:'Central Cooling'},{key:'fitness_centre',label:'Fitness Centre'},{key:'lounge',label:'Lounge'},
  {key:'zen_park',label:'Zen Park'},{key:'wifi',label:'Wi-Fi'},{key:'elec_backup',label:'Electricity Backup'},
  {key:'amc_available',label:'AMC'},{key:'food_service',label:'Food Service'},{key:'ac_available',label:'AC'},
  {key:'cleaning_service',label:'Cleaning Service'},{key:'wet_pantry',label:'Wet Pantry'},
]
const selectedAmenities = ref(AMENITIES.filter(a => props.property[a.key]).map(a => a.key))

function submit() {
  router.post(`/sell/${props.property.id}/stage2`, { ...form.value, amenities: selectedAmenities.value })
}

// 28 Oct 2026, owner's spec: a "Save" that persists silently and stays on this same page,
// distinct from "Continue" which advances to Stage 3.
function save() {
  router.post(`/sell/${props.property.id}/stage2`, { ...form.value, amenities: selectedAmenities.value, save_only: true })
}
</script>

<style scoped>
.screen { min-height:calc(100vh - 60px); padding:16px 20px 80px; }
.hdr { display:flex; align-items:center; gap:10px; margin-bottom:10px; flex-wrap:wrap; }
.back { font-size:13px; color:var(--subtle); cursor:pointer; }
.back:hover { color:var(--primary-text); }
.title { font-size:16px; font-weight: 700; color:var(--text); flex:1; }
.home-btn { font-size:14px; font-weight: 700; color:#fff; background:var(--primary); border-radius:999px; padding:9px 18px; cursor:pointer; flex-shrink:0; white-space:nowrap; }
.home-btn:hover { opacity:.9; }
.progress { height:4px; background:var(--surface-2); border-radius:4px; margin-bottom:20px; overflow:hidden; }
.bar { height:100%; background:var(--primary); }
.flash { background:rgba(15,118,110,0.1); color:var(--primary-text); padding:10px 14px; border-radius:8px; margin-bottom:16px; font-size:14px; }
.section-label { font-size:12px; font-weight:700; color:var(--subtle); letter-spacing:.1em; margin:18px 0 8px; }
.row2 { display:grid; grid-template-columns:repeat(auto-fit,minmax(160px,1fr)); gap:8px; margin-bottom:8px; }
.row3 { display:grid; grid-template-columns:repeat(auto-fit,minmax(130px,1fr)); gap:8px; margin-bottom:8px; }
.input { width:100%; background:var(--surface); border:1px solid var(--border); color:var(--text); border-radius:8px; padding:10px 12px; font-size:14px; margin-bottom:8px; outline:none; box-sizing:border-box; font-family: var(--font); }
.input:focus { border-color:var(--primary); }
.check-grid { display:grid; grid-template-columns:repeat(auto-fit,minmax(160px,1fr)); gap:6px; margin-bottom:10px; }
.check { font-size:13px; color:var(--text-2); display:flex; align-items:center; gap:6px; margin-bottom:4px; }
.esc-hint { font-size:12px; color:var(--warning); font-weight:400; }
.btn-row { display:flex; gap:10px; margin-top:20px; }
.btn-main { flex:1; background:var(--primary); color:#fff; border:none; border-radius:10px; padding:14px; font-size:15px; font-weight: 700; cursor:pointer; }
.btn-save { flex:none; width:110px; background:var(--surface); border:1px solid var(--border); color:var(--text-2); border-radius:10px; padding:14px; font-size:15px; font-weight: 700; cursor:pointer; }
.btn-save:hover { border-color:var(--primary); color:var(--primary-text); }
</style>
