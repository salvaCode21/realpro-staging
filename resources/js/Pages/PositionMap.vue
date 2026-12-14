<template>
  <AppLayout>
    <div class="screen">
      <div class="glow1"></div>

      <!-- Header -->
      <div class="hdr">
        <div class="back" @click="router.visit(`/groups/${groupId}/polis`)">← Pol.is</div>
        <div class="hdr-title">Position <em>Map</em></div>
      </div>

      <!-- Intro -->
      <div class="intro-card">
        <div class="intro-icon"><i class="bi bi-diagram-3"></i></div>
        <div class="intro-text">
          Each dot is one member. No names — just positions on the two most divergent questions.
          Dots close together = similar thinking. Outliers = different view.
        </div>
      </div>

      <!-- 2D Map -->
      <div class="map-container">
        <div class="map-inner">
          <!-- Axis labels -->
          <div class="axis-x">{{ xLabel }} →</div>
          <div class="axis-y">↑ {{ yLabel }}</div>

          <!-- Grid lines -->
          <div class="grid-h"></div>
          <div class="grid-v"></div>

          <!-- Quadrant labels -->
          <div class="quad q1">{{ xHighLabel }}<br>{{ yHighLabel }}</div>
          <div class="quad q2">{{ xLowLabel }}<br>{{ yHighLabel }}</div>
          <div class="quad q3">{{ xHighLabel }}<br>{{ yLowLabel }}</div>
          <div class="quad q4">{{ xLowLabel }}<br>{{ yLowLabel }}</div>

          <!-- Member dots -->
          <div v-for="dot in memberDots" :key="dot.label"
            class="member-dot"
            :style="{
              left: dot.x + '%',
              top: dot.y + '%',
              background: dot.color,
              boxShadow: `0 0 8px ${dot.color}`,
            }"
            :title="dot.label">
          </div>

          <!-- Cluster ring -->
          <div v-if="clusterCenter" class="cluster-ring"
            :style="{
              left: (clusterCenter.x - 8) + '%',
              top: (clusterCenter.y - 8) + '%',
            }">
          </div>
        </div>
      </div>

      <!-- Legend -->
      <div class="legend">
        <div class="legend-item">
          <div class="legend-dot" style="background:var(--primary)"></div>
          <span>Majority cluster</span>
        </div>
        <div class="legend-item">
          <div class="legend-dot" style="background:var(--warning)"></div>
          <span>Outlier — different position</span>
        </div>
        <div class="legend-item">
          <div class="legend-dot" style="background:#6d28d9"></div>
          <span>Different quadrant</span>
        </div>
      </div>

      <!-- Cluster analysis -->
      <div class="analysis-grid">
        <div class="analysis-card cluster">
          <div class="ac-label">MAJORITY CLUSTER</div>
          <div class="ac-count">{{ clusterCount }} members</div>
          <div class="ac-note">Closely aligned — high probability of natural consensus</div>
        </div>
        <div class="analysis-card outlier" v-if="outlierCount > 0">
          <div class="ac-label">OUTLIER</div>
          <div class="ac-count">{{ outlierCount }} member{{ outlierCount > 1 ? 's' : '' }}</div>
          <div class="ac-note">Different position — candidate for 48hr window or BATNA</div>
        </div>
      </div>

      <!-- Pre-window note -->
      <div class="pre-window-card">
        <strong>Before the 48hr window opens:</strong> You now know the shape of your group's
        thinking — anonymously. No pressure, no social dynamics. The window lets you privately
        decide if your original vote still reflects your best position.
      </div>

      <!-- Action -->
      <button class="btn-main" @click="proceed">
        Open 48hr Self-Correction Window →
      </button>

    </div>
  </AppLayout>
</template>

<script setup>
import { computed } from 'vue'
import { router } from '@inertiajs/vue3'
import AppLayout from '@/Layouts/AppLayout.vue'

const props = defineProps({
  groupId: String,
  memberPositions: { type: Array, default: () => [] },
  xLabel: { type: String, default: '' },
  yLabel: { type: String, default: '' },
  xHighLabel: { type: String, default: '' },
  xLowLabel: { type: String, default: '' },
  yHighLabel: { type: String, default: '' },
  yLowLabel: { type: String, default: '' },
})

// Generate member dots — use real positions if available, else demo
const memberDots = computed(() => {
  if (props.memberPositions && props.memberPositions.length > 0) {
    return props.memberPositions
  }
  // Demo positions for visual testing
  return [
    { label: 'M1', x: 62, y: 35, color: 'var(--primary-text)', cluster: true },
    { label: 'M2', x: 58, y: 42, color: 'var(--primary-text)', cluster: true },
    { label: 'M3', x: 65, y: 38, color: 'var(--primary-text)', cluster: true },
    { label: 'M4', x: 82, y: 22, color: 'var(--warning)', cluster: false },
    { label: 'M5', x: 35, y: 58, color: '#6d28d9', cluster: false },
  ]
})

const clusterCount = computed(() => memberDots.value.filter(d => d.cluster).length)
const outlierCount = computed(() => memberDots.value.filter(d => !d.cluster).length)

const clusterCenter = computed(() => {
  const clusterDots = memberDots.value.filter(d => d.cluster)
  if (clusterDots.length === 0) return null
  const avgX = clusterDots.reduce((s, d) => s + d.x, 0) / clusterDots.length
  const avgY = clusterDots.reduce((s, d) => s + d.y, 0) / clusterDots.length
  return { x: avgX, y: avgY }
})

