<template>
  <AppLayout>
    <div class="screen">
      <div class="admin-hdr">
        <div class="back" @click="router.visit('/admin')">← Admin</div>
        <div class="admin-title">Front Page <em>Content</em></div>
      </div>

      <div class="admin-nav">
        <button class="nav-btn" @click="router.visit('/admin')">Groups</button>
        <button class="nav-btn" @click="router.visit('/admin/users')">Users</button>
        <button class="nav-btn" @click="router.visit('/admin/property-links')">Properties</button>
        <button class="nav-btn" @click="router.visit('/admin/property-listings')">Listings</button>
        <button class="nav-btn" @click="router.visit('/admin/kr-texts')">KR Texts</button>
        <button class="nav-btn" @click="router.visit('/admin/resource-providers/finance')">Finance Agents</button>
        <button class="nav-btn" @click="router.visit('/admin/resource-providers/legal')">Legal Agents</button>
        <button class="nav-btn" @click="router.visit('/admin/resource-providers/broker')">Broker Agents</button>
        <button class="nav-btn" @click="router.visit('/admin/resource-providers/developer')">Developers</button>
        <button class="nav-btn" @click="router.visit('/admin/resource-providers/channel-partner')">Channel Partners</button>
        <button class="nav-btn" @click="router.visit('/admin/resource-providers/financial-fund')">Financial Funds</button>
        <button class="nav-btn" @click="router.visit('/admin/resource-providers/financial-institution')">Financial Institutions</button>
        <button class="nav-btn" @click="router.visit('/admin/resource-provider-queries')">Provider Queries</button>
        <button class="nav-btn" @click="router.visit('/admin/visit-requests')">Visits</button>
        <button class="nav-btn" @click="router.visit('/admin/accord-documents')">Accord Docs</button>
        <button class="nav-btn" @click="router.visit('/admin/question-proposals')">Question Proposals</button>
        <button class="nav-btn" @click="router.visit('/admin/self-formed-groups')">Self-Formed Groups</button>
        <button class="nav-btn active" @click="router.visit('/admin/landing-content')">Front Page</button>
      </div>

      <div v-if="$page.props.flash?.status" class="flash">{{ $page.props.flash.status }}</div>

      <div class="note">
        Every field below is a real, independent block on the public front page (wegrowtogetherr.com).
        Edit any value and hit "Save All Changes" once at the bottom. Toggle "Show" off to hide a
        block from the live page without deleting it.
      </div>

      <div v-for="(blocks, section) in form" :key="section" class="section-card">
        <div class="section-heading">{{ sectionLabel(section) }}</div>
        <div v-for="b in blocks" :key="b.id" class="block-row">
          <div class="block-label">{{ b.label }}</div>
          <textarea v-model="b.value" class="block-input" rows="2"></textarea>
          <label class="show-toggle">
            <input type="checkbox" v-model="b.is_active" /> Show
          </label>
        </div>
      </div>

      <button class="btn-save" @click="saveAll">Save All Changes</button>

      <div class="section-card">
        <div class="section-heading">Client Testimonials</div>
        <div class="note">No testimonial card shows on the live page until you add at least one real one here.</div>

        <div v-for="t in testimonialsForm" :key="t.id" class="testimonial-row">
          <div class="row2">
            <input v-model="t.reviewer_name" class="input" placeholder="Reviewer name" />
            <input v-model="t.reviewer_location" class="input" placeholder="Location (optional)" />
          </div>
          <input v-model="t.reviewer_photo_url" class="input" placeholder="Photo URL (optional)" />
          <div class="row2">
            <select v-model.number="t.rating" class="input">
              <option v-for="r in [1,2,3,4,5]" :key="r" :value="r">{{ r }} star{{ r > 1 ? 's' : '' }}</option>
            </select>
            <label class="show-toggle"><input type="checkbox" v-model="t.is_active" /> Show</label>
          </div>
          <input v-model="t.heading" class="input" placeholder="Testimonial heading" />
          <textarea v-model="t.body_text" class="input" rows="3" placeholder="Full testimonial text"></textarea>
          <div class="row2">
            <button class="btn-small" @click="updateTestimonial(t)">Save</button>
            <button class="btn-small danger" @click="deleteTestimonial(t.id)">Delete</button>
          </div>
        </div>

        <div class="testimonial-row new">
          <div class="block-label">Add a new testimonial</div>
          <div class="row2">
            <input v-model="newT.reviewer_name" class="input" placeholder="Reviewer name" />
            <input v-model="newT.reviewer_location" class="input" placeholder="Location (optional)" />
          </div>
          <input v-model="newT.reviewer_photo_url" class="input" placeholder="Photo URL (optional)" />
          <select v-model.number="newT.rating" class="input">
            <option v-for="r in [1,2,3,4,5]" :key="r" :value="r">{{ r }} star{{ r > 1 ? 's' : '' }}</option>
          </select>
          <input v-model="newT.heading" class="input" placeholder="Testimonial heading" />
          <textarea v-model="newT.body_text" class="input" rows="3" placeholder="Full testimonial text"></textarea>
          <button class="btn-save" @click="addTestimonial">Add Testimonial</button>
        </div>
      </div>
    </div>
  </AppLayout>
