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
  background: radial-gradient(circle, rgba(15,118,110,0.06), transparent 70%);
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
  font-weight: 700;
  color: var(--text);
  letter-spacing: -.02em;
}
.admin-title em { font-style: normal; color: var(--primary-text); }
.admin-badge {
  font-size: 12px;
  font-weight: 700;
  color: var(--primary-text);
  background: rgba(15,118,110,0.1);
  padding: 4px 10px;
  border-radius: 20px;
  border: 1px solid rgba(15,118,110,0.35);
}

.admin-nav {
  display: flex;
  gap: 8px;
  margin-bottom: 20px;
}
.nav-btn {
  flex: 1;
  background: var(--surface);
  border: 1px solid var(--border);
  color: var(--text-2);
  border-radius: 8px;
  padding: 8px;
  font-size: 13px;
  font-weight: 700;
  cursor: pointer;
}
.nav-btn.active {
  background: rgba(15,118,110,0.1);
  border-color: var(--primary);
  color: var(--primary-text);
}

.stats-grid {
  display: grid;
  grid-template-columns: repeat(4, 1fr);
  gap: 8px;
  margin-bottom: 16px;
}
.stat-card {
  background: var(--surface);
  border: 1px solid var(--border);
  border-radius: 10px;
  padding: 12px 8px;
  text-align: center;
}
.stat-val {
  font-size: 22px;
  font-weight: 700;
  color: var(--primary-text);
  letter-spacing: -.02em;
}
.stat-lbl {
  font-size: 12px;
  color: var(--text-2);
  margin-top: 2px;
}

.btn-create {
  width: 100%;
  background: var(--primary);
  color: #fff;
  border: none;
  border-radius: 10px;
  padding: 12px;
  font-size: 14px;
  font-weight: 700;
  cursor: pointer;
  margin-bottom: 20px;
}

.section-label {
  font-size: 12px;
  font-weight: 700;
  color: var(--muted);
  letter-spacing: .1em;
  margin-bottom: 10px;
}

.groups-list { display: flex; flex-direction: column; gap: 10px; }

.group-card {
  background: var(--surface);
  border: 1px solid var(--border);
  border-radius: 12px;
  padding: 14px;
  cursor: pointer;
  transition: border-color .2s;
}
.group-card:hover { border-color: var(--border); }

.gc-top {
  display: flex;
  align-items: center;
  justify-content: space-between;
  margin-bottom: 8px;
}
.gc-name {
  font-size: 15px;
  font-weight: 700;
  color: var(--text);
}
.gc-status {
  font-size: 12px;
  font-weight: 700;
  padding: 2px 8px;
  border-radius: 10px;
  background: rgba(15,118,110,0.1);
  color: var(--primary-text);
  text-transform: capitalize;
}
.gc-status.forming { background: rgba(180,83,9,0.1); color: var(--warning); }
.gc-status.complete { background: rgba(15,118,110,0.2); color: var(--primary-text); }

.gc-meta {
  display: flex;
  gap: 12px;
  font-size: 13px;
  color: var(--text-2);
  margin-bottom: 6px;
}
.gc-property {
  font-size: 13px;
  color: var(--muted);
  margin-bottom: 8px;
  font-style: italic;
}
.gc-footer {
  display: flex;
  align-items: center;
  gap: 8px;
}
.gc-date { font-size: 12px; color: var(--subtle); flex: 1; }
.gc-permit-badge {
  font-size: 12px;
  font-weight: 700;
  color: var(--warning);
  background: rgba(180,83,9,0.1);
  padding: 2px 6px;
  border-radius: 4px;
}
.gc-arrow { font-size: 15px; color: var(--subtle); }

.empty-state {
  text-align: center;
  padding: 40px 20px;
  font-size: 14px;
  color: var(--subtle);
  background: var(--surface);
  border: 1px solid var(--border);
  border-radius: 12px;
}
</style>
