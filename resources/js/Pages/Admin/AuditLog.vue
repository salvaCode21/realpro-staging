<template>
  <AppLayout>
    <div class="al">
      <div class="ui-page-header">
        <div>
          <div class="ui-page-title">Audit log</div>
          <div class="ui-page-subtitle">Admin logins and changes to admin users and roles</div>
        </div>
        <select v-model="filter" class="ui-form-control sel" @change="apply">
          <option value="">All activity</option>
          <option value="admin.login">Logins</option>
          <option value="staff.">Admin users &amp; emails</option>
          <option value="role.">Role changes</option>
        </select>
      </div>

      <div class="ui-card list">
        <div v-for="l in logs.data" :key="l.id" class="row">
          <span :class="['ui-badge', badge(l.action)]">{{ label(l.action) }}</span>
          <div class="main">
            <div class="what">{{ describe(l) }}</div>
            <div class="meta">{{ l.actor || (l.action.startsWith('admin.login') ? 'Unknown' : 'System') }} · {{ fmt(l.created_at) }}<template v-if="l.ip"> · {{ l.ip }}</template></div>
          </div>
        </div>
        <div v-if="!logs.data.length" class="ui-empty-state">Nothing recorded yet.</div>
      </div>

      <div v-if="logs.last_page > 1" class="pager">
        <Link v-if="logs.prev_page_url" :href="logs.prev_page_url" class="ui-btn ui-btn-outline ui-btn-sm" preserve-scroll>← Newer</Link>
        <span>Page {{ logs.current_page }} of {{ logs.last_page }}</span>
        <Link v-if="logs.next_page_url" :href="logs.next_page_url" class="ui-btn ui-btn-outline ui-btn-sm" preserve-scroll>Older →</Link>
      </div>
    </div>
  </AppLayout>
</template>

<script setup>
import { ref } from 'vue'
import { Link, router } from '@inertiajs/vue3'
import AppLayout from '@/Layouts/AppLayout.vue'

const props = defineProps({ logs: Object, filter: String })
const filter = ref(props.filter || '')
const apply = () => router.get('/admin/audit-log', filter.value ? { action: filter.value } : {}, { preserveScroll: true })

const LABELS = {
  'admin.login': 'Login', 'admin.login_failed': 'Failed login', 'admin.login_blocked': 'Blocked login',
  'staff.created': 'Admin added', 'staff.updated': 'Admin changed', 'staff.credentials_set': 'ID set',
  'staff.email_sent': 'Email sent', 'staff.email_failed': 'Email failed', 'staff.password_changed': 'Password changed',
  'role.created': 'Role created', 'role.updated': 'Role changed', 'role.deleted': 'Role deleted',
}
const EMAIL_KIND = { welcome: 'Welcome', updated: 'Update', deactivated: 'Access removed' }
const label = (a) => LABELS[a] || a
const badge = (a) => a.includes('failed') || a.includes('blocked') || a.includes('deleted') ? 'ui-badge-danger'
  : a === 'admin.login' ? 'ui-badge-success' : 'ui-badge-primary'

function describe(l) {
  const d = l.details || {}
  switch (l.action) {
    case 'admin.login': return 'Signed in to the admin area'
    case 'admin.login_failed': return `Wrong Admin ID or password${d.username ? ` (ID entered: ${d.username})` : ''}`
    case 'admin.login_blocked': return 'Deactivated admin tried to sign in'
    case 'staff.created': return `Added admin ${d.username || ''}${d.role ? ` as ${d.role}` : ''}${d.existing_account ? ' (existing account)' : ''}`
    case 'staff.updated': return `Updated admin ${d.username || ''}: role ${d.role || '—'}, ${d.active ? 'active' : 'inactive'}${d.password_changed ? ', password changed' : ''}`
    case 'staff.email_sent': return `${EMAIL_KIND[d.kind] || 'Access'} email sent to ${d.to}`
    case 'staff.email_failed': return `Could not email ${d.to}: ${d.error || 'unknown error'}`
    case 'staff.password_changed': return 'Changed their own password'
    case 'staff.credentials_set': return `Admin ID ${d.username || ''} and password set from the server`
    case 'role.created': return `Created role "${d.name}" with ${(d.permissions || []).length} permissions`
    case 'role.updated': return d.description_only ? `Edited description of "${d.name}"` : `Updated role "${d.name}" (${(d.permissions || []).length} permissions${d.active === false ? ', inactive' : ''})`
    case 'role.deleted': return `Deleted role "${d.name}"`
    default: return l.action
  }
}
const fmt = (d) => new Date(String(d).replace(' ', 'T')).toLocaleString('en-IN', { day: 'numeric', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit' })
</script>

<style scoped>
.al { padding: 4px 0 60px; }
.sel { width: 200px; }
.list { padding: 4px 12px; }
.row { display: flex; gap: 12px; align-items: flex-start; padding: 12px 4px; border-bottom: 1px solid var(--border); }
.row:last-child { border-bottom: 0; }
.row .ui-badge { flex: none; min-width: 96px; justify-content: center; }
.what { font-size: 14px; color: var(--text); }
.meta { font-size: 12px; color: var(--muted); margin-top: 2px; }
.pager { display: flex; gap: 12px; align-items: center; justify-content: center; margin-top: 16px; font-size: 13px; color: var(--muted); }
</style>
