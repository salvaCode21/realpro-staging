<template>
  <AppLayout>
    <div class="ud">
      <Link :href="backHref" class="back"><i class="bi bi-arrow-left"></i> All users</Link>

      <div v-if="$page.props.flash?.status" class="ui-alert ui-alert-success mb">{{ $page.props.flash.status }}</div>
      <div v-if="Object.keys($page.props.errors || {}).length" class="ui-alert ui-alert-danger mb">{{ Object.values($page.props.errors)[0] }}</div>

      <!-- Header -->
      <div class="ui-card hero">
        <span class="av" :style="{ background: avatarBg(user.name) }">{{ initials(user.name) }}</span>
        <div class="hero-main">
          <div class="hn">{{ user.name }}
            <span class="ui-badge ui-badge-primary">{{ user.is_admin_account ? (user.admin_role || 'Admin') : (user.role_label || 'No role') }}</span>
            <span :class="['st', statusKey]"><i :class="['bi', statusIcon[statusKey]]"></i> {{ statusText }}</span>
            <span :class="['st', user.kyc_complete ? 'active' : 'pending']"><i :class="['bi', user.kyc_complete ? 'bi-patch-check-fill' : 'bi-hourglass-split']"></i> Documents {{ user.kyc_complete ? 'verified' : 'pending' }}</span>
          </div>
          <div class="hm">
            <span><i class="bi bi-phone"></i> {{ user.phone ? '+' + user.phone : '—' }}</span>
            <span v-if="user.email"><i class="bi bi-envelope"></i> {{ user.email }}</span>
            <span v-if="user.city"><i class="bi bi-geo-alt"></i> {{ user.city }}</span>
            <span><i class="bi bi-calendar3"></i> Joined {{ fmt(user.created_at) }}</span>
            <span><i class="bi bi-clock-history"></i> Last seen {{ user.last_seen_at ? ago(user.last_seen_at) : 'never' }}</span>
          </div>
          <div v-if="user.restricted" class="restrict-box">
            <i class="bi bi-slash-circle-fill"></i>
            <div><b>Restricted {{ ago(user.restricted_at) }}</b><template v-if="user.restricted_by"> by {{ user.restricted_by }}</template>. The user can sign in and look around but cannot make any changes.
              <div class="rr">Reason: {{ user.restricted_reason }}</div></div>
          </div>
        </div>
        <div class="hero-act">
          <template v-if="canModerate">
            <button class="ui-btn ui-btn-outline ui-btn-sm" @click="modal = 'warn'"><i class="bi bi-exclamation-triangle"></i> Send warning</button>
            <button v-if="!user.restricted" class="ui-btn ui-btn-sm danger" @click="modal = 'restrict'"><i class="bi bi-slash-circle"></i> Restrict user</button>
            <button v-else class="ui-btn ui-btn-primary ui-btn-sm" :disabled="busy" @click="unrestrict"><i class="bi bi-unlock"></i> Lift restriction</button>
          </template>
          <div v-else-if="moderateBlock" class="dim small">{{ moderateBlock }}</div>
        </div>
      </div>

      <!-- KPIs -->
      <div class="kpis">
        <div v-for="k in kpis" :key="k.label" class="ui-card kpi">
          <div class="kl"><i :class="['bi', k.icon]"></i> {{ k.label }}</div>
          <div class="kv">{{ k.value }}</div>
          <div class="kh">{{ k.hint }}</div>
        </div>
      </div>

      <!-- Tabs -->
      <div class="tabs" role="tablist">
        <button v-for="t in tabs" :key="t.key" role="tab" :aria-selected="tab === t.key" :class="['tab', { on: tab === t.key }]" @click="setTab(t.key)">
          <i :class="['bi', t.icon]"></i> {{ t.label }} <span v-if="t.count != null" class="tc">{{ t.count }}</span>
        </button>
      </div>

      <!-- OVERVIEW -->
      <div v-if="tab === 'overview'" class="grid2">
        <div class="ui-card sec">
          <div class="sh">Account details</div>
          <dl class="dl">
            <template v-for="r in accountRows" :key="r[0]"><dt>{{ r[0] }}</dt><dd>{{ r[1] ?? '—' }}</dd></template>
          </dl>
        </div>
        <div class="ui-card sec">
          <div class="sh">Investment profile <span class="hint">answered at sign-up</span></div>
          <dl class="dl">
            <template v-for="r in profileRows" :key="r[0]"><dt>{{ r[0] }}</dt><dd>{{ r[1] ?? '—' }}</dd></template>
          </dl>
          <div class="sh mt">Share across groups</div>
          <SplitBar :rows="stakeSplit" empty="Not in any active group yet" />
          <div class="sh mt">Activity mix</div>
          <BarList :rows="activityBars" empty="No activity yet" />
        </div>
      </div>

      <!-- GROUPS -->
      <div v-if="tab === 'groups'" class="stack">
        <div v-if="!groups.length" class="ui-card ui-empty-state">Not a member of any property group.</div>
        <div v-for="g in groups" :key="g.group_id" class="ui-card gcard">
          <div class="gtop">
            <div>
              <div class="gname">{{ g.group_name }} <span class="lbl">{{ g.label }}</span></div>
              <div class="sub">
                <template v-if="g.property"><Link :href="`/properties/${g.property.id}`">{{ g.property.title }}</Link><template v-if="g.property.ref"> · {{ g.property.ref }}</template></template>
                <template v-else>No property linked</template>
                · {{ phaseLabel[g.phase] || g.phase }} <span class="dim">({{ g.group_status.replace(/_/g, ' ') }})</span>
              </div>
            </div>
            <span :class="['st', g.member_status === 'active' ? 'active' : 'inactive']">{{ g.member_status.replace(/_/g, ' ') }}</span>
          </div>
          <div class="gstats">
            <div><span>Share</span><b>{{ g.stake_pct }}%</b></div>
            <div><span>Fund invested</span><b>{{ inr(g.stake_inr) }}</b></div>
            <div><span>Property cost</span><b>{{ inr(g.property_cost) }}</b></div>
            <div><span>Income share to date</span><b :class="{ neg: g.income_share < 0 }">{{ g.income_share == null ? '—' : inr(g.income_share) }}</b></div>
            <div><span>Votes cast</span><b>{{ g.votes }}</b></div>
            <div><span>Joined</span><b>{{ fmt(g.joined_at) }}</b></div>
          </div>
          <div class="meter" :title="`${g.stake_pct}% of this property`"><span :style="{ width: Math.min(100, g.stake_pct) + '%' }"></span></div>
          <div class="docs">
            <span v-for="d in g.docs" :key="d.type" :class="['doc', d.signed ? 'ok' : (d.generated ? 'due' : 'na')]">
              <i :class="['bi', d.signed ? 'bi-check-circle-fill' : (d.generated ? 'bi-pen' : 'bi-dash-circle')]"></i>
              {{ d.label }}: {{ d.signed ? 'signed ' + fmt(d.signed_at) : (d.generated ? 'awaiting signature' : 'not issued yet') }}
            </span>
          </div>
          <Link :href="`/admin/groups/${g.group_id}`" class="ui-btn ui-btn-ghost ui-btn-sm">Open group <i class="bi bi-chevron-right"></i></Link>
        </div>
      </div>

      <!-- PROPERTIES -->
      <div v-if="tab === 'properties'" class="stack">
        <div class="ui-card sec">
          <div class="sh">Interest requests ("Want to invest") <span class="tc">{{ interests.length }}</span></div>
          <table v-if="interests.length"><thead><tr><th>Property</th><th class="num">Asked</th><th class="num">Approved</th><th>Status</th><th>Group</th><th>Sent</th></tr></thead>
            <tbody><tr v-for="(r, i) in interests" :key="i">
              <td><Link :href="`/properties/${r.property.id}`">{{ r.property.title }}</Link><div class="sub">{{ r.property.ref || '' }} {{ r.property.price_lacs ? '· ₹' + r.property.price_lacs + 'L' : '' }}</div></td>
              <td class="num">{{ r.requested_pct }}%</td><td class="num">{{ r.approved_pct != null ? r.approved_pct + '%' : '—' }}</td>
              <td><span :class="['st', stCls(r.status)]">{{ r.status }}</span></td><td>{{ r.group_name || '—' }}</td><td class="dim nowrap">{{ fmt(r.at) }}</td>
            </tr></tbody></table>
          <div v-else class="empty">No interest requests.</div>
        </div>
        <div class="grid2">
          <div class="ui-card sec">
            <div class="sh"><i class="bi bi-heart-fill like"></i> Saved / liked properties <span class="tc">{{ saved.length }}</span></div>
            <div v-for="(s, i) in saved" :key="i" class="li">
              <Link :href="`/properties/${s.property.id}`">{{ s.property.title }}</Link>
              <span class="dim">{{ s.property.price_lacs ? '₹' + s.property.price_lacs + 'L · ' : '' }}{{ fmt(s.at) }}</span>
            </div>
            <div v-if="!saved.length" class="empty">Nothing saved.</div>
          </div>
          <div class="ui-card sec">
            <div class="sh"><i class="bi bi-calendar-check"></i> Visit requests <span class="tc">{{ visits.length }}</span></div>
            <div v-for="(v, i) in visits" :key="i" class="li">
              <span><Link :href="`/properties/${v.property.id}`">{{ v.property.title }}</Link><div class="sub">{{ fmt(v.date) }} · {{ v.slot || '—' }}</div></span>
              <span :class="['st', stCls(v.status)]">{{ v.status }}</span>
            </div>
            <div v-if="!visits.length" class="empty">No visits requested.</div>
          </div>
        </div>
        <div class="ui-card sec">
          <div class="sh">Properties listed as seller <span class="tc">{{ listings.length }}</span></div>
          <table v-if="listings.length"><thead><tr><th>Property</th><th>Form stage</th><th>Review</th><th>Mobile OTP</th><th class="num">Documents</th><th>Created</th></tr></thead>
            <tbody><tr v-for="(l, i) in listings" :key="i">
              <td><Link :href="`/admin/property-listings/${l.property.id}`">{{ l.property.title }}</Link><div class="sub">{{ l.property.ref || '' }}</div></td>
              <td>Stage {{ l.stage }} of 3</td><td><span :class="['st', stCls(l.admin_status)]">{{ l.admin_status }}{{ l.live ? ' · live' : '' }}</span></td>
              <td>{{ l.otp_verified ? 'Verified' : 'Not verified' }}</td><td class="num">{{ l.documents }}</td><td class="dim nowrap">{{ fmt(l.at) }}</td>
            </tr></tbody></table>
          <div v-else class="empty">Has not listed a property.</div>
        </div>
        <div class="grid2">
          <div class="ui-card sec">
            <div class="sh">Service provider registrations</div>
            <div v-for="(p, i) in providers" :key="i" class="li"><span>{{ p.label }} · {{ p.company || p.contact || '—' }}</span><span :class="['st', stCls(p.status)]">{{ p.status }}</span></div>
            <div v-if="!providers.length" class="empty">Not registered as a provider.</div>
          </div>
          <div class="ui-card sec">
            <div class="sh">Testimonials</div>
            <div v-for="(t, i) in testimonials" :key="i" class="li"><span><span class="stars">{{ '★'.repeat(t.rating) }}<span class="off">{{ '★'.repeat(5 - t.rating) }}</span></span> {{ t.heading || t.body?.slice(0, 60) }}</span><span :class="['st', stCls(t.status)]">{{ t.status }}</span></div>
            <div v-if="!testimonials.length" class="empty">No testimonials.</div>
          </div>
        </div>
      </div>

      <!-- DOCUMENTS -->
      <div v-if="tab === 'documents'" class="stack">
        <div class="ui-card sec kyc">
          <div>
            <div class="sh">KYC documents</div>
            <div :class="['st', user.kyc_complete ? 'active' : 'pending', 'big']"><i :class="['bi', user.kyc_complete ? 'bi-patch-check-fill' : 'bi-hourglass-split']"></i> {{ user.kyc_complete ? 'Verified' : 'Pending verification' }}</div>
            <div class="sub mt-s">PAN {{ user.pan_verified ? 'verified' : 'not verified' }} · Mobile {{ user.phone_verified_at ? 'verified ' + fmt(user.phone_verified_at) : 'not verified' }}
              <template v-if="user.kyc_reviewed_at"> · Last reviewed {{ fmt(user.kyc_reviewed_at) }}{{ user.kyc_reviewed_by ? ' by ' + user.kyc_reviewed_by : '' }}</template></div>
          </div>
          <div v-if="canModerate">
            <button v-if="!user.kyc_complete" class="ui-btn ui-btn-primary ui-btn-sm" :disabled="busy" @click="setKyc(true)"><i class="bi bi-patch-check"></i> Mark documents verified</button>
            <button v-else class="ui-btn ui-btn-outline ui-btn-sm" :disabled="busy" @click="setKyc(false)"><i class="bi bi-arrow-counterclockwise"></i> Mark as pending</button>
          </div>
        </div>
        <div class="ui-card sec">
          <div class="sh">Group legal documents <span class="hint">consensus → deal → registration</span></div>
          <table v-if="groups.length"><thead><tr><th>Group</th><th v-for="d in docTypes" :key="d">{{ d }}</th></tr></thead>
            <tbody><tr v-for="g in groups" :key="g.group_id"><td>{{ g.group_name }}</td>
              <td v-for="d in g.docs" :key="d.type"><span :class="['doc', d.signed ? 'ok' : (d.generated ? 'due' : 'na')]">
                <i :class="['bi', d.signed ? 'bi-check-circle-fill' : (d.generated ? 'bi-pen' : 'bi-dash-circle')]"></i>
                {{ d.signed ? 'Signed ' + fmt(d.signed_at) : (d.generated ? 'Awaiting signature' : 'Not issued') }}</span></td>
            </tr></tbody></table>
          <div v-else class="empty">No group documents.</div>
        </div>
        <div class="ui-card sec">
          <div class="sh">Documents uploaded for their listings <span class="tc">{{ listingDocs.length }}</span></div>
          <div v-for="(d, i) in listingDocs" :key="i" class="li">
            <span><i class="bi bi-file-earmark-text"></i> {{ (d.type || 'document').replace(/_/g, ' ') }} <span class="dim">· {{ d.ref || '' }}</span></span>
            <span><a v-if="d.url" :href="d.url" target="_blank" rel="noopener">Open</a> <span class="dim">{{ fmt(d.at) }}</span></span>
          </div>
          <div v-if="!listingDocs.length" class="empty">No listing documents.</div>
        </div>
      </div>

      <!-- ACTIVITY -->
      <div v-if="tab === 'activity'" class="ui-card sec">
        <div class="sh">Voting & stake history <span class="hint">latest 60</span></div>
        <div v-for="(a, i) in activity" :key="i" class="tl-row">
          <span class="tl-dot" :style="{ background: actColor(a.type) }"></span>
          <div class="tl-body"><b>{{ actLabel(a) }}</b> <span class="dim">in {{ a.group }}</span>
            <div class="sub">{{ fmt(a.at, true) }}</div></div>
        </div>
        <div v-if="!activity.length" class="empty">No voting or stake activity yet.</div>
      </div>

      <!-- WARNINGS -->
      <div v-if="tab === 'warnings'" class="grid2">
        <div class="ui-card sec">
          <div class="sh">Warnings sent <span class="tc">{{ warnings.length }}</span></div>
          <div v-for="w in warnings" :key="w.id" :class="['warn', w.level]">
            <div class="wtop"><span class="wl">{{ levelLabel[w.level] }}</span><span class="dim">{{ fmt(w.at, true) }} · {{ w.by }}</span></div>
            <div class="wm">{{ w.message }}</div>
            <div class="sub">{{ w.read_at ? 'Read by user ' + ago(w.read_at) : 'Not read yet' }}</div>
          </div>
          <div v-if="!warnings.length" class="empty">No warnings sent.</div>
          <button v-if="canModerate" class="ui-btn ui-btn-outline ui-btn-sm mt" @click="modal = 'warn'"><i class="bi bi-plus-lg"></i> New warning</button>
        </div>
        <div class="ui-card sec">
          <div class="sh">Admin action log</div>
          <div v-for="(a, i) in audit" :key="i" class="li"><span>{{ auditLabel[a.action] || a.action }}<div v-if="a.meta?.reason || a.meta?.message" class="sub">{{ a.meta.reason || a.meta.message }}</div></span><span class="dim nowrap">{{ a.by }} · {{ fmt(a.at) }}</span></div>
          <div v-if="!audit.length" class="empty">No admin actions on this account.</div>
        </div>
      </div>

      <!-- Modals -->
      <div v-if="modal" class="ov" @click.self="modal = null">
        <div class="ui-card dlg" role="dialog" aria-modal="true">
          <template v-if="modal === 'warn'">
            <div class="dt">Send a warning to {{ user.name }}</div>
            <p class="dim small">The user sees this message in a banner on every page until they acknowledge it.</p>
            <div class="lvls">
              <label v-for="(l, k) in levelLabel" :key="k" :class="['lvl', k, { on: warnForm.level === k }]"><input v-model="warnForm.level" type="radio" :value="k" /> {{ l }}</label>
            </div>
            <div class="tlab">Quick messages</div>
            <div class="templ">
              <button v-for="t in templates" :key="t.label" type="button" class="tchip" @click="warnForm.message = t.text">{{ t.label }}</button>
            </div>
            <textarea v-model="warnForm.message" class="ui-form-control" rows="5" maxlength="1000" placeholder="Write the warning message…"></textarea>
            <div class="cnt">{{ warnForm.message.length }}/1000</div>
            <div class="da"><button class="ui-btn ui-btn-ghost ui-btn-sm" @click="modal = null">Cancel</button>
              <button class="ui-btn ui-btn-primary ui-btn-sm" :disabled="busy || warnForm.message.trim().length < 5" @click="sendWarn"><i class="bi bi-send"></i> Send warning</button></div>
          </template>
          <template v-else-if="modal === 'restrict'">
            <div class="dt">Restrict {{ user.name }}?</div>
            <p class="dim small">They can still sign in and view pages, but cannot vote, invest, list, chat, sign or change anything until you lift the restriction.</p>
            <textarea v-model="restrictForm.reason" class="ui-form-control" rows="4" maxlength="500" placeholder="Reason (shown to the user)"></textarea>
            <label class="chk"><input v-model="restrictForm.notify" type="checkbox" /> Also send the reason as a final warning</label>
            <div class="da"><button class="ui-btn ui-btn-ghost ui-btn-sm" @click="modal = null">Cancel</button>
              <button class="ui-btn ui-btn-sm danger" :disabled="busy || restrictForm.reason.trim().length < 5" @click="restrict"><i class="bi bi-slash-circle"></i> Restrict user</button></div>
          </template>
        </div>
      </div>
    </div>
  </AppLayout>
