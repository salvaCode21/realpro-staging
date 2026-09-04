<template>
  <AppLayout>
    <div class="screen">
      <div class="glow1"></div>
      <div class="glow2"></div>

      <!-- Header -->
      <div class="hdr">
        <div class="hdr-title">Find your<br><em>property</em></div>
        <div class="hdr-sub">Swipe right to invest · left to skip</div>
      </div>

      <!-- Preference chips -->
      <div class="prefs">
        <div v-for="pref in prefs" :key="pref.id"
          :class="['pref-chip', { on: pref.active }]"
          @click="pref.active = !pref.active">
          {{ pref.label }}
        </div>
      </div>

      <!-- Card stack -->
      <div class="card-arena" ref="arena">

        <!-- Swipe indicators -->
        <div class="ind-nope" :style="{ opacity: swipeX < -30 ? Math.min(1, Math.abs(swipeX)/100) : 0 }">SKIP</div>
        <div class="ind-love" :style="{ opacity: swipeX > 30 ? Math.min(1, swipeX/100) : 0 }">INVEST ♥</div>

        <!-- Property cards -->
        <div v-for="(card, i) in visibleCards" :key="card.id"
          :id="`card-${i}`"
          :class="['prop-card', { top: i === 0 }]"
          :style="cardStyle(i)"
          @mousedown="i === 0 && dragStart($event)"
          @touchstart="i === 0 && dragStart($event)">

          <!-- Card image area -->
          <div class="pc-img" :style="{ background: card.gradient }">
            <span class="pc-type-badge">{{ card.type }}</span>
            <span class="pc-slots">{{ card.slotsLeft }} slots left</span>
            <div class="pc-emoji">{{ card.emoji }}</div>
          </div>

          <!-- Card body -->
          <div class="pc-body">
            <div class="pc-loc">📍 {{ card.location }}</div>
            <div class="pc-name">{{ card.name }}</div>
            <div class="pc-yield-row">
              <span class="pc-yield">{{ card.yield }}% yield</span>
              <span class="pc-yield-lbl">gross / year</span>
            </div>
            <!-- Compatibility bar -->
            <div class="pc-compat">
              <div class="pc-compat-lbl">
                <span>Match score</span>
                <span :style="{ color: card.match >= 90 ? '#00f5d4' : '#888' }">{{ card.match }}%</span>
              </div>
              <div class="pc-compat-track">
                <div class="pc-compat-fill" :style="{ width: card.match + '%' }"></div>
              </div>
            </div>
            <div class="pc-agent">{{ card.agent }}</div>
          </div>
        </div>

        <!-- Empty state -->
        <div v-if="visibleCards.length === 0" class="empty-cards">
          <div class="empty-icon">🏢</div>
          <div class="empty-title">No more properties</div>
          <div class="empty-sub">Check back soon for new listings</div>
          <button class="btn-reset" @click="resetCards">See again →</button>
        </div>
      </div>

      <!-- Action buttons -->
      <div class="actions" v-if="visibleCards.length > 0">
        <button class="act-btn pass" @click="doSwipe('left')" title="Skip">✕</button>
        <button class="act-btn info" @click="showInfo" title="Info">ℹ</button>
        <button class="act-btn like" @click="doSwipe('right')" title="Invest">♥</button>
      </div>

      <div class="swipe-hint">← drag or use buttons</div>

      <!-- Match overlay -->
      <div :class="['match-overlay', { show: showMatch }]">
        <div class="match-inner">
          <div class="match-icon">💍</div>
          <div class="match-title">It's a Match!</div>
          <div class="match-sub">You and <em>{{ matchedCard?.name }}</em> are a perfect fit</div>
          <div class="match-detail">{{ matchedCard?.yield }}% yield · {{ matchedCard?.location }}</div>
          <button class="match-btn" @click="startJourney">Begin Your Investment Journey →</button>
          <button class="match-skip" @click="showMatch = false; continueSwipe()">Keep browsing</button>
        </div>
      </div>
    </div>
  </AppLayout>
</template>

<script setup>
import { ref, computed } from 'vue'
import { router } from '@inertiajs/vue3'
import AppLayout from '@/Layouts/AppLayout.vue'

