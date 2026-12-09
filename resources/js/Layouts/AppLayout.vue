<template>
  <div class="app-shell">
    <!-- XP Strip — always visible, except the identity/XP/badge parts on a public page -->
    <div class="xp-strip">
      <div class="xp-top">
        <span class="logo">We<em>Grow</em>Togetherr</span>
        <span v-if="!publicPage" class="xp-level">{{ userLevel }}</span>
      </div>
      <!-- Found 19 Oct 2026, owner's own report: a logged-in user moving between pages had
           zero indication anywhere of who they were -- this strip showed only the platform
           logo and an XP level, never the actual person. Confirmed by reading AppLayout.vue
           directly: nothing here ever referenced auth.user.name, despite it already being
           shared globally by HandleInertiaRequests. -->
      <!-- FIX 9 Dec 2026, real bug found live: gating this on `firstName` alone assumed
           auth.user is always null on a public/pre-auth page (Register/VerifyOtp) -- false
           whenever the browser already carries an authenticated session from a different,
           earlier login. That leaked the OTHER account's name/level/XP/badges onto what's
           meant to read as an anonymous "verify your new number" screen. `publicPage` is an
           explicit prop these pages now pass, independent of session state. -->
      <div v-if="!publicPage && firstName" class="identity-row">
        <span class="identity-greet">👋 {{ firstName }}</span>
        <span class="identity-tag">— you're here to create value</span>
      </div>
      <div v-if="!publicPage" class="xp-bar-wrap">
        <div class="xp-bar-fill" :style="{ width: xpPct + '%' }"></div>
      </div>
      <div v-if="!publicPage" class="xp-row">
        <span class="xp-pts">{{ xp }} XP</span>
        <div class="badges-row">
          <span v-for="badge in badges" :key="badge.id"
            :class="['xp-badge', { earned: badge.earned }]"
            :title="badge.name">{{ badge.icon }}</span>
        </div>
      </div>
    </div>
    <!-- Page content -->
    <main class="page-content">
      <slot />

      <!-- Found 19 Oct 2026, owner's exact instruction: "Sell a Property"/finance-agent
           buttons removed (no replacement elsewhere -- not asked for). In their place, this
           3-tab row on EVERY page, including every pending-action "portal" page
           (vote/batna/maq/window/etc) since AppLayout wraps all of them -- placed inline,
           directly below that page's own content (the actionables list on Dashboard, the
           question/response card on a portal page), not floating as a fixed overlay. "Website
           home page" (the real explore-everything hub -- see the fix note just below), "user
           home page" (his own Dashboard), and "invest" (the same property-browsing entry point
           GroupHome.vue's own browseProperties() already uses, routed by his stored
           ui_flow_preference). -->
      <!-- FIX 19 Oct 2026: this button pointed at /properties (the plain listing page) --
           owner caught live that the real public front page (Landing.vue at '/', with the
           hero/why-invest/7-step carousel/featured-properties/testimonials build) was
           completely unreachable from inside the logged-in app, since nothing linked to it.
           Routed to '/' instead -- Landing.vue itself was made auth-aware in the same fix so a
           logged-in visitor there sees "My Dashboard" instead of Login/Get Started/Join Us. -->
      <nav v-if="!publicPage && firstName" class="bottom-nav">
        <button class="nav-item" @click="router.visit('/')">
          <span class="nav-icon">🌐</span>
          <span class="nav-label">Website Home</span>
        </button>
        <button class="nav-item" @click="router.visit('/dashboard')">
          <span class="nav-icon">🏠</span>
          <span class="nav-label">My Home</span>
        </button>
        <button class="nav-item" @click="goInvest">
          <span class="nav-icon">💰</span>
          <span class="nav-label">Invest</span>
        </button>
      </nav>
    </main>

    <SiteFooter />
  </div>
</template>

<script setup>
import { computed } from 'vue'
import { router, usePage } from '@inertiajs/vue3'
import SiteFooter from '@/Components/SiteFooter.vue'

// Explicit, session-independent flag — see the 9 Dec 2026 fix note above.
const props = defineProps({ publicPage: { type: Boolean, default: false } })

