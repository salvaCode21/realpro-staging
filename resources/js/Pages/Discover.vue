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

      <!-- Card stack -->
      <div class="card-arena" ref="arena">

        <!-- Swipe indicators -->
        <div class="ind-nope" :style="{ opacity: swipeX < -30 ? Math.min(1, Math.abs(swipeX)/100) : 0 }">SKIP</div>
        <div class="ind-love" :style="{ opacity: swipeX > 30 ? Math.min(1, swipeX/100) : 0 }">INVEST <i class="bi bi-heart-fill"></i></div>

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
            <span v-if="card.member_count" class="pc-slots">{{ card.member_count }} already in</span>
            <div class="pc-emoji"><i :class="['bi', card.emoji]"></i></div>
          </div>

          <!-- Card body -->
          <div class="pc-body">
            <div class="pc-loc"><i class="bi bi-geo-alt"></i> {{ card.location }}</div>
            <div class="pc-name">{{ card.name }}</div>
            <div class="pc-yield-row">
              <span v-if="card.yield" class="pc-yield">{{ card.yield }}% yield</span>
              <span v-if="card.priceLacs" class="pc-yield-lbl">₹{{ card.priceLacs }}L</span>
            </div>
            <!-- Combined interest already committed (real data, not a fake "match score") -->
            <div class="pc-compat">
              <div class="pc-compat-lbl">
                <span>Stake already interested</span>
                <span :style="{ color: card.interestPct >= 90 ? '#0f766e' : '#888' }">{{ card.interestPct }}%</span>
              </div>
              <div class="pc-compat-track">
                <div class="pc-compat-fill" :style="{ width: Math.min(100, card.interestPct) + '%' }"></div>
              </div>
            </div>
            <div v-if="card.agent" class="pc-agent">{{ card.agent }}</div>
          </div>
        </div>

        <!-- Empty state -->
        <div v-if="visibleCards.length === 0" class="empty-cards">
          <div class="empty-icon"><i class="bi bi-buildings"></i></div>
          <div class="empty-title">No more properties</div>
          <div class="empty-sub">Check back soon for new listings</div>
          <button class="btn-reset" @click="resetCards">See again →</button>
        </div>
      </div>

      <!-- Action buttons -->
      <div class="actions" v-if="visibleCards.length > 0">
        <button class="act-btn pass" @click="doSwipe('left')" title="Skip"><i class="bi bi-x-lg"></i></button>
        <button class="act-btn info" @click="showInfo" title="Info">ℹ</button>
        <button class="act-btn like" @click="doSwipe('right')" title="Invest"><i class="bi bi-heart-fill"></i></button>
      </div>

      <div class="swipe-hint">← drag or use buttons</div>

      <!-- Express-interest overlay -->
      <div :class="['match-overlay', { show: showMatch }]">
        <div class="match-inner">
          <div class="match-icon"><i class="bi bi-people-fill"></i></div>
          <div class="match-title">Express Interest</div>
          <div class="match-sub"><em>{{ matchedCard?.name }}</em></div>
          <div class="match-detail">{{ matchedCard?.yield ? matchedCard.yield + '% yield · ' : '' }}{{ matchedCard?.location }}</div>
          <div v-if="interestError" class="match-error">{{ interestError }}</div>
          <input v-model="pct" type="number" min="0.01" max="100" step="0.01" class="match-input" placeholder="Requested stake %" />
          <button class="match-btn" :disabled="!pct || submitting" @click="submitInterest">
            {{ submitting ? 'Submitting...' : 'Submit Interest →' }}
          </button>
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

