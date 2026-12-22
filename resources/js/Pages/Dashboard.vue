<template>
  <AppLayout>
    <div class="screen">
      <div class="glow1"></div>

      <div class="inner">
        <!-- 28 Oct 2026: a "Submitted Successfully" flash now lands here after any Step 3
             submission (Sell/Lease/Restructure) -- this banner is the generic flash display
             this page never had, same pattern Stage1/2/3's own flash banner already uses. -->
        <div v-if="$page.props.flash?.status" class="flash-banner">{{ $page.props.flash.status }}</div>

        <header class="dash-head">
          <div class="dh-greet">
            <h1 class="dh-title"><span class="dh-name">{{ header.first_name }}</span> — you're here to create value</h1>
            <div v-if="header.roles.length" class="dh-roles">
              <span v-for="r in header.roles" :key="r" class="dh-role">
                <i :class="['bi', roleIcon(r)]"></i>{{ r }}
              </span>
            </div>
          </div>
          <div class="dh-stats">
            <div class="dh-stat">
              <div class="dh-num">{{ header.interest_properties }}</div>
              <div class="dh-lbl">{{ header.interest_properties === 1 ? 'Property' : 'Properties' }} with share interest</div>
            </div>
            <div class="dh-sep"></div>
            <div class="dh-stat">
              <div class="dh-num">{{ inr(header.committed_inr) }}</div>
              <div class="dh-lbl">Value committed in shares <span class="dh-note">at listed price</span></div>
            </div>
          </div>
        </header>

        <!-- 22 Dec 2026 -- Reminders: one tab per property with a share interest, the
             consensus-stage boxes (DB/KR1/KR2/BATNA/MAQ/MH/MI) and the KR vote table. -->
        <ConsensusTracker :tabs="tracker" />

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

        <!-- Found 19 Oct 2026, same check applied to a different user type: a Legal/Broker/
             Finance provider registrant had no way to see their own approval status on the
             page they actually land on after login -- only by navigating to their own profile
             page directly. -->
        <div v-for="p in providerStatus" :key="p.type" class="provider-status-card">
          <span>Your {{ { legal: 'Legal Service Provider', broker: 'Broker / Agent', finance: 'Finance Agent' }[p.type] || p.type }} registration</span>
          <span :class="['provider-status-badge', p.status]">{{ p.status }}</span>
        </div>

        <!-- Admin Panel entry point -- found 19 Oct 2026 during live production testing: an
             admin logging in landed on this exact dashboard with zero indication they were an
             admin and zero link to /admin/... anywhere in the app. Surfaced here with live
             pending-action counts so admin never has to guess which admin URL does what. -->
        <div v-if="adminPanel" class="admin-card">
          <div class="admin-card-label">ADMIN PANEL</div>
          <div class="admin-row" @click="router.visit('/admin/property-interests')">
            <span>Pending property interests</span>
            <span :class="['admin-count', { active: adminPanel.pending_interests > 0 }]">{{ adminPanel.pending_interests }}</span>
          </div>
          <div class="admin-row" @click="router.visit('/admin/groups')">
            <span>Groups needing permit</span>
            <span :class="['admin-count', { active: adminPanel.groups_needing_permit > 0 }]">{{ adminPanel.groups_needing_permit }}</span>
          </div>
          <div class="admin-row" @click="router.visit('/admin/property-listings')">
            <span>Listings awaiting review</span>
            <span :class="['admin-count', { active: adminPanel.pending_listings > 0 }]">{{ adminPanel.pending_listings }}</span>
          </div>
          <div class="admin-row" @click="router.visit('/admin/visit-requests')">
            <span>Visit requests pending</span>
            <span :class="['admin-count', { active: adminPanel.pending_visit_requests > 0 }]">{{ adminPanel.pending_visit_requests }}</span>
          </div>
          <div class="admin-row" @click="router.visit('/admin/resource-providers/legal')">
            <span>Provider registrations pending</span>
            <span :class="['admin-count', { active: adminPanel.pending_providers > 0 }]">{{ adminPanel.pending_providers }}</span>
          </div>
          <div class="admin-row" @click="router.visit('/admin/accord-documents')">
            <span>Accord docs awaiting generation</span>
            <span :class="['admin-count', { active: adminPanel.pending_accord_docs > 0 }]">{{ adminPanel.pending_accord_docs }}</span>
          </div>
          <div class="admin-row" @click="router.visit('/admin/question-proposals')">
            <span>Question proposals awaiting decision</span>
            <span :class="['admin-count', { active: adminPanel.pending_proposals > 0 }]">{{ adminPanel.pending_proposals }}</span>
          </div>
          <div class="admin-row" @click="router.visit('/admin/exit-relistings')">
            <span>Exit relisting requests pending</span>
            <span :class="['admin-count', { active: adminPanel.pending_exit_relistings > 0 }]">{{ adminPanel.pending_exit_relistings }}</span>
          </div>
          <button class="btn-admin-open" @click="router.visit('/admin')">Open Admin Panel →</button>
        </div>

        <!-- Your Properties -- rebuilt 19 Oct 2026, owner's own correction: the original
             "Your Actions" list and this "Your Groups" list showed the same properties twice --
             once as an action row, once as a group card with a generic "Continue Quest ->"
             button that said nothing. One card per property now: its real next action is
             shown directly on the card (not a generic button), with any second, independent
             actionable for that same property (e.g. an accord signature) as a smaller
             secondary line on the same card, never a duplicate card. -->
        <div class="section-label">Your Properties</div>

        <div v-if="cards.length === 0" class="empty-state">
          <div class="empty-icon"><i class="bi bi-buildings"></i></div>
          <div class="empty-title">No active properties yet</div>
          <div class="empty-sub">Admin will invite you to a group once your KYC is verified</div>
        </div>

        <div class="prop-grid">
        <div v-for="(c, i) in cards" :key="i" class="prop-card">
          <div class="prop-top">
            <div>
              <div class="prop-ref" v-if="c.property_ref">{{ c.property_ref }}</div>
              <div class="prop-name">{{ c.group_name || c.property_label }}</div>
            </div>
            <div class="prop-status">{{ c.status_label }}</div>
          </div>
          <div class="prop-meta" v-if="c.member_label || c.stake_pct">
            <span v-if="c.member_label">{{ c.member_label }}</span>
            <span v-if="c.stake_pct">{{ c.stake_pct }}% stake</span>
            <span v-if="c.group_name && c.property_label">{{ c.property_label }}</span>
          </div>

          <button v-if="c.has_cta" class="btn-action" @click="router.visit(c.url)">
            {{ c.action_title }}
          </button>
          <div v-else class="prop-waiting">{{ c.action_title }}</div>

          <button v-for="(extra, j) in c.extra_actions" :key="j"
            class="btn-action-secondary" @click="router.visit(extra.url)">
            {{ extra.title }}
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
            <div class="stat-num">{{ cards.length }}</div>
            <div class="stat-lbl">Properties</div>
          </div>
          <div class="stat-card">
            <div class="stat-num">{{ userLevel }}</div>
            <div class="stat-lbl">Level</div>
          </div>
        </div>

        <!-- Found 19 Oct 2026, owner's own instruction: these were immaterial for most users
             here -- removed. Sell/Finance-Agent both stay reachable (Sell via the site
             footer's "Sell Properties" link; Finance Agents via the footer's "Valuation" link
             into the directory, which now carries its own "Register as a Finance Agent"
             button -- see ResourceProviders/Directory.vue), so neither goes unreachable, same
             discipline as every entry point built this session. -->
      </div>
    </div>
  </AppLayout>
