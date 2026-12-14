<template>
  <AppLayout>
    <div class="screen">
      <div class="admin-hdr">
        <div class="back" @click="router.visit('/admin/property-listings')">← Listings</div>
        <div class="admin-title">{{ property.seller_name }} — {{ property.property_type }}</div>
        <div :class="['badge', property.admin_status]">{{ property.admin_status }}</div>
      </div>

      <div v-if="$page.props.flash?.status" class="flash">{{ $page.props.flash.status }}</div>

      <div class="section-label">OVERVIEW</div>
      <div class="info-grid">
        <div class="info-row"><span>Stage</span><span>{{ property.submission_stage }} of 3</span></div>
        <div class="info-row"><span>Seller</span><span>{{ property.seller_name }} ({{ property.seller_phone }})</span></div>
        <div class="info-row"><span>City</span><span>{{ property.city || '—' }}</span></div>
        <div class="info-row"><span>Price</span><span>{{ property.expected_price_lacs ? '₹'+property.expected_price_lacs+'L' : '—' }}</span></div>
        <div class="info-row"><span>Papers available</span><span>{{ property.ownership_papers_available }}</span></div>
        <div class="info-row"><span>RERA certified</span><span>{{ property.rera_certified ? 'Yes' : 'No' }}</span></div>
        <div class="info-row"><span>Description</span><span>{{ property.property_description || '—' }}</span></div>
      </div>

      <div class="section-label">DOCUMENTS ({{ documents.length }})</div>
      <div class="chips"><a v-for="d in documents" :key="d.id" :href="d.file_url" target="_blank" class="chip">{{ d.doc_type }}</a></div>

      <div class="section-label">MEDIA ({{ media.length }})</div>
      <div class="chips"><a v-for="m in media" :key="m.id" :href="m.url" target="_blank" class="chip">{{ m.media_type }}</a></div>

      <div class="section-label">OWNERSHIP CHAIN</div>
      <div v-for="o in ownershipChain" :key="o.id" class="chain-row">#{{ o.owner_sequence }} {{ o.owner_name }} — ₹{{ o.purchase_cost }}L ({{ o.purchase_date }})</div>

      <div class="section-label">NEIGHBOURHOOD</div>
      <div v-for="n in neighbourhood" :key="n.id" class="chain-row">{{ n.category }}: {{ n.name }} — {{ n.distance_km }}km / {{ n.time_minutes }}min</div>

      <div class="section-label">PAYMENT PLAN</div>
      <div v-for="p in paymentPlan" :key="p.id" class="chain-row">{{ p.stage_name }} — {{ p.percent_of_price }}% (day +{{ p.due_days_after_booking }})</div>

      <div class="section-label">ADMIN QUERIES</div>
      <div v-for="q in queries" :key="q.id" class="query-card">
        <div class="query-field">
          Stage {{ q.stage }} · {{ q.field_key }}
          <span v-if="q.auto_raised" class="auto-badge">auto-flagged</span>
          <span :class="['qstatus', q.status]">{{ q.status }}</span>
        </div>
        <div class="query-text">{{ q.admin_query }}</div>
        <div v-if="q.seller_reply" class="query-reply">Seller: {{ q.seller_reply }}</div>
      </div>

      <div class="form-block">
        <div class="section-label">RAISE A QUERY</div>
        <select v-model.number="queryForm.stage" class="input"><option :value="1">Stage 1</option><option :value="2">Stage 2</option><option :value="3">Stage 3</option></select>
        <input v-model="queryForm.field_key" class="input" placeholder="Field key (e.g. price_basis)" />
        <textarea v-model="queryForm.admin_query" class="input" rows="2" placeholder="Query text"></textarea>
        <button class="btn-outline" @click="raiseQuery">Send Query</button>
      </div>

      <div class="section-label">RATING — given by admin alongside approval</div>
      <div class="rating-row">
        <input v-model="ratingForm.admin_rating" type="number" min="0" max="5" step="0.1" class="input" placeholder="Rating (0–5)" />
        <input v-model="ratingForm.admin_rating_notes" class="input" placeholder="Rating notes (optional)" />
        <button class="btn-outline" @click="saveRating" v-if="property.admin_status === 'approved'">Update Rating</button>
      </div>
      <div v-if="property.admin_rating" class="hint">Current rating: {{ property.admin_rating }} / 5</div>

      <div class="action-row">
        <button class="btn-main" @click="approve" :disabled="property.submission_stage < 3">
          ✓ Approve & Go Live
        </button>
        <button class="btn-danger" @click="reject">Reject</button>
      </div>
      <div v-if="property.submission_stage < 3" class="hint">Seller hasn't completed all 3 stages yet.</div>
    </div>
  </AppLayout>
</template>

<script setup>
import { ref } from 'vue'
import { router } from '@inertiajs/vue3'
import AppLayout from '@/Layouts/AppLayout.vue'