</template>

<script setup>
import { computed, reactive, ref } from 'vue'
import { Link, router } from '@inertiajs/vue3'
import AppLayout from '@/Layouts/AppLayout.vue'
import SplitBar from '@/Components/Charts/SplitBar.vue'
import BarList from '@/Components/Charts/BarList.vue'
import { SERIES } from '@/Components/Charts/palette.js'

const props = defineProps({
  user: Object, stats: Object, groups: Array, interests: Array, saved: Array, visits: Array, listings: Array,
  listingDocs: Array, providers: Array, testimonials: Array, activity: Array, warnings: Array, audit: Array,
  canModerate: Boolean, moderateBlock: String,
})

const backHref = computed(() => props.user.is_admin_account ? '/admin/users?tab=admins' : '/admin/users')
const TABKEY = 'adminUserTab'
const tab = ref(sessionStorage.getItem(TABKEY) || 'overview')
function setTab(t) { tab.value = t; sessionStorage.setItem(TABKEY, t) }
const tabs = computed(() => [
  { key: 'overview', label: 'Overview', icon: 'bi-person-vcard' },
  { key: 'groups', label: 'Groups & shares', icon: 'bi-people', count: props.groups.length },
  { key: 'properties', label: 'Properties', icon: 'bi-house', count: props.interests.length + props.saved.length + props.visits.length + props.listings.length },
  { key: 'documents', label: 'Documents', icon: 'bi-file-earmark-check', count: props.stats.docs_pending || null },
  { key: 'activity', label: 'Activity', icon: 'bi-activity', count: props.activity.length },
  { key: 'warnings', label: 'Warnings', icon: 'bi-exclamation-triangle', count: props.warnings.length },
])

