<template>
  <AppLayout>
    <div class="screen">
      <div class="admin-hdr">
        <div class="back" @click="router.visit('/admin')">← Admin</div>
        <div class="admin-title">KR <em>Texts</em></div>
      </div>

      <div class="admin-nav">
        <button class="nav-btn" @click="router.visit('/admin')">Groups</button>
        <button class="nav-btn" @click="router.visit('/admin/users')">Users</button>
        <button class="nav-btn" @click="router.visit('/admin/property-links')">Properties</button>
        <button class="nav-btn" @click="router.visit('/admin/property-listings')">Listings</button>
        <button class="nav-btn active">KR Texts</button>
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

      <div class="info-card">
        Admin can edit KR texts before every send. Changes tracked. Effectiveness measured by send_count vs move_count.
      </div>

      <div class="section-label">GOAL ENGINE — KR LIBRARY (Priority: D&gt;E&gt;F&gt;G&gt;C&gt;B&gt;A)</div>

      <div v-for="kr in texts" :key="kr.id" class="kr-card">
        <div class="kr-top">
          <div class="kr-goal">GOAL-{{ kr.goal_code }}</div>
          <div class="kr-label">{{ kr.title }}</div>
          <div class="kr-stats">
            <span>Sent: {{ kr.send_count || 0 }}</span>
            <span>Moved: {{ kr.move_count || 0 }}</span>
            <span v-if="kr.send_count > 0" :class="['kr-eff', effectClass(kr)]">
              {{ Math.round((kr.move_count||0)/(kr.send_count)*100) }}% effective
            </span>
          </div>
        </div>
        <div v-if="editing !== kr.id" class="kr-text">{{ kr.template_text }}</div>
        <textarea v-else v-model="editText" class="kr-edit" rows="6"></textarea>
        <div class="kr-actions">
          <button v-if="editing !== kr.id" class="btn-edit" @click="startEdit(kr)">Edit</button>
          <template v-else>
            <button class="btn-save" @click="saveEdit(kr.id)">Save</button>
            <button class="btn-cancel" @click="editing = null">Cancel</button>
          </template>
        </div>
        <div class="kr-placeholders">
          Placeholders: [VOTER_NAME] [STAKE_PCT] [STAKE_INR] [PROPERTY_COST] [ANCHOR_OPTION] [VOTER_OPTION] [GROUP_VOTES] [GAP_PCT]
        </div>
      </div>
    </div>
  </AppLayout>
</template>

<script setup>
import { ref } from 'vue'
import { router } from '@inertiajs/vue3'
import AppLayout from '@/Layouts/AppLayout.vue'

const props = defineProps({ texts: Array })
const editing = ref(null)
const editText = ref('')

function startEdit(kr) { editing.value = kr.id; editText.value = kr.template_text }
function saveEdit(id) {
  router.post(`/admin/kr-texts/${id}`, { template_text: editText.value }, {
    preserveScroll: true,
    onSuccess: () => { editing.value = null }
  })
}
function effectClass(kr) {
  const pct = Math.round((kr.move_count||0)/(kr.send_count)*100)
  return pct >= 60 ? 'eff-high' : pct >= 30 ? 'eff-mid' : 'eff-low'
}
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
.info-card { background:rgba(0,245,212,.04); border:1px solid rgba(0,245,212,.1); border-radius:10px; padding:12px 14px; font-size:12px; color:#aaa; line-height:1.6; margin-bottom:16px; }
.section-label { font-size:9px; font-weight:700; color:#888; letter-spacing:.1em; margin-bottom:12px; }
.kr-card { background:#111; border:1px solid #1e1e1e; border-radius:12px; padding:14px; margin-bottom:10px; }
.kr-top { display:flex; align-items:center; gap:8px; margin-bottom:10px; flex-wrap:wrap; }
.kr-goal { font-size:11px; font-weight:900; color:#0a0a0a; background:#00f5d4; padding:3px 10px; border-radius:20px; }
.kr-label { font-size:12px; font-weight:700; color:#fff; flex:1; }
.kr-stats { display:flex; gap:8px; font-size:10px; color:#aaa; }
.kr-eff { font-weight:700; }
.eff-high { color:#00f5d4; }
.eff-mid { color:#f59e0b; }
.eff-low { color:#ef4444; }
.kr-text { font-size:12px; color:#aaa; line-height:1.7; background:#0a0a0a; border-radius:8px; padding:12px; margin-bottom:10px; white-space:pre-wrap; }
.kr-edit { width:100%; background:#0a0a0a; border:1px solid #00f5d4; color:#fff; border-radius:8px; padding:12px; font-size:12px; line-height:1.7; margin-bottom:10px; outline:none; resize:vertical; font-family:inherit; box-sizing:border-box; }
.kr-actions { display:flex; gap:8px; margin-bottom:8px; }
.btn-edit { background:transparent; border:1px solid #333; color:#aaa; border-radius:6px; padding:5px 14px; font-size:11px; cursor:pointer; }
.btn-edit:hover { border-color:#00f5d4; color:#00f5d4; }
.btn-save { background:#00f5d4; border:none; color:#0a0a0a; border-radius:6px; padding:5px 14px; font-size:11px; font-weight:700; cursor:pointer; }
.btn-cancel { background:transparent; border:1px solid #333; color:#aaa; border-radius:6px; padding:5px 14px; font-size:11px; cursor:pointer; }
.kr-placeholders { font-size:9px; color:#444; line-height:1.6; }
</style>
