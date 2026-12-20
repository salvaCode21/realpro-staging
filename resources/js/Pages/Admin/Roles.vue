<template>
  <AppLayout>
    <div class="rp">
      <div class="ui-page-header">
        <div>
          <div class="ui-page-title">Roles &amp; Permissions</div>
          <div class="ui-page-subtitle">Create admin roles and choose what each role can open</div>
        </div>
        <div class="hdr-actions">
          <Link v-if="can('manage_admins')" href="/admin/staff" class="ui-btn ui-btn-outline ui-btn-sm"><i class="bi bi-person-gear"></i> Admin users</Link>
          <button class="ui-btn ui-btn-primary ui-btn-sm" @click="openNew"><i class="bi bi-plus-lg"></i> Create role</button>
        </div>
      </div>

      <div v-if="$page.props.flash?.status" class="ui-alert ui-alert-success mb">{{ $page.props.flash.status }}</div>
      <div v-if="$page.props.errors?.form" class="ui-alert ui-alert-danger mb">{{ $page.props.errors.form }}</div>

      <div class="ui-card toolbar">
        <div class="tabs">
          <button :class="['tab', { on: tab === 'roles' }]" @click="tab = 'roles'">Roles <span class="n">{{ roles.length }}</span></button>
          <button :class="['tab', { on: tab === 'perms' }]" @click="tab = 'perms'">Permissions <span class="n">{{ permissions.length }}</span></button>
        </div>
        <input v-model="q" class="ui-form-control search" :placeholder="tab === 'roles' ? 'Search roles…' : 'Search permissions…'" />
      </div>

      <div class="body" :class="{ split: editing }">
        <!-- Roles -->
        <div v-if="tab === 'roles'" class="role-grid">
          <div v-for="r in filteredRoles" :key="r.id" :class="['ui-card', 'role-card', { sel: editing && editing.id === r.id }]">
            <div class="rc-top">
              <span :class="['rc-icon', { sys: r.is_system }]"><i :class="['bi', r.is_system ? 'bi-shield-lock' : 'bi-shield']"></i></span>
              <div class="rc-name">{{ r.name }}</div>
            </div>
            <div class="rc-badges">
              <span v-if="r.is_system" class="ui-badge ui-badge-danger">System role</span>
              <span :class="['ui-badge', r.is_active ? 'ui-badge-success' : 'ui-badge-warning']">{{ r.is_active ? 'Active' : 'Inactive' }}</span>
            </div>
            <div class="rc-desc">{{ r.description || 'No description' }}</div>
            <div class="rc-meta">
              <span><i class="bi bi-people"></i> {{ r.user_count }} admin{{ r.user_count === 1 ? '' : 's' }}</span>
              <span><i class="bi bi-check2-circle"></i> {{ r.slug === 'super-admin' ? 'All' : r.permission_ids.length }} permissions</span>
            </div>
            <div class="rc-actions">
              <button class="ui-btn ui-btn-outline ui-btn-sm" @click="openRole(r, true)">View</button>
              <button class="ui-btn ui-btn-outline ui-btn-sm" @click="openRole(r, false)"><i class="bi bi-pencil-square"></i> Edit</button>
            </div>
          </div>
          <div v-if="!filteredRoles.length" class="ui-empty-state">No roles match.</div>
        </div>

        <!-- Permission catalog -->
        <div v-else class="ui-card catalog">
          <div class="cat-head">
            <div class="cat-title">Permission catalog</div>
            <div class="cat-sub">Each permission opens one part of the admin area. They are fixed by the app; give them to roles on the Roles tab.</div>
          </div>
          <div v-for="g in filteredPermGroups" :key="g.name" class="cat-group">
            <div class="cat-gname">{{ g.name }}</div>
            <div v-for="p in g.items" :key="p.id" class="perm-row">
              <div>
                <div class="pr-name">{{ p.name }}</div>
                <div class="pr-key">{{ p.key }}</div>
                <div class="pr-desc">{{ p.description }}</div>
              </div>
              <div class="pr-roles">
                <span v-for="r in rolesWith(p.id)" :key="r.id" class="ui-badge ui-badge-primary">{{ r.name }}</span>
              </div>
            </div>
          </div>
          <div v-if="!filteredPermGroups.length" class="ui-empty-state">No permissions match.</div>
        </div>

        <!-- Editor -->
        <div v-if="editing" class="ui-card editor">
          <div class="ed-head">
            <div class="ed-title">{{ readOnly ? editing.name : (editing.id ? 'Edit role' : 'Create role') }}</div>
            <button class="ui-btn ui-btn-ghost ui-btn-sm" @click="close" aria-label="Close"><i class="bi bi-x-lg"></i></button>
          </div>

          <div v-if="isSuper" class="ui-alert ui-alert-info mb">Super Admin always has every permission, including new ones. Only its description can be changed.</div>

          <form @submit.prevent="save">
            <label class="ui-form-label">Role name *</label>
            <input v-model="form.name" class="ui-form-control" :disabled="readOnly || isSuper" placeholder="e.g. Listings Reviewer" />
            <div v-if="form.errors.name" class="ferr">{{ form.errors.name }}</div>

            <label class="ui-form-label mt">Description</label>
            <textarea v-model="form.description" class="ui-form-control ta" :disabled="readOnly" rows="2" placeholder="What this role is for"></textarea>

            <label v-if="!isSuper" class="switch mt">
              <input v-model="form.is_active" type="checkbox" :disabled="readOnly" />
              <span>Active <small>(admins with an inactive role can't open admin pages)</small></span>
            </label>

            <div class="ui-form-label mt">Permissions <span class="count">{{ isSuper ? 'All' : form.permission_ids.length }} / {{ permissions.length }}</span></div>
            <div v-for="g in permGroups" :key="g.name" class="pg">
              <div class="pg-head">
                <span>{{ g.name }}</span>
                <button v-if="!readOnly && !isSuper" type="button" class="link" @click="toggleGroup(g)">{{ groupAllOn(g) ? 'Clear' : 'Select all' }}</button>
              </div>
              <label v-for="p in g.items" :key="p.id" class="perm-check">
                <input type="checkbox" :value="p.id" v-model="form.permission_ids" :disabled="readOnly || isSuper" />
                <span><b>{{ p.name }}</b><small>{{ p.description }}</small></span>
              </label>
            </div>

            <div v-if="!readOnly" class="ed-actions">
              <button type="submit" class="ui-btn ui-btn-primary" :disabled="form.processing">{{ editing.id ? 'Save role' : 'Create role' }}</button>
              <button v-if="editing.id && !editing.is_system" type="button" class="ui-btn ui-btn-ghost danger" @click="remove">Delete</button>
            </div>
            <div v-else class="ed-actions">
              <button type="button" class="ui-btn ui-btn-outline" @click="readOnly = false"><i class="bi bi-pencil-square"></i> Edit this role</button>
            </div>
          </form>
        </div>
      </div>
    </div>
  </AppLayout>
</template>

<script setup>
import { computed, ref } from 'vue'
import { Link, router, useForm, usePage } from '@inertiajs/vue3'
import AppLayout from '@/Layouts/AppLayout.vue'

const props = defineProps({ roles: Array, permissions: Array })
const page = usePage()
const can = (k) => { const a = page.props.auth?.user?.admin; return a?.super || (a?.permissions || []).includes(k) }

const tab = ref('roles')
const q = ref('')
const editing = ref(null)
const readOnly = ref(false)
const form = useForm({ name: '', description: '', is_active: true, permission_ids: [] })

const isSuper = computed(() => editing.value?.slug === 'super-admin')
const match = (s) => (s || '').toLowerCase().includes(q.value.trim().toLowerCase())
const filteredRoles = computed(() => props.roles.filter(r => match(r.name) || match(r.description)))

const permGroups = computed(() => {
  const out = []
  for (const p of props.permissions) {
    let g = out.find(x => x.name === p.group_name)
    if (!g) out.push(g = { name: p.group_name, items: [] })
    g.items.push(p)
  }
  return out
})
const filteredPermGroups = computed(() => permGroups.value
  .map(g => ({ ...g, items: g.items.filter(p => match(p.name) || match(p.key) || match(p.description)) }))
  .filter(g => g.items.length))
const rolesWith = (pid) => props.roles.filter(r => r.permission_ids.includes(pid))

function openRole(r, view) {
  editing.value = r
  readOnly.value = view
  form.clearErrors()
  form.name = r.name
  form.description = r.description || ''
  form.is_active = r.is_active
  form.permission_ids = [...r.permission_ids]
}
function openNew() {
  tab.value = 'roles'
  editing.value = { id: null, is_system: false, slug: null }
  readOnly.value = false
  form.reset()
  form.clearErrors()
  form.permission_ids = []
}
function close() { editing.value = null }

const groupAllOn = (g) => g.items.every(p => form.permission_ids.includes(p.id))
function toggleGroup(g) {
  const ids = g.items.map(p => p.id)
  form.permission_ids = groupAllOn(g)
    ? form.permission_ids.filter(id => !ids.includes(id))
    : [...new Set([...form.permission_ids, ...ids])]
}

function save() {
  const opts = { preserveScroll: true, onSuccess: () => { editing.value = null } }
  if (editing.value.id) form.post(`/admin/roles/${editing.value.id}`, opts)
  else form.post('/admin/roles', opts)
}
function remove() {
  if (!confirm(`Delete the role "${editing.value.name}"?`)) return
  router.delete(`/admin/roles/${editing.value.id}`, { preserveScroll: true, onSuccess: () => { editing.value = null } })
}
</script>

<style scoped>
.rp { padding: 4px 0 60px; }
.hdr-actions { display: flex; gap: 8px; flex-wrap: wrap; }
.mb { margin-bottom: 14px; }
.mt { margin-top: 14px; }
.toolbar { display: flex; gap: 12px; align-items: center; padding: 12px; margin-bottom: 16px; flex-wrap: wrap; }
.tabs { display: flex; gap: 6px; }
.tab { border: 1px solid var(--border); background: var(--surface); color: var(--text-2); border-radius: 8px; padding: 7px 14px; font-weight: 600; font-size: 13px; cursor: pointer; }
.tab.on { background: var(--primary); border-color: var(--primary); color: var(--on-primary); }
.tab .n { opacity: .75; margin-left: 4px; font-weight: 500; }
.search { flex: 1; min-width: 200px; }

.body { display: grid; grid-template-columns: 1fr; gap: 16px; align-items: start; }
.body.split { grid-template-columns: minmax(0, 1fr) minmax(320px, 420px); }

.role-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(260px, 1fr)); gap: 14px; }
.role-card { padding: 16px; display: flex; flex-direction: column; gap: 8px; }
.role-card.sel { border-color: var(--primary); box-shadow: 0 0 0 3px var(--primary-soft); }
.rc-top { display: flex; align-items: center; gap: 10px; }
.rc-icon { width: 34px; height: 34px; border-radius: 50%; display: grid; place-items: center; background: var(--primary-soft); color: var(--primary-text); }
.rc-icon.sys { background: var(--danger-soft); color: var(--danger); }
.rc-name { font-weight: 700; color: var(--text); font-size: 15px; }
.rc-badges { display: flex; gap: 6px; flex-wrap: wrap; }
.rc-desc { font-size: 13px; color: var(--muted); min-height: 18px; }
.rc-meta { display: flex; gap: 14px; font-size: 12px; color: var(--text-2); border-top: 1px solid var(--border); padding-top: 8px; }
.rc-meta i { margin-right: 3px; }
.rc-actions { display: grid; grid-template-columns: 1fr 1fr; gap: 8px; margin-top: 2px; }