const props = defineProps({
  properties: { type: Array, default: () => [] }
})

// Sample properties — will come from DB later
const allCards = ref([
  {
    id: 1,
    name: 'Sector 18 Co-Work Space',
    location: 'Sector 18, Noida UP',
    type: '⭐ Top Match',
    emoji: '🏢',
    gradient: 'linear-gradient(135deg, #0a1a3e, #1a3a8f)',
    yield: 4.4,
    match: 94,
    slotsLeft: 2,
    agent: 'Agent: Vishal Kumar Sharma · RERA UP-2019-0418',
    featured: true,
  },
  {
    id: 2,
    name: 'Cyber Park 2BHK',
    location: 'Gurugram, Haryana',
    type: 'Residential',
    emoji: '🏠',
    gradient: 'linear-gradient(135deg, #0a2e1a, #0f5c2e)',
    yield: 3.8,
    match: 81,
    slotsLeft: 2,
    agent: 'Agent: Priya Mehta · RERA HR-2020-0892',
    featured: false,
  },
  {
    id: 3,
    name: 'IT Park Office',
    location: 'Sector 62, Noida UP',
    type: 'Commercial',
    emoji: '🏗',
    gradient: 'linear-gradient(135deg, #1e1b4b, #3730a3)',
    yield: 4.1,
    match: 74,
    slotsLeft: 4,
    agent: 'Agent: Rohit Sharma · RERA UP-2021-1204',
    featured: false,
  },
  {
    id: 4,
    name: 'Green Valley Retail',
    location: 'Greater Noida West',
    type: 'Retail',
    emoji: '🏪',
    gradient: 'linear-gradient(135deg, #1a0a00, #3d1a00)',
    yield: 5.1,
    match: 68,
    slotsLeft: 3,
    agent: 'Agent: Amit Gupta · RERA UP-2022-0567',
    featured: false,
  },
])

const currentIndex = ref(0)
const swipeX = ref(0)
const isDragging = ref(false)
const dragStartX = ref(0)
const showMatch = ref(false)
const matchedCard = ref(null)

const prefs = ref([
  { id: 1, label: 'Commercial', active: true },
  { id: 2, label: '4%+ Yield', active: true },
  { id: 3, label: 'Residential', active: false },
  { id: 4, label: 'Noida NCR', active: true },
  { id: 5, label: 'Under ₹50L', active: false },
])

const visibleCards = computed(() => {
  return allCards.value.slice(currentIndex.value).slice(0, 3)
})

function cardStyle(i) {
  if (i === 0) {
    return {
      transform: `rotate(${swipeX.value * 0.05}deg) translateX(${swipeX.value}px) scale(1)`,
      zIndex: 10,
      transition: isDragging.value ? 'none' : 'transform 0.3s ease',
    }
  }
  const scale = 1 - (i * 0.04)
  const translateY = i * 8
  return {
    transform: `scale(${scale}) translateY(${translateY}px)`,
    zIndex: 10 - i,
    transition: 'transform 0.3s ease',
  }
}

function dragStart(e) {
  isDragging.value = true
  const pt = e.touches ? e.touches[0] : e
  dragStartX.value = pt.clientX

  const onMove = (e) => {
    if (!isDragging.value) return
    const pt = e.touches ? e.touches[0] : e
    swipeX.value = pt.clientX - dragStartX.value
  }

  const onEnd = (e) => {
    isDragging.value = false
    const pt = e.changedTouches ? e.changedTouches[0] : e
    const dx = pt.clientX - dragStartX.value
    if (dx > 80) doSwipe('right')
    else if (dx < -80) doSwipe('left')
    else swipeX.value = 0
    document.removeEventListener('mousemove', onMove)
    document.removeEventListener('mouseup', onEnd)
    document.removeEventListener('touchmove', onMove)
    document.removeEventListener('touchend', onEnd)
  }

  document.addEventListener('mousemove', onMove)
  document.addEventListener('mouseup', onEnd)
  document.addEventListener('touchmove', onMove, { passive: false })
  document.addEventListener('touchend', onEnd)
}

