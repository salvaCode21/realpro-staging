<template>
  <AppLayout>
    <div class="st">
      <div class="ui-page-header">
        <div>
          <div class="ui-page-title">Admin users</div>
          <div class="ui-page-subtitle">Admins and staff accounts, their Admin ID and role</div>
        </div>
        <div class="hdr-actions">
          <Link v-if="can('manage_roles')" href="/admin/roles" class="ui-btn ui-btn-outline ui-btn-sm"><i class="bi bi-shield-check"></i> Roles &amp; permissions</Link>
          <button class="ui-btn ui-btn-primary ui-btn-sm" @click="openNew"><i class="bi bi-plus-lg"></i> Add admin user</button>
        </div>
      </div>

      <div v-if="$page.props.flash?.status" class="ui-alert ui-alert-success mb">{{ $page.props.flash.status }}</div>
      <div v-if="$page.props.flash?.warning" class="ui-alert ui-alert-warning mb">{{ $page.props.flash.warning }}</div>
      <div v-if="$page.props.errors?.form" class="ui-alert ui-alert-danger mb">{{ $page.props.errors.form }}</div>

      <div class="stats">
        <div class="ui-card stat"><div class="sl">Total admins</div><div class="sv">{{ staff.length }}</div></div>
        <div class="ui-card stat"><div class="sl">Active</div><div class="sv ok">{{ activeCount }}</div></div>
        <div class="ui-card stat"><div class="sl">Inactive</div><div class="sv bad">{{ staff.length - activeCount }}</div></div>
        <div class="ui-card stat"><div class="sl">Roles</div><div class="sv info">{{ roles.length }}</div></div>
      </div>

      <div class="body" :class="{ split: editing }">
        <div class="ui-card list">
          <div class="filters">
            <input v-model="q" class="ui-form-control" placeholder="Search by name, Admin ID, email or mobile…" />
            <select v-model="status" class="ui-form-control sel">
              <option value="all">All</option><option value="active">Active</option><option value="inactive">Inactive</option>
            </select>
          </div>
          <div class="table-wrap">
            <table>
              <thead><tr><th>Admin</th><th>Role</th><th>Mobile</th><th>Status</th><th>Joined</th><th>Last login</th><th></th></tr></thead>
              <tbody>
                <tr v-for="s in filtered" :key="s.id" :class="{ sel: editing && editing.id === s.id }">
                  <td>
                    <div class="who">
                      <span class="av">{{ initials(s.name) }}</span>
                      <div><div class="nm">{{ s.name }} <span v-if="s.id === meId" class="you">you</span></div><div class="un">{{ s.username || 'No Admin ID' }}</div><div class="em">{{ s.email || 'No email' }}</div></div>
                    </div>
                  </td>
                  <td><span :class="['ui-badge', s.is_super ? 'ui-badge-danger' : (s.role_name ? 'ui-badge-primary' : 'ui-badge-warning')]">{{ s.role_name || 'No role' }}</span></td>
                  <td class="mono">{{ s.phone || '—' }}</td>
                  <td><span :class="['ui-badge', s.active ? 'ui-badge-success' : 'ui-badge-warning']">{{ s.active ? 'Active' : 'Inactive' }}</span></td>
                  <td class="dim">{{ fmt(s.created_at) }}</td>
                  <td class="dim">{{ s.last_login ? fmt(s.last_login, true) : 'Never' }}</td>
                  <td><button class="ui-btn ui-btn-ghost ui-btn-sm" :disabled="s.is_super && !iAmSuper" @click="openEdit(s)"><i class="bi bi-pencil-square"></i> Edit</button></td>
                </tr>
              </tbody>
            </table>
            <div v-if="!filtered.length" class="ui-empty-state">No admins match.</div>
          </div>
        </div>

        <div v-if="editing" class="ui-card editor">
          <div class="ed-head">
            <div class="ed-title">{{ editing.id ? 'Edit admin' : 'Add admin user' }}</div>
            <button class="ui-btn ui-btn-ghost ui-btn-sm" @click="editing = null" aria-label="Close"><i class="bi bi-x-lg"></i></button>
          </div>
          <form @submit.prevent="save" autocomplete="off">
            <label class="ui-form-label">Full name *</label>
            <input v-model="form.name" class="ui-form-control" />
            <div v-if="form.errors.name" class="ferr">{{ form.errors.name }}</div>

            <label class="ui-form-label mt">Admin ID (used to log in) *</label>
            <input v-model="form.username" class="ui-form-control" autocapitalize="off" spellcheck="false" placeholder="e.g. PSS" />
            <div v-if="form.errors.username" class="ferr">{{ form.errors.username }}</div>

            <label class="ui-form-label mt">Email {{ editing.id ? '' : '*' }}</label>
            <input v-model="form.email" type="email" class="ui-form-control" placeholder="name@company.com" />
            <div class="hint">{{ editing.id ? 'Changes to role, password or access are emailed here.' : 'Their Admin ID, password and role are emailed here.' }}</div>
            <div v-if="form.errors.email" class="ferr">{{ form.errors.email }}</div>

            <template v-if="!editing.id">
              <label class="ui-form-label mt">Mobile number *</label>
              <input v-model="form.phone" class="ui-form-control" inputmode="numeric" maxlength="10" placeholder="10-digit mobile" @input="form.phone = form.phone.replace(/\D/g, '')" />
              <div class="hint">If this mobile already has a user account, that account becomes the admin and its password is replaced.</div>
              <div v-if="form.errors.phone" class="ferr">{{ form.errors.phone }}</div>
            </template>
            <div v-else class="hint mt">Mobile: {{ editing.phone || '—' }}</div>

            <label class="ui-form-label mt">Role *</label>
            <select v-model="form.role_id" class="ui-form-control">
              <option value="" disabled>Choose a role</option>
              <option v-for="r in assignableRoles" :key="r.id" :value="r.id">{{ r.name }}</option>
            </select>
            <div v-if="form.errors.role_id" class="ferr">{{ form.errors.role_id }}</div>

            <label v-if="editing.id" class="switch mt">
              <input v-model="form.active" type="checkbox" :disabled="editing.id === meId" />
              <span>Active <small>(inactive admins can't log in to the admin area)</small></span>
            </label>

            <label class="ui-form-label mt">{{ editing.id ? 'New password (leave blank to keep)' : 'Password *' }}</label>
            <input v-model="form.password" type="password" class="ui-form-control" autocomplete="new-password" placeholder="At least 10 characters, letters and numbers" />
            <input v-model="form.password_confirmation" type="password" class="ui-form-control mt-s" autocomplete="new-password" placeholder="Confirm password" />
            <div v-if="form.errors.password" class="ferr">{{ form.errors.password }}</div>

            <div class="ed-actions">
              <button type="submit" class="ui-btn ui-btn-primary" :disabled="form.processing">{{ editing.id ? 'Save' : 'Add admin' }}</button>
            </div>
          </form>
        </div>
      </div>
    </div>
  </AppLayout>
</template>

<script setup>
import { computed, ref } from 'vue'
import { Link, useForm, usePage } from '@inertiajs/vue3'
import AppLayout from '@/Layouts/AppLayout.vue'

const props = defineProps({ staff: Array, roles: Array, meId: String, iAmSuper: Boolean })
const page = usePage()
const can = (k) => { const a = page.props.auth?.user?.admin; return a?.super || (a?.permissions || []).includes(k) }

const q = ref('')
const status = ref('all')
const editing = ref(null)
const form = useForm({ name: '', username: '', email: '', phone: '', role_id: '', active: true, password: '', password_confirmation: '' })

const activeCount = computed(() => props.staff.filter(s => s.active).length)
const assignableRoles = computed(() => props.roles.filter(r => props.iAmSuper || r.slug !== 'super-admin'))
const filtered = computed(() => {
  const t = q.value.trim().toLowerCase()
  return props.staff.filter(s =>
    (status.value === 'all' || (status.value === 'active') === s.active) &&
    (!t || [s.name, s.username, s.email, s.phone].some(v => (v || '').toLowerCase().includes(t))))
})

const initials = (n) => (n || '?').split(/\s+/).filter(Boolean).slice(0, 2).map(w => w[0].toUpperCase()).join('')
const fmt = (d, time) => d ? new Date(d.replace(' ', 'T')).toLocaleString('en-IN', time
  ? { day: 'numeric', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit' }
  : { day: 'numeric', month: 'short', year: 'numeric' }) : '—'

function openNew() {
  editing.value = { id: null }
  form.reset()
  form.clearErrors()
}
function openEdit(s) {
  editing.value = s
  form.clearErrors()
  form.name = s.name
  form.username = s.username || ''
  form.email = s.email || ''
  form.phone = ''
  form.role_id = s.role_id || ''
  form.active = s.active
  form.password = ''
  form.password_confirmation = ''
}
function save() {
  const opts = { preserveScroll: true, onSuccess: () => { editing.value = null; form.reset('password', 'password_confirmation') } }
  if (editing.value.id) form.post(`/admin/staff/${editing.value.id}`, opts)
  else form.post('/admin/staff', opts)
}
</script>

<style scoped>
.st { padding: 4px 0 60px; }
.hdr-actions { display: flex; gap: 8px; flex-wrap: wrap; }
.mb { margin-bottom: 14px; }
.mt { margin-top: 14px; }
.mt-s { margin-top: 8px; }
.stats { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 12px; margin-bottom: 16px; }
.stat { padding: 14px 16px; }
.sl { font-size: 13px; color: var(--muted); }
.sv { font-size: 24px; font-weight: 700; color: var(--text); margin-top: 2px; }
.sv.ok { color: var(--success); } .sv.bad { color: var(--danger); } .sv.info { color: var(--info); }

.body { display: grid; grid-template-columns: 1fr; gap: 16px; align-items: start; }
.body.split { grid-template-columns: minmax(0, 1fr) minmax(300px, 380px); }
.list { padding: 12px; }
.filters { display: flex; gap: 8px; margin-bottom: 8px; }
.filters .sel { width: 130px; flex: none; }
.table-wrap { overflow-x: auto; }
table { width: 100%; border-collapse: collapse; font-size: 13px; }
th { text-align: left; font-weight: 600; color: var(--muted); padding: 10px 8px; border-bottom: 1px solid var(--border); white-space: nowrap; }
td { padding: 10px 8px; border-bottom: 1px solid var(--border); vertical-align: middle; white-space: nowrap; }
tr.sel td { background: var(--primary-soft); }
.who { display: flex; gap: 10px; align-items: center; }
.av { width: 32px; height: 32px; border-radius: 50%; background: var(--primary); color: var(--on-primary); display: grid; place-items: center; font-size: 12px; font-weight: 700; flex: none; }
.nm { font-weight: 600; color: var(--text); }
.em { font-size: 12px; color: var(--muted); }
.un { font-size: 12px; color: var(--muted); font-family: ui-monospace, Menlo, Consolas, monospace; }
.you { font-size: 11px; color: var(--primary-text); background: var(--primary-soft); border-radius: 4px; padding: 0 5px; margin-left: 4px; font-weight: 600; }
.mono { font-family: ui-monospace, Menlo, Consolas, monospace; }
.dim { color: var(--text-2); }

.editor { padding: 16px; position: sticky; top: 76px; }
.ed-head { display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px; }
.ed-title { font-weight: 700; font-size: 16px; color: var(--text); }
.ferr { color: var(--danger); font-size: 12px; margin-top: 4px; }
.hint { font-size: 12px; color: var(--muted); margin-top: 4px; }
.switch { display: flex; gap: 8px; align-items: center; font-size: 14px; color: var(--text); cursor: pointer; }
.switch small { color: var(--muted); }
.ed-actions { margin-top: 16px; }

@media (max-width: 960px) {
  .body.split { grid-template-columns: 1fr; }
  .editor { position: static; }
  .stats { grid-template-columns: repeat(2, minmax(0, 1fr)); }
}
</style>
