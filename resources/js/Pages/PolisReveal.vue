<template>
  <AppLayout>
    <div class="screen">
      <div class="glow1"></div>
      <div class="glow2"></div>

      <!-- Header -->
      <div class="hdr">
        <div class="back" @click="router.visit(`/groups/${groupId}`)">← Group</div>
        <div class="hdr-title">Pol.is <em>Values Reveal</em></div>
      </div>

      <!-- Intro card -->
      <div class="intro-card">
        <div class="intro-icon">🗺</div>
        <div class="intro-text">
          All KR1 votes are in. See how your group thinks — anonymously.
          No names. Just positions. Take 5 minutes before the 48hr window opens.
        </div>
      </div>

      <!-- Deviance meter -->
      <div class="deviance-card">
        <div class="dev-label">GOAL ENGINE — KR1 DEVIANCE SCORE</div>
        <div class="dev-bar-wrap">
          <div class="dev-bar-fill" :style="{ width: deviancePct + '%', background: devianceColor }"></div>
        </div>
        <div class="dev-axis">
          <span>0° Consensus</span>
          <span>45° Moderate</span>
          <span>90° Deadlock</span>
        </div>
        <div class="dev-score" :style="{ color: devianceColor }">{{ deviance }}°</div>
        <div class="dev-note">
          {{ resolvedCount }} of {{ questions.length }} questions resolved in KR1 ·
          {{ questions.length - resolvedCount }} need further rounds
        </div>
      </div>

      <!-- Questions -->
      <div class="section-label">ANONYMOUS VOTE DISTRIBUTION</div>

      <div v-for="q in questions" :key="q.code" class="q-card">
        <div class="q-top">
          <span class="q-code">{{ q.code }}</span>
          <span class="q-label">{{ q.label }}</span>
          <span :class="['q-status', q.resolved ? 'resolved' : 'spread']">
            {{ q.resolved ? '✓ Consensus' : '⚠ Spread' }}
          </span>
        </div>

        <!-- Option vote bars -->
        <div class="opt-bars">
          <div v-for="opt in q.optionVotes" :key="opt.code" class="opt-bar-row">
            <div class="opt-bar-label">{{ opt.code.toUpperCase() }}. {{ opt.display_name }}</div>
            <div class="opt-bar-track">
              <div class="opt-bar-fill"
                :style="{
                  width: opt.pct + '%',
                  background: opt.is_anchor ? '#00f5d4' : opt.pct > 0 ? '#2563eb' : 'transparent'
                }">
              </div>
            </div>
            <div class="opt-bar-dots">
              <div v-for="i in opt.count" :key="i"
                class="vote-dot"
                :style="{ background: opt.is_anchor ? '#00f5d4' : '#2563eb' }">
              </div>
              <div v-for="i in (totalMembers - opt.count)" :key="'e'+i" class="vote-dot empty"></div>
            </div>
            <div class="opt-bar-count" :style="{ color: opt.is_anchor ? '#00f5d4' : '#888' }">
              {{ opt.count }}/{{ totalMembers }}
            </div>
          </div>
        </div>

        <!-- Alignment indicator -->
        <div class="alignment-bar">
          <div class="alignment-fill" :style="{ width: q.alignmentPct + '%' }"></div>
        </div>
        <div class="alignment-note" :style="{ color: q.resolved ? '#00f5d4' : '#f59e0b' }">
          {{ q.alignmentPct }}% alignment · {{ q.resolved ? 'Near consensus' : 'Will go to 48hr window' }}
        </div>
      </div>

      <!-- Values shared -->
      <div class="section-label" style="margin-top:20px">VALUES YOUR GROUP SHARES</div>
      <div class="values-grid">
        <div v-for="val in sharedValues" :key="val.code"
          :class="['value-pill', val.strength]">
          <span class="val-name">{{ val.name }}</span>
          <span class="val-count">{{ val.count }}/{{ totalMembers }}</span>
        </div>
      </div>

      <!-- Explanation -->
      <div class="explain-card">
        <strong>What this means:</strong> Your group is largely aligned.
        Questions with spread benefit from the 48-hour self-correction window.
        No one has seen these results before. Reflect — then decide whether to revise your position.
      </div>

      <!-- Action -->
      <button class="btn-main" @click="proceed">
        View Position Map →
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
  deviance: Number,
  totalMembers: Number,
  questions: Array,
  sharedValues: Array,
})

const deviancePct = computed(() => Math.round((props.deviance / 90) * 100))

const devianceColor = computed(() => {
  if (props.deviance < 20) return '#00f5d4'
  if (props.deviance < 45) return '#f59e0b'
  return '#ef4444'
})

const resolvedCount = computed(() => {
  return props.questions.filter(q => q.resolved).length
})