function doSwipe(dir) {
  const card = visibleCards.value[0]
  if (!card) return

  if (dir === 'right' && card.featured) {
    matchedCard.value = card
    swipeX.value = 400
    setTimeout(() => {
      showMatch.value = true
      swipeX.value = 0
      currentIndex.value++
    }, 300)
    return
  }

  swipeX.value = dir === 'right' ? 400 : -400
  setTimeout(() => {
    currentIndex.value++
    swipeX.value = 0
  }, 300)
}

function continueSwipe() {
  showMatch.value = false
}

function resetCards() {
  currentIndex.value = 0
}

function showInfo() {
  const card = visibleCards.value[0]
  if (!card) return
  alert(`${card.name}\n\nYield: ${card.yield}% gross/year\nLocation: ${card.location}\n${card.agent}\n\nSwipe right to invest!`)
}

function startJourney() {
  router.visit('/dashboard')
}
</script>

<style scoped>
.screen {
  min-height: calc(100vh - 60px);
  display: flex;
  flex-direction: column;
  padding: 20px 20px 0;
  position: relative;
  overflow: hidden;
}
.glow1 {
  position: absolute;
  width: 300px; height: 300px;
  border-radius: 50%;
  background: radial-gradient(circle, rgba(0,245,212,.08), transparent 70%);
  top: -80px; right: -80px;
  pointer-events: none;
}
.glow2 {
  position: absolute;
  width: 200px; height: 200px;
  border-radius: 50%;
  background: radial-gradient(circle, rgba(0,245,212,.05), transparent 70%);
  bottom: 100px; left: -60px;
  pointer-events: none;
}
.hdr { margin-bottom: 12px; position: relative; }
.hdr-title {
  font-size: 26px;
  font-weight: 900;
  color: #fff;
  letter-spacing: -.03em;
  line-height: 1.1;
  margin-bottom: 4px;
}
.hdr-title em { font-style: normal; color: #00f5d4; }
.hdr-sub { font-size: 12px; color: #aaa; }

.prefs {
  display: flex;
  gap: 7px;
  overflow-x: auto;
  scrollbar-width: none;
  padding-bottom: 12px;
  position: relative;
}
.prefs::-webkit-scrollbar { display: none; }
.pref-chip {
  font-size: 11px;
  font-weight: 600;
  padding: 4px 12px;
  border-radius: 20px;
  border: 1px solid #222;
  color: #bbb;
  cursor: pointer;
  white-space: nowrap;
  flex-shrink: 0;
  transition: all .15s;
}
.pref-chip.on {
  background: rgba(0,245,212,.1);
  border-color: #00f5d4;
  color: #00f5d4;
}

.card-arena {
  flex: 1;
  position: relative;
  display: flex;
  align-items: center;
  justify-content: center;
  min-height: 380px;
}

.ind-nope {
  position: absolute;
  left: 16px;
  top: 50%;
  transform: translateY(-50%);
  font-size: 18px;
  font-weight: 900;
  padding: 6px 14px;
  border-radius: 8px;
  background: rgba(239,68,68,.15);
  border: 2px solid #ef4444;
  color: #ef4444;
  pointer-events: none;
  z-index: 20;
  transition: opacity .1s;
}
.ind-love {
  position: absolute;
  right: 16px;
  top: 50%;
  transform: translateY(-50%);
  font-size: 18px;
  font-weight: 900;
  padding: 6px 14px;
  border-radius: 8px;
  background: rgba(0,245,212,.15);
  border: 2px solid #00f5d4;
  color: #00f5d4;
  pointer-events: none;
  z-index: 20;
  transition: opacity .1s;
}

.prop-card {
  position: absolute;
  width: 260px;
  border-radius: 18px;
  overflow: hidden;
  box-shadow: 0 20px 60px rgba(0,0,0,.6);
  cursor: grab;
  user-select: none;
  touch-action: none;
}
.prop-card:active { cursor: grabbing; }

.pc-img {
  height: 160px;
  position: relative;
  display: flex;
  align-items: center;
  justify-content: center;
}
.pc-emoji { font-size: 52px; }
.pc-type-badge {
  position: absolute;
  top: 10px;
  left: 10px;
  font-size: 9px;
  font-weight: 700;
  padding: 3px 9px;
  border-radius: 10px;
  background: rgba(0,245,212,.9);
  color: #0a0a0a;
}
.pc-slots {
  position: absolute;
  bottom: 10px;
  right: 10px;
  font-size: 9px;
  font-weight: 700;
  padding: 3px 9px;
  border-radius: 10px;
  background: rgba(0,0,0,.6);
  color: #00f5d4;
}
.pc-body {
  background: #111;
  padding: 14px;
}
.pc-loc { font-size: 10px; color: #bbb; margin-bottom: 4px; }
.pc-name { font-size: 15px; font-weight: 900; color: #fff; margin-bottom: 6px; letter-spacing: -.02em; }
.pc-yield-row { display: flex; align-items: baseline; gap: 6px; margin-bottom: 10px; }
.pc-yield { font-size: 16px; font-weight: 900; color: #00f5d4; }
.pc-yield-lbl { font-size: 10px; color: #aaa; }
.pc-compat { margin-bottom: 8px; }
.pc-compat-lbl { display: flex; justify-content: space-between; font-size: 10px; color: #aaa; margin-bottom: 4px; }
.pc-compat-track { height: 4px; background: #1e1e1e; border-radius: 2px; overflow: hidden; }
.pc-compat-fill { height: 100%; border-radius: 2px; background: linear-gradient(90deg, #7c3aed, #00f5d4); }
.pc-agent { font-size: 9px; color: #888; }

.empty-cards {
  text-align: center;
  padding: 40px 20px;
}
.empty-icon { font-size: 40px; margin-bottom: 12px; }
.empty-title { font-size: 16px; font-weight: 700; color: #fff; margin-bottom: 6px; }
.empty-sub { font-size: 12px; color: #aaa; margin-bottom: 16px; }
.btn-reset {
  background: transparent;
  border: 1px solid #00f5d4;
  color: #00f5d4;
  border-radius: 8px;
  padding: 8px 20px;
  font-size: 12px;
  font-weight: 700;
  cursor: pointer;
}

.actions {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 20px;
  padding: 16px 0 8px;
  position: relative;
}
.act-btn {
  width: 52px; height: 52px;
  border-radius: 50%;
  border: none;
  font-size: 20px;
  cursor: pointer;
  display: flex;
  align-items: center;
  justify-content: center;
  transition: transform .2s;
}
.act-btn:hover { transform: scale(1.1); }
.pass { background: #ef4444; color: #fff; }
.info { background: #2563eb; color: #fff; width: 40px; height: 40px; font-size: 16px; }
.like { background: #00f5d4; color: #0a0a0a; }

.swipe-hint { font-size: 10px; color: #222; text-align: center; padding-bottom: 16px; }

.match-overlay {
  position: fixed;
  inset: 0;
  background: rgba(10,10,10,.92);
  display: none;
  align-items: center;
  justify-content: center;
  z-index: 50;
  padding: 20px;
}
.match-overlay.show { display: flex; }
.match-inner {
  text-align: center;
  max-width: 320px;
}
.match-icon { font-size: 64px; margin-bottom: 12px; }
.match-title {
  font-size: 28px;
  font-weight: 900;
  color: #00f5d4;
  letter-spacing: -.03em;
  margin-bottom: 8px;
}
.match-sub { font-size: 14px; color: #888; margin-bottom: 4px; }
.match-sub em { font-style: normal; color: #fff; }
.match-detail { font-size: 12px; color: #bbb; margin-bottom: 24px; }
.match-btn {
  width: 100%;
  background: #00f5d4;
  color: #0a0a0a;
  border: none;
  border-radius: 10px;
  padding: 14px;
  font-size: 14px;
  font-weight: 900;
  cursor: pointer;
  margin-bottom: 10px;
}
.match-skip {
  background: transparent;
  border: none;
  color: #aaa;
  font-size: 12px;
  cursor: pointer;
  width: 100%;
  padding: 8px;
}
</style>
