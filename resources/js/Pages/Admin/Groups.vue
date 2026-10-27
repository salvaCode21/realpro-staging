<template>
  <AppLayout>
    <div class="screen">
      <div class="glow1"></div>

      <!-- Header -->
      <div class="admin-hdr">
        <div class="admin-title">Admin <em>Panel</em></div>
        <div class="admin-badge">ADMIN</div>
      </div>

      <!-- Nav -->
      <div class="admin-nav">
        <button class="nav-btn active">Groups</button>
        <button class="nav-btn" @click="router.visit('/admin/users')">Users</button>
        <button class="nav-btn" @click="router.visit('/admin/property-links')">Properties</button>
        <button class="nav-btn" @click="router.visit('/admin/property-listings')">Listings</button>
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

      <!-- Stats -->
      <div class="stats-grid">
        <div class="stat-card">
          <div class="stat-val">{{ stats.total_groups }}</div>
          <div class="stat-lbl">Total Groups</div>
        </div>
        <div class="stat-card">
          <div class="stat-val">{{ stats.active_groups }}</div>
          <div class="stat-lbl">Active</div>
        </div>
        <div class="stat-card">
          <div class="stat-val">{{ stats.total_users }}</div>
          <div class="stat-lbl">Users</div>
        </div>
        <div class="stat-card">
          <div class="stat-val">{{ stats.total_votes }}</div>
          <div class="stat-lbl">Votes Cast</div>
        </div>
      </div>

      <!-- Create button -->
      <button class="btn-create" @click="router.visit('/admin/groups/create')">
        + Create New Group
      </button>

      <!-- Groups list -->
      <div class="section-label">ALL GROUPS</div>
      <div class="groups-list">
        <div v-for="group in groups" :key="group.id"
          class="group-card"
          @click="router.visit('/admin/groups/' + group.id)">
          <div class="gc-top">
            <div class="gc-name">{{ group.name }}</div>
            <div :class="['gc-status', group.status]">{{ group.status.replace('_',' ') }}</div>
          </div>
          <div class="gc-meta">
            <span>{{ group.member_count }} members</span>
            <span>{{ group.voted_count }}/{{ group.member_count }} voted</span>
            <span v-if="group.property_cost > 0">₹{{ formatINR(group.property_cost) }}</span>
          </div>
          <div v-if="group.property_link" class="gc-property">
            {{ group.property_link.portal_name }} — {{ group.property_link.property_title }}
          </div>
          <div class="gc-footer">
            <span class="gc-date">{{ formatDate(group.created_at) }}</span>
            <span v-if="!group.permitted" class="gc-permit-badge">Needs permit</span>
            <span class="gc-arrow">→</span>
          </div>
        </div>

        <div v-if="groups.length === 0" class="empty-state">
          No groups yet. Create one to get started.
        </div>
      </div>

    </div>
  </AppLayout>
</template>

<script setup>
import { router } from '@inertiajs/vue3'
import AppLayout from '@/Layouts/AppLayout.vue'

defineProps({
  groups: Array,
  stats: Object,
})

function formatINR(amount) {
  return new Intl.NumberFormat('en-IN', { maximumFractionDigits: 0 }).format(amount)
}

function formatDate(date) {
  return new Date(date).toLocaleDateString('en-IN', { day: 'numeric', month: 'short', year: 'numeric' })
}
</script>

<style scoped>
.screen {
  min-height: calc(100vh - 60px);
  padding: 16px 20px 80px;
  position: relative;
}
.glow1 {
  position: absolute;
  width: 300px; height: 300px;
  border-radius: 50%;
  background: radial-gradient(circle, rgba(0,245,212,.06), transparent 70%);
  top: -80px; right: -80px;
  pointer-events: none;
}
.admin-hdr {
  display: flex;
  align-items: center;
  justify-content: space-between;
  margin-bottom: 16px;
}
.admin-title {
  font-size: 22px;
  font-weight: 900;
  color: #fff;
  letter-spacing: -.02em;
}
.admin-title em { font-style: normal; color: #00f5d4; }
.admin-badge {
  font-size: 10px;
  font-weight: 700;
  color: #00f5d4;
  background: rgba(0,245,212,.1);
  padding: 4px 10px;
  border-radius: 20px;
  border: 1px solid rgba(0,245,212,.2);
}

.admin-nav {
  display: flex;
  gap: 8px;
  margin-bottom: 20px;
}
.nav-btn {
  flex: 1;
  background: #111;
  border: 1px solid #1e1e1e;
  color: #aaa;
  border-radius: 8px;
  padding: 8px;
  font-size: 12px;
  font-weight: 700;
  cursor: pointer;
}
.nav-btn.active {
  background: rgba(0,245,212,.1);
  border-color: #00f5d4;
  color: #00f5d4;
}

.stats-grid {
  display: grid;
  grid-template-columns: repeat(4, 1fr);
  gap: 8px;
  margin-bottom: 16px;
}
.stat-card {
  background: #111;
  border: 1px solid #1e1e1e;
  border-radius: 10px;
  padding: 12px 8px;
  text-align: center;
}
.stat-val {
  font-size: 22px;
  font-weight: 900;
  color: #00f5d4;
  letter-spacing: -.02em;
}
.stat-lbl {
  font-size: 9px;
  color: #aaa;
  margin-top: 2px;
}

.btn-create {
  width: 100%;
  background: #00f5d4;
  color: #0a0a0a;
  border: none;
  border-radius: 10px;
  padding: 12px;
  font-size: 13px;
  font-weight: 900;
  cursor: pointer;
  margin-bottom: 20px;
}

.section-label {
  font-size: 9px;
  font-weight: 700;
  color: #888;
  letter-spacing: .1em;
  margin-bottom: 10px;
}

.groups-list { display: flex; flex-direction: column; gap: 10px; }

.group-card {
  background: #111;
  border: 1px solid #1e1e1e;
  border-radius: 12px;
  padding: 14px;
  cursor: pointer;
  transition: border-color .2s;
}
.group-card:hover { border-color: #333; }

.gc-top {
  display: flex;
  align-items: center;
  justify-content: space-between;
  margin-bottom: 8px;
}
.gc-name {
  font-size: 14px;
  font-weight: 700;
  color: #fff;
}
.gc-status {
  font-size: 10px;
  font-weight: 700;
  padding: 2px 8px;
  border-radius: 10px;
  background: rgba(0,245,212,.1);
  color: #00f5d4;
  text-transform: capitalize;
}
.gc-status.forming { background: rgba(245,158,11,.1); color: #f59e0b; }
.gc-status.complete { background: rgba(0,245,212,.2); color: #00f5d4; }

.gc-meta {
  display: flex;
  gap: 12px;
  font-size: 11px;
  color: #aaa;
  margin-bottom: 6px;
}
.gc-property {
  font-size: 11px;
  color: #888;
  margin-bottom: 8px;
  font-style: italic;
}
.gc-footer {
  display: flex;
  align-items: center;
  gap: 8px;
}
.gc-date { font-size: 10px; color: #666; flex: 1; }
.gc-permit-badge {
  font-size: 9px;
  font-weight: 700;
  color: #f59e0b;
  background: rgba(245,158,11,.1);
  padding: 2px 6px;
  border-radius: 4px;
}
.gc-arrow { font-size: 14px; color: #444; }

.empty-state {
  text-align: center;
  padding: 40px 20px;
  font-size: 13px;
  color: #555;
  background: #111;
  border: 1px solid #1e1e1e;
  border-radius: 12px;
}
</style>
