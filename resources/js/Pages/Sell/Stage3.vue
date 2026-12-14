<template>
  <AppLayout>
    <div class="screen">
      <div class="hdr">
        <div class="back" @click="router.visit('/sell')">← My Sell</div>
        <div class="title">{{ stageTitle }} — Step 3 of 3</div>
        <!-- 28 Oct 2026, owner's spec: a prominent Home button top-right on every Step 1/2/3
             page -- the old light text links were too easy to miss. -->
        <a class="home-btn" @click="router.visit('/')"><i class="bi bi-house"></i> Home</a>
      </div>
      <div class="progress"><div class="bar" style="width:100%"></div></div>
      <div v-if="$page.props.flash?.status" class="flash">{{ $page.props.flash.status }}</div>

      <form @submit.prevent="submit">
        <div class="section-label">DESCRIPTION</div>
        <textarea v-model="form.description_superiority" class="input" rows="3" placeholder="What makes this property stand out?"></textarea>
        <textarea v-model="form.property_description" class="input" rows="4" placeholder="Full description of the property"></textarea>

        <div class="section-label">REALPRA OTHER ROLE</div>
        <select v-model="form.alternate_options_interest" class="input">
          <option value="">Want RealPra to keep options open other than sell?</option>
          <option value="part_sell">Part sell</option>
          <option value="retain_use_part_sell">Retain use and part sell</option>
          <option value="fix_lease_and_sell">Fix lease and sell</option>
          <option value="lease_out_with_part_sell">Lease out with part sell</option>
          <option value="co_share">Co-share</option>
          <option value="any_seller_proposition">Any seller proposition</option>
        </select>

        <div class="section-label">NEIGHBOURHOOD (top 3 nearest per category)</div>
        <div v-for="(n, i) in form.neighbourhood" :key="i" class="row-dyn">
          <select v-model="n.category" class="input"><option value="">Category</option>
            <option v-for="c in NBHD_CATS" :key="c" :value="c">{{ c }}</option></select>
          <input v-model="n.name" class="input" placeholder="Name" />
          <input v-model.number="n.distance_km" class="input" type="number" step="0.1" placeholder="Distance (km)" />
          <input v-model.number="n.time_minutes" class="input" type="number" placeholder="Time (min)" />
          <button type="button" class="btn-del" @click="form.neighbourhood.splice(i,1)"><i class="bi bi-x-lg"></i></button>
        </div>
        <button type="button" class="btn-add" @click="form.neighbourhood.push({category:'',rank:1,name:'',distance_km:null,time_minutes:null})">+ Add neighbourhood entry</button>

        <div class="section-label">CHAIN OF OWNERSHIP (original owner → current)</div>
        <div v-for="(o, i) in form.ownership_chain" :key="i" class="row-dyn">
          <input v-model.number="o.owner_sequence" class="input" type="number" placeholder="Seq #" style="max-width:70px" />
          <input v-model="o.owner_name" class="input" placeholder="Owner name" />
          <input v-model.number="o.purchase_cost" class="input" type="number" placeholder="Purchase cost (₹ Lacs)" />
          <input v-model="o.purchase_date" class="input" type="date" />
          <button type="button" class="btn-del" @click="form.ownership_chain.splice(i,1)"><i class="bi bi-x-lg"></i></button>
        </div>
        <button type="button" class="btn-add" @click="form.ownership_chain.push({owner_sequence: form.ownership_chain.length+1, owner_name:'', purchase_cost:null, purchase_date:'', document_type:'', document_url:''})">+ Add owner</button>

        <div class="section-label">DOCUMENTS <span class="hint-sm">(PDF/image, max 10MB each)</span></div>
        <div v-for="(d, i) in form.documents" :key="i" class="row-dyn">
          <select v-model="d.doc_type" class="input">
            <option value="">Document type</option>
            <option v-for="t in DOC_TYPES" :key="t" :value="t">{{ t }}</option>
          </select>
          <input type="file" class="input file-input" accept=".pdf,.doc,.docx,.jpg,.jpeg,.png"
            @change="e => uploadDoc(i, e.target.files[0])" />
          <span v-if="d.uploading" class="existing-file">uploading…</span>
          <span v-else-if="d.file_url" class="existing-file">file saved ✓</span>
          <span v-if="d.error" class="upload-error">{{ d.error }}</span>
          <button type="button" class="btn-del" @click="form.documents.splice(i,1)"><i class="bi bi-x-lg"></i></button>
        </div>
        <button type="button" class="btn-add" @click="form.documents.push({doc_type:'', file_url:'', uploading:false, error:''})">+ Add document</button>

        <div class="section-label">MEDIA <span class="hint-sm">(images max 2MB, video max 50MB)</span></div>
        <div v-for="(m, i) in form.media" :key="i" class="row-dyn">
          <select v-model="m.media_type" class="input">
            <option value="">Type</option>
            <option v-for="t in ['photo','video','virtual_tour','map','floor_plan','building_plan','layout_plan']" :key="t" :value="t">{{ t }}</option>
          </select>
          <input v-if="m.media_type === 'virtual_tour'" v-model="m.url" class="input" placeholder="YouTube / video URL" />
          <input v-else type="file" class="input file-input" accept=".jpg,.jpeg,.png,.webp,.mp4,.mov,.webm"
            @change="e => uploadMedia(i, e.target.files[0])" />
          <span v-if="m.uploading" class="existing-file">uploading…</span>
          <span v-else-if="m.url && m.media_type !== 'virtual_tour'" class="existing-file">file saved ✓</span>
          <span v-if="m.error" class="upload-error">{{ m.error }}</span>
          <button type="button" class="btn-del" @click="form.media.splice(i,1)"><i class="bi bi-x-lg"></i></button>
        </div>
        <button type="button" class="btn-add" @click="form.media.push({media_type:'', url:'', uploading:false, error:''})">+ Add media</button>

        <!-- Owner's item 9(c), 23 Oct 2026: Payment Plan and its sub-fields are dropped
             entirely for the Lease variant. -->
        <template v-if="property.listing_intent !== 'lease'">
          <div class="section-label">PAYMENT PLAN</div>
          <div v-for="(p, i) in form.payment_plan" :key="i" class="row-dyn">
            <input v-model="p.stage_name" class="input" placeholder="Stage name (e.g. Booking, Registry)" />
            <input v-model.number="p.due_days_after_booking" class="input" type="number" placeholder="Due day +N" />
            <input v-model.number="p.percent_of_price" class="input" type="number" placeholder="% of price" />
            <button type="button" class="btn-del" @click="form.payment_plan.splice(i,1)"><i class="bi bi-x-lg"></i></button>
          </div>
          <button type="button" class="btn-add" @click="form.payment_plan.push({stage_name:'', due_days_after_booking:null, percent_of_price:null})">+ Add payment stage</button>
        </template>

        <div class="btn-row">
          <button class="btn-save" type="button" @click="save">Save</button>
          <button class="btn-main" type="submit">Submit for WeGrowTogetherr Review →</button>
        </div>
      </form>
    </div>
  </AppLayout>