// Rewired 15 Oct 2026 off hardcoded mock data onto the real `properties` prop (the same
// PropertyController::cardData() shape Properties/Browse.vue already uses) -- see CLAUDE.md
// Still Open #15. Gradient/emoji stay as presentation-only flourishes keyed off the real
// property_type, since the database has no such decorative fields.
const GRADIENTS = {
  residential: 'linear-gradient(135deg, #0a2e1a, #0f5c2e)',
  commercial: 'linear-gradient(135deg, #0a1a3e, #1a3a8f)',
  mixed: 'linear-gradient(135deg, #1e1b4b, #3730a3)',
}
const EMOJIS = { residential: 'bi-house', commercial: 'bi-building', mixed: 'bi-buildings' }

const allCards = computed(() => props.properties.map(p => ({
  id: p.id,
  name: p.property_address || `${p.property_type || 'Property'} — ${p.city || ''}`,
  location: p.city || '—',
  type: p.property_type ? p.property_type.charAt(0).toUpperCase() + p.property_type.slice(1) : 'Property',
  emoji: EMOJIS[p.property_type] || 'bi-building',
  gradient: GRADIENTS[p.property_type] || GRADIENTS.mixed,
  yield: p.gross_yield_pct,
  priceLacs: p.expected_price_lacs,
  interestPct: p.total_bid_pct ?? 0,
  member_count: p.member_count,
  agent: p.agent_name ? `Agent: ${p.agent_name}` : null,
})))

const currentIndex = ref(0)
const swipeX = ref(0)
const isDragging = ref(false)
const dragStartX = ref(0)
const showMatch = ref(false)
const matchedCard = ref(null)
const pct = ref('')
const submitting = ref(false)
const interestError = ref('')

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

  if (dir === 'right') {
    matchedCard.value = card
    pct.value = ''
    interestError.value = ''
    swipeX.value = 400
    setTimeout(() => {
      showMatch.value = true
      swipeX.value = 0
      currentIndex.value++
    }, 300)
    return
  }

  swipeX.value = -400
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

function submitInterest() {
  if (!pct.value || !matchedCard.value) return
  submitting.value = true
  interestError.value = ''
  router.post(`/properties/${matchedCard.value.id}/interest`, { requested_stake_pct: pct.value }, {
    onSuccess: () => { showMatch.value = false; continueSwipe() },
    onError: (e) => { interestError.value = e.requested_stake_pct || 'Could not submit interest.' },
    onFinish: () => { submitting.value = false },
  })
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
  background: radial-gradient(circle, rgba(15,118,110,0.08), transparent 70%);
  top: -80px; right: -80px;
  pointer-events: none;
}
.glow2 {
  position: absolute;
  width: 200px; height: 200px;
  border-radius: 50%;
  background: radial-gradient(circle, rgba(15,118,110,0.05), transparent 70%);
  bottom: 100px; left: -60px;
  pointer-events: none;
}
.hdr { margin-bottom: 12px; position: relative; }
.hdr-title {
  font-size: 26px;
  font-weight: 700;
  color: var(--text);
  letter-spacing: -.03em;
  line-height: 1.1;
  margin-bottom: 4px;
}
.hdr-title em { font-style: normal; color: var(--primary-text); }
.hdr-sub { font-size: 13px; color: var(--text-2); }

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
  font-size: 13px;
  font-weight: 600;
  padding: 4px 12px;
  border-radius: 20px;
  border: 1px solid var(--border);
  color: var(--text-2);
  cursor: pointer;
  white-space: nowrap;
  flex-shrink: 0;
  transition: all .15s;
}
.pref-chip.on {
  background: rgba(15,118,110,0.1);
  border-color: var(--primary);
  color: var(--primary-text);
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
  font-weight: 700;
  padding: 6px 14px;
  border-radius: 8px;
  background: rgba(185,28,28,0.15);
  border: 2px solid var(--danger);
  color: var(--danger);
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
  font-weight: 700;
  padding: 6px 14px;
  border-radius: 8px;
  background: rgba(15,118,110,0.15);
  border: 2px solid var(--primary);
  color: var(--primary-text);
  pointer-events: none;
  z-index: 20;
  transition: opacity .1s;
}

