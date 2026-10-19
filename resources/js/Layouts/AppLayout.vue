<template>
  <div class="app-shell">
    <!-- XP Strip — always visible -->
    <div class="xp-strip">
      <div class="xp-top">
        <span class="logo">We<em>Grow</em>Togetherr</span>
        <span class="xp-level">{{ userLevel }}</span>
      </div>
      <!-- Found 19 Oct 2026, owner's own report: a logged-in user moving between pages had
           zero indication anywhere of who they were -- this strip showed only the platform
           logo and an XP level, never the actual person. Confirmed by reading AppLayout.vue
           directly: nothing here ever referenced auth.user.name, despite it already being
           shared globally by HandleInertiaRequests. -->
      <div v-if="firstName" class="identity-row">
        <span class="identity-greet">👋 {{ firstName }}</span>
        <span class="identity-tag">— you're here to create value</span>
      </div>
      <div class="xp-bar-wrap">
        <div class="xp-bar-fill" :style="{ width: xpPct + '%' }"></div>
      </div>
      <div class="xp-row">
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
    </main>

    <SiteFooter />
  </div>
</template>

<script setup>
import { computed } from 'vue'
import { usePage } from '@inertiajs/vue3'
import SiteFooter from '@/Components/SiteFooter.vue'

const page = usePage()
const xp = computed(() => page.props.auth?.user?.xp ?? 0)
const firstName = computed(() => page.props.auth?.user?.name?.split(' ')[0] ?? null)
const xpPct = computed(() => Math.min(100, Math.round((xp.value / 600) * 100)))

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
</style>