</template>

<script setup>
import { ref, computed } from 'vue'
import { router } from '@inertiajs/vue3'
import AppLayout from '@/Layouts/AppLayout.vue'

const props = defineProps({
  property: Object, neighbourhood: Array, ownershipChain: Array, documents: Array, media: Array, paymentPlan: Array,
})

const stageTitle = computed(() => {
  if (props.property.listing_intent === 'lease') return 'Offer Your Property for Lease'
  if (props.property.listing_intent === 'part_sale') return 'Part Sell Your Property'
  if (props.property.listing_intent === 'divest') return 'Divest Your Group Property'
  if (props.property.listing_intent === 'exit_share') return 'Sell Your Share'
  return 'Sell Your Property'
})

const NBHD_CATS = ['metro','school_primary','school_secondary','college','hospital','amenity_x','amenity_y']
const DOC_TYPES = ['sale_agreement','noc','possession_letter','title_transfer','rera_cert','building_plan','floor_plan','layout_plan','inspection_report','other']

const form = ref({
  description_superiority: props.property.description_superiority || '',
  property_description: props.property.property_description || '',
  alternate_options_interest: props.property.alternate_options_interest || '',
  neighbourhood: props.neighbourhood?.length ? [...props.neighbourhood] : [],
  ownership_chain: props.ownershipChain?.length ? [...props.ownershipChain] : [],
  documents: props.documents?.length ? props.documents.map(d => ({ ...d, uploading: false, error: '' })) : [],
  media: props.media?.length ? props.media.map(m => ({ ...m, uploading: false, error: '' })) : [],
  payment_plan: props.paymentPlan?.length ? [...props.paymentPlan] : [],
})

