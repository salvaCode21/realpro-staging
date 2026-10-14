<template>
  <AppLayout>
    <div class="screen">
      <div class="hdr">
        <div class="back" @click="router.visit('/properties')">← Properties</div>
      </div>

      <div v-if="$page.props.flash?.status" class="flash">{{ $page.props.flash.status }}</div>
      <div v-if="$page.props.errors?.requested_stake_pct" class="flash error">{{ $page.props.errors.requested_stake_pct }}</div>

      <div class="photo"></div>

      <div class="price-row">
        <div class="price" v-if="property.expected_price_lacs">₹{{ property.expected_price_lacs }}L</div>
        <div class="yield" v-if="property.gross_yield_pct">{{ property.gross_yield_pct }}% yield</div>
      </div>
      <div class="meta">{{ property.bhk_type }} {{ property.property_type }} · {{ property.city }}</div>
      <div class="address" v-if="property.property_address">{{ property.property_address }}</div>

      <div class="stats-row">
        <div class="stat"><div class="stat-val">{{ property.member_count }}</div><div class="stat-lbl">Joined</div></div>
        <div class="stat"><div class="stat-val" :class="{ over: property.total_bid_pct > 100 }">{{ property.total_bid_pct }}%</div><div class="stat-lbl">Total Bid</div></div>
        <div class="stat"><div class="stat-val">{{ property.area_sqft || '—' }}</div><div class="stat-lbl">Sq.ft</div></div>
      </div>

      <div v-if="property.amenities?.length" class="section">
        <div class="section-label">AMENITIES</div>
        <div class="chips">
          <span v-for="a in property.amenities" :key="a" class="chip">{{ a }}</span>
        </div>
      </div>

      <div v-if="property.property_description" class="section">
        <div class="section-label">DESCRIPTION</div>
        <div class="desc">{{ property.property_description }}</div>
      </div>

      <div class="section-label">FACTS</div>
      <div class="facts">
        <div class="fact-row"><span>Status</span><span>{{ property.property_status || '—' }}</span></div>
        <div class="fact-row"><span>RERA</span><span>{{ property.rera_certified ? 'Certified' : 'Not certified' }}</span></div>
        <div class="fact-row" v-if="property.monthly_fixed_overheads"><span>Monthly overheads</span><span>₹{{ property.monthly_fixed_overheads }}</span></div>
      </div>

      <div class="interest-block">
        <div class="section-label">EXPRESS INTEREST</div>
        <div class="interest-text">
          State the % ownership you'd like in this property. Many members may show interest in
          parallel — totals above 100% are expected and get reconciled once the group reaches
          consensus.
        </div>
        <input v-model="pct" type="number" min="0.01" max="100" step="0.01" class="input" placeholder="Requested stake %" />
        <button class="btn-submit" @click="submit" :disabled="!pct || submitting">
          {{ submitting ? 'Submitting...' : '+ Submit Interest' }}
        </button>
      </div>
    </div>
  </AppLayout>
</template>

<script setup>
import { ref } from 'vue'
import { router } from '@inertiajs/vue3'
import AppLayout from '@/Layouts/AppLayout.vue'

const props = defineProps({ property: Object })
const pct = ref('')
const submitting = ref(false)

function submit() {
  submitting.value = true
  router.post(`/properties/${props.property.id}/interest`, { requested_stake_pct: pct.value }, {
    onFinish: () => { submitting.value = false },
  })
}
</script>

<style scoped>
.screen { min-height: calc(100vh - 60px); padding: 16px 20px 80px; }
.hdr { margin-bottom: 12px; }
.back { font-size: 12px; color: #aaa; cursor: pointer; }
.back:hover { color: #00f5d4; }
.flash { background: rgba(0,245,212,.1); border: 1px solid rgba(0,245,212,.3); border-radius: 8px; padding: 10px 14px; font-size: 12px; color: #00f5d4; margin-bottom: 14px; }
.flash.error { background: rgba(239,68,68,.1); border-color: #ef4444; color: #ef4444; }
.photo { height: 160px; background: linear-gradient(135deg, #1e1e1e, #0a0a0a); border-radius: 14px; margin-bottom: 14px; }
.price-row { display: flex; justify-content: space-between; align-items: baseline; }
.price { font-size: 22px; font-weight: 900; color: #fff; }
.yield { font-size: 12px; color: #00f5d4; font-weight: 700; }
.meta { font-size: 13px; color: #aaa; margin-top: 4px; }
.address { font-size: 11px; color: #666; margin-top: 2px; }
.stats-row { display: flex; gap: 10px; margin: 16px 0; }
.stat { flex: 1; background: #111; border: 1px solid #1e1e1e; border-radius: 10px; padding: 10px; text-align: center; }
.stat-val { font-size: 16px; font-weight: 900; color: #fff; }
.stat-val.over { color: #f59e0b; }
.stat-lbl { font-size: 9px; color: #888; margin-top: 2px; }
.section { margin-bottom: 16px; }
.section-label { font-size: 9px; font-weight: 700; color: #555; letter-spacing: .1em; margin-bottom: 8px; }
.chips { display: flex; flex-wrap: wrap; gap: 6px; }
.chip { font-size: 11px; color: #00f5d4; background: rgba(0,245,212,.1); border-radius: 6px; padding: 4px 10px; }
.desc { font-size: 12px; color: #aaa; line-height: 1.6; }
.facts { background: #111; border: 1px solid #1e1e1e; border-radius: 10px; padding: 4px 14px; margin-bottom: 20px; }
.fact-row { display: flex; justify-content: space-between; padding: 10px 0; font-size: 12px; color: #ccc; border-bottom: 1px solid #1a1a1a; }
.fact-row:last-child { border-bottom: none; }
.fact-row span:first-child { color: #888; }
.interest-block { background: #111; border: 1px solid #1e1e1e; border-radius: 14px; padding: 16px; }
.interest-text { font-size: 11px; color: #888; line-height: 1.6; margin-bottom: 12px; }
.input { width: 100%; background: #0a0a0a; border: 1px solid #1e1e1e; color: #fff; border-radius: 8px; padding: 10px 12px; font-size: 13px; margin-bottom: 10px; outline: none; box-sizing: border-box; font-family: inherit; }
.input:focus { border-color: #00f5d4; }
.btn-submit { width: 100%; background: #00f5d4; color: #0a0a0a; border: none; border-radius: 8px; padding: 12px; font-size: 13px; font-weight: 900; cursor: pointer; }
.btn-submit:disabled { opacity: .4; cursor: not-allowed; }
</style>
