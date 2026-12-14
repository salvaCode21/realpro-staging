<template>
  <AppLayout>
    <div class="screen">
      <div class="admin-hdr">
        <div class="back" @click="router.visit('/admin')">← Admin</div>
        <div class="admin-title">Analytics</div>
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
.back { font-size:13px; color:var(--text-2); cursor:pointer; }
.back:hover { color:var(--primary-text); }
.admin-title { font-size:20px; font-weight: 700; color:var(--text); flex:1; }
.admin-nav { display:flex; gap:6px; margin-bottom:20px; overflow-x:auto; scrollbar-width:none; }
.admin-nav::-webkit-scrollbar { display:none; }
.nav-btn { flex-shrink:0; background:var(--surface); border:1px solid var(--border); color:var(--text-2); border-radius:8px; padding:7px 12px; font-size:13px; font-weight:700; cursor:pointer; }
.nav-btn.active { background:rgba(15,118,110,0.1); border-color:var(--primary); color:var(--primary-text); }
.section-label { font-size:12px; font-weight:700; color:var(--muted); letter-spacing:.1em; margin-bottom:12px; }
.goal-grid { display:grid; grid-template-columns:repeat(2,1fr); gap:10px; }
.goal-card { background:var(--surface); border:1px solid var(--border); border-radius:12px; padding:14px; }
.goal-code { font-size:13px; font-weight: 700; color:#fff; background:var(--primary); padding:3px 10px; border-radius:20px; display:inline-block; margin-bottom:10px; }
.goal-stats { margin-bottom:10px; }
.gs-row { display:flex; justify-content:space-between; font-size:13px; color:var(--text-2); margin-bottom:4px; }
.gs-row span:last-child { font-weight:700; color:var(--text); }
.gs-rate { font-weight:700; }
.rate-high { color:var(--primary-text); }
.rate-mid { color:var(--warning); }
.rate-low { color:var(--danger); }
.goal-bar-track { height:4px; background:var(--surface); border-radius:2px; overflow:hidden; }
.goal-bar-fill { height:100%; background:var(--primary); border-radius:2px; transition:width .6s; }
.ml-list { display:flex; flex-direction:column; gap:10px; }
.ml-card { background:var(--surface); border:1px solid var(--border); border-radius:12px; padding:14px; }
.ml-top { display:flex; justify-content:space-between; align-items:center; margin-bottom:12px; }
.ml-version { font-size:13px; font-weight:700; color:var(--primary-text); }
.ml-date { font-size:12px; color:var(--subtle); }
.ml-stats { display:grid; grid-template-columns:repeat(3,1fr); gap:8px; margin-bottom:10px; }
.ms-item { text-align:center; background:var(--bg); border-radius:8px; padding:10px 6px; }
.ms-val { font-size:18px; font-weight: 700; color:var(--primary-text); }
.ms-lbl { font-size:12px; color:var(--text-2); margin-top:2px; }
.ml-note { font-size:13px; color:var(--subtle); font-style:italic; }
.empty-state { text-align:center; padding:30px; font-size:13px; color:var(--subtle); background:var(--surface); border:1px solid var(--border); border-radius:12px; }
</style>