</template>

<script setup>
import { computed } from 'vue'
import { router, usePage } from '@inertiajs/vue3'
import AppLayout from '@/Layouts/AppLayout.vue'
import ConsensusTracker from '@/Components/ConsensusTracker.vue'

const props = defineProps({
  header: { type: Object, default: () => ({ first_name: '', roles: [], interest_properties: 0, committed_inr: 0 }) },
  tracker: { type: Array, default: () => [] },
  cards: Array,
  mlPrediction: Object,
  xp: Number,
  adminPanel: Object,
  providerStatus: Array,
})

const page = usePage()

// Indian-style short rupee figure: ₹4.25 Cr, ₹12.5 L, ₹85,000
function inr(v) {
  const n = Number(v) || 0
  const trim = (x) => x.toFixed(2).replace(/\.?0+$/, '')
  if (n >= 1e7) return `₹${trim(n / 1e7)} Cr`
  if (n >= 1e5) return `₹${trim(n / 1e5)} L`
  return '₹' + Math.round(n).toLocaleString('en-IN')
}

function roleIcon(r) {
  if (r === 'Admin') return 'bi-shield-lock'
  if (r === 'Seller') return 'bi-house-up'
  if (r === 'Buyer') return 'bi-house-heart'
  return 'bi-briefcase'
}

