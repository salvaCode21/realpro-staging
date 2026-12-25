<template>
  <div class="shell">
    <!-- ================= Top bar ================= -->
    <header class="topbar">
      <div class="topbar-inner">
        <Link href="/" class="brand" aria-label="WeGrowTogetherr home">
          <img src="/images/logo.jpg" alt="" class="brand-logo" />
          <span class="brand-name">We<span>Grow</span>Togetherr</span>
        </Link>

        <!-- Dashboards (member + admin) show only the logo and the right-side actions. -->
        <nav v-if="!dashboardView" class="mainnav" :class="{ open: mobileOpen }" aria-label="Main">
          <Link href="/properties" class="navlink" :class="{ active: isActive('/properties') || isActive('/discover') }">Properties</Link>

          <div class="dropdown" @mouseenter="openMenu = 'services'" @mouseleave="openMenu = null">
            <button class="navlink" :class="{ active: isActive('/resources') }" @click="toggle('services')" :aria-expanded="openMenu === 'services'">
              Services <i class="bi bi-chevron-down caret"></i>
            </button>
            <div v-show="openMenu === 'services'" class="menu menu-wide">
              <div class="menu-col">
                <div class="menu-head">Professional services</div>
                <Link v-for="s in servicesPrimary" :key="s.href" :href="s.href" class="menu-item">
                  <i :class="['bi', s.icon]"></i>
                  <span><b>{{ s.label }}</b><small>{{ s.hint }}</small></span>
                </Link>
              </div>
              <div class="menu-col">
                <div class="menu-head">Partners & capital</div>
                <Link v-for="s in servicesPartners" :key="s.href" :href="s.href" class="menu-item">
                  <i :class="['bi', s.icon]"></i>
                  <span><b>{{ s.label }}</b><small>{{ s.hint }}</small></span>
                </Link>
              </div>
            </div>
          </div>

          <Link href="/faq/what-is-unique" class="navlink" :class="{ active: url.startsWith('/faq/what-is-unique') }">Why Us</Link>
          <Link href="/faq" class="navlink" :class="{ active: isActive('/faq') && !url.startsWith('/faq/what-is-unique') }">FAQ</Link>
          <Link href="/about-us" class="navlink" :class="{ active: isActive('/about-us') }">About</Link>
          <Link href="/contact" class="navlink" :class="{ active: isActive('/contact') }">Contact</Link>

          <!-- Mobile-only account links -->
          <div class="mobile-only mobile-account">
            <template v-if="user && !publicPage">
              <Link href="/dashboard" class="navlink"><i class="bi bi-speedometer2"></i> Dashboard</Link>
              <Link v-if="user.is_admin" href="/admin" class="navlink"><i class="bi bi-shield-lock"></i> Admin</Link>
              <Link href="/logout" method="post" as="button" class="navlink logout-btn"><i class="bi bi-box-arrow-right"></i> Log out</Link>
            </template>
            <Link v-else href="/login" class="navlink"><i class="bi bi-box-arrow-in-right"></i> Sign in</Link>
          </div>
        </nav>

        <div class="actions">
          <Link href="/create-your-growth-story" class="ui-btn ui-btn-primary ui-btn-sm cta">
            <i class="bi bi-plus-lg"></i><span>Create Your Growth Story</span>
          </Link>

          <template v-if="user && !publicPage">
            <!-- Reminders bell -- dashboard only (the page sends `tracker`); lists every
                 pending consensus action across the member's properties. -->
            <div v-if="reminderTabs" class="dropdown" @mouseleave="openMenu = openMenu === 'bell' ? null : openMenu">
              <button :class="['iconbtn', 'bell-btn', { ringing: reminders.length }]" @click="toggle('bell')"
                :aria-expanded="openMenu === 'bell'" :title="reminders.length ? reminders.length + ' reminders' : 'No reminders'" aria-label="Reminders">
                <i :class="['bi', reminders.length ? 'bi-bell-fill' : 'bi-bell']"></i>
                <span v-if="reminders.length" class="bell-count">{{ reminders.length }}</span>
              </button>
              <div v-show="openMenu === 'bell'" class="menu menu-right bell-menu">
                <div class="bell-head">
                  <span>Reminders</span>
                  <span v-if="reminders.length" class="bell-head-count">{{ reminders.length }} pending</span>
                </div>
                <div v-if="!reminders.length" class="bell-empty"><i class="bi bi-check2-circle"></i> You're all caught up</div>
                <Link v-for="(r, i) in reminders" :key="i" :href="r.url || '/dashboard'" class="bell-item" @click="openMenu = null">
                  <span class="bell-stage">{{ r.stage }}</span>
                  <span class="bell-text">
                    <b>{{ r.cta || r.stage }}</b>
                    <small>{{ r.tab }} · {{ r.title }}</small>
                    <small class="bell-note">{{ r.note }}</small>
                  </span>
                </Link>
              </div>
            </div>

            <Link href="/dashboard" class="iconbtn desktop-only" :class="{ active: isActive('/dashboard') }" title="Dashboard">
              <i class="bi bi-grid-1x2"></i>
            </Link>
            <Link v-if="user.is_admin" href="/admin" class="iconbtn desktop-only" :class="{ active: isActive('/admin') }" title="Admin console">
              <i class="bi bi-shield-lock"></i>
            </Link>

            <div class="dropdown" @mouseleave="openMenu = openMenu === 'user' ? null : openMenu">
              <button class="avatar-btn" @click="toggle('user')" :aria-expanded="openMenu === 'user'">
                <span class="avatar">{{ initials }}</span>
                <span class="avatar-name desktop-only">{{ firstName }}</span>
                <i class="bi bi-chevron-down caret desktop-only"></i>
              </button>
              <div v-show="openMenu === 'user'" class="menu menu-right user-menu">
                <div class="um-head">
                  <span class="avatar avatar-lg">{{ initials }}</span>
                  <div>
                    <div class="um-name">{{ user.name }}</div>
                    <div class="um-sub">{{ user.city || 'Member' }}</div>
                  </div>
                </div>
                <div class="um-level">
                  <div class="um-level-row">
                    <span class="ui-badge ui-badge-primary"><i class="bi bi-award"></i> {{ userLevel }}</span>
                    <span class="um-xp">{{ xp }} XP</span>
                  </div>
                  <div class="xp-bar"><div class="xp-fill" :style="{ width: xpPct + '%' }"></div></div>
                  <div class="um-badges">
                    <span v-for="b in badges" :key="b.id" :class="['um-badge', { earned: b.earned }]" :title="b.name + (b.earned ? '' : ' (locked)')">
                      <i :class="['bi', b.icon]"></i>
                    </span>
                  </div>
                </div>
                <div class="menu-sep"></div>
                <Link href="/dashboard" class="menu-item compact"><i class="bi bi-grid-1x2"></i> My dashboard</Link>
                <a class="menu-item compact" @click="goInvest"><i class="bi bi-buildings"></i> Invest in a property</a>
                <Link href="/sell" class="menu-item compact"><i class="bi bi-house-up"></i> My listings</Link>
                <Link v-if="user.is_admin" href="/admin" class="menu-item compact"><i class="bi bi-shield-lock"></i> Admin console</Link>
                <div class="menu-sep"></div>
                <Link href="/logout" method="post" as="button" class="menu-item compact logout-btn"><i class="bi bi-box-arrow-right"></i> Log out</Link>
              </div>
            </div>
          </template>
          <Link v-else-if="!publicPage" href="/login" class="ui-btn ui-btn-outline ui-btn-sm desktop-only">Sign in</Link>

          <button v-if="!dashboardView" class="iconbtn mobile-only" @click="mobileOpen = !mobileOpen" :aria-expanded="mobileOpen" aria-label="Menu">
            <i :class="['bi', mobileOpen ? 'bi-x-lg' : 'bi-list']"></i>
          </button>
        </div>
      </div>
    </header>

    <!-- ================= Body ================= -->
    <div v-if="adminView" class="admin-wrap">
      <aside class="sidebar" :class="{ open: sidebarOpen }">
        <div v-if="user.admin" class="side-who">
          <div class="side-who-name">{{ user.admin.username || user.name }}</div>
          <div class="side-who-role">{{ user.admin.role || 'No role assigned' }}</div>
        </div>
        <div v-for="grp in adminNav" :key="grp.title" class="side-group">
          <div class="side-title">{{ grp.title }}</div>
          <Link v-for="item in grp.items" :key="item.href" :href="item.href" class="side-link" :class="{ active: adminActive(item) }">
            <i :class="['bi', item.icon]"></i><span>{{ item.label }}</span>
          </Link>
        </div>
      </aside>
      <main class="admin-main">
        <button class="ui-btn ui-btn-outline ui-btn-sm side-toggle" @click="sidebarOpen = !sidebarOpen">
          <i class="bi bi-layout-sidebar"></i> Admin menu
        </button>
        <slot />
      </main>
    </div>
    <!-- Member dashboard: same left-sidebar layout as the admin console. -->
    <div v-else-if="memberView" class="admin-wrap">
      <aside class="sidebar" :class="{ open: sidebarOpen }">
        <div class="side-who">
          <div class="side-who-name">{{ user.name }}</div>
          <div class="side-who-role">{{ roleName }}</div>
        </div>
        <div v-for="grp in memberNav" :key="grp.title" class="side-group">
          <div class="side-title">{{ grp.title }}</div>
          <template v-for="item in grp.items" :key="item.label">
            <a v-if="item.action" href="#" class="side-link" @click.prevent="item.action()">
              <i :class="['bi', item.icon]"></i><span>{{ item.label }}</span>
              <span v-if="item.count" class="side-count">{{ item.count }}</span>
            </a>
            <Link v-else :href="item.href" :method="item.method || 'get'" :as="item.method ? 'button' : 'a'"
              class="side-link" :class="{ active: adminActive(item), 'side-btn': item.method }">
              <i :class="['bi', item.icon]"></i><span>{{ item.label }}</span>
            </Link>
          </template>
        </div>
      </aside>
      <main class="admin-main">
        <button class="ui-btn ui-btn-outline ui-btn-sm side-toggle" @click="sidebarOpen = !sidebarOpen">
          <i class="bi bi-layout-sidebar"></i> My menu
        </button>
        <MemberNotice />
        <slot />
      </main>
    </div>
    <main v-else class="main" :class="{ 'full-bleed': fullBleed }">
      <MemberNotice v-if="!publicPage" :class="{ 'mn-pad': fullBleed }" />
      <slot />
    </main>

    <SiteFooter v-if="!dashboardView" />
  </div>
