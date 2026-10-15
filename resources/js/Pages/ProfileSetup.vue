<template>
  <AppLayout>
    <div class="screen">
      <div class="glow1"></div>
      <div class="glow2"></div>

      <div class="inner">
        <div class="step-pills">
          <div v-for="s in 4" :key="s" :class="['pill', { done: step > s, active: step === s }]"></div>
        </div>

        <div class="title">Your investor<br><em>profile</em></div>
        <div class="sub">4 quick questions — helps us match you with the right group</div>

        <!-- Q1 — Investment range -->
        <div v-show="step === 1" class="q-block">
          <div class="q-label">What is your investment range?</div>
          <div class="tiles">
            <div v-for="opt in liquidityOptions" :key="opt.value"
              :class="['tile', { selected: form.liquidity_tier === opt.value }]"
              @click="form.liquidity_tier = opt.value">
              <div class="tile-icon">{{ opt.icon }}</div>
              <div class="tile-name">{{ opt.label }}</div>
              <div class="tile-sub">{{ opt.sub }}</div>
            </div>
          </div>
          <div v-if="errors.liquidity_tier" class="err">{{ errors.liquidity_tier }}</div>
          <button class="btn" :disabled="!form.liquidity_tier" @click="step = 2">NEXT →</button>
        </div>

        <!-- Q2 — Investment interest -->
        <div v-show="step === 2" class="q-block">
          <div class="q-label">What is your investment goal?</div>
          <div class="tiles">
            <div v-for="opt in interestOptions" :key="opt.value"
              :class="['tile', { selected: form.investment_interest === opt.value }]"
              @click="form.investment_interest = opt.value">
              <div class="tile-icon">{{ opt.icon }}</div>
              <div class="tile-name">{{ opt.label }}</div>
              <div class="tile-sub">{{ opt.sub }}</div>
            </div>
          </div>
          <div v-if="errors.investment_interest" class="err">{{ errors.investment_interest }}</div>
          <div class="btn-row">
            <button class="btn-back" @click="step = 1">← Back</button>
            <button class="btn" :disabled="!form.investment_interest" @click="step = 3">NEXT →</button>
          </div>
        </div>

        <!-- Q3 — Joint preference -->
        <div v-show="step === 3" class="q-block">
          <div class="q-label">Are you open to co-investing with new people?</div>
          <div class="tiles">
            <div v-for="opt in jointOptions" :key="opt.value"
              :class="['tile', { selected: form.joint_preference === opt.value }]"
              @click="form.joint_preference = opt.value">
              <div class="tile-icon">{{ opt.icon }}</div>
              <div class="tile-name">{{ opt.label }}</div>
              <div class="tile-sub">{{ opt.sub }}</div>
            </div>
          </div>
          <div v-if="errors.joint_preference" class="err">{{ errors.joint_preference }}</div>
          <div class="btn-row">
            <button class="btn-back" @click="step = 2">← Back</button>
            <button class="btn" :disabled="!form.joint_preference" @click="step = 4">NEXT →</button>
          </div>
        </div>

        <!-- Q4 — Browsing experience -->
        <div v-show="step === 4" class="q-block">
          <div class="q-label">Which browsing experience do you prefer?</div>
          <div class="tiles">
            <div v-for="opt in flowOptions" :key="opt.value"
              :class="['tile', { selected: form.ui_flow_preference === opt.value }]"
              @click="form.ui_flow_preference = opt.value">
              <div class="tile-icon">{{ opt.icon }}</div>
              <div class="tile-name">{{ opt.label }}</div>
              <div class="tile-sub">{{ opt.sub }}</div>
            </div>
          </div>
          <div v-if="errors.ui_flow_preference" class="err">{{ errors.ui_flow_preference }}</div>
          <div class="btn-row">
            <button class="btn-back" @click="step = 3">← Back</button>
            <button class="btn" :disabled="!form.ui_flow_preference || form.processing" @click="submit">
              <span v-if="!form.processing">FINISH SETUP →</span>
              <span v-else>Saving...</span>
            </button>
          </div>
        </div>
      </div>
    </div>
  </AppLayout>
</template>

<script setup>
import { ref } from 'vue'
import { useForm } from '@inertiajs/vue3'
import AppLayout from '@/Layouts/AppLayout.vue'

const step = ref(1)

const form = useForm({
  liquidity_tier: null,
  investment_interest: null,
  joint_preference: null,
  ui_flow_preference: null,
})

