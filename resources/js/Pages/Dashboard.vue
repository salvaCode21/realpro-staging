<template>
  <AppLayout>
    <div class="screen">
      <div class="glow1"></div>

      <div class="inner">
        <div class="welcome">
          <div class="title">Welcome back<br><em>{{ $page.props.auth?.user?.name?.split(' ')[0] }}</em></div>
          <div class="sub">Your investment journey continues</div>
        </div>

        <!-- ML Insight card -->
        <div class="insight-card" v-if="mlPrediction">
          <div class="insight-label">ML Insight</div>
          <div class="insight-row">
            <div class="insight-stat">
              <div class="stat-val">{{ mlPrediction.predicted_rounds }}</div>
              <div class="stat-lbl">Avg rounds to consensus</div>
            </div>
            <div class="insight-stat">
              <div class="stat-val">{{ mlPrediction.consistent_no_confidence }}%</div>
              <div class="stat-lbl">Prediction confidence</div>
            </div>
            <div class="insight-stat">
              <div class="stat-val">{{ mlPrediction.model_accuracy }}%</div>
              <div class="stat-lbl">Model accuracy</div>
            </div>
          </div>
          <div class="insight-note">Based on synthetic data — improving as real groups complete</div>
        </div>

        <!-- Active groups -->
        <div class="section-label">Your Groups</div>

        <div v-if="groups.length === 0" class="empty-state">
          <div class="empty-icon">🏢</div>
          <div class="empty-title">No active groups yet</div>
          <div class="empty-sub">Admin will invite you to a group once your KYC is verified</div>
        </div>

        <div v-for="group in groups" :key="group.id" class="group-card">
          <div class="group-top">
            <div class="group-name">{{ group.name }}</div>
            <div :class="['group-status', group.status]">{{ statusLabel(group.status) }}</div>
          </div>
          <div class="group-meta">
            <span>{{ group.anonymous_label }}</span>
            <span>{{ group.stake_pct }}% stake</span>
            <span v-if="group.property_cost">₹{{ formatINR(group.property_cost * group.stake_pct / 100) }}</span>
          </div>
          <div class="group-action">
            <button class="btn-action" @click="goToGroup(group.id)">
              Continue Quest →
            </button>
          </div>
        </div>

        <!-- Quick stats -->
        <div class="stats-grid">
          <div class="stat-card">
            <div class="stat-num">{{ Math.round(xp) }}</div>
            <div class="stat-lbl">Total XP</div>
          </div>
          <div class="stat-card">
            <div class="stat-num">{{ groups.length }}</div>
            <div class="stat-lbl">Active groups</div>
          </div>
          <div class="stat-card">
            <div class="stat-num">{{ userLevel }}</div>
            <div class="stat-lbl">Level</div>
          </div>
        </div>

        <!-- Seller Listing Pipeline v2 -- 15 Oct 2026, entry point built alongside the
             feature itself so it never ships "built but unreachable" (see CLAUDE.md's
             Properties/Browse.vue precedent). -->
        <button class="btn-sell" @click="router.visit('/sell')">Sell a Property →</button>

        <!-- Resource Providers -- 16 Oct 2026, Finance Agent role first, entry point built
             alongside the feature itself, same discipline as "Sell a Property" above. -->
        <button class="btn-outline-full" @click="router.visit('/resources/finance/register')">Register as a Finance Agent →</button>
        <button class="btn-outline-full" @click="router.visit('/resources/finance')">Browse Finance Agents →</button>
      </div>
    </div>
  </AppLayout>
</template>

<script setup>
import { computed } from 'vue'
import { router, usePage } from '@inertiajs/vue3'
import AppLayout from '@/Layouts/AppLayout.vue'

const props = defineProps({
  groups: Array,
  mlPrediction: Object,
  xp: Number,
})

const page = usePage()

const userLevel = computed(() => {
  if (props.xp >= 500) return 'Co-Owner'
  if (props.xp >= 300) return 'Strategist'
  if (props.xp >= 100) return 'Investor'
  return 'Newcomer'
})

function statusLabel(status) {
  const map = {
    forming: 'Forming',
    active: 'Active',
    voting: 'KR1 Voting',
    polis_shown: 'Pol.is Reveal',
    doodle_shown: 'Position Map',
    window_open: '48hr Window',
    goal_fired: 'GOAL Guidance',
    batna: 'BATNA',
    maq: 'MAQ',
    purchase_vote: 'Purchase Vote',
    seller_discussion: 'Seller Discussion',
    agreement: 'Agreement',
    complete: 'Complete',
  }
  return map[status] || status
}

function formatINR(amount) {
  return new Intl.NumberFormat('en-IN', {
    maximumFractionDigits: 0
  }).format(amount)
}

