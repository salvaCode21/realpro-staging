<template>
  <AppLayout>
    <div class="screen">
      <div class="admin-hdr">
        <div class="back" @click="router.visit('/admin')">← Admin</div>
        <div class="admin-title">Front Page <em>Content</em></div>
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
          <div v-if="isIconField(b)" class="icon-field">
            <span class="icon-preview"><ContentIcon :name="b.value" /></span>
            <input v-model="b.value" class="block-input icon-input" placeholder="e.g. bi-buildings" />
            <a class="icon-help" href="https://icons.getbootstrap.com/" target="_blank" rel="noopener">Browse icon names <i class="bi bi-box-arrow-up-right"></i></a>
          </div>
          <textarea v-else v-model="b.value" class="block-input" rows="2"></textarea>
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
import ContentIcon from '@/Components/ContentIcon.vue'
// Icon fields store a Bootstrap Icons class name (see migration 2026_12_09_000002).
const isIconField = (b) => /_(icon|emoji)$/.test(b.block_key || '')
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
.back { font-size:13px; color:var(--text-2); cursor:pointer; }
.back:hover { color:var(--primary-text); }
.admin-title { font-size:20px; font-weight: 700; color:var(--text); }
.admin-title em { font-style:normal; color:var(--primary-text); }
.admin-nav { display:flex; gap:6px; margin-bottom:16px; overflow-x:auto; scrollbar-width:none; }
.admin-nav::-webkit-scrollbar { display:none; }
.nav-btn { flex-shrink:0; background:var(--surface); border:1px solid var(--border); color:var(--text-2); border-radius:8px; padding:7px 12px; font-size:13px; font-weight:700; cursor:pointer; white-space:nowrap; }
.nav-btn.active { background:rgba(15,118,110,0.1); border-color:var(--primary); color:var(--primary-text); }
.flash { background:rgba(15,118,110,0.1); color:var(--primary-text); padding:10px 14px; border-radius:8px; margin-bottom:16px; font-size:14px; }
.note { font-size:13px; color:var(--muted); line-height:1.6; margin-bottom:16px; background:var(--surface); border:1px solid var(--border); border-radius:10px; padding:12px 14px; }
.section-card { background:var(--surface); border:1px solid var(--border); border-radius:12px; padding:16px; margin-bottom:14px; }
.section-heading { font-size:14px; font-weight: 700; color:var(--primary-text); margin-bottom:12px; text-transform:uppercase; letter-spacing:.05em; }
.block-row { display:flex; align-items:flex-start; gap:10px; margin-bottom:10px; padding-bottom:10px; border-bottom:1px solid var(--border); }
.block-label { width:170px; flex-shrink:0; font-size:13px; color:var(--text-2); padding-top:8px; }
.block-input { flex:1; background:var(--bg); border:1px solid var(--border); color:var(--text); border-radius:8px; padding:8px 10px; font-size:13px; font-family: var(--font); resize:vertical; }
.show-toggle { font-size:12px; color:var(--muted); display:flex; align-items:center; gap:4px; flex-shrink:0; padding-top:8px; }
.btn-save { width:100%; background:var(--primary); color:#fff; border:none; border-radius:10px; padding:14px; font-size:14px; font-weight: 700; cursor:pointer; margin-bottom:20px; }
.input { width:100%; background:var(--bg); border:1px solid var(--border); color:var(--text); border-radius:8px; padding:9px 11px; font-size:13px; margin-bottom:8px; font-family: var(--font); box-sizing:border-box; }
.row2 { display:grid; grid-template-columns:1fr 1fr; gap:8px; }
.testimonial-row { border:1px solid var(--border); border-radius:10px; padding:12px; margin-bottom:10px; }
.testimonial-row.new { border-color:var(--primary); background:rgba(15,118,110,0.04); }
.btn-small { background:transparent; border:1px solid var(--primary); color:var(--primary-text); border-radius:6px; padding:7px 12px; font-size:13px; font-weight:700; cursor:pointer; }
.btn-small.danger { border-color:var(--danger); color:var(--danger); }
.icon-field { display: flex; align-items: center; gap: 10px; flex: 1; flex-wrap: wrap; }
.icon-preview { width: 40px; height: 40px; border-radius: var(--radius); background: var(--primary-soft); color: var(--primary); display: inline-flex; align-items: center; justify-content: center; font-size: 20px; flex-shrink: 0; }
.icon-input { max-width: 260px; height: 40px; }
.icon-help { font-size: 13px; }
</style>
