<template>
  <AppLayout>
    <div class="us">
      <div class="ui-page-header">
        <div>
          <div class="ui-page-title">Users</div>
        </div>
        <Link v-if="canAdmins" href="/admin/staff" class="ui-btn ui-btn-outline ui-btn-sm"><i class="bi bi-person-gear"></i> Manage admin accounts</Link>
      </div>

      <div v-if="$page.props.flash?.status" class="ui-alert ui-alert-success mb">{{ $page.props.flash.status }}</div>

      <!-- Tabs -->
      <div class="tabs" role="tablist">
        <button role="tab" :class="['tab', { on: tab === 'users' }]" :aria-selected="tab === 'users'" @click="switchTab('users')">
          <i class="bi bi-people"></i> Website users <span class="tc">{{ counts.users.total }}</span>
        </button>
        <button v-if="canAdmins" role="tab" :class="['tab', { on: tab === 'admins' }]" :aria-selected="tab === 'admins'" @click="switchTab('admins')">
          <i class="bi bi-shield-lock"></i> Admin users <span class="tc">{{ counts.admins.total }}</span>
        </button>
      </div>

      <!-- Status tiles double as quick filters -->
      <div class="tiles">
        <button v-for="t in tiles" :key="t.key" :class="['ui-card', 'tile', { on: isTileOn(t) }]" @click="tileClick(t)">
          <span class="tl"><i :class="['bi', t.icon]" :style="{ color: t.color }"></i> {{ t.label }}</span>
          <span class="tv">{{ t.value }}</span>
          <span class="th">{{ t.hint }}</span>
        </button>
      </div>

      <!-- Filters -->
      <div class="ui-card fbar">
        <div class="frow">
          <div class="search">
            <i class="bi bi-search"></i>
            <input v-model="f.q" class="ui-form-control" placeholder="Search name, mobile, email, city…" @keyup.enter="apply()" />
          </div>
          <select v-model="f.status" class="ui-form-control" @change="apply()" aria-label="Status">
            <option value="">Any status</option>
            <option value="active">{{ tab === 'admins' ? 'Active admins' : `Active (seen in ${activeDays} days)` }}</option>
            <option value="inactive">{{ tab === 'admins' ? 'Deactivated admins' : `Inactive (${activeDays}+ days)` }}</option>
            <option value="restricted">Restricted</option>
            <option value="warned">Has been warned</option>
          </select>
          <select v-model="f.role" class="ui-form-control" @change="apply()" aria-label="Role">
            <option value="">{{ tab === 'admins' ? 'Any admin role' : 'Any role' }}</option>
            <option v-for="r in options.roles" :key="r.value" :value="r.value">{{ r.label }}</option>
          </select>
          <select v-model="f.group" class="ui-form-control" @change="apply()" aria-label="Property group">
            <option value="">Any property group</option>
            <option v-for="g in options.groups" :key="g.value" :value="g.value">{{ g.label }}</option>
          </select>
          <select v-model="f.docs" class="ui-form-control" @change="apply()" aria-label="Documents">
            <option value="">Any document status</option>
            <option value="verified">Documents verified</option>
            <option value="pending">Documents pending</option>
            <option value="sign_pending">Signature pending</option>
          </select>
        </div>
        <div class="frow">
          <select v-model="f.joined" class="ui-form-control" @change="apply()" aria-label="Joined date">
            <option value="">Joined: any date</option>
            <option value="on">Joined on a date</option>
            <option value="between">Joined between dates</option>
          </select>
          <input v-if="f.joined === 'on'" v-model="f.on" type="date" class="ui-form-control" @change="apply()" aria-label="Joined on" />
          <template v-if="f.joined === 'between'">
            <input v-model="f.from" type="date" class="ui-form-control" @change="apply()" aria-label="From" />
            <span class="dim">to</span>
            <input v-model="f.to" type="date" class="ui-form-control" @change="apply()" aria-label="To" />
          </template>
          <select v-model="f.sort" class="ui-form-control" @change="apply()" aria-label="Sort">
            <option value="newest">Recently joined first</option>
            <option value="oldest">Oldest joined first</option>
            <option value="last_seen">Last seen</option>
            <option value="name">Name A–Z</option>
            <option value="stake">Most money invested</option>
          </select>
          <span class="grow"></span>
          <button class="ui-btn ui-btn-primary ui-btn-sm" @click="apply()"><i class="bi bi-funnel"></i> Apply</button>
          <button v-if="activeChips.length" class="ui-btn ui-btn-ghost ui-btn-sm" @click="reset()"><i class="bi bi-x-circle"></i> Clear all</button>
        </div>
        <div v-if="activeChips.length" class="chips">
          <span v-for="c in activeChips" :key="c.key" class="chip">{{ c.label }}
            <button :aria-label="'Remove ' + c.label" @click="clear(c.keys)"><i class="bi bi-x"></i></button>
          </span>
        </div>
      </div>

      <!-- Results -->
      <div class="ui-card res">
        <div class="res-head">
          <span v-if="paging.total">Showing <b>{{ paging.from }}–{{ paging.to }}</b> of <b>{{ paging.total }}</b></span>
          <span v-else>No results</span>
        </div>
        <div class="table-wrap">
          <table>
            <thead>
              <tr>
                <th>{{ tab === 'admins' ? 'Admin' : 'User' }}</th><th>Role</th><th>Status</th><th>Documents</th>
                <th>Property groups</th><th class="num">Avg share · Fund</th><th>Joined</th><th>Last seen</th><th></th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="u in rows" :key="u.id" class="rowlink" @click="open(u)">
                <td>
                  <div class="who">
                    <span class="av" :style="{ background: avatarBg(u.name) }">{{ initials(u.name) }}</span>
                    <div>
                      <div class="nm">{{ u.name }} <i v-if="u.warnings" class="bi bi-exclamation-triangle-fill warnic" :title="u.warnings + ' warning(s) sent'"></i></div>
                      <div class="sub">{{ u.phone || '—' }}<template v-if="u.city"> · {{ u.city }}</template></div>
                      <div v-if="u.email" class="sub">{{ u.email }}</div>
                    </div>
                  </div>
                </td>
                <td><span class="ui-badge ui-badge-primary">{{ u.role }}</span></td>
                <td>
                  <span :class="['st', u.status]"><i :class="['bi', statusIcon[u.status]]"></i> {{ statusLabel(u.status) }}</span>
                  <div v-if="u.status === 'restricted' && u.restricted_reason" class="sub clip" :title="u.restricted_reason">{{ u.restricted_reason }}</div>
                </td>
                <td>
                  <span :class="['st', u.kyc ? 'active' : 'pending']"><i :class="['bi', u.kyc ? 'bi-patch-check-fill' : 'bi-hourglass-split']"></i> {{ u.kyc ? 'Verified' : 'Pending' }}</span>
                  <div v-if="u.sign_pending" class="sub warn-t"><i class="bi bi-pen"></i> Signature pending</div>
                </td>
                <td>
                  <span v-if="!u.group_names.length" class="dim">—</span>
                  <span v-for="g in u.group_names.slice(0, 2)" :key="g" class="gtag">{{ g }}</span>
                  <span v-if="u.group_names.length > 2" class="dim">+{{ u.group_names.length - 2 }}</span>
                </td>
                <td class="num">
                  <template v-if="u.groups"><b>{{ u.stake_pct }}%</b><div class="sub">{{ inr(u.invested_inr) }}</div></template>
                  <span v-else class="dim">—</span>
                </td>
                <td class="dim nowrap">{{ fmt(u.joined) }}<div class="sub">{{ ago(u.joined) }}</div></td>
                <td class="dim nowrap">{{ u.last_seen ? ago(u.last_seen) : 'Never' }}</td>
                <td><Link :href="`/admin/users/${u.id}`" class="ui-btn ui-btn-outline ui-btn-sm nowrap" title="View profile" @click.stop>View <i class="bi bi-chevron-right"></i></Link></td>
              </tr>
            </tbody>
          </table>
          <div v-if="!rows.length" class="ui-empty-state">No {{ tab === 'admins' ? 'admins' : 'users' }} match these filters.</div>
        </div>
        <div v-if="paging.last > 1" class="pager">
          <button class="ui-btn ui-btn-outline ui-btn-sm" :disabled="paging.page <= 1" @click="go(paging.page - 1)"><i class="bi bi-chevron-left"></i> Previous</button>
          <span class="dim">Page {{ paging.page }} of {{ paging.last }}</span>
          <button class="ui-btn ui-btn-outline ui-btn-sm" :disabled="paging.page >= paging.last" @click="go(paging.page + 1)">Next <i class="bi bi-chevron-right"></i></button>
        </div>
      </div>
    </div>
  </AppLayout>