const props = defineProps({
  property: Object, neighbourhood: Array, ownershipChain: Array, documents: Array, media: Array, paymentPlan: Array, queries: Array,
})

const queryForm = ref({ stage: 1, field_key: '', admin_query: '' })
const ratingForm = ref({ admin_rating: props.property.admin_rating || '', admin_rating_notes: props.property.admin_rating_notes || '' })

function raiseQuery() {
  router.post(`/admin/property-listings/${props.property.id}/query`, queryForm.value, {
    onSuccess: () => { queryForm.value = { stage: 1, field_key: '', admin_query: '' } },
  })
}
function approve() {
  router.post(`/admin/property-listings/${props.property.id}/approve`, ratingForm.value)
}
function saveRating() {
  router.post(`/admin/property-listings/${props.property.id}/rating`, ratingForm.value, { preserveScroll: true })
}
function reject() {
  if (confirm('Reject this listing?')) router.post(`/admin/property-listings/${props.property.id}/reject`)
}
</script>

<style scoped>
.screen { min-height:calc(100vh - 60px); padding:16px 20px 80px; }
.admin-hdr { display:flex; align-items:center; gap:12px; margin-bottom:16px; flex-wrap:wrap; }
.back { font-size:13px; color:var(--text-2); cursor:pointer; }
.back:hover { color:var(--primary-text); }
.admin-title { font-size:18px; font-weight: 700; color:var(--text); flex:1; }
.badge { font-size:12px; font-weight:700; padding:3px 10px; border-radius:10px; text-transform:capitalize; }
.badge.pending { background:rgba(180,83,9,0.1); color:var(--warning); }
.badge.approved { background:rgba(15,118,110,0.1); color:var(--primary-text); }
.badge.rejected { background:rgba(185,28,28,0.1); color:var(--danger); }
.flash { background:rgba(15,118,110,0.1); color:var(--primary-text); padding:10px 14px; border-radius:8px; margin-bottom:16px; font-size:14px; }
.section-label { font-size:12px; font-weight:700; color:var(--muted); letter-spacing:.1em; margin:18px 0 8px; }
.info-grid { background:var(--surface); border:1px solid var(--border); border-radius:12px; padding:10px 14px; }
.info-row { display:flex; justify-content:space-between; padding:6px 0; border-bottom:1px solid var(--border); font-size:13px; color:var(--text-2); }
.info-row:last-child { border-bottom:none; }
.info-row span:first-child { color:var(--subtle); }
.chips { display:flex; gap:8px; flex-wrap:wrap; }
.chip { font-size:13px; color:var(--primary-text); background:rgba(15,118,110,0.1); padding:4px 10px; border-radius:6px; text-decoration:none; text-transform:capitalize; }
.chain-row { font-size:13px; color:var(--text-2); background:var(--surface); border:1px solid var(--border); border-radius:8px; padding:8px 12px; margin-bottom:6px; }
.query-card { background:var(--surface); border:1px solid var(--border); border-radius:8px; padding:10px 12px; margin-bottom:6px; }
.query-field { font-size:13px; color:var(--muted); margin-bottom:4px; display:flex; justify-content:space-between; align-items:center; gap:6px; }
.auto-badge { font-size:12px; color:var(--warning); background:rgba(180,83,9,0.1); padding:2px 8px; border-radius:8px; margin-right:auto; margin-left:8px; }
.qstatus { text-transform:capitalize; }
.query-text { font-size:13px; color:var(--text); }
.query-reply { font-size:13px; color:var(--primary-text); margin-top:4px; }
.form-block { background:var(--surface); border:1px solid var(--border); border-radius:12px; padding:14px; margin-top:12px; }
.input { width:100%; background:var(--bg); border:1px solid var(--border); color:var(--text); border-radius:8px; padding:10px 12px; font-size:13px; margin-bottom:8px; outline:none; box-sizing:border-box; font-family: var(--font); }
.btn-outline { background:transparent; border:1px solid var(--primary); color:var(--primary-text); border-radius:8px; padding:8px 16px; font-size:13px; font-weight:700; cursor:pointer; }
.rating-row { display:flex; gap:10px; align-items:flex-start; margin-top:8px; }
.rating-row .input { margin-bottom:0; }
.action-row { display:flex; gap:10px; margin-top:20px; }
.btn-main { flex:1; background:var(--primary); color:#fff; border:none; border-radius:10px; padding:14px; font-size:14px; font-weight: 700; cursor:pointer; }
.btn-main:disabled { opacity:.4; cursor:not-allowed; }
.btn-danger { background:rgba(185,28,28,0.1); border:1px solid var(--danger); color:var(--danger); border-radius:10px; padding:14px 20px; font-size:14px; font-weight:700; cursor:pointer; }
.hint { font-size:13px; color:var(--subtle); margin-top:8px; text-align:center; }
</style>
