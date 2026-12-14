<template>
  <AppLayout>
    <div class="screen">
      <div class="admin-hdr">
        <div class="back" @click="router.visit('/admin')">← Admin</div>
        <div class="admin-title">Property <em>Listings</em></div>
      </div>


      <!-- Add new property -->
      <div class="form-block">
        <div class="section-label">ADD NEW PROPERTY LISTING</div>
        <select v-model="form.portal_name" class="input">
          <option value="">Select portal</option>
          <option>Housing.com</option>
          <option>99acres</option>
          <option>MagicBricks</option>
          <option>SquareYards</option>
        </select>
        <input v-model="form.property_title" class="input" placeholder="Property title" />
        <input v-model="form.url" class="input" placeholder="Full URL from portal" />
        <input v-model="form.city" class="input" placeholder="City" />
        <select v-model="form.property_type" class="input">
          <option value="commercial">Commercial</option>
          <option value="residential">Residential</option>
        </select>
        <input v-model="form.listed_price_inr" class="input" placeholder="Listed price (₹)" type="number" />
        <textarea v-model="form.admin_note" class="input" placeholder="Admin note (shown to users on Discover)" rows="2"></textarea>
        <button class="btn-add" @click="addLink" :disabled="!form.portal_name || !form.property_title || !form.url">
          + Add Property Listing
        </button>
      </div>

      <!-- Existing listings -->
      <div class="section-label">ALL PROPERTY LISTINGS</div>
      <div class="links-list">
        <div v-for="l in links" :key="l.id" class="link-card">
          <div class="lc-top">
            <div class="lc-portal">{{ l.portal_name }}</div>
            <div v-if="l.group_name" class="lc-linked">Linked: {{ l.group_name }}</div>
            <div v-else class="lc-free">Available</div>
          </div>
          <div class="lc-title">{{ l.property_title }}</div>
          <div class="lc-meta">
            <span>{{ l.city }}</span>
            <span>{{ l.property_type }}</span>
            <span v-if="l.listed_price_inr">₹{{ formatINR(l.listed_price_inr) }}</span>
          </div>
          <div v-if="l.admin_note" class="lc-note">{{ l.admin_note }}</div>
          <div class="lc-actions">
            <a :href="l.url" target="_blank" class="btn-view">View on portal →</a>
            <button class="btn-delete" @click="deleteLink(l.id)">Delete</button>
          </div>
        </div>
        <div v-if="!links.length" class="empty-state">No property listings yet. Add one above.</div>
      </div>
    </div>
  </AppLayout>
</template>

<script setup>
import { ref } from 'vue'
import { router } from '@inertiajs/vue3'
import AppLayout from '@/Layouts/AppLayout.vue'

const props = defineProps({ links: Array })

const form = ref({
  portal_name: '', property_title: '', url: '',
  city: '', property_type: 'commercial',
  listed_price_inr: '', admin_note: ''
})

function addLink() {
  router.post('/admin/property-links', form.value, {
    preserveScroll: true,
    onSuccess: () => {
      form.value = { portal_name:'', property_title:'', url:'', city:'', property_type:'commercial', listed_price_inr:'', admin_note:'' }
    }
  })
}

function deleteLink(id) {
  if (confirm('Delete this property listing?')) {
    router.delete(`/admin/property-links/${id}`, { preserveScroll: true })
  }
}

function formatINR(n) { return new Intl.NumberFormat('en-IN',{maximumFractionDigits:0}).format(n) }
</script>

<style scoped>
.screen { min-height:calc(100vh - 60px); padding:16px 20px 80px; }
.admin-hdr { display:flex; align-items:center; gap:12px; margin-bottom:16px; }
.back { font-size:13px; color:var(--text-2); cursor:pointer; }
.back:hover { color:var(--primary-text); }
.admin-title { font-size:20px; font-weight: 700; color:var(--text); flex:1; }
.admin-title em { font-style:normal; color:var(--primary-text); }
.admin-nav { display:flex; gap:6px; margin-bottom:16px; overflow-x:auto; scrollbar-width:none; }
.admin-nav::-webkit-scrollbar { display:none; }
.nav-btn { flex-shrink:0; background:var(--surface); border:1px solid var(--border); color:var(--text-2); border-radius:8px; padding:7px 12px; font-size:13px; font-weight:700; cursor:pointer; }
.nav-btn.active { background:rgba(15,118,110,0.1); border-color:var(--primary); color:var(--primary-text); }
.form-block { background:var(--surface); border:1px solid var(--border); border-radius:12px; padding:14px; margin-bottom:20px; }
.section-label { font-size:12px; font-weight:700; color:var(--muted); letter-spacing:.1em; margin-bottom:10px; }
.input { width:100%; background:var(--bg); border:1px solid var(--border); color:var(--text); border-radius:8px; padding:10px 12px; font-size:13px; margin-bottom:8px; outline:none; box-sizing:border-box; font-family: var(--font); }
.input:focus { border-color:var(--primary); }
.btn-add { width:100%; background:var(--primary); color:#fff; border:none; border-radius:8px; padding:11px; font-size:14px; font-weight: 700; cursor:pointer; }
.btn-add:disabled { opacity:.4; cursor:not-allowed; }
.links-list { display:flex; flex-direction:column; gap:10px; }
.link-card { background:var(--surface); border:1px solid var(--border); border-radius:12px; padding:14px; }
.lc-top { display:flex; align-items:center; gap:8px; margin-bottom:6px; }
.lc-portal { font-size:12px; font-weight:700; color:var(--primary-text); background:rgba(15,118,110,0.1); padding:2px 8px; border-radius:4px; }
.lc-linked { font-size:12px; color:var(--warning); }
.lc-free { font-size:12px; color:var(--primary-text); }
.lc-title { font-size:15px; font-weight:700; color:var(--text); margin-bottom:6px; }
.lc-meta { display:flex; gap:12px; font-size:13px; color:var(--text-2); margin-bottom:6px; }
.lc-note { font-size:13px; color:var(--muted); font-style:italic; margin-bottom:8px; }
.lc-actions { display:flex; gap:8px; align-items:center; }
.btn-view { font-size:13px; color:var(--primary-text); text-decoration:none; }
.btn-delete { background:rgba(185,28,28,0.1); border:1px solid var(--danger); color:var(--danger); border-radius:6px; padding:4px 10px; font-size:13px; cursor:pointer; margin-left:auto; }
.empty-state { text-align:center; padding:40px; font-size:14px; color:var(--subtle); background:var(--surface); border:1px solid var(--border); border-radius:12px; }
</style>