</template>

<script setup>
import { reactive, ref } from 'vue'
import { router } from '@inertiajs/vue3'
import AppLayout from '@/Layouts/AppLayout.vue'

const props = defineProps({ sections: Object, testimonials: Array })

const form = reactive(JSON.parse(JSON.stringify(props.sections)))
const testimonialsForm = reactive(JSON.parse(JSON.stringify(props.testimonials)))
const newT = ref({ reviewer_name: '', reviewer_location: '', reviewer_photo_url: '', rating: 5, heading: '', body_text: '' })

const sectionLabels = {
  hero: 'Hero Banner',
  why_invest: 'Why Invest (4 cards)',
  seven_steps: 'Seven Steps Carousel',
  income_growth_services: 'Income / Growth / Services Row',
  how_different: 'How Are We Different (4 cards)',
  testimonials: 'Testimonials (section heading)',
}
function sectionLabel(key) {
  return sectionLabels[key] || key
}

function saveAll() {
  const blocks = Object.values(form).flat().map(b => ({ id: b.id, value: b.value, is_active: b.is_active }))
  router.post('/admin/landing-content', { blocks })
}

function addTestimonial() {
  router.post('/admin/landing-content/testimonials', newT.value, {
    onSuccess: () => { newT.value = { reviewer_name: '', reviewer_location: '', reviewer_photo_url: '', rating: 5, heading: '', body_text: '' } },
  })
}
function updateTestimonial(t) {
  router.post(`/admin/landing-content/testimonials/${t.id}`, t)
}
function deleteTestimonial(id) {
  if (confirm('Remove this testimonial?')) router.delete(`/admin/landing-content/testimonials/${id}`)
}
</script>

<style scoped>
.screen { min-height:calc(100vh - 60px); padding:16px 20px 80px; }
.admin-hdr { display:flex; align-items:center; gap:12px; margin-bottom:16px; }
.back { font-size:12px; color:#aaa; cursor:pointer; }
.back:hover { color:#00f5d4; }
.admin-title { font-size:20px; font-weight:900; color:#fff; }
.admin-title em { font-style:normal; color:#00f5d4; }
.admin-nav { display:flex; gap:6px; margin-bottom:16px; overflow-x:auto; scrollbar-width:none; }
.admin-nav::-webkit-scrollbar { display:none; }
.nav-btn { flex-shrink:0; background:#111; border:1px solid #1e1e1e; color:#aaa; border-radius:8px; padding:7px 12px; font-size:11px; font-weight:700; cursor:pointer; white-space:nowrap; }
.nav-btn.active { background:rgba(0,245,212,.1); border-color:#00f5d4; color:#00f5d4; }
.flash { background:rgba(0,245,212,.1); color:#00f5d4; padding:10px 14px; border-radius:8px; margin-bottom:16px; font-size:13px; }
.note { font-size:11.5px; color:#888; line-height:1.6; margin-bottom:16px; background:#111; border:1px solid #1e1e1e; border-radius:10px; padding:12px 14px; }
.section-card { background:#111; border:1px solid #1e1e1e; border-radius:12px; padding:16px; margin-bottom:14px; }
.section-heading { font-size:13px; font-weight:800; color:#00f5d4; margin-bottom:12px; text-transform:uppercase; letter-spacing:.05em; }
.block-row { display:flex; align-items:flex-start; gap:10px; margin-bottom:10px; padding-bottom:10px; border-bottom:1px solid #1a1a1a; }
.block-label { width:170px; flex-shrink:0; font-size:11px; color:#aaa; padding-top:8px; }
.block-input { flex:1; background:#0a0a0a; border:1px solid #1e1e1e; color:#fff; border-radius:8px; padding:8px 10px; font-size:12px; font-family:inherit; resize:vertical; }
.show-toggle { font-size:10px; color:#888; display:flex; align-items:center; gap:4px; flex-shrink:0; padding-top:8px; }
.btn-save { width:100%; background:#00f5d4; color:#0a0a0a; border:none; border-radius:10px; padding:14px; font-size:13px; font-weight:900; cursor:pointer; margin-bottom:20px; }
.input { width:100%; background:#0a0a0a; border:1px solid #1e1e1e; color:#fff; border-radius:8px; padding:9px 11px; font-size:12px; margin-bottom:8px; font-family:inherit; box-sizing:border-box; }
.row2 { display:grid; grid-template-columns:1fr 1fr; gap:8px; }
.testimonial-row { border:1px solid #1e1e1e; border-radius:10px; padding:12px; margin-bottom:10px; }
.testimonial-row.new { border-color:#00f5d4; background:rgba(0,245,212,.04); }
.btn-small { background:transparent; border:1px solid #00f5d4; color:#00f5d4; border-radius:6px; padding:7px 12px; font-size:11px; font-weight:700; cursor:pointer; }
.btn-small.danger { border-color:#ef4444; color:#ef4444; }
</style>
