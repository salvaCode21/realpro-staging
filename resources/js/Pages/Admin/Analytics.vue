<template>
  <AppLayout>
    <div class="screen">
      <div class="admin-hdr">
        <div class="back" @click="router.visit('/admin')">← Admin</div>
        <div class="admin-title">Analytics</div>
      </div>

      <div class="admin-nav">
        <button class="nav-btn" @click="router.visit('/admin')">Groups</button>
        <button class="nav-btn" @click="router.visit('/admin/users')">Users</button>
        <button class="nav-btn" @click="router.visit('/admin/property-links')">Properties</button>
        <button class="nav-btn" @click="router.visit('/admin/property-listings')">Listings</button>
        <button class="nav-btn" @click="router.visit('/admin/kr-texts')">KR Texts</button>
        <button class="nav-btn active">Analytics</button>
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

      <!-- GOAL Effectiveness -->
      <div class="section-label">GOAL ENGINE EFFECTIVENESS</div>
      <div class="goal-grid">
        <div v-for="g in goal_effectiveness" :key="g.goal_code" class="goal-card">
          <div class="goal-code">GOAL-{{ g.goal_code }}</div>
          <div class="goal-stats">
            <div class="gs-row"><span>Sent</span><span>{{ g.total }}</span></div>
            <div class="gs-row"><span>Moved</span><span>{{ g.moved }}</span></div>
            <div class="gs-row">
              <span>Rate</span>
              <span :class="['gs-rate', rateClass(g)]">
                {{ g.total > 0 ? Math.round((g.moved/g.total)*100) : 0 }}%
              </span>
            </div>
          </div>
          <div class="goal-bar-track">
            <div class="goal-bar-fill"
              :style="{ width: g.total > 0 ? (g.moved/g.total*100)+'%' : '0%' }">
            </div>
          </div>
        </div>
        <div v-if="!goal_effectiveness.length" class="empty-state">No GOAL data yet — send KR texts to see effectiveness.</div>
      </div>

      <!-- ML Predictions -->
      <div class="section-label" style="margin-top:20px">ML PREDICTION RUNS</div>
      <div class="ml-list">
        <div v-for="p in ml_predictions" :key="p.id" class="ml-card">
          <div class="ml-top">
            <div class="ml-version">{{ p.model_version }}</div>
            <div class="ml-date">{{ formatDate(p.created_at) }}</div>
          </div>
          <div class="ml-stats">
            <div class="ms-item">
              <div class="ms-val">{{ p.avg_rounds_to_consensus }}</div>
              <div class="ms-lbl">Avg rounds</div>
            </div>
            <div class="ms-item">
              <div class="ms-val">{{ p.prediction_confidence }}%</div>
              <div class="ms-lbl">Confidence</div>
            </div>
            <div class="ms-item">
              <div class="ms-val">{{ p.model_accuracy }}%</div>
              <div class="ms-lbl">Accuracy</div>
            </div>
          </div>
          <div class="ml-note">{{ p.notes }}</div>
        </div>
        <div v-if="!ml_predictions.length" class="empty-state">No ML prediction runs yet.</div>
      </div>
    </div>
  </AppLayout>
</template>

<script setup>
import { router } from '@inertiajs/vue3'
import AppLayout from '@/Layouts/AppLayout.vue'

defineProps({ goal_effectiveness: Array, ml_predictions: Array })

function rateClass(g) {
  const r = g.total > 0 ? (g.moved/g.total)*100 : 0
  return r >= 60 ? 'rate-high' : r >= 30 ? 'rate-mid' : 'rate-low'
}
function formatDate(d) { return new Date(d).toLocaleDateString('en-IN',{day:'numeric',month:'short',year:'numeric'}) }
</script>

<style scoped>
.screen { min-height:calc(100vh - 60px); padding:16px 20px 80px; }
.admin-hdr { display:flex; align-items:center; gap:12px; margin-bottom:16px; }
.back { font-size:12px; color:#aaa; cursor:pointer; }
.back:hover { color:#00f5d4; }
.admin-title { font-size:20px; font-weight:900; color:#fff; flex:1; }
.admin-nav { display:flex; gap:6px; margin-bottom:20px; overflow-x:auto; scrollbar-width:none; }
.admin-nav::-webkit-scrollbar { display:none; }
.nav-btn { flex-shrink:0; background:#111; border:1px solid #1e1e1e; color:#aaa; border-radius:8px; padding:7px 12px; font-size:11px; font-weight:700; cursor:pointer; }
.nav-btn.active { background:rgba(0,245,212,.1); border-color:#00f5d4; color:#00f5d4; }
.section-label { font-size:9px; font-weight:700; color:#888; letter-spacing:.1em; margin-bottom:12px; }
.goal-grid { display:grid; grid-template-columns:repeat(2,1fr); gap:10px; }
.goal-card { background:#111; border:1px solid #1e1e1e; border-radius:12px; padding:14px; }
.goal-code { font-size:11px; font-weight:900; color:#0a0a0a; background:#00f5d4; padding:3px 10px; border-radius:20px; display:inline-block; margin-bottom:10px; }
.goal-stats { margin-bottom:10px; }
.gs-row { display:flex; justify-content:space-between; font-size:11px; color:#aaa; margin-bottom:4px; }
.gs-row span:last-child { font-weight:700; color:#fff; }
.gs-rate { font-weight:700; }
.rate-high { color:#00f5d4; }
.rate-mid { color:#f59e0b; }
.rate-low { color:#ef4444; }
.goal-bar-track { height:4px; background:#1a1a1a; border-radius:2px; overflow:hidden; }
.goal-bar-fill { height:100%; background:#00f5d4; border-radius:2px; transition:width .6s; }
.ml-list { display:flex; flex-direction:column; gap:10px; }
.ml-card { background:#111; border:1px solid #1e1e1e; border-radius:12px; padding:14px; }
.ml-top { display:flex; justify-content:space-between; align-items:center; margin-bottom:12px; }
.ml-version { font-size:12px; font-weight:700; color:#00f5d4; }
.ml-date { font-size:10px; color:#666; }
.ml-stats { display:grid; grid-template-columns:repeat(3,1fr); gap:8px; margin-bottom:10px; }
.ms-item { text-align:center; background:#0a0a0a; border-radius:8px; padding:10px 6px; }
.ms-val { font-size:18px; font-weight:900; color:#00f5d4; }
.ms-lbl { font-size:9px; color:#aaa; margin-top:2px; }
.ml-note { font-size:11px; color:#666; font-style:italic; }
.empty-state { text-align:center; padding:30px; font-size:12px; color:#555; background:#111; border:1px solid #1e1e1e; border-radius:12px; }
</style>