.catalog { padding: 16px; }
.cat-title { font-weight: 700; color: var(--text); }
.cat-sub { font-size: 13px; color: var(--muted); margin: 2px 0 12px; }
.cat-group + .cat-group { margin-top: 14px; }
.cat-gname { font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: .06em; color: var(--subtle); margin-bottom: 6px; }
.perm-row { display: flex; justify-content: space-between; gap: 12px; border: 1px solid var(--border); border-radius: 8px; padding: 10px 12px; margin-bottom: 6px; }
.pr-name { font-weight: 600; color: var(--text); font-size: 14px; }
.pr-key { font-family: ui-monospace, Menlo, Consolas, monospace; font-size: 12px; color: var(--muted); }
.pr-desc { font-size: 12px; color: var(--text-2); margin-top: 2px; }
.pr-roles { display: flex; gap: 4px; flex-wrap: wrap; justify-content: flex-end; align-content: flex-start; max-width: 45%; }

.editor { padding: 16px; position: sticky; top: 76px; max-height: calc(100vh - 96px); overflow: auto; }
.ed-head { display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px; }
.ed-title { font-weight: 700; font-size: 16px; color: var(--text); }
.ta { height: auto; padding-top: 8px; resize: vertical; }
.ferr { color: var(--danger); font-size: 12px; margin-top: 4px; }
.switch { display: flex; gap: 8px; align-items: center; font-size: 14px; color: var(--text); cursor: pointer; }
.switch small { color: var(--muted); }
.count { float: right; color: var(--muted); font-weight: 500; }
.pg { border: 1px solid var(--border); border-radius: 8px; padding: 8px 10px; margin-top: 8px; }
.pg-head { display: flex; justify-content: space-between; font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: .06em; color: var(--subtle); margin-bottom: 4px; }
.link { background: none; border: 0; color: var(--primary-text); font-size: 12px; font-weight: 600; cursor: pointer; text-transform: none; letter-spacing: 0; }
.perm-check { display: flex; gap: 8px; align-items: flex-start; padding: 5px 0; cursor: pointer; }
.perm-check input { margin-top: 3px; }
.perm-check b { display: block; font-size: 13px; color: var(--text); font-weight: 600; }
.perm-check small { display: block; font-size: 12px; color: var(--muted); }
.ed-actions { display: flex; gap: 8px; justify-content: space-between; margin-top: 16px; }
.danger { color: var(--danger); }

@media (max-width: 960px) {
  .body.split { grid-template-columns: 1fr; }
  .editor { position: static; max-height: none; }
}
</style>