const statusKey = computed(() => props.user.restricted ? 'restricted' : (props.user.is_admin_account ? (props.user.is_admin ? 'active' : 'inactive') : (props.user.active ? 'active' : 'inactive')))
const statusText = computed(() => ({ restricted: 'Restricted', active: 'Active', inactive: props.user.is_admin_account ? 'Deactivated' : 'Inactive' })[statusKey.value])
const statusIcon = { active: 'bi-circle-fill', inactive: 'bi-moon-fill', restricted: 'bi-slash-circle-fill' }

const kpis = computed(() => {
  const s = props.stats
  return [
    { label: 'Fund invested', value: inr(s.invested_inr), hint: `${s.groups_active} active group${s.groups_active === 1 ? '' : 's'}`, icon: 'bi-cash-stack' },
    { label: 'Average share', value: s.avg_stake_pct + '%', hint: `in ${s.groups_total} group${s.groups_total === 1 ? '' : 's'} overall`, icon: 'bi-pie-chart' },
    { label: 'Income share', value: inr(s.income_share), hint: 'rent minus costs, by share', icon: 'bi-graph-up-arrow' },
    { label: 'Votes cast', value: s.votes, hint: `${props.user.rounds_completed} rounds completed`, icon: 'bi-check2-square' },
    { label: 'Interests', value: s.interests, hint: `${s.interests_pending} pending · ${s.saved} saved`, icon: 'bi-hand-index' },
    { label: 'Documents', value: `${s.docs_signed} signed`, hint: s.docs_pending ? `${s.docs_pending} awaiting signature` : 'none pending', icon: 'bi-pen' },
  ]
})