</template>

<script setup>
import { computed, reactive } from 'vue'
import { Link, router } from '@inertiajs/vue3'
import AppLayout from '@/Layouts/AppLayout.vue'

const props = defineProps({
  tab: String, filters: Object, rows: Array, paging: Object, counts: Object, options: Object,
  canAdmins: Boolean, canModerate: Boolean,
})

const blank = { q: '', status: '', role: '', group: '', docs: '', joined: '', on: '', from: '', to: '', sort: 'newest' }
const f = reactive({ ...blank, ...props.filters })
const activeDays = computed(() => props.options.activeDays)
const c = computed(() => props.counts[props.tab] || {})

function query(extra = {}) {
  const q = { tab: props.tab, ...extra }
  for (const [k, v] of Object.entries(f)) if (v && !(k === 'sort' && v === 'newest')) q[k] = v
  if (f.joined !== 'on') delete q.on
  if (f.joined !== 'between') { delete q.from; delete q.to }
  return q
}
function apply(extra = {}) { router.get('/admin/users', query(extra), { preserveState: true, preserveScroll: true, replace: true }) }
function go(page) { apply({ page }) }
function reset() { Object.assign(f, blank); apply() }
function clear(keys) { keys.forEach(k => { f[k] = blank[k] }); apply() }
function switchTab(t) { if (t === props.tab) return; Object.assign(f, blank); router.get('/admin/users', t === 'users' ? {} : { tab: t }, { preserveScroll: true }) }