const userLevel = computed(() => {
  if (props.xp >= 500) return 'Co-Owner'
  if (props.xp >= 300) return 'Strategist'
  if (props.xp >= 100) return 'Investor'
  return 'Newcomer'
})
</script>

<style scoped>
.screen {
  padding: 30px 20px 0;
  position: relative;
  overflow: hidden;
}
.glow1 {
  position: absolute;
  width: 400px; height: 400px;
  border-radius: 50%;
  background: radial-gradient(circle, rgba(15,118,110,0.07), transparent 70%);
  top: -100px; right: -100px;
  pointer-events: none;
}
.inner {
  max-width: 1100px;
  margin: 0 auto;
  position: relative;
}
.prop-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(320px, 1fr)); gap: 16px; align-items: start; }
.prop-grid .prop-card { margin-bottom: 0; }
.flash-banner { background: rgba(15,118,110,0.1); border: 1px solid rgba(15,118,110,0.35); color: var(--primary-text); font-size: 14px; font-weight: 700; padding: 12px 16px; border-radius: 10px; margin-bottom: 18px; }
.dash-head {
  display: flex; align-items: center; justify-content: space-between; gap: 20px 32px; flex-wrap: wrap;
  background: var(--surface);
  border: 1px solid var(--border);
  border-left: 4px solid var(--primary);
  border-radius: 14px;
  padding: 20px 24px;
  margin-bottom: 24px;
  box-shadow: 0 6px 20px -14px rgba(15,23,42,.35);
}
.dh-greet { min-width: 0; flex: 1 1 340px; }
.dh-title { font-size: 24px; font-weight: 700; color: var(--text); letter-spacing: -.02em; line-height: 1.2; margin: 0; }
.dh-name { color: var(--primary-text); }
.dh-roles { display: flex; flex-wrap: wrap; gap: 8px; margin-top: 10px; }
.dh-role {
  display: inline-flex; align-items: center; gap: 6px;
  font-size: 12px; font-weight: 700; letter-spacing: .02em;
  padding: 4px 11px; border-radius: 999px;
  background: rgba(15,118,110,0.1); color: var(--primary-text);
  border: 1px solid rgba(15,118,110,0.25);
}
.dh-stats { display: flex; align-items: center; gap: 22px; flex: 0 1 auto; }
.dh-stat { min-width: 120px; }
.dh-num { font-size: 26px; font-weight: 700; color: var(--text); letter-spacing: -.02em; line-height: 1.1; white-space: nowrap; }
.dh-lbl { font-size: 12px; color: var(--text-2); margin-top: 4px; max-width: 180px; }
.dh-note { display: block; color: var(--muted); }
.dh-sep { width: 1px; align-self: stretch; background: var(--border); }
@media (max-width: 560px) {
  .dash-head { padding: 16px; }
  .dh-title { font-size: 20px; }
  .dh-stats { width: 100%; gap: 14px; }
  .dh-stat { flex: 1; min-width: 0; }
  .dh-num { font-size: 22px; }
}

.insight-card {
  background: var(--surface-2);
  border: 1px solid rgba(15,118,110,0.35);
  border-radius: 14px;
  padding: 16px;
  margin-bottom: 24px;
}
.insight-label {
  font-size: 12px;
  font-weight: 700;
  color: var(--primary-text);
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
  font-weight: 700;
  color: var(--text);
  letter-spacing: -.02em;
}
.stat-lbl { font-size: 12px; color: var(--text-2); margin-top: 2px; }
.insight-note { font-size: 12px; color: var(--muted); text-align: center; }

.admin-card {
  background: var(--surface);
  border: 1px solid rgba(180,83,9,0.35);
  border-radius: 14px;
  padding: 16px;
  margin-bottom: 24px;
}
.admin-card-label {
  font-size: 12px;
  font-weight: 700;
  color: var(--warning);
  letter-spacing: .1em;
  text-transform: uppercase;
  margin-bottom: 10px;
}
.admin-row {
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: 8px 0;
  font-size: 13px;
  color: var(--text);
  border-bottom: 1px solid var(--border);
  cursor: pointer;
}
.admin-row:last-of-type { border-bottom: none; }
.admin-row:hover { color: var(--text); }
.admin-count {
  font-size: 13px;
  font-weight: 700;
  color: var(--subtle);
  background: rgba(15,23,42,0.05);
  border-radius: 10px;
  padding: 2px 9px;
  min-width: 20px;
  text-align: center;
}
.admin-count.active { color: var(--warning); background: rgba(180,83,9,0.12); }
.btn-admin-open {
  width: 100%;
  background: transparent;
  border: 1px solid var(--warning);
  color: var(--warning);
  border-radius: 8px;
  padding: 10px;
  font-size: 13px;
  font-weight: 700;
  cursor: pointer;
  margin-top: 10px;
}
.btn-admin-open:hover { background: rgba(180,83,9,0.08); }