function proceed() {
  router.post(`/groups/${props.groupId}/position-map-seen`, {}, {
    onSuccess: () => router.visit(`/groups/${props.groupId}/window`)
  })
}
</script>

<style scoped>
.screen {
  min-height: calc(100vh - 60px);
  padding: 16px 20px 80px;
  position: relative;
}
.glow1 {
  position: absolute;
  width: 300px; height: 300px;
  border-radius: 50%;
  background: radial-gradient(circle, rgba(15,118,110,0.07), transparent 70%);
  top: -80px; right: -80px;
  pointer-events: none;
}
.hdr {
  display: flex;
  align-items: center;
  gap: 12px;
  margin-bottom: 16px;
}
.back { font-size: 13px; color: var(--text-2); cursor: pointer; }
.back:hover { color: var(--primary-text); }
.hdr-title { font-size: 18px; font-weight: 700; color: var(--text); letter-spacing: -.02em; }
.hdr-title em { font-style: normal; color: var(--primary-text); }

.intro-card {
  background: rgba(15,118,110,0.06);
  border: 1px solid rgba(15,118,110,0.35);
  border-radius: 12px;
  padding: 14px;
  display: flex;
  gap: 12px;
  align-items: flex-start;
  margin-bottom: 16px;
}
.intro-icon { font-size: 24px; flex-shrink: 0; }
.intro-text { font-size: 13px; color: var(--muted); line-height: 1.6; }

.map-container {
  background: var(--surface);
  border: 1px solid var(--border);
  border-radius: 14px;
  overflow: hidden;
  margin-bottom: 16px;
  position: relative;
  padding-bottom: 65%;
}
.map-inner {
  position: absolute;
  inset: 0;
  padding: 24px;
}
.axis-x {
  position: absolute;
  bottom: 10px;
  left: 50%;
  transform: translateX(-50%);
  font-size: 12px;
  font-weight: 700;
  color: var(--muted);
  white-space: nowrap;
}
.axis-y {
  position: absolute;
  top: 50%;
  left: 8px;
  transform: translateY(-50%) rotate(-90deg);
  font-size: 12px;
  font-weight: 700;
  color: var(--muted);
  white-space: nowrap;
}
.grid-h {
  position: absolute;
  top: 50%;
  left: 0; right: 0;
  height: 1px;
  background: rgba(15,23,42,0.05);
}
.grid-v {
  position: absolute;
  left: 50%;
  top: 0; bottom: 0;
  width: 1px;
  background: rgba(15,23,42,0.05);
}
.quad {
  position: absolute;
  font-size: 12px;
  font-weight: 600;
  line-height: 1.3;
  text-align: center;
  opacity: .4;
}
.q1 { top: 8px; right: 8px; color: var(--primary-text); text-align: right; }
.q2 { top: 8px; left: 20px; color: var(--info); }
.q3 { bottom: 20px; right: 8px; color: var(--warning); text-align: right; }
.q4 { bottom: 20px; left: 20px; color: var(--danger); }

.member-dot {
  position: absolute;
  width: 14px; height: 14px;
  border-radius: 50%;
  transform: translate(-50%, -50%);
  cursor: pointer;
  transition: transform .2s;
  z-index: 2;
}
.member-dot:hover { transform: translate(-50%, -50%) scale(1.4); }

.cluster-ring {
  position: absolute;
  width: 60px; height: 60px;
  border-radius: 50%;
  border: 1.5px dashed rgba(15,118,110,0.35);
  pointer-events: none;
  z-index: 1;
}

.legend {
  display: flex;
  gap: 16px;
  flex-wrap: wrap;
  margin-bottom: 14px;
}
.legend-item {
  display: flex;
  align-items: center;
  gap: 6px;
  font-size: 13px;
  color: var(--text-2);
}
.legend-dot {
  width: 10px; height: 10px;
  border-radius: 50%;
  flex-shrink: 0;
}

.analysis-grid {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 10px;
  margin-bottom: 14px;
}
.analysis-card {
  border-radius: 10px;
  padding: 12px;
  border: 1px solid;
}
.analysis-card.cluster {
  background: rgba(15,118,110,0.06);
  border-color: rgba(15,118,110,0.35);
}
.analysis-card.outlier {
  background: rgba(180,83,9,0.06);
  border-color: rgba(180,83,9,0.35);
}
.ac-label {
  font-size: 12px;
  font-weight: 700;
  letter-spacing: .1em;
  margin-bottom: 4px;
}
.cluster .ac-label { color: var(--primary-text); }
.outlier .ac-label { color: var(--warning); }
.ac-count { font-size: 20px; font-weight: 700; color: var(--text); margin-bottom: 4px; }
.ac-note { font-size: 12px; color: var(--text-2); line-height: 1.4; }

.pre-window-card {
  background: rgba(109,40,217,0.06);
  border: 1px solid rgba(109,40,217,0.35);
  border-radius: 10px;
  padding: 12px 14px;
  font-size: 13px;
  color: var(--subtle);
  line-height: 1.6;
  margin-bottom: 16px;
}
.pre-window-card strong { color: var(--muted); }

.btn-main {
  width: 100%;
  background: var(--primary);
  color: #fff;
  border: none;
  border-radius: 10px;
  padding: 14px;
  font-size: 15px;
  font-weight: 700;
  cursor: pointer;
}
</style>