const tiles = computed(() => [
  { key: 'all', label: props.tab === 'admins' ? 'All admins' : 'All users', value: c.value.total, hint: `${c.value.new_7d} joined this week`, icon: 'bi-people-fill', color: '#257de0', set: {} },
  { key: 'active', label: 'Active', value: c.value.active, hint: props.tab === 'admins' ? 'Can sign in' : `Seen in ${activeDays.value} days`, icon: 'bi-circle-fill', color: '#0aac23', set: { status: 'active' } },
  { key: 'inactive', label: props.tab === 'admins' ? 'Deactivated' : 'Inactive', value: c.value.inactive, hint: props.tab === 'admins' ? 'Access switched off' : `No visit in ${activeDays.value}+ days`, icon: 'bi-moon-fill', color: '#94a3b8', set: { status: 'inactive' } },
  { key: 'restricted', label: 'Restricted', value: c.value.restricted, hint: 'Cannot make changes', icon: 'bi-slash-circle-fill', color: '#dc3c3d', set: { status: 'restricted' } },
  { key: 'verified', label: 'Docs verified', value: c.value.kyc_verified, hint: 'KYC checked by admin', icon: 'bi-patch-check-fill', color: '#0aac23', set: { docs: 'verified' } },
  { key: 'pending', label: 'Docs pending', value: c.value.kyc_pending, hint: 'Awaiting KYC check', icon: 'bi-hourglass-split', color: '#f18a59', set: { docs: 'pending' } },
])
function isTileOn(t) {
  if (t.key === 'all') return !f.status && !f.docs
  return Object.entries(t.set).every(([k, v]) => props.filters[k] === v)
}
function tileClick(t) {
  if (t.key === 'all') { f.status = ''; f.docs = '' } else if (isTileOn(t)) Object.keys(t.set).forEach(k => { f[k] = '' })
  else Object.assign(f, t.set)
  apply()
}

