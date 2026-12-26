<template>
  <AppLayout>
    <div class="screen">
      <div class="back" @click="router.visit('/properties')">← Back to listings</div>

      <div v-if="$page.props.flash?.status" class="flash">{{ $page.props.flash.status }}</div>

      <!-- Header: photo (left, ~42%) + title/badges/price/info-grid (right) -->
      <div class="header-grid">
        <div class="photo-col">
          <!-- 26 Dec 2026 -- real photos / videos / tour links (property_media), with a full-screen viewer. -->
          <PropertyGallery :media="property.media">
            <template #overlay>
              <span class="type-badge">{{ property.property_type }}</span>
              <SaveButton class="heart-save" :property-id="property.id" :saved="!!property.is_saved" />
              <span v-if="property.property_sub_type" class="photo-caption">{{ property.property_sub_type }}<span v-if="property.area_sqft"> / {{ property.area_sqft }} sq.ft</span></span>
            </template>
            <template #actions>
              <button type="button" class="chip-visit" @click="showVisitForm = true"><i class="bi bi-calendar-event"></i> Plan a Visit</button>
            </template>
          </PropertyGallery>

          <!-- Plan a Visit form -->
          <div v-if="showVisitForm" class="visit-form">
            <div class="form-title">Plan a Visit</div>
            <input v-model="visitForm.visitor_name" class="input" placeholder="Visitor name" />
            <input v-model="visitForm.visitor_phone" class="input" placeholder="Phone" />
            <input v-model="visitForm.requested_date" type="date" class="input" />
            <select v-model="visitForm.requested_time_slot" class="input">
              <option value="">Time slot</option>
              <option>Morning (9am–12pm)</option>
              <option>Afternoon (12pm–4pm)</option>
              <option>Evening (4pm–7pm)</option>
            </select>
            <textarea v-model="visitForm.note" class="input" rows="2" placeholder="Note (optional)"></textarea>
            <div v-if="$page.props.errors?.requested_date || $page.props.errors?.visitor_name" class="form-error">Please check the fields above.</div>
            <div class="form-actions">
              <button class="btn-primary" @click="submitVisit" :disabled="visitBusy">{{ visitBusy ? 'Submitting…' : 'Submit Request' }}</button>
              <button class="btn-ghost" @click="showVisitForm = false">Cancel</button>
            </div>
          </div>
          <div v-if="property.my_visit_requests?.length" class="visit-status">
            <div v-for="v in property.my_visit_requests" :key="v.id" class="visit-row">
              Visit requested {{ v.requested_date }} ({{ v.requested_time_slot }}) —
              <span :class="'vstatus-' + v.status">{{ v.status }}</span>
              <span v-if="v.status === 'confirmed' || v.status === 'countered'"> · {{ v.confirmed_date }} {{ v.confirmed_time_slot }}</span>
            </div>
          </div>
        </div>

        <div class="info-col">
          <div class="title-row">
            <div class="title">{{ property.property_sub_type || property.property_type }} — {{ property.bhk_type }}</div>
            <div class="icon-row">
              <span>Share ↗</span>
              <span><i class="bi bi-cart-plus"></i> Add to cart</span>
              <SaveButton variant="label" :property-id="property.id" :saved="!!property.is_saved" />
            </div>
          </div>
          <div class="badge-row">
            <span class="badge-type">{{ property.property_type }}</span>
            <span v-if="property.admin_rating" class="badge-rating"><span class="stars"><i v-for="n in 5" :key="n" :class="['bi', n <= Math.round(property.admin_rating) ? 'bi-star-fill' : 'bi-star']"></i></span> {{ property.admin_rating }}</span>
            <span v-else class="badge-rating muted">Not yet rated</span>
            <span v-if="property.reference_code" class="badge-rating muted">Ref: {{ property.reference_code }}</span>
          </div>

          <div class="price-box">
            <div>
              <div class="price-line">
                <span class="price">₹{{ property.expected_price_lacs }}L</span>
                <span v-if="property.gross_yield_pct" class="yield">{{ property.gross_yield_pct }}% gross yield</span>
              </div>
              <div class="meta">{{ property.bhk_type }} {{ property.property_type }} · {{ property.city }}</div>
              <div class="addr">{{ property.property_address }}</div>
            </div>
            <button class="btn-primary buy-chips" @click="pickTab('buy')">Buy Chips</button>
          </div>
          <div class="bullets">
            <div>• Includes repair expenditures</div>
            <div v-if="property.financials.single_chip_value">• One Chip value = ₹{{ fmtInr(property.financials.single_chip_value) }}</div>
            <div v-if="property.total_bid_pct">• {{ property.total_bid_pct }}% fraction committed so far</div>
          </div>

          <div class="info-grid">
            <div><a href="#" class="grid-link" @click.prevent>PROPERTY LOCATION</a><div>{{ property.property_address }}, {{ property.city }}</div></div>
            <div><a href="#" class="grid-link" @click.prevent>YEAR OF BUILT</a><div>{{ property.year_built || '—' }}</div></div>
            <div><a href="#" class="grid-link" @click.prevent>PROPERTY TYPE AND USE</a><div>{{ property.property_type }}<span v-if="property.property_use"> · {{ property.property_use }}</span></div></div>
            <div><a href="#" class="grid-link" @click.prevent>REVENUE MODEL</a><div>{{ property.currently_on_lease ? 'On lease (monthly rent)' : 'Rent potential' }}</div></div>
            <div><a href="#" class="grid-link" @click.prevent>ALTERNATE USAGE</a><div>{{ property.property_sub_type || '—' }}</div></div>
            <div><a href="#" class="grid-link" @click.prevent>LEASE DETAILS</a><div>{{ property.currently_on_lease ? 'Occupied' : 'Vacant' }}<span v-if="property.lease_total_years"> · {{ property.lease_total_years }}yr tenure</span></div></div>
            <div class="span2"><a href="#" class="grid-link" @click.prevent>PROPERTY BASIC DETAILS</a><div>{{ property.area_sqft || '—' }} sq.ft · {{ property.bhk_type }} · {{ property.total_bid_pct }}% stake sold · {{ property.member_count }} members</div></div>
          </div>
        </div>
      </div>

      <!-- Tab bar -->
      <div class="tab-bar">
        <button v-for="t in tabs" :key="t.key" :class="['tab-btn', { active: tab === t.key }]" @click="pickTab(t.key)">{{ t.label }}</button>
      </div>

      <!-- SUMMARY -->
      <div v-if="tab === 'summary'" class="panel">
        <div class="summary-grid">
          <div class="box">
            <div class="box-label">OCCUPANCY &amp; LEASE</div>
            <div class="lines">
              Occupancy: <strong>{{ property.currently_on_lease ? 'Occupied' : 'Vacant' }}</strong><br>
              <template v-if="property.tenant_name">Tenant: <strong>{{ property.tenant_name }}</strong><br></template>
              <template v-if="property.lease_from_date">Lease: <strong>{{ property.lease_from_date }}</strong> to <strong>{{ property.lease_to_date || '—' }}</strong><br></template>
              <template v-if="property.security_deposit">Security: <strong>₹{{ fmtInr(property.security_deposit) }}</strong></template>
            </div>
            <div class="disclaimer">Disclaimer: lease details per Agreement; no guarantee by WeGrowTogetherr.</div>
          </div>
          <div class="box">
            <div class="map-box">[EMBEDDED MAP]</div>
            <div class="lines">
              <template v-if="property.distance_from_main_road_km"><i class="bi bi-geo-alt"></i> {{ property.distance_from_main_road_km }}km from main road ({{ property.on_road }})<br></template>
              <template v-if="property.admin_rating"><span class="stars"><i v-for="n in 5" :key="n" :class="['bi', n <= Math.round(property.admin_rating) ? 'bi-star-fill' : 'bi-star']"></i></span> Ratings<br></template>
              <template v-if="property.vastu_amenable"><i class="bi bi-compass"></i> VASTU amenable</template>
            </div>
          </div>
          <div class="box">
            <div class="box-title">Annual Financial Highlights</div>
            <div class="kv-list">
              <div class="kv"><span>Immediate Investment</span><span>₹{{ fmtInr(property.financials.immediate_investment) }}</span></div>
              <div class="kv"><span>Monthly Net Cashflow</span><span :class="{ neg: property.financials.monthly_net_cashflow < 0 }">₹{{ fmtInr(property.financials.monthly_net_cashflow) }}</span></div>
              <div class="kv total"><span>Cum. Net Cashflow (20yr)</span><span :class="{ neg: property.financials.cum_net_cashflow_20yr < 0 }">₹{{ fmtInr(property.financials.cum_net_cashflow_20yr) }}</span></div>
            </div>
            <div class="see-more">See more in <a href="#" @click.prevent="pickTab('financials')">Financials →</a></div>
          </div>
        </div>

        <div class="box">
          <div class="box-label">BUY PROCESS</div>
          <div class="buy-grid">
            <div class="buy-left">
              <button class="action-pill" @click="pickTab('buy')">Status of Sale</button>
              <button class="action-pill" @click="pickTab('buy')">Property Group Details</button>
              <button class="action-pill" @click="showInterestForm = true">Want to Invest</button>
            </div>
            <div class="buy-right">
              <div class="pm-title">Property Management</div>
              <div class="pm-text">From repairs and maintenance to communicating with tenants, our preferred property management teams protect your assets.</div>
            </div>
          </div>
          <div class="chip-row">
            <span class="chip">% Sold Out {{ property.buy_process.sold_out_pct }}%</span>
            <span class="chip">Proposals Received {{ property.buy_process.proposals_pct }}%</span>
            <span class="chip">Reserve List {{ property.buy_process.reserve_pct }}%</span>
          </div>
        </div>
      </div>

      <!-- FINANCIALS -->
      <div v-if="tab === 'financials'" class="panel">
        <div class="box">
          <div class="stat-grid">
            <div class="stat-box">
              <div class="stat-val">{{ property.financials.gross_yield_pct || '—' }}%</div>
              <div class="stat-lbl">CURRENT LEASE GROSS YIELD</div>
            </div>
            <div class="stat-box">
              <div class="stat-val">{{ property.financials.immediate_investment_pct ?? '—' }}%</div>
              <div class="stat-lbl">IMMEDIATE INVESTMENT — ₹{{ fmtInr(property.financials.immediate_investment) }}</div>
            </div>
            <div class="stat-box">
              <div class="stat-val">₹{{ fmtLacs(property.financials.valuator_report_price_lacs || property.expected_price_lacs) }}L</div>
              <div class="stat-lbl">PROPERTY PRICE — basis Agent/Valuator Report</div>
              <a v-if="property.financials.valuator_report_url" :href="property.financials.valuator_report_url" target="_blank" class="small-link">Click to see report</a>
            </div>
            <div class="stat-box">
              <template v-if="property.financials.historical_high_price_lacs">
                <div class="stat-val sm">₹{{ property.financials.historical_high_price_lacs }}L</div>
                <div class="stat-lbl">HIGH — {{ property.financials.historical_high_date }}</div>
                <div class="stat-val sm">₹{{ property.financials.historical_low_price_lacs }}L</div>
                <div class="stat-lbl">LOW — {{ property.financials.historical_low_date }}</div>
              </template>
              <template v-else><div class="stat-lbl">No historical price on record yet</div></template>
            </div>
          </div>
        </div>

        <div class="fin-cols">
          <div class="box">
            <a href="#" class="grid-link" @click.prevent>INITIAL INVESTMENT</a>
            <div class="big-val">₹{{ fmtInr(property.financials.immediate_investment) }}</div>
            <div v-for="s in sliderRows" :key="s.label" class="slider-row">
              <div class="slider-head"><span>{{ s.label }}</span><span class="accent">₹{{ fmtInr(s.value) }}</span></div>
              <input type="range" class="slider" :value="s.pct" disabled />
            </div>
          </div>
          <div class="box">
            <div class="tr-head">
              <div><a href="#" class="grid-link" @click.prevent>TOTAL RETURN</a><div class="big-val">₹{{ fmtInr(property.financials.projection[1].annual) }}</div></div>
              <div class="accent">Appreciation {{ property.financials.annual_appreciation_pct }}%</div>
            </div>
            <div class="cashflow-row"><span>Cum. Net Cashflow (20yr)</span><span class="accent">₹{{ fmtInr(property.financials.cum_net_cashflow_20yr) }}</span></div>
            <table class="proj-table">
              <tr class="muted"><td>Net Cashflow</td><td>Year 1</td><td>Year 3</td><td>Year 5</td><td>Year 10</td></tr>
              <tr><td>Annual</td><td v-for="y in [1,3,5,10]" :key="'a'+y">₹{{ fmtInr(property.financials.projection[y].annual) }}</td></tr>
              <tr><td>Monthly</td><td v-for="y in [1,3,5,10]" :key="'m'+y">₹{{ fmtInr(property.financials.projection[y].monthly) }}</td></tr>
              <tr><td>Appreciation Gain</td><td v-for="y in [1,3,5,10]" :key="'g'+y">₹{{ fmtInr(property.financials.projection[y].appreciation_gain) }}</td></tr>
            </table>
          </div>
        </div>
        <div class="note-box">
          Figures are your chip's fractional share of this property's whole economics (down payment {{ property.financials.down_payment_pct ?? 20 }}%, loan {{ property.financials.loan_interest_rate_pct }}%, 20yr term, {{ property.financials.annual_appreciation_pct }}% annual appreciation) — a standard model, adjustable by admin per listing, not a guarantee.
        </div>
      </div>

      <!-- ANALYSIS -->
      <div v-if="tab === 'analysis'" class="panel">
        <div class="two-col">
          <div class="box"><div class="small-lbl">Is property on loan :</div><div class="big-val">{{ property.property_on_loan ? 'YES' : 'NO' }}</div></div>
          <div class="box"><div class="small-lbl">Is property RERA certified :</div><div class="big-val accent">{{ property.rera_certified ? 'Yes' : 'No' }}</div></div>
        </div>
        <div class="box">
          <a href="#" class="grid-link" @click.prevent>PROPERTY AMENITIES</a>
          <div class="lines">{{ property.amenities.length ? property.amenities.join(' · ') : 'None listed' }}</div>
        </div>
        <div class="box">
          <a href="#" class="grid-link" @click.prevent>WRITE THE DETAILS OF SUPERIORITY OF THE PROPERTY</a>
          <div class="lines">{{ property.description_superiority || '[Not yet written by admin/seller]' }}</div>
          <div class="sub-lines">
            <span v-if="property.on_road">Property situated on {{ property.on_road }}</span>
            <span v-if="property.distance_from_main_road_km"> · {{ property.distance_from_main_road_km }}km from main road</span>
            <span v-if="property.vastu_amenable"> · VASTU amenable</span>
          </div>
        </div>
        <div class="box">
          <div class="info-grid">
            <div><span class="lbl">Tenant details</span><div>{{ property.tenant_name || '—' }}</div></div>
            <div><span class="lbl">Lease renewal provision</span><div>{{ property.lease_renewal_provision ? 'Yes' : 'No' }}</div></div>
            <div><span class="lbl">Start date</span><div>{{ property.lease_from_date || '—' }}</div></div>
            <div><span class="lbl">Security amount</span><div>{{ property.security_deposit ? '₹'+fmtInr(property.security_deposit) : '—' }}</div></div>
            <div><span class="lbl">To date</span><div>{{ property.lease_to_date || '—' }}</div></div>
            <div><span class="lbl">Total years on lease</span><div>{{ property.lease_total_years || '—' }}</div></div>
          </div>
        </div>
      </div>

      <!-- BUY PROCESS -->
      <div v-if="tab === 'buy'" class="panel">
        <div class="buy-grid">
          <div class="box buy-left-col">
            <div class="box-label">BUY PROCESS</div>
            <button class="action-pill full">Status of Sale</button>
            <button class="action-pill full">Property Group Details</button>
            <button class="action-pill full" @click="showInterestForm = true">Want to Invest</button>
            <button class="action-pill full">Query About Process</button>
            <button class="action-pill full">Query About Property</button>
          </div>
          <div class="box">
            <div class="box-label">PROPERTY MANAGEMENT</div>
            <div class="pm-text">Why Choose? From repairs and maintenance to communicating with tenants, our preferred property management teams protect your assets.</div>
            <div class="buy-actions">
              <button class="btn-primary flex1" @click="showInterestForm = true">Buy / Invest</button>
              <SaveButton variant="ghost" :property-id="property.id" :saved="!!property.is_saved" />
              <button class="btn-outline flex1">Invite to form group</button>
            </div>
          </div>
        </div>

        <!-- Want to Invest -- reuses the real property_interests flow.
             28 Nov 2026 -- owner's own production report: "interest submitted. does not
             allow to edit." A pending interest was shown as a plain, un-editable line with
             no way to change the requested %. Fixed: a pending interest now shows the same
             editable input, pre-filled, with an "Update Interest" button; only an approved
             interest (already seated in a real group) stays genuinely locked. -->
        <div v-if="showInterestForm" class="box">
          <div v-if="property.existing_interest?.status === 'approved'" class="hint">
            You are already a member of this property's group ({{ property.existing_interest.requested_stake_pct }}%).
          </div>
          <template v-else>
            <div class="box-label">{{ property.existing_interest ? 'Update Your Interest — stake %' : 'Express Interest — stake %' }}</div>
            <div v-if="property.existing_interest" class="hint">Currently pending at {{ property.existing_interest.requested_stake_pct }}% — change below and resubmit.</div>
            <input v-model="interestPct" type="number" min="0.01" max="100" step="0.01" class="input" placeholder="Requested stake %" />
            <div v-if="$page.props.errors?.requested_stake_pct" class="form-error">{{ $page.props.errors.requested_stake_pct }}</div>
            <button class="btn-primary" @click="submitInterest" :disabled="!interestPct || interestBusy">{{ interestBusy ? 'Submitting…' : (property.existing_interest ? 'Update Interest' : 'Submit Interest') }}</button>
          </template>
        </div>

        <div class="box">
          <div class="chip-row">
            <span class="chip">% Sold Out {{ property.buy_process.sold_out_pct }}%</span>
            <span class="chip">Proposals Received {{ property.buy_process.proposals_pct }}%</span>
            <span class="chip">Reserve List {{ property.buy_process.reserve_pct }}%</span>
          </div>
          <div class="lines">
            &gt; {{ property.buy_process.total_members }} Group members &nbsp;&nbsp; &gt; {{ property.buy_process.total_committed_pct }}% of total share interest committed<br>
            &gt; {{ property.buy_process.buy_confirmed_count }} Buy confirmed &nbsp;&nbsp; &gt; {{ property.buy_process.proposals_pct }}% still under admin review
          </div>
        </div>

        <div class="box">
          <a href="#" class="grid-link" @click.prevent>BUYING THE PROPERTY DETAILS</a>
          <div class="lines" style="margin:10px 0;">{{ property.buying_guide_copy }}</div>
          <div class="sub-lines">
            <span v-if="property.on_road">Property situated on {{ property.on_road }}</span>
            <span v-if="property.distance_from_main_road_km"> · {{ property.distance_from_main_road_km }}km from main road</span>
            <span v-if="property.vastu_amenable"> · VASTU amenable</span>
          </div>
        </div>
      </div>

      <!-- NEIGHBOURHOOD -->
      <div v-if="tab === 'neighbourhood'" class="panel">
        <div class="box">
          <div class="nb-grid">
            <div class="map-box">[EMBEDDED MAP]</div>
            <div class="lines" v-if="property.neighbourhood.length">
              <div v-for="n in property.neighbourhood" :key="n.id" class="nb-row">{{ n.category }}: {{ n.name }} — {{ n.distance_km }}km / {{ n.time_minutes }}min</div>
            </div>
            <div v-else class="lines muted">No neighbourhood data captured for this listing yet.</div>
          </div>
        </div>
      </div>

      <!-- LOANS -->
      <div v-if="tab === 'loans'" class="panel">
        <div class="box">
          <div class="kv-list">
            <div class="kv"><span>Currently on loan</span><span>{{ property.property_on_loan ? 'Yes' : 'No' }}</span></div>
            <div class="kv"><span>Qualifies for fresh loan</span><span>{{ property.qualifies_for_loan ? 'Yes' : 'No' }}</span></div>
            <div class="kv"><span>RERA certified</span><span>{{ property.rera_certified ? 'Yes' : 'No' }}</span></div>
          </div>
          <div class="lines" style="margin-top:8px;">Need financing? Browse our Finance Agent directory.</div>
          <a href="/resources/finance" class="btn-outline inline-block">Browse Finance Agents →</a>
        </div>
      </div>

      <!-- SIMILAR LISTINGS -->
      <div v-if="tab === 'similar'" class="panel">
        <a href="#" class="grid-link" @click.prevent>SIMILAR LISTINGS</a>
        <div v-if="!property.similar.length" class="lines muted" style="margin-top:8px;">No similar listings in {{ property.city }} right now.</div>
        <template v-else>
          <div class="similar-grid">
            <div v-for="c in pagedSimilar" :key="c.id" class="similar-card" @click="router.visit('/properties/' + c.id)">
              <div class="sim-photo">
                <img v-if="c.cover_url" :src="c.cover_url" alt="" class="sim-img" loading="lazy" />
                <span class="type-badge sm">{{ c.property_type }}</span>
                <span class="city-badge">{{ c.city }}</span>
              </div>
              <div class="sim-body">
                <div class="sim-title">{{ c.property_sub_type || c.property_type }}</div>
                <div class="sim-price">₹{{ c.expected_price_lacs }}L</div>
                <div class="sim-loc">{{ c.property_address }}</div>
                <div class="sim-status">{{ c.status_label }}</div>
                <div class="sim-rating" v-if="c.admin_rating"><span class="stars"><i v-for="n in 5" :key="n" :class="['bi', n <= Math.round(c.admin_rating) ? 'bi-star-fill' : 'bi-star']"></i></span> {{ c.admin_rating }}</div>
                <div class="sim-sold">Stake Sold {{ c.total_bid_pct }}%</div>
                <button class="btn-primary full">See Details</button>
              </div>
            </div>
          </div>
          <div class="pager">
            <button class="pager-btn" :disabled="similarPage === 0" @click="similarPage--">&lt; Previous</button>
            <span class="muted">more similar listings</span>
            <button class="pager-btn accent" :disabled="(similarPage + 1) * 3 >= property.similar.length" @click="similarPage++">Next &gt;</button>
          </div>
        </template>
      </div>

    </div>
  </AppLayout>