const errors = ref({})

const liquidityOptions = [
  { value: 1, icon: '🌱', label: 'Under ₹10L', sub: 'Starting out' },
  { value: 2, icon: '📈', label: '₹10L – ₹25L', sub: 'Growing portfolio' },
  { value: 3, icon: '💼', label: '₹25L – ₹50L', sub: 'Serious investor' },
  { value: 4, icon: '🏦', label: 'Above ₹50L', sub: 'High net worth' },
]

const interestOptions = [
  { value: 1, icon: '🚀', label: 'Capital growth', sub: 'Property value appreciation' },
  { value: 2, icon: '💰', label: 'Rental income', sub: 'Monthly passive income' },
  { value: 3, icon: '⚖️', label: 'Both', sub: 'Growth and income' },
]

const jointOptions = [
  { value: 1, icon: '🤝', label: 'Yes — open to anyone', sub: 'Platform matches me' },
  { value: 2, icon: '🔍', label: 'I want to know more', sub: 'Tell me about the process' },
  { value: 3, icon: '👥', label: 'Flexible', sub: 'Depends on the property' },
]

const flowOptions = [
  { value: 'swipe', icon: '💫', label: 'Swipe cards', sub: 'Quick, gamified browsing' },
  { value: 'classic', icon: '📋', label: 'Classic list', sub: 'Plain, detailed listings' },
]

function submit() {
  form.post('/profile-setup', {
    onError: (e) => { errors.value = e }
  })
}
</script>

<style scoped>
.screen {
  min-height: calc(100vh - 60px);
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 40px 20px;
  position: relative;
  overflow: hidden;
}
.glow1 {
  position: absolute;
  width: 300px; height: 300px;
  border-radius: 50%;
  background: radial-gradient(circle, rgba(0,245,212,.1), transparent 70%);
  top: -80px; right: -80px;
  pointer-events: none;
}
.glow2 {
  position: absolute;
  width: 200px; height: 200px;
  border-radius: 50%;
  background: radial-gradient(circle, rgba(0,245,212,.06), transparent 70%);
  bottom: -60px; left: -60px;
  pointer-events: none;
}
.inner {
  width: 100%;
  max-width: 420px;
  position: relative;
}
.step-pills {
  display: flex;
  gap: 6px;
  margin-bottom: 20px;
}
.pill {
  height: 3px;
  flex: 1;
  border-radius: 2px;
  background: #1e1e1e;
  transition: background .4s;
}
.pill.active { background: #00f5d4; }
.pill.done { background: #00a898; }
.title {
  font-size: 32px;
  font-weight: 900;
  color: #fff;
  letter-spacing: -.03em;
  line-height: 1.1;
  margin-bottom: 8px;
}
.title em { font-style: normal; color: #00f5d4; }
.sub {
  font-size: 13px;
  color: #555;
  margin-bottom: 24px;
}
.q-label {
  font-size: 14px;
  font-weight: 500;
  color: #888;
  margin-bottom: 12px;
}
.tiles {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 10px;
  margin-bottom: 16px;
}
.tile {
  background: #111;
  border: 1px solid #1e1e1e;
  border-radius: 12px;
  padding: 16px 14px;
  cursor: pointer;
  transition: border-color .2s, background .2s;
}
.tile:hover { border-color: #333; }
.tile.selected {
  border-color: #00f5d4;
  background: rgba(0,245,212,.06);
}
.tile-icon { font-size: 22px; margin-bottom: 6px; }
.tile-name {
  font-size: 13px;
  font-weight: 700;
  color: #fff;
  margin-bottom: 2px;
}
.tile.selected .tile-name { color: #00f5d4; }
.tile-sub { font-size: 11px; color: #444; }
.btn {
  width: 100%;
  background: #00f5d4;
  color: #0a0a0a;
  border: none;
  border-radius: 10px;
  padding: 14px;
  font-size: 14px;
  font-weight: 900;
  cursor: pointer;
  transition: opacity .2s;
}
.btn:disabled { opacity: .4; cursor: not-allowed; }
.btn-row {
  display: flex;
  gap: 10px;
}
.btn-back {
  background: #111;
  border: 1px solid #1e1e1e;
  color: #555;
  border-radius: 10px;
  padding: 14px 20px;
  font-size: 14px;
  font-weight: 700;
  cursor: pointer;
}
.err {
  font-size: 11px;
  color: #ef4444;
  margin-bottom: 8px;
}
</style>