const accountRows = computed(() => {
  const u = props.user
  return [
    ['Full name', u.name], ['Mobile', u.phone ? '+' + u.phone : null], ['Email', u.email], ['City', u.city],
    ['Main role', u.role_label], ['Account type', u.entity_type ? u.entity_type.replace(/_/g, ' ') : null],
    ...(u.is_admin_account ? [['Admin ID', u.username], ['Admin role', u.admin_role], ['Last admin login', u.last_admin_login_at ? fmt(u.last_admin_login_at, true) : 'Never']] : []),
    ['Mobile verified', u.phone_verified_at ? fmt(u.phone_verified_at, true) : 'No'],
    ['Joined', fmt(u.created_at, true)], ['Last seen', u.last_seen_at ? fmt(u.last_seen_at, true) : 'Never'],
    ['Profile last updated', fmt(u.updated_at, true)],
  ]
})
const profileRows = computed(() => {
  const u = props.user
  return [
    ['Money ready to invest', u.liquidity], ['Looking for', u.interest], ['Co-owning with others', u.joint],
    ['Preferred app style', u.ui_flow ? (u.ui_flow === 'swipe' ? 'Swipe (Gen Z)' : 'Classic') : null],
    ['Consensus score (XP)', u.consensus_score],
  ]
})
const stakeSplit = computed(() => props.groups.filter(g => g.member_status === 'active' && g.stake_inr)
  .slice(0, 7).map((g, i) => ({ label: g.group_name, value: Math.round(g.stake_inr), color: SERIES[i] })))