</template>

<script setup>
import { computed, ref, watch } from 'vue'
import { Link, router, usePage } from '@inertiajs/vue3'
import SiteFooter from '@/Components/SiteFooter.vue'
import MemberNotice from '@/Components/MemberNotice.vue'

const props = defineProps({
  // Pre-auth screens (register / OTP): never show account details, even if a stale
  // session exists in the browser (see the 9 Dec 2026 identity-leak fix).
  publicPage: { type: Boolean, default: false },
  // Marketing pages that manage their own full-width sections (home, growth story).
  fullBleed: { type: Boolean, default: false },
})

const page = usePage()
const url = computed(() => page.url || '/')
const user = computed(() => page.props.auth?.user ?? null)
const firstName = computed(() => user.value?.name?.split(' ')[0] ?? '')
const initials = computed(() => (user.value?.name || '?').split(' ').filter(Boolean).slice(0, 2).map(p => p[0].toUpperCase()).join(''))
const xp = computed(() => user.value?.xp ?? 0)
const xpPct = computed(() => Math.min(100, Math.round((xp.value / 600) * 100)))

const userLevel = computed(() => {
  if (xp.value >= 500) return 'Co-Owner'
  if (xp.value >= 300) return 'Strategist'
  if (xp.value >= 100) return 'Investor'
  return 'Newcomer'
})
const badges = computed(() => [
  { id: 'b0', icon: 'bi-person-vcard', name: 'Identity Verified', earned: xp.value >= 50 },
  { id: 'b1', icon: 'bi-people', name: 'Squad Goals', earned: xp.value >= 150 },
  { id: 'b2', icon: 'bi-diagram-3', name: 'Strategist', earned: xp.value >= 280 },
  { id: 'b3', icon: 'bi-bullseye', name: 'Deal Maker', earned: xp.value >= 400 },
  { id: 'b4', icon: 'bi-trophy', name: 'Property Baron', earned: xp.value >= 540 },
])

