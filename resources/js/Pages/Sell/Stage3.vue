<template>
  <AppLayout>
    <div class="screen">
      <div class="hdr">
        <div class="back" @click="router.visit('/sell')">← My Sell</div>
        <div class="title">Sell Your Property — Step 3 of 3</div>
      </div>
      <div class="progress"><div class="bar" style="width:100%"></div></div>
      <div v-if="$page.props.flash?.status" class="flash">{{ $page.props.flash.status }}</div>

      <form @submit.prevent="submit">
        <div class="section-label">DESCRIPTION</div>
        <textarea v-model="form.description_superiority" class="input" rows="3" placeholder="What makes this property stand out?"></textarea>
        <textarea v-model="form.property_description" class="input" rows="4" placeholder="Full description of the property"></textarea>

        <div class="section-label">NEIGHBOURHOOD (top 3 nearest per category)</div>
        <div v-for="(n, i) in form.neighbourhood" :key="i" class="row-dyn">
          <select v-model="n.category" class="input"><option value="">Category</option>
            <option v-for="c in NBHD_CATS" :key="c" :value="c">{{ c }}</option></select>
          <input v-model="n.name" class="input" placeholder="Name" />
          <input v-model.number="n.distance_km" class="input" type="number" step="0.1" placeholder="Distance (km)" />
          <input v-model.number="n.time_minutes" class="input" type="number" placeholder="Time (min)" />
          <button type="button" class="btn-del" @click="form.neighbourhood.splice(i,1)">✕</button>
        </div>
        <button type="button" class="btn-add" @click="form.neighbourhood.push({category:'',rank:1,name:'',distance_km:null,time_minutes:null})">+ Add neighbourhood entry</button>

        <div class="section-label">CHAIN OF OWNERSHIP (original owner → current)</div>
        <div v-for="(o, i) in form.ownership_chain" :key="i" class="row-dyn">
          <input v-model.number="o.owner_sequence" class="input" type="number" placeholder="Seq #" style="max-width:70px" />
          <input v-model="o.owner_name" class="input" placeholder="Owner name" />
          <input v-model.number="o.purchase_cost" class="input" type="number" placeholder="Purchase cost (₹ Lacs)" />
          <input v-model="o.purchase_date" class="input" type="date" />
          <button type="button" class="btn-del" @click="form.ownership_chain.splice(i,1)">✕</button>
        </div>
        <button type="button" class="btn-add" @click="form.ownership_chain.push({owner_sequence: form.ownership_chain.length+1, owner_name:'', purchase_cost:null, purchase_date:'', document_type:'', document_url:''})">+ Add owner</button>

        <div class="section-label">DOCUMENTS</div>
        <div v-for="(d, i) in form.documents" :key="i" class="row-dyn">
          <select v-model="d.doc_type" class="input">
            <option value="">Document type</option>
            <option v-for="t in DOC_TYPES" :key="t" :value="t">{{ t }}</option>
          </select>
          <input v-model="d.file_url" class="input" placeholder="File URL" />
          <button type="button" class="btn-del" @click="form.documents.splice(i,1)">✕</button>
        </div>
        <button type="button" class="btn-add" @click="form.documents.push({doc_type:'', file_url:''})">+ Add document</button>

        <div class="section-label">MEDIA</div>
        <div v-for="(m, i) in form.media" :key="i" class="row-dyn">
          <select v-model="m.media_type" class="input">
            <option value="">Type</option>
            <option v-for="t in ['photo','video','virtual_tour','map','floor_plan','building_plan','layout_plan']" :key="t" :value="t">{{ t }}</option>
          </select>
          <input v-model="m.url" class="input" placeholder="URL" />
          <button type="button" class="btn-del" @click="form.media.splice(i,1)">✕</button>
        </div>
        <button type="button" class="btn-add" @click="form.media.push({media_type:'', url:''})">+ Add media</button>

        <div class="section-label">PAYMENT PLAN</div>
        <div v-for="(p, i) in form.payment_plan" :key="i" class="row-dyn">
          <input v-model="p.stage_name" class="input" placeholder="Stage name (e.g. Booking, Registry)" />
          <input v-model.number="p.due_days_after_booking" class="input" type="number" placeholder="Due day +N" />
          <input v-model.number="p.percent_of_price" class="input" type="number" placeholder="% of price" />
          <button type="button" class="btn-del" @click="form.payment_plan.splice(i,1)">✕</button>
        </div>
        <button type="button" class="btn-add" @click="form.payment_plan.push({stage_name:'', due_days_after_booking:null, percent_of_price:null})">+ Add payment stage</button>

        <button class="btn-main" type="submit">Submit for RealPra Review →</button>
      </form>
    </div>
  </AppLayout>
</template>

<script setup>
import { ref } from 'vue'
import { router } from '@inertiajs/vue3'
import AppLayout from '@/Layouts/AppLayout.vue'

const props = defineProps({
  property: Object, neighbourhood: Array, ownershipChain: Array, documents: Array, media: Array, paymentPlan: Array,
})

const NBHD_CATS = ['metro','school_primary','school_secondary','college','hospital','amenity_x','amenity_y']
const DOC_TYPES = ['sale_agreement','noc','possession_letter','title_transfer','rera_cert','building_plan','floor_plan','layout_plan','inspection_report','other']

const form = ref({
  description_superiority: props.property.description_superiority || '',
  property_description: props.property.property_description || '',
  neighbourhood: props.neighbourhood?.length ? [...props.neighbourhood] : [],
  ownership_chain: props.ownershipChain?.length ? [...props.ownershipChain] : [],
  documents: props.documents?.length ? [...props.documents] : [],
  media: props.media?.length ? [...props.media] : [],
  payment_plan: props.paymentPlan?.length ? [...props.paymentPlan] : [],
})

function submit() {
  router.post(`/sell/${props.property.id}/stage3`, form.value)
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
.input { width:100%; background:#111; border:1px solid #1e1e1e; color:#fff; border-radius:8px; padding:10px 12px; font-size:13px; margin-bottom:8px; outline:none; box-sizing:border-box; font-family:inherit; }
.input:focus { border-color:#00f5d4; }
.row-dyn { display:flex; gap:6px; align-items:center; margin-bottom:6px; }
.row-dyn .input { margin-bottom:0; }
.btn-del { background:rgba(239,68,68,.1); border:1px solid #ef4444; color:#ef4444; border-radius:6px; padding:6px 10px; font-size:12px; cursor:pointer; flex-shrink:0; }
.btn-add { background:transparent; border:1px dashed #1e1e1e; color:#00f5d4; border-radius:8px; padding:8px; font-size:12px; cursor:pointer; width:100%; margin-bottom:12px; }
.btn-main { width:100%; background:#00f5d4; color:#0a0a0a; border:none; border-radius:10px; padding:14px; font-size:14px; font-weight:900; cursor:pointer; margin-top:20px; }
</style>