const page = usePage()
const xp = computed(() => page.props.auth?.user?.xp ?? 0)
const firstName = computed(() => page.props.auth?.user?.name?.split(' ')[0] ?? null)
const xpPct = computed(() => Math.min(100, Math.round((xp.value / 600) * 100)))

// Same routing rule GroupHome.vue's own browseProperties() already uses -- resolves the
// Discover.vue/Properties.vue duplication by the member's own stored preference instead of
// hardcoding either screen.
function goInvest() {
  router.visit(page.props.auth?.user?.ui_flow_preference === 'classic' ? '/properties' : '/discover')
}

const userLevel = computed(() => {
  if (xp.value >= 500) return 'Co-Owner'
  if (xp.value >= 300) return 'Strategist'
  if (xp.value >= 100) return 'Investor'
  return 'Newcomer'
})

const badges = computed(() => [
  { id: 'b0', icon: '🪪', name: 'Identity Verified', earned: xp.value >= 50 },
  { id: 'b1', icon: '🤝', name: 'Squad Goals', earned: xp.value >= 150 },
  { id: 'b2', icon: '⬡', name: 'Strategist', earned: xp.value >= 280 },
  { id: 'b3', icon: '🎯', name: 'Deal Maker', earned: xp.value >= 400 },
  { id: 'b4', icon: '🏆', name: 'Property Baron', earned: xp.value >= 540 },
])
</script>

<style scoped>
.app-shell {
  min-height: 100vh;
  background: #0a0a0a;
  color: #fff;
  font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
}
.xp-strip {
  position: sticky;
  top: 0;
  z-index: 100;
  background: rgba(10,10,10,.95);
  border-bottom: 1px solid #1a1a1a;
  padding: 10px 20px 8px;
  backdrop-filter: blur(8px);
}
.xp-top {
  display: flex;
  align-items: center;
  justify-content: space-between;
  margin-bottom: 5px;
}
.logo {
  font-size: 15px;
  font-weight: 900;
  color: #fff;
  letter-spacing: -.02em;
}
.logo em {
  font-style: normal;
  color: #00f5d4;
}
.xp-level {
  font-size: 9px;
  font-weight: 700;
  padding: 2px 9px;
  border-radius: 10px;
  background: rgba(0,245,212,.1);
  color: #00f5d4;
  letter-spacing: .06em;
}
.identity-row {
  display: flex;
  align-items: baseline;
  gap: 6px;
  margin-bottom: 7px;
  flex-wrap: wrap;
}
.identity-greet {
  font-size: 13px;
  font-weight: 800;
  color: #00f5d4;
  letter-spacing: -.01em;
}
.identity-tag {
  font-size: 11px;
  color: #999;
  font-weight: 500;
}
.xp-bar-wrap {
  height: 3px;
  background: #1a1a1a;
  border-radius: 2px;
  overflow: hidden;
  margin-bottom: 5px;
}
.xp-bar-fill {
  height: 100%;
  border-radius: 2px;
  background: linear-gradient(90deg, #00f5d4, #00c4a8);
  transition: width .8s ease;
}
.xp-row {
  display: flex;
  align-items: center;
  justify-content: space-between;
}
.xp-pts {
  font-size: 9px;
  color: #444;
  font-family: monospace;
}
.badges-row {
  display: flex;
  gap: 5px;
}
.xp-badge {
  font-size: 14px;
  filter: grayscale(1) opacity(.25);
  transition: all .3s;
  cursor: default;
}
.xp-badge.earned {
  filter: none;
}
.page-content {
  min-height: calc(100vh - 60px);
}
.bottom-nav {
  display: flex;
  max-width: 440px;
  margin: 24px 20px 0;
  background: #111;
  border: 1px solid #1e1e1e;
  border-radius: 14px;
  overflow: hidden;
}
.nav-item {
  flex: 1;
  background: transparent;
  border: none;
  color: #777;
  padding: 12px 4px;
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 3px;
  cursor: pointer;
}
.nav-item:not(:last-child) { border-right: 1px solid #1e1e1e; }
.nav-item:active { color: #00f5d4; }
.nav-item:active { color: #00f5d4; }
.nav-icon { font-size: 18px; }
.nav-label { font-size: 10px; font-weight: 700; }
</style>
