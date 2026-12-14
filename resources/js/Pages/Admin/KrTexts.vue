<template>
  <AppLayout>
    <div class="screen">
      <div class="admin-hdr">
        <div class="back" @click="router.visit('/admin')">← Admin</div>
        <div class="admin-title">KR <em>Texts</em></div>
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
.back { font-size:13px; color:var(--text-2); cursor:pointer; }
.back:hover { color:var(--primary-text); }
.admin-title { font-size:20px; font-weight: 700; color:var(--text); flex:1; }
.admin-title em { font-style:normal; color:var(--primary-text); }
.admin-nav { display:flex; gap:6px; margin-bottom:16px; overflow-x:auto; scrollbar-width:none; }
.admin-nav::-webkit-scrollbar { display:none; }
.nav-btn { flex-shrink:0; background:var(--surface); border:1px solid var(--border); color:var(--text-2); border-radius:8px; padding:7px 12px; font-size:13px; font-weight:700; cursor:pointer; }
.nav-btn.active { background:rgba(15,118,110,0.1); border-color:var(--primary); color:var(--primary-text); }
.info-card { background:rgba(15,118,110,0.04); border:1px solid rgba(15,118,110,0.35); border-radius:10px; padding:12px 14px; font-size:13px; color:var(--text-2); line-height:1.6; margin-bottom:16px; }
.section-label { font-size:12px; font-weight:700; color:var(--muted); letter-spacing:.1em; margin-bottom:12px; }
.kr-card { background:var(--surface); border:1px solid var(--border); border-radius:12px; padding:14px; margin-bottom:10px; }
.kr-top { display:flex; align-items:center; gap:8px; margin-bottom:10px; flex-wrap:wrap; }
.kr-goal { font-size:13px; font-weight: 700; color:#fff; background:var(--primary); padding:3px 10px; border-radius:20px; }
.kr-label { font-size:13px; font-weight:700; color:var(--text); flex:1; }
.kr-stats { display:flex; gap:8px; font-size:12px; color:var(--text-2); }
.kr-eff { font-weight:700; }
.eff-high { color:var(--primary-text); }
.eff-mid { color:var(--warning); }
.eff-low { color:var(--danger); }
.kr-text { font-size:13px; color:var(--text-2); line-height:1.7; background:var(--bg); border-radius:8px; padding:12px; margin-bottom:10px; white-space:pre-wrap; }
.kr-edit { width:100%; background:var(--bg); border:1px solid var(--primary); color:var(--text); border-radius:8px; padding:12px; font-size:13px; line-height:1.7; margin-bottom:10px; outline:none; resize:vertical; font-family: var(--font); box-sizing:border-box; }
.kr-actions { display:flex; gap:8px; margin-bottom:8px; }
.btn-edit { background:transparent; border:1px solid var(--border); color:var(--text-2); border-radius:6px; padding:5px 14px; font-size:13px; cursor:pointer; }
.btn-edit:hover { border-color:var(--primary); color:var(--primary-text); }
.btn-save { background:var(--primary); border:none; color:#fff; border-radius:6px; padding:5px 14px; font-size:13px; font-weight:700; cursor:pointer; }
.btn-cancel { background:transparent; border:1px solid var(--border); color:var(--text-2); border-radius:6px; padding:5px 14px; font-size:13px; cursor:pointer; }
.kr-placeholders { font-size:12px; color:var(--subtle); line-height:1.6; }
</style>