const servicesPrimary = [
  { href: '/resources/broker', label: 'Brokers & Agents', hint: 'Find and list properties', icon: 'bi-person-badge' },
  { href: '/resources/legal', label: 'Legal Advisors', hint: 'Title checks, LLP/SPV, RERA', icon: 'bi-bank' },
  { href: '/resources/finance', label: 'Finance Agents', hint: 'Loans and valuation', icon: 'bi-calculator' },
]
const servicesPartners = [
  { href: '/resources/developer', label: 'Developers', hint: 'Projects and builders', icon: 'bi-building-gear' },
  { href: '/resources/channel-partner', label: 'Channel Partners', hint: 'Distribution partners', icon: 'bi-diagram-2' },
  { href: '/resources/financial-fund', label: 'Financial Funds', hint: 'Fund partners', icon: 'bi-pie-chart' },
  { href: '/resources/financial-institution', label: 'Financial Institutions', hint: 'Banks and NBFCs', icon: 'bi-bank2' },
]

const adminNavAll = [
  { title: 'Overview', items: [
    { href: '/admin', label: 'Groups', icon: 'bi-people', exact: true, also: ['/admin/groups'], perm: 'view_dashboard' },
    { href: '/admin/users', label: 'Users', icon: 'bi-person-lines-fill', perm: 'manage_users' },
    { href: '/admin/analytics', label: 'Analytics', icon: 'bi-graph-up', perm: 'view_analytics' },
  ]},
  { title: 'Consensus', items: [
    { href: '/admin/question-proposals', label: 'Question Proposals', icon: 'bi-patch-question', perm: 'manage_groups' },
    { href: '/admin/kr-texts', label: 'KR Texts', icon: 'bi-chat-left-text', perm: 'manage_content' },
    { href: '/admin/self-formed-groups', label: 'Self-Formed Groups', icon: 'bi-people-fill', perm: 'manage_groups' },
    { href: '/admin/exit-relistings', label: 'Exit Relistings', icon: 'bi-box-arrow-right', perm: 'manage_groups' },
    { href: '/admin/accord-documents', label: 'Accord Documents', icon: 'bi-file-earmark-text', perm: 'manage_documents' },
  ]},
  { title: 'Properties', items: [
    { href: '/admin/property-listings', label: 'Listings', icon: 'bi-house-check', perm: 'manage_listings' },
    { href: '/admin/property-interests', label: 'Property Interests', icon: 'bi-hand-index', perm: 'manage_interests' },
    { href: '/admin/visit-requests', label: 'Visit Requests', icon: 'bi-calendar-check', perm: 'manage_visits' },
    { href: '/admin/property-links', label: 'Property Links', icon: 'bi-link-45deg', perm: 'manage_listings' },
    { href: '/admin/ledger', label: 'Monthly Statements', icon: 'bi-journal-text', perm: 'manage_groups' },
  ]},
  { title: 'Service providers', items: [
    { href: '/admin/resource-providers/legal', label: 'Legal', icon: 'bi-bank', perm: 'manage_providers' },
    { href: '/admin/resource-providers/finance', label: 'Finance', icon: 'bi-calculator', perm: 'manage_providers' },
    { href: '/admin/resource-providers/broker', label: 'Brokers', icon: 'bi-person-badge', perm: 'manage_providers' },
    { href: '/admin/resource-providers/developer', label: 'Developers', icon: 'bi-building-gear', perm: 'manage_providers' },
    { href: '/admin/resource-providers/channel-partner', label: 'Channel Partners', icon: 'bi-diagram-2', perm: 'manage_providers' },
    { href: '/admin/resource-providers/financial-fund', label: 'Financial Funds', icon: 'bi-pie-chart', perm: 'manage_providers' },
    { href: '/admin/resource-providers/financial-institution', label: 'Financial Institutions', icon: 'bi-bank2', perm: 'manage_providers' },
    { href: '/admin/resource-provider-queries', label: 'Provider Queries', icon: 'bi-envelope', perm: 'manage_providers' },
  ]},
  { title: 'Content & data', items: [
    { href: '/admin/landing-content', label: 'Front Page', icon: 'bi-layout-text-window', perm: 'manage_content' },
    { href: '/admin/testimonials', label: 'Testimonials', icon: 'bi-chat-quote', perm: 'manage_content' },
    { href: '/admin/data-import', label: 'Data Import', icon: 'bi-upload', perm: 'manage_data_import' },
    { href: '/admin/media', label: 'Media Library', icon: 'bi-images', perm: 'manage_media' },
  ]},
  { title: 'Marketing', items: [
    { href: '/admin/marketing', label: 'SEO & Traffic', icon: 'bi-megaphone', perm: 'view_traffic' },
  ]},
  { title: 'Administration', items: [
    { href: '/admin/staff', label: 'Admin Users', icon: 'bi-person-gear', perm: 'manage_admins' },
    { href: '/admin/roles', label: 'Roles & Permissions', icon: 'bi-shield-check', perm: 'manage_roles' },
    { href: '/admin/audit-log', label: 'Audit Log', icon: 'bi-clock-history', perm: 'view_audit_log' },
    { href: '/admin/account', label: 'My Account', icon: 'bi-person-circle' },
  ]},
]

