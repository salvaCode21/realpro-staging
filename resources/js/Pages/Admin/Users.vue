<template>
  <AppLayout>
    <div class="screen">
      <div class="admin-hdr">
        <div class="back" @click="router.visit('/admin')">← Admin</div>
        <div class="admin-title">Users</div>
        <div class="count-badge">{{ users.length }}</div>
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
.back { font-size:13px; color:var(--text-2); cursor:pointer; }
.back:hover { color:var(--primary-text); }
.admin-title { font-size:20px; font-weight: 700; color:var(--text); flex:1; }
.count-badge { font-size:13px; font-weight:700; color:var(--primary-text); background:rgba(15,118,110,0.1); padding:3px 10px; border-radius:20px; }
.admin-nav { display:flex; gap:6px; margin-bottom:16px; overflow-x:auto; scrollbar-width:none; }
.admin-nav::-webkit-scrollbar { display:none; }
.nav-btn { flex-shrink:0; background:var(--surface); border:1px solid var(--border); color:var(--text-2); border-radius:8px; padding:7px 12px; font-size:13px; font-weight:700; cursor:pointer; }
.nav-btn.active { background:rgba(15,118,110,0.1); border-color:var(--primary); color:var(--primary-text); }
.search-input { width:100%; background:var(--surface); border:1px solid var(--border); color:var(--text); border-radius:8px; padding:10px 12px; font-size:13px; margin-bottom:16px; outline:none; box-sizing:border-box; }
.search-input:focus { border-color:var(--primary); }
.users-list { display:flex; flex-direction:column; gap:8px; }
.user-card { background:var(--surface); border:1px solid var(--border); border-radius:10px; padding:12px 14px; }
.uc-top { display:flex; align-items:center; gap:8px; margin-bottom:6px; }
.uc-name { font-size:15px; font-weight:700; color:var(--text); flex:1; }
.admin-tag { font-size:12px; font-weight:700; color:var(--primary-text); background:rgba(15,118,110,0.1); padding:2px 7px; border-radius:4px; }
.uc-meta { display:flex; gap:12px; font-size:13px; color:var(--text-2); margin-bottom:4px; flex-wrap:wrap; }
.uc-date { font-size:12px; color:var(--subtle); }
.empty-state { text-align:center; padding:40px; font-size:14px; color:var(--subtle); background:var(--surface); border:1px solid var(--border); border-radius:12px; }
</style>