</template>

<script setup>
import { ref, computed } from 'vue'
import { router, usePage } from '@inertiajs/vue3'
import AppLayout from '@/Layouts/AppLayout.vue'
import SaveButton from '@/Components/SaveButton.vue'
import PropertyGallery from '@/Components/Media/PropertyGallery.vue'

const props = defineProps({ property: Object })
const page = usePage()

const TABS = [
  { key: 'summary', label: 'Summary' },
  { key: 'financials', label: 'Financials' },
  { key: 'analysis', label: 'Analysis' },
  { key: 'buy', label: 'Buy Process' },
  { key: 'neighbourhood', label: 'Neighbourhood' },
  { key: 'loans', label: 'Loans' },
  { key: 'similar', label: 'Similar Listings' },
]
const tabs = TABS
const tab = ref('summary')
function pickTab(key) { tab.value = key }

// Want to Invest -- real property_interests flow (PropertyInterestController::store)
const showInterestForm = ref(false)
// 22 Dec 2026 -- "Invest" from the dashboard's Saved properties opens straight to the form.
if (typeof window !== 'undefined' && new URLSearchParams(window.location.search).get('invest') === '1') {
  tab.value = 'buy'
  showInterestForm.value = true
}
const interestPct = ref(props.property.existing_interest?.status === 'pending' ? props.property.existing_interest.requested_stake_pct : '')
const interestBusy = ref(false)
function submitInterest() {
  interestBusy.value = true
  router.post(`/properties/${props.property.id}/interest`, { requested_stake_pct: interestPct.value }, {
    preserveScroll: true,
    onFinish: () => { interestBusy.value = false },
  })
}