// Only the sections/items this admin's role allows (the server enforces the same rules).
const adminNav = computed(() => {
  const a = user.value?.admin
  const allowed = (item) => !item.perm || a?.super || (a?.permissions || []).includes(item.perm)
  return adminNavAll
    .map(g => ({ ...g, items: g.items.filter(allowed) }))
    .filter(g => g.items.length)
})

const adminView = computed(() => !!user.value?.is_admin && url.value.startsWith('/admin'))
// Dashboards (admin area + the member dashboard) are working screens: no site footer there.
const dashboardView = computed(() => adminView.value || /^\/dashboard(\/|\?|$)/.test(url.value))
// Member dashboard sidebar (any /dashboard page, outside the admin console).
const memberView = computed(() => !!user.value && !adminView.value && /^\/dashboard(\/|\?|$)/.test(url.value))
const roleNames = {
  buyer: 'Buyer', seller: 'Seller', broker: 'Broker / Agent', legal: 'Legal Advisor', finance: 'Finance Agent',
  developer: 'Developer', 'channel-partner': 'Channel Partner', 'financial-fund': 'Financial Fund', 'financial-institution': 'Financial Institution',
}
const roleName = computed(() => roleNames[user.value?.role] || (user.value?.is_admin ? 'Admin' : 'Member'))
function goReminders() {
  const scroll = () => document.getElementById('reminders')?.scrollIntoView({ behavior: 'smooth', block: 'start' })
  if (path() === '/dashboard') scroll()
  else router.visit('/dashboard', { onSuccess: () => setTimeout(scroll, 50) })
}
const memberNav = computed(() => [
  { title: 'My dashboard', items: [
    { href: '/dashboard', label: 'Overview', icon: 'bi-grid-1x2', exact: true },
    { label: 'Reminders & voting', icon: 'bi-bell', action: goReminders, count: reminders.value.length },
    { href: '/dashboard/financials', label: 'Financials', icon: 'bi-wallet2' },
    { href: '/dashboard/statement', label: 'Month-wise statement', icon: 'bi-calendar3' },
    { href: '/dashboard/records', label: 'My records', icon: 'bi-folder2-open' },
    { href: '/dashboard/history', label: 'History', icon: 'bi-clock-history' },
    { href: '/dashboard/roles', label: 'My roles', icon: 'bi-person-badge' },
    { href: '/dashboard/testimonial', label: 'My testimonial', icon: 'bi-chat-quote' },
  ]},
  { title: 'Properties', items: [
    { label: 'Invest in a property', icon: 'bi-buildings', action: goInvest },
    { href: '/dashboard/saved', label: 'Saved properties', icon: 'bi-heart' },
    { href: '/sell', label: 'My listings', icon: 'bi-house-up' },
    { href: '/create-your-growth-story', label: 'Create your growth story', icon: 'bi-plus-circle' },
  ]},
  { title: 'Account', items: [
    ...(user.value?.is_admin ? [{ href: '/admin', label: 'Admin console', icon: 'bi-shield-lock' }] : []),
    { href: '/logout', label: 'Log out', icon: 'bi-box-arrow-right', method: 'post' },
  ]},
])
const mobileOpen = ref(false)
const sidebarOpen = ref(false)
const openMenu = ref(null)

