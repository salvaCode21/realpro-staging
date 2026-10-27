<template>
  <AppLayout>
    <div class="screen">
      <div class="admin-hdr">
        <div class="back" @click="router.visit('/admin')">← Admin</div>
        <div class="admin-title">Users</div>
        <div class="count-badge">{{ users.length }}</div>
      </div>

      <div class="admin-nav">
        <button class="nav-btn" @click="router.visit('/admin')">Groups</button>
        <button class="nav-btn active">Users</button>
        <button class="nav-btn" @click="router.visit('/admin/property-links')">Properties</button>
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

      <input v-model="search" class="search-input" placeholder="Search by name or phone..." />

      <div class="users-list">
        <div v-for="u in filteredUsers" :key="u.id" class="user-card">
          <div class="uc-top">
            <div class="uc-name">{{ u.name }}</div>
            <div v-if="u.is_admin" class="admin-tag">ADMIN</div>
          </div>
          <div class="uc-meta">
            <span>{{ u.phone }}</span>
            <span>{{ u.city }}</span>
            <span>{{ u.group_count }} groups</span>
            <span>{{ u.xp }} XP</span>
          </div>
          <div class="uc-date">Joined {{ formatDate(u.created_at) }}</div>
        </div>
        <div v-if="!filteredUsers.length" class="empty-state">No users found.</div>
      </div>
    </div>
  </AppLayout>
</template>

<script setup>
import { ref, computed } from 'vue'
import { router } from '@inertiajs/vue3'
import AppLayout from '@/Layouts/AppLayout.vue'

const props = defineProps({ users: Array })
const search = ref('')
const filteredUsers = computed(() => {
  if (!search.value) return props.users
  const s = search.value.toLowerCase()
  return props.users.filter(u => u.name?.toLowerCase().includes(s) || u.phone?.includes(s))
})
function formatDate(d) { return new Date(d).toLocaleDateString('en-IN',{day:'numeric',month:'short',year:'numeric'}) }
</script>

<style scoped>
.screen { min-height:calc(100vh - 60px); padding:16px 20px 80px; }
.admin-hdr { display:flex; align-items:center; gap:10px; margin-bottom:16px; }
.back { font-size:12px; color:#aaa; cursor:pointer; }
.back:hover { color:#00f5d4; }
.admin-title { font-size:20px; font-weight:900; color:#fff; flex:1; }
.count-badge { font-size:11px; font-weight:700; color:#00f5d4; background:rgba(0,245,212,.1); padding:3px 10px; border-radius:20px; }
.admin-nav { display:flex; gap:6px; margin-bottom:16px; overflow-x:auto; scrollbar-width:none; }
.admin-nav::-webkit-scrollbar { display:none; }
.nav-btn { flex-shrink:0; background:#111; border:1px solid #1e1e1e; color:#aaa; border-radius:8px; padding:7px 12px; font-size:11px; font-weight:700; cursor:pointer; }
.nav-btn.active { background:rgba(0,245,212,.1); border-color:#00f5d4; color:#00f5d4; }
.search-input { width:100%; background:#111; border:1px solid #1e1e1e; color:#fff; border-radius:8px; padding:10px 12px; font-size:12px; margin-bottom:16px; outline:none; box-sizing:border-box; }
.search-input:focus { border-color:#00f5d4; }
.users-list { display:flex; flex-direction:column; gap:8px; }
.user-card { background:#111; border:1px solid #1e1e1e; border-radius:10px; padding:12px 14px; }
.uc-top { display:flex; align-items:center; gap:8px; margin-bottom:6px; }
.uc-name { font-size:14px; font-weight:700; color:#fff; flex:1; }
.admin-tag { font-size:9px; font-weight:700; color:#00f5d4; background:rgba(0,245,212,.1); padding:2px 7px; border-radius:4px; }
.uc-meta { display:flex; gap:12px; font-size:11px; color:#aaa; margin-bottom:4px; flex-wrap:wrap; }
.uc-date { font-size:10px; color:#666; }
.empty-state { text-align:center; padding:40px; font-size:13px; color:#555; background:#111; border:1px solid #1e1e1e; border-radius:12px; }
</style>