const activityBars = computed(() => [
  { label: 'Votes cast', value: props.stats.votes }, { label: 'Interest requests', value: props.stats.interests },
  { label: 'Saved properties', value: props.stats.saved }, { label: 'Visit requests', value: props.stats.visits },
  { label: 'Listings', value: props.stats.listings },
].filter(r => r.value > 0))

const docTypes = ['Consensus record', 'Deal record', 'Registration record']
const phaseLabel = { forming: 'Forming', consensus: 'Consensus', resolution: 'Resolution', stake: 'Stake check', buying: 'Buying', agreement: 'Agreement', complete: 'Complete' }
const levelLabel = { notice: 'Notice', warning: 'Warning', final: 'Final warning' }
const auditLabel = { 'user.restrict': 'Restricted the account', 'user.unrestrict': 'Lifted the restriction', 'user.warn': 'Sent a warning',
  'user.kyc_verify': 'Marked documents verified', 'user.kyc_unverify': 'Marked documents pending' }
const templates = [
  { label: 'Respectful chat', text: 'Please keep conversations in the group chat respectful. Repeated abusive messages will lead to your account being restricted.' },
  { label: 'Incomplete profile', text: 'Your profile details look incomplete or incorrect. Please update them within 7 days so we can keep your account active.' },
  { label: 'KYC pending', text: 'Your KYC documents are still pending. Please upload valid documents to continue investing on WeGrowTogetherr.' },
  { label: 'Terms violation', text: 'We noticed activity that breaks our terms of use. Please review the terms; further violations may restrict your account.' },
]
const stCls = s => ({ approved: 'active', confirmed: 'active', succeeded: 'active', pending: 'pending', countered: 'pending', rejected: 'restricted', declined: 'restricted' })[s] || 'inactive'
const actLabel = a => {
  if (a.type === 'vote') return `Voted ${a.option?.toUpperCase() || ''} on ${a.question || 'question'}${a.round ? ' (round ' + a.round + ')' : ''}`
  if (a.type === 'batna') return `BATNA answer "${a.value}" on ${a.question}`
  if (a.type === 'maq') return `MAQ answer "${a.value}" on ${a.question}`
  if (a.type === 'maq_consent') return `MAQ consent: ${a.value} on ${a.question}`
  if (a.type === 'stake_initial') return `Starting share set to ${a.value}%`
  if (a.type === 'stake_change') return `Share changed ${a.value}%`
  return `${a.type.replace(/_/g, ' ')}${a.value ? ': ' + a.value : ''}`
}
const actColor = t => ({ vote: SERIES[0], batna: SERIES[1], maq: SERIES[2], maq_consent: SERIES[2], stake_initial: SERIES[3], stake_change: SERIES[3] })[t] || '#94a3b8'