// Plan a Visit -- real property_visit_requests flow
const auth = computed(() => page.props.auth?.user)
const showVisitForm = ref(false)
const visitBusy = ref(false)
const visitForm = ref({
  visitor_name: auth.value?.name || '',
  visitor_phone: auth.value?.phone || '',
  requested_date: '',
  requested_time_slot: '',
  note: '',
})
function submitVisit() {
  visitBusy.value = true
  router.post(`/properties/${props.property.id}/visit-request`, visitForm.value, {
    preserveScroll: true,
    onSuccess: () => { showVisitForm.value = false },
    onFinish: () => { visitBusy.value = false },
  })
}

// Financials sliders -- investor-prorated values from PropertyController::financials()
const sliderRows = computed(() => {
  const f = props.property.financials
  const max = Math.max(f.purchase_price_investor, 1)
  return [
    { label: 'Purchase Price', value: f.purchase_price_investor, pct: 100 },
    { label: 'Down Payment', value: f.down_payment_investor, pct: Math.round(f.down_payment_investor / max * 100) },
    { label: 'Loan Interest Rate (' + f.loan_interest_rate_pct + '%)', value: f.purchase_price_investor - f.down_payment_investor, pct: 100 - Math.round(f.down_payment_investor / max * 100) },
    { label: 'Closing Costs', value: f.closing_costs_investor, pct: Math.round(f.closing_costs_investor / max * 100) },
  ]
})