.prop-card {
  position: absolute;
  width: 260px;
  border-radius: 18px;
  overflow: hidden;
  box-shadow: 0 20px 60px rgba(15,23,42,0.12);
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
  font-size: 12px;
  font-weight: 700;
  padding: 3px 9px;
  border-radius: 10px;
  background: rgba(15,118,110,0.9);
  color: var(--text);
}
.pc-slots {
  position: absolute;
  bottom: 10px;
  right: 10px;
  font-size: 12px;
  font-weight: 700;
  padding: 3px 9px;
  border-radius: 10px;
  background: rgba(0,0,0,.6);
  color: var(--primary-text);
}
.pc-body {
  background: var(--surface);
  padding: 14px;
}
.pc-loc { font-size: 12px; color: var(--text-2); margin-bottom: 4px; }
.pc-name { font-size: 15px; font-weight: 700; color: var(--text); margin-bottom: 6px; letter-spacing: -.02em; }
.pc-yield-row { display: flex; align-items: baseline; gap: 6px; margin-bottom: 10px; }
.pc-yield { font-size: 16px; font-weight: 700; color: var(--primary-text); }
.pc-yield-lbl { font-size: 12px; color: var(--text-2); }
.pc-compat { margin-bottom: 8px; }
.pc-compat-lbl { display: flex; justify-content: space-between; font-size: 12px; color: var(--text-2); margin-bottom: 4px; }
.pc-compat-track { height: 4px; background: var(--surface-2); border-radius: 2px; overflow: hidden; }
.pc-compat-fill { height: 100%; border-radius: 2px; background: linear-gradient(90deg, #6d28d9, var(--primary)); }
.pc-agent { font-size: 12px; color: var(--muted); }

.empty-cards {
  text-align: center;
  padding: 40px 20px;
}
.empty-icon { font-size: 40px; margin-bottom: 12px; }
.empty-title { font-size: 16px; font-weight: 700; color: var(--text); margin-bottom: 6px; }
.empty-sub { font-size: 13px; color: var(--text-2); margin-bottom: 16px; }
.btn-reset {
  background: transparent;
  border: 1px solid var(--primary);
  color: var(--primary-text);
  border-radius: 8px;
  padding: 8px 20px;
  font-size: 13px;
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
.pass { background: var(--danger); color: #fff; }
.info { background: var(--info); color: #fff; width: 40px; height: 40px; font-size: 16px; }
.like { background: var(--primary); color: #fff; }

.swipe-hint { font-size: 12px; color: var(--text); text-align: center; padding-bottom: 16px; }

.match-overlay {
  position: fixed;
  inset: 0;
  background: rgba(15,23,42,0.92);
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
  font-weight: 700;
  color: var(--primary-text);
  letter-spacing: -.03em;
  margin-bottom: 8px;
}
.match-sub { font-size: 15px; color: var(--muted); margin-bottom: 4px; }
.match-sub em { font-style: normal; color: var(--text); }
.match-detail { font-size: 13px; color: var(--text-2); margin-bottom: 24px; }
.match-error { font-size: 13px; color: var(--danger); margin-bottom: 10px; }
.match-input { width: 100%; background: var(--bg); border: 1px solid var(--border); color: var(--text); border-radius: 8px; padding: 12px; font-size: 14px; margin-bottom: 10px; outline: none; box-sizing: border-box; font-family: var(--font); text-align: center; }
.match-input:focus { border-color: var(--primary); }
.match-btn {
  width: 100%;
  background: var(--primary);
  color: #fff;
  border: none;
  border-radius: 10px;
  padding: 14px;
  font-size: 15px;
  font-weight: 700;
  cursor: pointer;
  margin-bottom: 10px;
}
.match-btn:disabled { opacity: .4; cursor: not-allowed; }
.match-skip {
  background: transparent;
  border: none;
  color: var(--text-2);
  font-size: 13px;
  cursor: pointer;
  width: 100%;
  padding: 8px;
}
</style>
