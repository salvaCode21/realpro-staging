<template>
  <AppLayout>
    <div class="screen">
      <div class="admin-hdr">
        <div class="back" @click="router.visit('/admin')">← Admin</div>
        <div class="admin-title">Property <em>Listings</em></div>
      </div>

      <div class="admin-nav">
        <button class="nav-btn" @click="router.visit('/admin')">Groups</button>
        <button class="nav-btn" @click="router.visit('/admin/users')">Users</button>
        <button class="nav-btn active">Properties</button>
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
        <button class="nav-btn" @click="router.visit('/admin/landing-content')">Front Page</button>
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
.back { font-size:12px; color:#aaa; cursor:pointer; }
.back:hover { color:#00f5d4; }
.admin-title { font-size:20px; font-weight:900; color:#fff; flex:1; }
.admin-title em { font-style:normal; color:#00f5d4; }
.admin-nav { display:flex; gap:6px; margin-bottom:16px; overflow-x:auto; scrollbar-width:none; }
.admin-nav::-webkit-scrollbar { display:none; }
.nav-btn { flex-shrink:0; background:#111; border:1px solid #1e1e1e; color:#aaa; border-radius:8px; padding:7px 12px; font-size:11px; font-weight:700; cursor:pointer; }
.nav-btn.active { background:rgba(0,245,212,.1); border-color:#00f5d4; color:#00f5d4; }
.form-block { background:#111; border:1px solid #1e1e1e; border-radius:12px; padding:14px; margin-bottom:20px; }
.section-label { font-size:9px; font-weight:700; color:#888; letter-spacing:.1em; margin-bottom:10px; }
.input { width:100%; background:#0a0a0a; border:1px solid #1e1e1e; color:#fff; border-radius:8px; padding:10px 12px; font-size:12px; margin-bottom:8px; outline:none; box-sizing:border-box; font-family:inherit; }
.input:focus { border-color:#00f5d4; }
.btn-add { width:100%; background:#00f5d4; color:#0a0a0a; border:none; border-radius:8px; padding:11px; font-size:13px; font-weight:900; cursor:pointer; }
.btn-add:disabled { opacity:.4; cursor:not-allowed; }
.links-list { display:flex; flex-direction:column; gap:10px; }
.link-card { background:#111; border:1px solid #1e1e1e; border-radius:12px; padding:14px; }
.lc-top { display:flex; align-items:center; gap:8px; margin-bottom:6px; }
.lc-portal { font-size:10px; font-weight:700; color:#00f5d4; background:rgba(0,245,212,.1); padding:2px 8px; border-radius:4px; }
.lc-linked { font-size:10px; color:#f59e0b; }
.lc-free { font-size:10px; color:#00f5d4; }
.lc-title { font-size:14px; font-weight:700; color:#fff; margin-bottom:6px; }
.lc-meta { display:flex; gap:12px; font-size:11px; color:#aaa; margin-bottom:6px; }
.lc-note { font-size:11px; color:#888; font-style:italic; margin-bottom:8px; }
.lc-actions { display:flex; gap:8px; align-items:center; }
.btn-view { font-size:12px; color:#00f5d4; text-decoration:none; }
.btn-delete { background:rgba(239,68,68,.1); border:1px solid #ef4444; color:#ef4444; border-radius:6px; padding:4px 10px; font-size:11px; cursor:pointer; margin-left:auto; }
.empty-state { text-align:center; padding:40px; font-size:13px; color:#555; background:#111; border:1px solid #1e1e1e; border-radius:12px; }
</style>