// Similar Listings paging -- 3 at a time, client-side (small result set, already capped server-side)
const similarPage = ref(0)
const pagedSimilar = computed(() => props.property.similar.slice(similarPage.value * 3, similarPage.value * 3 + 3))
function fmtInr(n) {
  if (n === null || n === undefined) return '—'
  return Math.round(n).toLocaleString('en-IN')
}
function fmtLacs(n) {
  if (n === null || n === undefined) return '—'
  return n
}
</script>

<style scoped>
.screen { min-height:calc(100vh - 60px); padding:20px 28px 50px; max-width:880px; margin:0 auto; color:var(--text); }
.back { font-size:13px; color:var(--muted); cursor:pointer; margin-bottom:10px; }
.back:hover { color:var(--primary-text); }
.flash { background:rgba(15,118,110,0.1); border:1px solid var(--primary); color:var(--primary-text); border-radius:8px; padding:8px 12px; font-size:13px; margin-bottom:10px; }

.header-grid { display:grid; grid-template-columns:42% 1fr; gap:14px; margin-bottom:8px; align-items:start; }
@media (max-width: 760px) { .header-grid { grid-template-columns:1fr; } }
.chip-visit { flex-basis: 100%; justify-content: center; display: inline-flex; align-items: center; gap: 6px; font-size: 13px; font-weight: 700; padding: 8px 12px; border-radius: 8px; border: 0; background: var(--primary); color: #fff; cursor: pointer; }
.chip-visit:hover { filter: brightness(1.08); }
.sim-img { position: absolute; inset: 0; width: 100%; height: 100%; object-fit: cover; }
.photo-box { position:relative; height:184px; border-radius:12px; background:linear-gradient(135deg,var(--surface-2),var(--bg)); display:flex; align-items:center; justify-content:center; margin-bottom:6px; }
.photo-label { font-size:12px; color:var(--subtle); letter-spacing:.05em; }
.type-badge { position:absolute; z-index:2; top:7px; left:7px; font-size:12px; font-weight:700; color:#fff; background:var(--primary); padding:3px 8px; border-radius:5px; }
.type-badge.sm { font-size:12px; padding:2px 6px; }
.heart-save { position:absolute !important; top:7px; right:7px; z-index:2; }
.heart { position:absolute; top:7px; right:7px; width:24px; height:24px; border-radius:50%; background:rgba(15,23,42,0.6); display:flex; align-items:center; justify-content:center; font-size:13px; }
.photo-caption { position:absolute; z-index:2; bottom:7px; left:7px; font-size:12px; font-weight:700; color:#fff; pointer-events:none; background:rgba(15,23,42,0.7); padding:3px 7px; border-radius:5px; }
.gallery-row { display:flex; gap:4px; }
.thumb { flex:1; height:30px; background:var(--surface); border:1px solid var(--border); border-radius:6px; display:flex; align-items:center; justify-content:center; font-size:12px; color:var(--subtle); text-align:center; }
.thumb.visit-btn { flex:1.6; background:var(--primary); color:#fff; font-weight:700; cursor:pointer; white-space:nowrap; }
.visit-form { background:var(--surface); border:1px solid var(--border); border-radius:8px; padding:10px; margin-top:8px; display:flex; flex-direction:column; gap:6px; }
.form-title { font-size:13px; font-weight:700; }
.form-actions { display:flex; gap:6px; }
.form-error { color:var(--danger); font-size:12px; }
.visit-status { margin-top:6px; font-size:12px; color:var(--text-2); }
.visit-row { margin-bottom:3px; }
.vstatus-pending { color:var(--warning); }
.vstatus-confirmed { color:var(--primary-text); }
.vstatus-countered { color:var(--info); }
.vstatus-declined { color:var(--danger); }

.title-row { display:flex; justify-content:space-between; align-items:flex-start; gap:8px; }
.title { font-size:15px; font-weight: 700; }
.icon-row { display:flex; gap:9px; font-size:12px; color:var(--text-2); flex-shrink:0; white-space:nowrap; }
.badge-row { display:flex; gap:5px; margin:5px 0 7px; }
.badge-type { font-size:12px; font-weight:700; color:var(--primary-text); background:rgba(15,118,110,0.1); border-radius:5px; padding:2px 8px; }
.badge-rating { font-size:12px; font-weight:700; color:var(--warning); background:rgba(180,83,9,0.1); border-radius:5px; padding:2px 8px; }
.badge-rating.muted { color:var(--subtle); background:var(--surface); }

.price-box { background:var(--surface); border:1px solid var(--border); border-radius:10px; padding:11px; margin-bottom:7px; display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:8px; }
.price-line { display:flex; align-items:baseline; gap:7px; }
.price { font-size:19px; font-weight: 700; }
.yield { font-size:12px; color:var(--primary-text); font-weight:700; }
.meta { font-size:13px; color:var(--text-2); margin:2px 0 1px; }
.addr { font-size:12px; color:var(--subtle); }
.bullets { font-size:12px; color:var(--text-2); line-height:1.5; margin-bottom:6px; }

.info-grid { background:var(--surface); border:1px solid var(--border); border-radius:10px; padding:11px; display:grid; grid-template-columns:1fr 1fr; gap:9px; font-size:12px; margin-top:4px; }
.info-grid .span2 { grid-column:1/-1; }
.grid-link { display:block; color:var(--primary-text); font-size:12px; font-weight:700; letter-spacing:.05em; text-decoration:underline; margin-bottom:2px; cursor:pointer; }
.lbl { color:var(--muted); font-size:12px; }

.tab-bar { display:flex; gap:5px; overflow-x:auto; margin:12px 0; padding-bottom:3px; }
.tab-btn { white-space:nowrap; font-size:12px; font-weight:700; padding:6px 12px; border-radius:7px; cursor:pointer; border:1px solid var(--border); background:var(--surface); color:var(--text-2); }
.tab-btn.active { border-color:var(--primary); background:rgba(15,118,110,0.1); color:var(--primary-text); }

.panel { display:flex; flex-direction:column; gap:10px; }
.box { background:var(--surface); border:1px solid var(--border); border-radius:10px; padding:12px; }
.box-label { font-size:12px; font-weight:700; color:var(--muted); letter-spacing:.07em; margin-bottom:7px; }
.box-title { font-size:12px; font-weight:700; text-align:center; margin-bottom:7px; }
.lines { font-size:12px; color:var(--text-2); line-height:1.6; }
.lines.muted { color:var(--muted); }
.sub-lines { font-size:12px; color:var(--muted); margin-top:6px; }
.disclaimer { font-size:12px; color:var(--danger); margin-top:5px; line-height:1.4; }
.map-box { height:78px; background:var(--bg); border:1px solid var(--border); border-radius:7px; margin-bottom:7px; display:flex; align-items:center; justify-content:center; font-size:12px; color:var(--subtle); }

.summary-grid { display:grid; grid-template-columns:1fr 1.1fr 0.9fr; gap:10px; }
.kv-list .kv { display:flex; justify-content:space-between; font-size:12px; color:var(--text-2); padding:2px 0; }
.kv-list .kv.total { border-top:1px solid var(--border); margin-top:4px; padding-top:5px; font-weight:700; color:var(--primary-text); }
.kv .neg { color:var(--danger); }
.see-more { font-size:12px; margin-top:7px; }

.buy-grid { display:grid; grid-template-columns:1fr 1fr; gap:10px; }
.buy-left { display:flex; flex-direction:column; gap:5px; }
.buy-left-col { display:flex; flex-direction:column; gap:5px; }
.action-pill { border:1px solid var(--border); border-radius:7px; padding:7px 10px; font-size:12px; color:var(--primary-text); text-align:center; background:transparent; cursor:pointer; }
.action-pill.full { width:100%; }
.pm-title { font-size:12px; font-weight:700; color:var(--info); margin-bottom:5px; }
.pm-text { font-size:12px; color:var(--text-2); line-height:1.4; }
.buy-actions { display:flex; gap:5px; margin-top:8px; }
.flex1 { flex:1; }
.chip-row { display:flex; gap:5px; flex-wrap:wrap; margin:7px 0; }
.chip { font-size:12px; color:var(--text-2); background:var(--surface); border-radius:5px; padding:4px 8px; }
.hint { font-size:12px; color:var(--text-2); }

.stat-grid { display:grid; grid-template-columns:repeat(4,minmax(0,1fr)); gap:8px; }
.stat-box { background:var(--bg); border:1px solid var(--border); border-radius:7px; padding:8px; text-align:center; }
.stat-val { font-size:15px; font-weight: 700; color:var(--primary-text); }
.stat-val.sm { font-size:13px; }
.stat-lbl { font-size:12px; color:var(--muted); }
.small-link { font-size:12px; }
.fin-cols { display:grid; grid-template-columns:1fr 1fr; gap:10px; }
.big-val { font-size:15px; font-weight: 700; margin:4px 0 10px; }
.slider-row { margin-bottom:10px; }
.slider-head { display:flex; justify-content:space-between; font-size:12px; color:var(--text-2); margin-bottom:5px; }
.accent { color:var(--primary-text); }
.slider { width:100%; accent-color:var(--primary); }
.tr-head { display:flex; justify-content:space-between; align-items:baseline; margin-bottom:7px; }
.cashflow-row { display:flex; justify-content:space-between; align-items:center; border:1px solid var(--border); border-radius:7px; padding:6px 10px; margin-bottom:8px; font-size:12px; color:var(--muted); }
.proj-table { width:100%; border-collapse:collapse; font-size:12px; }
.proj-table td { padding:5px 2px; text-align:right; }
.proj-table td:first-child { text-align:left; color:var(--text-2); }
.proj-table tr.muted td { color:var(--muted); }
.note-box { background:var(--surface-2); border:1px solid rgba(15,118,110,0.35); border-radius:8px; padding:7px 11px; font-size:12px; color:var(--primary-text); line-height:1.4; }

.two-col { display:grid; grid-template-columns:1fr 1fr; gap:8px; }
.small-lbl { font-size:12px; color:var(--muted); margin-bottom:4px; }

.nb-grid { display:flex; flex-direction:column; gap:8px; }
.nb-row { background:var(--bg); border:1px solid var(--border); border-radius:7px; padding:8px 10px; font-size:12px; color:var(--text-2); margin-bottom:6px; }

.inline-block { display:inline-block; border:1px solid var(--primary); border-radius:7px; padding:7px 14px; font-size:12px; font-weight:700; color:var(--primary-text); margin-top:7px; }

.similar-grid { display:grid; grid-template-columns:repeat(3,minmax(0,1fr)); gap:8px; }
.similar-card { background:var(--surface); border:1px solid var(--border); border-radius:9px; overflow:hidden; display:flex; cursor:pointer; }
.sim-photo { position:relative; width:45%; flex-shrink:0; background:linear-gradient(135deg,var(--surface-2),var(--bg)); }
.city-badge { position:absolute; bottom:5px; left:5px; font-size:12px; font-weight:700; color:#fff; background:rgba(15,23,42,0.7); padding:2px 6px; border-radius:4px; }
.sim-body { padding:8px 9px; flex:1; min-width:0; }
.sim-title { font-size:13px; font-weight: 700; margin-bottom:2px; }
.sim-price { font-size:13px; font-weight: 700; color:var(--primary-text); margin-bottom:4px; }
.sim-loc { font-size:12px; color:var(--text-2); margin-bottom:2px; }
.sim-status { font-size:12px; color:var(--muted); margin-bottom:5px; }
.sim-rating { font-size:12px; color:var(--warning); margin-bottom:2px; }
.sim-sold { font-size:12px; color:var(--muted); margin-bottom:6px; }
.pager { display:flex; justify-content:center; align-items:center; gap:14px; margin-top:4px; }
.pager-btn { border:1px solid var(--border); border-radius:5px; padding:5px 12px; font-size:12px; color:var(--text-2); background:transparent; cursor:pointer; }
.pager-btn.accent { border-color:var(--primary); color:var(--primary-text); }
.pager-btn:disabled { opacity:.4; cursor:default; }
.muted { color:var(--subtle); font-size:12px; }

.input { background:var(--bg); border:1px solid var(--border); border-radius:7px; padding:8px 10px; font-size:13px; color:var(--text); width:100%; box-sizing:border-box; }
.btn-primary { background:var(--primary); color:#fff; border:none; border-radius:7px; padding:8px 14px; font-size:12px; font-weight:700; cursor:pointer; }
.btn-primary.full { display:block; width:100%; text-align:center; margin-top:6px; }
.btn-primary:disabled { opacity:.5; cursor:default; }
.btn-ghost { background:transparent; border:1px solid var(--border); color:var(--text-2); border-radius:7px; padding:8px 12px; font-size:12px; cursor:pointer; }
.btn-outline { background:transparent; border:1px solid var(--primary); color:var(--primary-text); border-radius:7px; padding:8px 12px; font-size:12px; font-weight:700; cursor:pointer; }
</style>