function goToGroup(id) {
  router.visit(`/groups/${id}`)
}
</script>

<style scoped>
.screen {
  min-height: calc(100vh - 60px);
  padding: 30px 20px 60px;
  position: relative;
  overflow: hidden;
}
.glow1 {
  position: absolute;
  width: 400px; height: 400px;
  border-radius: 50%;
  background: radial-gradient(circle, rgba(0,245,212,.07), transparent 70%);
  top: -100px; right: -100px;
  pointer-events: none;
}
.inner {
  max-width: 480px;
  margin: 0 auto;
  position: relative;
}
.welcome { margin-bottom: 24px; }
.title {
  font-size: 28px;
  font-weight: 900;
  color: #fff;
  letter-spacing: -.03em;
  line-height: 1.1;
  margin-bottom: 6px;
}
.title em { font-style: normal; color: #00f5d4; }
.sub { font-size: 13px; color: #bbb; }

.insight-card {
  background: #0f1f1a;
  border: 1px solid rgba(0,245,212,.15);
  border-radius: 14px;
  padding: 16px;
  margin-bottom: 24px;
}
.insight-label {
  font-size: 9px;
  font-weight: 700;
  color: #00f5d4;
  letter-spacing: .1em;
  text-transform: uppercase;
  margin-bottom: 12px;
}
.insight-row {
  display: grid;
  grid-template-columns: 1fr 1fr 1fr;
  gap: 12px;
  margin-bottom: 10px;
}
.insight-stat { text-align: center; }
.stat-val {
  font-size: 20px;
  font-weight: 900;
  color: #fff;
  letter-spacing: -.02em;
}
.stat-lbl { font-size: 10px; color: #bbb; margin-top: 2px; }
.insight-note { font-size: 10px; color: #888; text-align: center; }

.section-label {
  font-size: 11px;
  font-weight: 700;
  color: #aaa;
  letter-spacing: .08em;
  text-transform: uppercase;
  margin-bottom: 12px;
}
.empty-state {
  background: #111;
  border: 1px solid #1e1e1e;
  border-radius: 14px;
  padding: 30px 20px;
  text-align: center;
  margin-bottom: 24px;
}
.empty-icon { font-size: 32px; margin-bottom: 10px; }
.empty-title { font-size: 15px; font-weight: 700; color: #fff; margin-bottom: 6px; }
.empty-sub { font-size: 12px; color: #aaa; }

.group-card {
  background: #111;
  border: 1px solid #1e1e1e;
  border-radius: 14px;
  padding: 16px;
  margin-bottom: 12px;
}
.group-top {
  display: flex;
  align-items: center;
  justify-content: space-between;
  margin-bottom: 8px;
}
.group-name { font-size: 15px; font-weight: 700; color: #fff; }
.group-status {
  font-size: 10px;
  font-weight: 700;
  padding: 3px 10px;
  border-radius: 20px;
  background: rgba(0,245,212,.1);
  color: #00f5d4;
}
.group-meta {
  display: flex;
  gap: 12px;
  font-size: 11px;
  color: #bbb;
  margin-bottom: 12px;
}
.btn-action {
  background: transparent;
  border: 1px solid #00f5d4;
  color: #00f5d4;
  border-radius: 8px;
  padding: 8px 16px;
  font-size: 12px;
  font-weight: 700;
  cursor: pointer;
  transition: background .2s;
}
.btn-action:hover { background: rgba(0,245,212,.08); }

.btn-sell {
  width: 100%;
  background: #00f5d4;
  color: #0a0a0a;
  border: none;
  border-radius: 10px;
  padding: 14px;
  font-size: 14px;
  font-weight: 900;
  cursor: pointer;
  margin-top: 24px;
}
.btn-outline-full {
  width: 100%;
  background: transparent;
  border: 1px solid #1e1e1e;
  color: #ccc;
  border-radius: 10px;
  padding: 12px;
  font-size: 13px;
  font-weight: 700;
  cursor: pointer;
  margin-top: 10px;
}
.btn-outline-full:hover { border-color: #00f5d4; color: #00f5d4; }

.stats-grid {
  display: grid;
  grid-template-columns: 1fr 1fr 1fr;
  gap: 10px;
  margin-top: 24px;
}
.stat-card {
  background: #111;
  border: 1px solid #1e1e1e;
  border-radius: 12px;
  padding: 14px 10px;
  text-align: center;
}
.stat-num {
  font-size: 18px;
  font-weight: 900;
  color: #fff;
  letter-spacing: -.02em;
}
.stat-lbl { font-size: 10px; color: #aaa; margin-top: 3px; }
</style>