const labelOf = (list, v) => list.find(o => String(o.value) === String(v))?.label || v
const activeChips = computed(() => {
  const p = props.filters, out = []
  if (p.q) out.push({ key: 'q', keys: ['q'], label: `“${p.q}”` })
  if (p.status) out.push({ key: 'status', keys: ['status'], label: { active: 'Active', inactive: props.tab === 'admins' ? 'Deactivated' : 'Inactive', restricted: 'Restricted', warned: 'Warned' }[p.status] })
  if (p.role) out.push({ key: 'role', keys: ['role'], label: 'Role: ' + labelOf(props.options.roles, p.role) })
  if (p.group) out.push({ key: 'group', keys: ['group'], label: 'Group: ' + labelOf(props.options.groups, p.group) })
  if (p.docs) out.push({ key: 'docs', keys: ['docs'], label: { verified: 'Docs verified', pending: 'Docs pending', sign_pending: 'Signature pending' }[p.docs] })
  if (p.joined === 'on' && p.on) out.push({ key: 'on', keys: ['joined', 'on'], label: 'Joined on ' + fmt(p.on) })
  if (p.joined === 'between' && (p.from || p.to)) out.push({ key: 'btw', keys: ['joined', 'from', 'to'], label: `Joined ${p.from ? fmt(p.from) : '…'} – ${p.to ? fmt(p.to) : 'today'}` })
  return out
})

const statusIcon = { active: 'bi-circle-fill', inactive: 'bi-moon-fill', restricted: 'bi-slash-circle-fill' }
const statusLabel = s => s === 'inactive' && props.tab === 'admins' ? 'Deactivated' : s[0].toUpperCase() + s.slice(1)
function open(u) { router.visit(`/admin/users/${u.id}`) }
const initials = n => (n || '?').split(/\s+/).map(w => w[0]).slice(0, 2).join('').toUpperCase()
const PAL = ['#257de0', '#f47230', '#00b894', '#f2a600', '#ee7fac', '#008a17', '#6a4ce2', '#ec4647']
const avatarBg = n => PAL[[...(n || '')].reduce((a, ch) => a + ch.charCodeAt(0), 0) % PAL.length]
const fmt = d => d ? new Date(d.length === 10 ? d + 'T00:00:00' : d).toLocaleDateString('en-IN', { day: 'numeric', month: 'short', year: 'numeric' }) : '—'
function ago(d) {
  const s = (Date.now() - new Date(d)) / 1000
  if (s < 3600) return 'just now'
  if (s < 86400) return Math.floor(s / 3600) + 'h ago'
  const days = Math.floor(s / 86400)
  if (days < 31) return days + 'd ago'
  if (days < 365) return Math.floor(days / 30) + ' mo ago'
  return Math.floor(days / 365) + ' yr ago'
}
function inr(v) {
  if (!v) return '₹0'
  if (v >= 1e7) return '₹' + (v / 1e7).toFixed(2).replace(/\.?0+$/, '') + ' Cr'
  if (v >= 1e5) return '₹' + (v / 1e5).toFixed(2).replace(/\.?0+$/, '') + ' L'
  return '₹' + Math.round(v).toLocaleString('en-IN')
}
</script>

<style scoped>
.us { padding: 4px 0 60px; }
.mb { margin-bottom: 14px; }
.tabs { display: flex; gap: 4px; border-bottom: 1px solid var(--border); margin-bottom: 16px; }
.tab { display: inline-flex; align-items: center; gap: 8px; padding: 10px 16px; background: none; border: 0; border-bottom: 2px solid transparent;
  margin-bottom: -1px; font-size: 14px; font-weight: 600; color: var(--text-2); cursor: pointer; }