const modal = ref(null)
const busy = ref(false)
const warnForm = reactive({ level: 'warning', message: '' })
const restrictForm = reactive({ reason: '', notify: true })
const opts = { preserveScroll: true, onStart: () => { busy.value = true }, onFinish: () => { busy.value = false } }
function sendWarn() { router.post(`/admin/users/${props.user.id}/warn`, { ...warnForm }, { ...opts, onSuccess: () => { modal.value = null; warnForm.message = '' } }) }
function restrict() { router.post(`/admin/users/${props.user.id}/restrict`, { ...restrictForm }, { ...opts, onSuccess: () => { modal.value = null; restrictForm.reason = '' } }) }
function unrestrict() { if (confirm(`Lift the restriction on ${props.user.name}?`)) router.post(`/admin/users/${props.user.id}/unrestrict`, {}, opts) }
function setKyc(v) { router.post(`/admin/users/${props.user.id}/kyc`, { verified: v }, opts) }

const initials = n => (n || '?').split(/\s+/).map(w => w[0]).slice(0, 2).join('').toUpperCase()
const avatarBg = n => SERIES[[...(n || '')].reduce((a, ch) => a + ch.charCodeAt(0), 0) % SERIES.length]
function fmt(d, time = false) {
  if (!d) return '—'
  const o = { day: 'numeric', month: 'short', year: 'numeric' }
  if (time) Object.assign(o, { hour: 'numeric', minute: '2-digit' })
  return new Date(d.length === 10 ? d + 'T00:00:00' : d).toLocaleString('en-IN', o)
}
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
  if (v == null) return '—'
  const n = Math.abs(v), sign = v < 0 ? '−' : ''
  if (n >= 1e7) return sign + '₹' + (n / 1e7).toFixed(2).replace(/\.?0+$/, '') + ' Cr'
  if (n >= 1e5) return sign + '₹' + (n / 1e5).toFixed(2).replace(/\.?0+$/, '') + ' L'
  return sign + '₹' + Math.round(n).toLocaleString('en-IN')
}
</script>