function path() { return url.value.split('?')[0] }
function isActive(prefix) { return path() === prefix || path().startsWith(prefix + '/') }
function adminActive(item) {
  const p = path()
  if (item.also && item.also.some(a => p === a || p.startsWith(a + '/'))) return true
  return item.exact ? p === item.href : (p === item.href || p.startsWith(item.href + '/'))
}
// Reminders bell: built from the Dashboard page's own `tracker` prop, so it only exists there.
const reminderTabs = computed(() => Array.isArray(page.props.tracker) ? page.props.tracker : null)
const reminders = computed(() => (reminderTabs.value || []).flatMap(t =>
  t.stages.filter(s => s.state === 'pending').map(s => ({ ...s, stage: s.key, tab: t.label, title: t.title }))))

function toggle(name) { openMenu.value = openMenu.value === name ? null : name }

// Same routing rule GroupHome.vue's browseProperties() uses: the member's stored UI preference.
function goInvest() {
  router.visit(user.value?.ui_flow_preference === 'classic' ? '/properties' : '/discover')
}

watch(url, () => { mobileOpen.value = false; sidebarOpen.value = false; openMenu.value = null })
</script>

<style scoped>
.mn-pad { max-width: 1200px; margin: 14px auto !important; padding: 0 16px; }
.shell { min-height: 100vh; display: flex; flex-direction: column; background: var(--bg); }