.provider-status-card {
  display: flex;
  justify-content: space-between;
  align-items: center;
  background: var(--surface);
  border: 1px solid var(--border);
  border-radius: 12px;
  padding: 12px 16px;
  margin-bottom: 10px;
  font-size: 14px;
  color: var(--text-2);
}
.provider-status-badge {
  font-size: 12px;
  font-weight: 700;
  padding: 3px 10px;
  border-radius: 10px;
  text-transform: capitalize;
}
.provider-status-badge.pending { background: rgba(180,83,9,0.12); color: var(--warning); }
.provider-status-badge.approved { background: rgba(15,118,110,0.1); color: var(--primary-text); }
.provider-status-badge.rejected { background: rgba(185,28,28,0.1); color: var(--danger); }

.section-label {
  font-size: 13px;
  font-weight: 700;
  color: var(--text-2);
  letter-spacing: .08em;
  text-transform: uppercase;
  margin-bottom: 12px;
}
.empty-state {
  background: var(--surface);
  border: 1px solid var(--border);
  border-radius: 14px;
  padding: 30px 20px;
  text-align: center;
  margin-bottom: 24px;
}
.empty-icon { font-size: 32px; margin-bottom: 10px; }
.empty-title { font-size: 15px; font-weight: 700; color: var(--text); margin-bottom: 6px; }
.empty-sub { font-size: 13px; color: var(--text-2); }

.prop-card {
  background: var(--surface);
  border: 1px solid var(--border);
  border-radius: 14px;
  padding: 16px;
  margin-bottom: 12px;
}
.prop-top {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 10px;
  margin-bottom: 8px;
}
.prop-ref { font-size: 12px; color: var(--subtle); font-family: monospace; margin-bottom: 2px; }
.prop-name { font-size: 15px; font-weight: 700; color: var(--text); }
.prop-status {
  font-size: 12px;
  font-weight: 700;
  padding: 3px 10px;
  border-radius: 20px;
  background: rgba(15,118,110,0.1);
  color: var(--primary-text);
  white-space: nowrap;
  flex-shrink: 0;
}
.prop-meta {
  display: flex;
  gap: 12px;
  flex-wrap: wrap;
  font-size: 13px;
  color: var(--text-2);
  margin-bottom: 12px;
}
.btn-action {
  width: 100%;
  background: transparent;
  border: 1px solid var(--primary);
  color: var(--primary-text);
  border-radius: 8px;
  padding: 10px 16px;
  font-size: 13px;
  font-weight: 700;
  cursor: pointer;
  transition: background .2s;
}
.btn-action:hover { background: rgba(15,118,110,0.08); }
.btn-action-secondary {
  width: 100%;
  background: transparent;
  border: 1px solid var(--border);
  color: var(--muted);
  border-radius: 8px;
  padding: 8px 16px;
  font-size: 13px;
  font-weight: 700;
  cursor: pointer;
  margin-top: 8px;
}
.btn-action-secondary:hover { border-color: rgba(15,118,110,0.35); color: var(--primary-text); }
.prop-waiting {
  font-size: 13px;
  color: var(--subtle);
  text-align: center;
  padding: 10px;
  background: var(--bg);
  border-radius: 8px;
  border: 1px solid var(--border);
}

.stats-grid {
  display: grid;
  grid-template-columns: 1fr 1fr 1fr;
  gap: 10px;
  margin-top: 24px;
}
.stat-card {
  background: var(--surface);
  border: 1px solid var(--border);
  border-radius: 12px;
  padding: 14px 10px;
  text-align: center;
}
.stat-num {
  font-size: 18px;
  font-weight: 700;
  color: var(--text);
  letter-spacing: -.02em;
}
.stat-lbl { font-size: 12px; color: var(--text-2); margin-top: 3px; }
</style>