<style scoped>
.ud { padding: 4px 0 60px; }
.back { display: inline-flex; gap: 6px; align-items: center; font-size: 13px; color: var(--text-2); margin-bottom: 12px; text-decoration: none; }
.back:hover { color: var(--primary-text); }
.mb { margin-bottom: 12px; } .mt { margin-top: 16px; } .mt-s { margin-top: 6px; }
.small { font-size: 13px; } .dim { color: var(--text-2); } .nowrap { white-space: nowrap; }
.sub { font-size: 12px; color: var(--text-2); }

.hero { display: flex; gap: 16px; align-items: flex-start; padding: 18px; margin-bottom: 14px; flex-wrap: wrap; }
.av { width: 58px; height: 58px; border-radius: 50%; color: #fff; display: grid; place-items: center; font-size: 20px; font-weight: 700; flex-shrink: 0; }
.hero-main { flex: 1; min-width: 260px; }
.hn { font-size: 20px; font-weight: 700; color: var(--text); display: flex; flex-wrap: wrap; align-items: center; gap: 8px; }
.hm { display: flex; flex-wrap: wrap; gap: 4px 16px; margin-top: 6px; font-size: 13px; color: var(--text-2); }
.hm .bi { margin-right: 3px; }
.hero-act { display: flex; gap: 8px; flex-wrap: wrap; align-items: center; max-width: 320px; }
.danger { background: #dc3c3d; color: #fff; border: 1px solid #dc3c3d; }
.danger:hover { background: #b42323; }
.restrict-box { margin-top: 12px; display: flex; gap: 10px; padding: 10px 12px; border-radius: 8px; background: #fde8e8; color: #8b1c1c; font-size: 13px; }
.restrict-box .bi { margin-top: 2px; }
.rr { margin-top: 3px; font-weight: 600; }

.st { display: inline-flex; align-items: center; gap: 5px; font-size: 12px; font-weight: 600; padding: 3px 9px; border-radius: 12px; white-space: nowrap; text-transform: capitalize; }
.st .bi { font-size: 10px; }
.st.big { font-size: 14px; padding: 5px 12px; } .st.big .bi { font-size: 13px; }
.st.active { background: #e7f7ea; color: #087a1b; }
.st.inactive { background: #f1f5f9; color: #475569; }
.st.restricted { background: #fde8e8; color: #b42323; }
.st.pending { background: #fff1e8; color: #b4501f; }

.kpis { display: grid; grid-template-columns: repeat(6, minmax(0, 1fr)); gap: 10px; margin-bottom: 16px; }
@media (max-width: 1300px) { .kpis { grid-template-columns: repeat(3, minmax(0, 1fr)); } }
@media (max-width: 640px) { .kpis { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
.kpi { padding: 12px 14px; }
.kl { font-size: 12px; font-weight: 600; color: var(--text-2); }
.kv { font-size: 22px; font-weight: 700; color: var(--text); margin: 2px 0; font-variant-numeric: tabular-nums; white-space: nowrap; }
.kh { font-size: 12px; color: var(--subtle); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }

.tabs { display: flex; gap: 2px; border-bottom: 1px solid var(--border); margin-bottom: 14px; overflow-x: auto; }
.tab { display: inline-flex; align-items: center; gap: 7px; padding: 10px 14px; background: none; border: 0; border-bottom: 2px solid transparent; margin-bottom: -1px;
  font-size: 14px; font-weight: 600; color: var(--text-2); cursor: pointer; white-space: nowrap; }
.tab:hover { color: var(--text); }
.tab.on { color: var(--primary-text); border-bottom-color: var(--primary); }
.tc { font-size: 12px; padding: 1px 7px; border-radius: 10px; background: #f1f5f9; color: var(--text-2); font-weight: 600; }

.grid2 { display: grid; grid-template-columns: 1fr 1fr; gap: 14px; }
@media (max-width: 1000px) { .grid2 { grid-template-columns: 1fr; } }
.stack { display: flex; flex-direction: column; gap: 14px; }
.sec { padding: 16px; }
.sh { font-size: 13px; font-weight: 700; color: var(--text); margin-bottom: 10px; display: flex; align-items: center; gap: 8px; }
.hint { font-size: 12px; font-weight: 400; color: var(--subtle); }
.dl { display: grid; grid-template-columns: 180px 1fr; gap: 8px 12px; margin: 0; font-size: 13px; }
.dl dt { color: var(--text-2); } .dl dd { margin: 0; color: var(--text); font-weight: 500; word-break: break-word; }
.empty { font-size: 13px; color: var(--subtle); padding: 8px 0; }
.li { display: flex; justify-content: space-between; gap: 10px; align-items: center; padding: 8px 0; border-bottom: 1px solid var(--border); font-size: 13px; }
.li:last-child { border-bottom: 0; }
.like { color: #ec4647; }
.stars { color: #f2a600; letter-spacing: 1px; } .stars .off { color: #e2e8f0; }

table { width: 100%; border-collapse: collapse; font-size: 13px; }
th { text-align: left; font-size: 11px; font-weight: 700; letter-spacing: .05em; text-transform: uppercase; color: var(--text-2); padding: 8px 10px; border-bottom: 1px solid var(--border); white-space: nowrap; }
td { padding: 9px 10px; border-bottom: 1px solid var(--border); vertical-align: middle; }
.num { text-align: right; font-variant-numeric: tabular-nums; }

.gcard { padding: 16px; display: flex; flex-direction: column; gap: 12px; align-items: flex-start; }
.gtop { display: flex; justify-content: space-between; gap: 12px; width: 100%; }
.gname { font-size: 16px; font-weight: 700; color: var(--text); }
.lbl { font-size: 12px; font-weight: 700; padding: 1px 7px; border-radius: 6px; background: #eef4fd; color: #1c5fae; margin-left: 6px; }
.gstats { display: grid; grid-template-columns: repeat(6, minmax(0, 1fr)); gap: 10px; width: 100%; }
@media (max-width: 1100px) { .gstats { grid-template-columns: repeat(3, minmax(0, 1fr)); } }
.gstats div { display: flex; flex-direction: column; gap: 2px; }
.gstats span { font-size: 12px; color: var(--text-2); }
.gstats b { font-size: 15px; color: var(--text); font-variant-numeric: tabular-nums; }
.gstats b.neg { color: #b42323; }
.meter { width: 100%; height: 6px; border-radius: 3px; background: #eef2f7; overflow: hidden; }
.meter span { display: block; height: 100%; background: #257de0; border-radius: 3px; }
.docs { display: flex; flex-wrap: wrap; gap: 6px; }
.doc { display: inline-flex; align-items: center; gap: 5px; font-size: 12px; padding: 3px 9px; border-radius: 12px; white-space: nowrap; }
.doc.ok { background: #e7f7ea; color: #087a1b; }
.doc.due { background: #fff1e8; color: #b4501f; font-weight: 600; }
.doc.na { background: #f1f5f9; color: #64748b; }
.kyc { display: flex; justify-content: space-between; align-items: center; gap: 12px; flex-wrap: wrap; }

.tl-row { display: flex; gap: 12px; padding: 8px 0; position: relative; }
.tl-row:not(:last-child)::before { content: ''; position: absolute; left: 4px; top: 22px; bottom: -8px; width: 2px; background: #eef2f7; }
.tl-dot { width: 10px; height: 10px; border-radius: 50%; margin-top: 5px; flex-shrink: 0; box-shadow: 0 0 0 2px var(--surface, #fff); }
.tl-body { font-size: 13px; }

.warn { border-left: 3px solid #fbb315; background: #fffaeb; padding: 10px 12px; border-radius: 6px; margin-bottom: 8px; }
.warn.notice { border-color: #257de0; background: #eef4fd; }
.warn.final { border-color: #dc3c3d; background: #fdeeee; }
.wtop { display: flex; justify-content: space-between; gap: 8px; font-size: 12px; }
.wl { font-weight: 700; text-transform: uppercase; letter-spacing: .04em; }
.wm { font-size: 14px; margin: 4px 0; color: var(--text); white-space: pre-wrap; }

.ov { position: fixed; inset: 0; background: rgba(15,23,42,.45); display: grid; place-items: center; z-index: 200; padding: 16px; }
.dlg { width: min(540px, 100%); padding: 20px; display: flex; flex-direction: column; gap: 10px; }
.dt { font-size: 17px; font-weight: 700; color: var(--text); }
.dlg p { margin: 0; }
.lvls { display: flex; gap: 8px; }
.lvl { flex: 1; text-align: center; padding: 8px; border: 1px solid var(--border); border-radius: 8px; font-size: 13px; font-weight: 600; cursor: pointer; }
.lvl input { display: none; }
.lvl.on.notice { border-color: #257de0; background: #eef4fd; color: #1c5fae; }
.lvl.on.warning { border-color: #f2a600; background: #fffaeb; color: #8a5b00; }
.lvl.on.final { border-color: #dc3c3d; background: #fdeeee; color: #b42323; }
.templ { display: flex; flex-wrap: wrap; gap: 4px; }
.tlab { font-size: 12px; font-weight: 600; color: var(--text-2); margin-bottom: -4px; }
.tchip { font-size: 12px; font-weight: 600; padding: 4px 10px; border-radius: 14px; border: 1px solid var(--border); background: var(--surface, #fff); color: var(--text); cursor: pointer; }
.tchip:hover { border-color: var(--primary); color: var(--primary-text); }
.cnt { text-align: right; font-size: 12px; color: var(--subtle); margin-top: -6px; }
.chk { font-size: 13px; display: flex; gap: 8px; align-items: center; color: var(--text); }
.da { display: flex; justify-content: flex-end; gap: 8px; }
</style>