// Dedicated AJAX upload -- files go up immediately on pick, ahead of the final Stage 3
// submit, so a seller sees a rejected file right away instead of after filling the whole
// form. Plain fetch() needs the CSRF token itself (unlike router.post, which Inertia handles).
const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content

async function uploadToServer(file, kind, subdir) {
  const body = new FormData()
  body.append('file', file)
  body.append('kind', kind)
  body.append('subdir', subdir)
  const res = await fetch(`/sell/${props.property.id}/upload`, {
    method: 'POST',
    headers: { 'X-CSRF-TOKEN': csrfToken, Accept: 'application/json' },
    body,
  })
  const data = await res.json().catch(() => ({}))
  if (!res.ok) throw new Error(data.message || 'Upload failed')
  return data.url
}

async function uploadDoc(i, file) {
  if (!file) return
  const d = form.value.documents[i]
  d.error = ''
  d.uploading = true
  try {
    d.file_url = await uploadToServer(file, 'document', 'documents')
  } catch (e) {
    d.error = e.message
  } finally {
    d.uploading = false
  }
}

async function uploadMedia(i, file) {
  if (!file) return
  const m = form.value.media[i]
  m.error = ''
  m.uploading = true
  try {
    const kind = m.media_type === 'video' ? 'video' : 'image'
    m.url = await uploadToServer(file, kind, 'media')
  } catch (e) {
    m.error = e.message
  } finally {
    m.uploading = false
  }
}

function submit() {
  router.post(`/sell/${props.property.id}/stage3`, form.value)
}

// 28 Oct 2026, owner's spec: a "Save" that persists silently and stays on this same page,
// distinct from the real final Submit (which marks the listing finally submitted).
function save() {
  router.post(`/sell/${props.property.id}/stage3`, { ...form.value, save_only: true })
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
.input { width:100%; background:var(--surface); border:1px solid var(--border); color:var(--text); border-radius:8px; padding:10px 12px; font-size:14px; margin-bottom:8px; outline:none; box-sizing:border-box; font-family: var(--font); }
.input:focus { border-color:var(--primary); }
.row-dyn { display:flex; gap:6px; align-items:center; margin-bottom:6px; }
.row-dyn .input { margin-bottom:0; }
.hint-sm { font-size:12px; color:var(--subtle); font-weight:400; letter-spacing:0; text-transform:none; }
.file-input { padding:6px; font-size:13px; color:var(--muted); }
.existing-file { font-size:12px; color:var(--primary-text); white-space:nowrap; flex-shrink:0; }
.upload-error { font-size:12px; color:var(--danger); white-space:nowrap; flex-shrink:0; }
.btn-del { background:rgba(185,28,28,0.1); border:1px solid var(--danger); color:var(--danger); border-radius:6px; padding:6px 10px; font-size:13px; cursor:pointer; flex-shrink:0; }
.btn-add { background:transparent; border:1px dashed var(--border); color:var(--primary-text); border-radius:8px; padding:8px; font-size:13px; cursor:pointer; width:100%; margin-bottom:12px; }
.btn-row { display:flex; gap:10px; margin-top:20px; }
.btn-main { flex:1; background:var(--primary); color:#fff; border:none; border-radius:10px; padding:14px; font-size:15px; font-weight: 700; cursor:pointer; }
.btn-save { flex:none; width:110px; background:var(--surface); border:1px solid var(--border); color:var(--text-2); border-radius:10px; padding:14px; font-size:15px; font-weight: 700; cursor:pointer; }
.btn-save:hover { border-color:var(--primary); color:var(--primary-text); }
</style>