.tab:hover { color: var(--text); }
.tab.on { color: var(--primary-text); border-bottom-color: var(--primary); }
.tc { font-size: 12px; padding: 1px 8px; border-radius: 10px; background: var(--surface-2, #f1f5f9); color: var(--text-2); }
.tab.on .tc { background: rgba(15,118,110,.1); color: var(--primary-text); }

.tiles { display: grid; grid-template-columns: repeat(6, minmax(0, 1fr)); gap: 10px; margin-bottom: 14px; }
@media (max-width: 1300px) { .tiles { grid-template-columns: repeat(3, minmax(0, 1fr)); } }
@media (max-width: 640px) { .tiles { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
.tile { text-align: left; padding: 12px 14px; cursor: pointer; display: flex; flex-direction: column; gap: 2px; border: 1px solid var(--border); transition: border-color .15s, box-shadow .15s; }
.tile:hover { border-color: var(--primary); }
.tile.on { border-color: var(--primary); box-shadow: 0 0 0 2px rgba(15,118,110,.15); }
.tl { font-size: 12px; font-weight: 600; color: var(--text-2); display: flex; align-items: center; gap: 6px; }
.tl .bi { font-size: 10px; }
.tv { font-size: 24px; font-weight: 700; color: var(--text); font-variant-numeric: tabular-nums; }
.th { font-size: 12px; color: var(--subtle); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }

.fbar { padding: 12px; margin-bottom: 14px; display: flex; flex-direction: column; gap: 10px; }
.frow { display: flex; flex-wrap: wrap; gap: 8px; align-items: center; }
.frow > select, .frow > input { width: auto; min-width: 150px; flex: 0 1 auto; }
.search { position: relative; flex: 1 1 260px; }
.search .bi { position: absolute; left: 11px; top: 50%; transform: translateY(-50%); color: var(--subtle); }
.search input { padding-left: 32px; width: 100%; }
.grow { flex: 1; }
.chips { display: flex; flex-wrap: wrap; gap: 6px; }
.chip { display: inline-flex; align-items: center; gap: 4px; padding: 3px 4px 3px 10px; font-size: 12px; font-weight: 600; border-radius: 14px;
  background: rgba(15,118,110,.08); color: var(--primary-text); border: 1px solid rgba(15,118,110,.2); }
.chip button { border: 0; background: none; cursor: pointer; color: inherit; padding: 0 2px; line-height: 1; }

.res { padding: 0; overflow: hidden; }
.res-head { padding: 10px 14px; font-size: 13px; color: var(--text-2); border-bottom: 1px solid var(--border); }
.table-wrap { overflow-x: auto; }
table { width: 100%; border-collapse: collapse; font-size: 13px; }
th { text-align: left; font-size: 11px; font-weight: 700; letter-spacing: .05em; text-transform: uppercase; color: var(--text-2);
  padding: 9px 12px; border-bottom: 1px solid var(--border); white-space: nowrap; background: var(--surface-2, #f8fafc); }
td { padding: 10px 12px; border-bottom: 1px solid var(--border); vertical-align: middle; color: var(--text); }
.rowlink { cursor: pointer; }
.rowlink:hover td { background: rgba(15,118,110,.04); }
.num { text-align: right; font-variant-numeric: tabular-nums; }
.who { display: flex; gap: 10px; align-items: center; }
.av { width: 34px; height: 34px; border-radius: 50%; color: #fff; display: grid; place-items: center; font-size: 13px; font-weight: 700; flex-shrink: 0; }
.nm { font-weight: 600; }
.sub { font-size: 12px; color: var(--text-2); }
.clip { max-width: 180px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.dim { color: var(--text-2); }
.nowrap { white-space: nowrap; }
.warnic { color: #f18a59; font-size: 12px; }
.warn-t { color: #b45309; }
.st { display: inline-flex; align-items: center; gap: 5px; font-size: 12px; font-weight: 600; padding: 3px 9px; border-radius: 12px; white-space: nowrap; }
.st .bi { font-size: 10px; }
.st.active { background: #e7f7ea; color: #087a1b; }
.st.inactive { background: #f1f5f9; color: #475569; }
.st.restricted { background: #fde8e8; color: #b42323; }
.st.pending { background: #fff1e8; color: #b4501f; }
.gtag { display: inline-block; font-size: 12px; padding: 2px 8px; border-radius: 6px; background: #eef4fd; color: #1c5fae; margin: 1px 4px 1px 0; white-space: nowrap; }
.pager { display: flex; justify-content: center; align-items: center; gap: 14px; padding: 12px; }
</style>