/* ---------- top bar ---------- */
.topbar {
  position: sticky; top: 0; z-index: 100;
  background: rgba(255, 255, 255, .96);
  backdrop-filter: saturate(180%) blur(8px);
  border-bottom: 1px solid var(--border);
}
.topbar-inner {
  max-width: 1280px; margin: 0 auto; height: var(--header-h);
  padding: 0 24px; display: flex; align-items: center; gap: 28px;
}
.brand { display: flex; align-items: center; gap: 10px; text-decoration: none !important; flex-shrink: 0; }
.brand-logo { width: 34px; height: 34px; border-radius: 50%; object-fit: cover; border: 1px solid var(--border); }
.brand-name { font-size: 17px; font-weight: 700; color: var(--brand-navy); letter-spacing: -.02em; }
.brand-name span { color: var(--primary); }

.mainnav { display: flex; align-items: center; gap: 4px; flex: 1; }
.navlink {
  display: inline-flex; align-items: center; gap: 6px;
  height: 36px; padding: 0 12px; border-radius: var(--radius-sm);
  background: none; border: 0;
  font-size: 14px; font-weight: 500; color: var(--text-2);
  text-decoration: none !important;
}
.navlink:hover { background: var(--surface-2); color: var(--text); }
.navlink.active { color: var(--primary-text); background: var(--primary-soft); }
.caret { font-size: 11px; opacity: .7; }