function proceed() {
  router.post(`/groups/${props.groupId}/polis-seen`, {}, {
    onSuccess: () => router.visit(`/groups/${props.groupId}/position-map`)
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
  background: radial-gradient(circle, rgba(0,245,212,.07), transparent 70%);
  top: -80px; right: -80px;
  pointer-events: none;
}
.glow2 {
  position: absolute;
  width: 200px; height: 200px;
  border-radius: 50%;
  background: radial-gradient(circle, rgba(0,245,212,.04), transparent 70%);
  bottom: 100px; left: -60px;
  pointer-events: none;
}
.hdr {
  display: flex;
  align-items: center;
  gap: 12px;
  margin-bottom: 16px;
}
.back { font-size: 12px; color: #444; cursor: pointer; flex-shrink: 0; }
.back:hover { color: #00f5d4; }
.hdr-title { font-size: 18px; font-weight: 900; color: #fff; letter-spacing: -.02em; }
.hdr-title em { font-style: normal; color: #00f5d4; }

.intro-card {
  background: rgba(0,245,212,.06);
  border: 1px solid rgba(0,245,212,.15);
  border-radius: 12px;
  padding: 14px;
  display: flex;
  gap: 12px;
  align-items: flex-start;
  margin-bottom: 16px;
}
.intro-icon { font-size: 24px; flex-shrink: 0; }
.intro-text { font-size: 12px; color: #888; line-height: 1.6; }

.deviance-card {
  background: #0a0a0a;
  border: 1px solid #1e1e1e;
  border-radius: 12px;
  padding: 16px;
  margin-bottom: 20px;
}
.dev-label {
  font-size: 9px;
  font-weight: 700;
  color: #333;
  letter-spacing: .1em;
  margin-bottom: 10px;
}
.dev-bar-wrap {
  height: 8px;
  background: #1a1a1a;
  border-radius: 4px;
  overflow: hidden;
  margin-bottom: 6px;
}
.dev-bar-fill {
  height: 100%;
  border-radius: 4px;
  transition: width 1s ease;
}
.dev-axis {
  display: flex;
  justify-content: space-between;
  font-size: 9px;
  color: #333;
  font-family: monospace;
  margin-bottom: 10px;
}
.dev-score {
  font-size: 36px;
  font-weight: 900;
  text-align: center;
  letter-spacing: -.03em;
  margin-bottom: 4px;
}
.dev-note { font-size: 11px; color: #444; text-align: center; }

.section-label {
  font-size: 9px;
  font-weight: 700;
  color: #333;
  letter-spacing: .1em;
  margin-bottom: 10px;
}

.q-card {
  background: #111;
  border: 1px solid #1e1e1e;
  border-radius: 12px;
  padding: 14px;
  margin-bottom: 10px;
}
.q-top {
  display: flex;
  align-items: center;
  gap: 8px;
  margin-bottom: 12px;
  flex-wrap: wrap;
}
.q-code {
  font-size: 10px;
  font-weight: 700;
  color: #00f5d4;
  font-family: monospace;
  background: rgba(0,245,212,.1);
  padding: 2px 7px;
  border-radius: 4px;
}
.q-label { font-size: 13px; font-weight: 700; color: #fff; flex: 1; }
.q-status {
  font-size: 10px;
  font-weight: 700;
  padding: 2px 8px;
  border-radius: 10px;
}
.q-status.resolved { background: rgba(0,245,212,.1); color: #00f5d4; }
.q-status.spread { background: rgba(245,158,11,.1); color: #f59e0b; }

.opt-bars { display: flex; flex-direction: column; gap: 8px; margin-bottom: 10px; }
.opt-bar-row { display: flex; align-items: center; gap: 8px; }
.opt-bar-label { font-size: 10px; color: #555; width: 140px; flex-shrink: 0; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
.opt-bar-track { flex: 1; height: 4px; background: #1a1a1a; border-radius: 2px; overflow: hidden; }
.opt-bar-fill { height: 100%; border-radius: 2px; transition: width .6s ease; }
.opt-bar-dots { display: flex; gap: 3px; flex-shrink: 0; }
.vote-dot {
  width: 8px; height: 8px;
  border-radius: 50%;
  flex-shrink: 0;
}
.vote-dot.empty { background: #1a1a1a; }
.opt-bar-count { font-size: 10px; font-weight: 700; width: 28px; flex-shrink: 0; text-align: right; }

.alignment-bar {
  height: 3px;
  background: #1a1a1a;
  border-radius: 2px;
  overflow: hidden;
  margin-bottom: 4px;
}
.alignment-fill {
  height: 100%;
  border-radius: 2px;
  background: linear-gradient(90deg, #00f5d4, #2563eb);
  transition: width .8s ease;
}
.alignment-note { font-size: 10px; font-weight: 600; }

.values-grid {
  display: flex;
  flex-wrap: wrap;
  gap: 8px;
  margin-bottom: 16px;
}
.value-pill {
  display: flex;
  align-items: center;
  gap: 6px;
  padding: 5px 12px;
  border-radius: 20px;
  font-size: 11px;
  border: 1px solid;
}
.value-pill.high {
  background: rgba(0,245,212,.08);
  border-color: rgba(0,245,212,.3);
  color: #00f5d4;
}
.value-pill.medium {
  background: rgba(37,99,235,.08);
  border-color: rgba(37,99,235,.3);
  color: #60a5fa;
}
.value-pill.low {
  background: rgba(255,255,255,.04);
  border-color: #222;
  color: #444;
}
.val-name { font-weight: 600; }
.val-count { font-size: 10px; opacity: .7; }

.explain-card {
  background: rgba(0,245,212,.04);
  border: 1px solid rgba(0,245,212,.1);
  border-radius: 10px;
  padding: 12px 14px;
  font-size: 12px;
  color: #666;
  line-height: 1.6;
  margin-bottom: 16px;
}
.explain-card strong { color: #888; }

.btn-main {
  width: 100%;
  background: #00f5d4;
  color: #0a0a0a;
  border: none;
  border-radius: 10px;
  padding: 14px;
  font-size: 14px;
  font-weight: 900;
  cursor: pointer;
  letter-spacing: -.01em;
}
</style>