.dropdown { position: relative; }
.menu {
  position: absolute; top: calc(100% + 6px); left: 0; z-index: 200;
  background: var(--surface); border: 1px solid var(--border);
  border-radius: var(--radius); box-shadow: var(--shadow-lg);
  padding: 8px; min-width: 240px;
}
.menu::before { content: ''; position: absolute; top: -8px; left: 0; right: 0; height: 8px; }
.menu-right { left: auto; right: 0; }
.menu-wide { display: grid; grid-template-columns: 1fr 1fr; gap: 4px; min-width: 560px; }
.menu-head { font-size: 11px; font-weight: 600; text-transform: uppercase; letter-spacing: .06em; color: var(--subtle); padding: 8px 10px 4px; }
.menu-item {
  display: flex; align-items: flex-start; gap: 12px; padding: 9px 10px;
  border-radius: var(--radius-sm); color: var(--text); text-decoration: none !important; cursor: pointer;
}
.menu-item:hover { background: var(--surface-2); }
.menu-item > .bi { font-size: 17px; color: var(--primary); margin-top: 1px; }
.menu-item b { display: block; font-size: 14px; font-weight: 600; }
.menu-item small { display: block; font-size: 12px; color: var(--muted); }
.menu-item.compact { align-items: center; font-size: 14px; padding: 8px 10px; }
.menu-sep { height: 1px; background: var(--border); margin: 6px 0; }
.bell-btn { position: relative; }
.bell-btn.ringing .bi { color: #dc2626; animation: bell-ring 1.8s ease-in-out infinite; transform-origin: 50% 0; }
.bell-count { position: absolute; top: 2px; right: 1px; min-width: 17px; height: 17px; padding: 0 4px; border-radius: 9px; background: #dc2626; color: #fff;
  font-size: 10px; font-weight: 700; display: inline-flex; align-items: center; justify-content: center; border: 2px solid var(--surface);
  animation: bell-pulse 1.6s ease-out infinite; }
.bell-menu { width: 340px; max-height: 70vh; overflow-y: auto; padding: 6px; }
.bell-head { display: flex; justify-content: space-between; align-items: center; padding: 8px 10px; font-size: 12px; font-weight: 700; letter-spacing: .06em; text-transform: uppercase; color: var(--text-2); }
.bell-head-count { color: #b91c1c; letter-spacing: 0; text-transform: none; }
.bell-empty { padding: 14px 10px; font-size: 14px; color: var(--text-2); }
.bell-empty .bi { color: #16a34a; }
.bell-item { display: flex; gap: 10px; align-items: flex-start; padding: 9px 10px; border-radius: var(--radius-sm); text-decoration: none !important; color: var(--text); }
.bell-item:hover { background: #fff7ed; }
.bell-stage { flex-shrink: 0; min-width: 46px; text-align: center; font-size: 11px; font-weight: 700; padding: 3px 6px; border-radius: 6px; background: #fee2e2; color: #b91c1c; }
.bell-text b { display: block; font-size: 14px; font-weight: 600; }
.bell-text small { display: block; font-size: 12px; color: var(--muted); }
.bell-text .bell-note { color: var(--text-2); }
@keyframes bell-ring { 0%, 55%, 100% { transform: rotate(0); } 8%, 24% { transform: rotate(14deg); } 16%, 32% { transform: rotate(-14deg); } }
@keyframes bell-pulse { 0% { box-shadow: 0 0 0 0 rgba(220,38,38,.55); } 100% { box-shadow: 0 0 0 7px rgba(220,38,38,0); } }
@media (prefers-reduced-motion: reduce) { .bell-btn.ringing .bi, .bell-count { animation: none; } }
@media (max-width: 480px) { .bell-menu { position: fixed; top: var(--header-h); left: 8px; right: 8px; width: auto; } }

.actions { display: flex; align-items: center; gap: 8px; margin-left: auto; }
.iconbtn {
  width: 38px; height: 38px; border-radius: var(--radius-sm);
  display: inline-flex; align-items: center; justify-content: center;
  background: none; border: 1px solid transparent; color: var(--text-2); font-size: 18px;
  text-decoration: none !important;
}
.iconbtn:hover { background: var(--surface-2); }
.iconbtn.active { color: var(--primary); background: var(--primary-soft); }

.avatar-btn { display: flex; align-items: center; gap: 8px; background: none; border: 1px solid var(--border); border-radius: 999px; padding: 3px 10px 3px 3px; }
.avatar-btn:hover { border-color: var(--border-strong); }
.avatar {
  width: 30px; height: 30px; border-radius: 50%;
  background: var(--primary); color: #fff;
  display: inline-flex; align-items: center; justify-content: center;
  font-size: 12px; font-weight: 700; flex-shrink: 0;
}
.avatar-lg { width: 42px; height: 42px; font-size: 15px; }
.avatar-name { font-size: 14px; font-weight: 600; color: var(--text); }

.user-menu { width: 290px; }
.um-head { display: flex; align-items: center; gap: 12px; padding: 8px 8px 12px; }
.um-name { font-weight: 600; color: var(--text); }
.um-sub { font-size: 13px; color: var(--muted); }
.um-level { background: var(--surface-2); border-radius: var(--radius-sm); padding: 10px 12px; }
.um-level-row { display: flex; justify-content: space-between; align-items: center; margin-bottom: 8px; }
.um-xp { font-size: 12px; font-weight: 600; color: var(--muted); }
.xp-bar { height: 6px; background: var(--surface-3); border-radius: 6px; overflow: hidden; }
.xp-fill { height: 100%; background: var(--primary); border-radius: 6px; transition: width .6s ease; }
.um-badges { display: flex; gap: 6px; margin-top: 10px; }
.um-badge {
  width: 30px; height: 30px; border-radius: 50%;
  display: inline-flex; align-items: center; justify-content: center;
  background: var(--surface); border: 1px solid var(--border); color: var(--subtle); font-size: 14px;
}
.um-badge.earned { background: var(--primary-soft); border-color: var(--primary-border); color: var(--primary); }

/* ---------- body ---------- */
.main { flex: 1; width: 100%; }

.admin-wrap { flex: 1; display: grid; grid-template-columns: 248px minmax(0, 1fr); max-width: 1440px; width: 100%; margin: 0 auto; }
.sidebar {
  position: sticky; top: var(--header-h); align-self: start;
  height: calc(100vh - var(--header-h)); overflow-y: auto;
  padding: 20px 12px 32px; border-right: 1px solid var(--border); background: var(--surface);
}
.side-who { padding: 4px 10px 14px; margin-bottom: 14px; border-bottom: 1px solid var(--border); }
.side-who-name { font-size: 14px; font-weight: 700; color: var(--text); }
.side-who-role { font-size: 12px; color: var(--primary-text); margin-top: 2px; }
.side-group + .side-group { margin-top: 18px; }
.side-title { font-size: 11px; font-weight: 600; text-transform: uppercase; letter-spacing: .06em; color: var(--subtle); padding: 0 10px 6px; }
.side-link {
  display: flex; align-items: center; gap: 10px; padding: 7px 10px;
  border-radius: var(--radius-sm); font-size: 14px; color: var(--text-2); text-decoration: none !important;
}
.side-link .bi { font-size: 15px; color: var(--muted); width: 18px; text-align: center; }
.side-link:hover { background: var(--surface-2); color: var(--text); }
.side-link.active { background: var(--primary-soft); color: var(--primary-text); font-weight: 600; }
.side-link.active .bi { color: var(--primary); }
.admin-main { min-width: 0; }
.side-count { margin-left: auto; min-width: 20px; height: 20px; padding: 0 6px; border-radius: 10px; background: #dc2626; color: #fff; font-size: 11px; font-weight: 700; display: inline-flex; align-items: center; justify-content: center; }
.side-btn { width: 100%; background: none; border: 0; font: inherit; text-align: left; cursor: pointer; }
.side-toggle { display: none; margin: 16px 24px 0; }

.mobile-only { display: none; }

@media (max-width: 1080px) {
  .cta span { display: none; }
  .cta { width: 36px; padding: 0; }
}
@media (max-width: 900px) {
  .desktop-only { display: none !important; }
  .mobile-only { display: inline-flex; }
  .topbar-inner { gap: 12px; padding: 0 16px; }
  .mainnav {
    display: none; position: absolute; top: var(--header-h); left: 0; right: 0;
    flex-direction: column; align-items: stretch; gap: 2px;
    background: var(--surface); border-bottom: 1px solid var(--border); box-shadow: var(--shadow-lg);
    padding: 10px 16px 16px;
  }
  .mainnav.open { display: flex; }
  .mainnav .navlink { height: 42px; }
  .menu { position: static; box-shadow: none; border: 0; padding: 0 0 0 12px; min-width: 0; }
  .menu-wide { grid-template-columns: 1fr; min-width: 0; }
  .mobile-account { display: flex; flex-direction: column; border-top: 1px solid var(--border); margin-top: 8px; padding-top: 8px; }
  .admin-wrap { grid-template-columns: 1fr; }
  .sidebar { display: none; position: static; height: auto; border-right: 0; border-bottom: 1px solid var(--border); }
  .sidebar.open { display: block; }
  .side-toggle { display: inline-flex; }
}
.logout-btn { width: 100%; background: none; border: 0; text-align: left; font: inherit; cursor: pointer; }
</style>
