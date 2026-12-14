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
              <div class="tile-icon"><i :class="['bi', opt.icon]"></i></div>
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
              <div class="tile-icon"><i :class="['bi', opt.icon]"></i></div>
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
              <div class="tile-icon"><i :class="['bi', opt.icon]"></i></div>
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
              <div class="tile-icon"><i :class="['bi', opt.icon]"></i></div>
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
  { value: 1, icon: 'bi-flower1', label: 'Under ₹10L', sub: 'Starting out' },
  { value: 2, icon: 'bi-graph-up-arrow', label: '₹10L – ₹25L', sub: 'Growing portfolio' },
  { value: 3, icon: 'bi-briefcase', label: '₹25L – ₹50L', sub: 'Serious investor' },
  { value: 4, icon: 'bi-bank', label: 'Above ₹50L', sub: 'High net worth' },
]

const interestOptions = [
  { value: 1, icon: 'bi-rocket-takeoff', label: 'Capital growth', sub: 'Property value appreciation' },
  { value: 2, icon: 'bi-cash-coin', label: 'Rental income', sub: 'Monthly passive income' },
  { value: 3, icon: 'bi-pie-chart', label: 'Both', sub: 'Growth and income' },
]

const jointOptions = [
  { value: 1, icon: 'bi-people', label: 'Yes — open to anyone', sub: 'Platform matches me' },
  { value: 2, icon: 'bi-search', label: 'I want to know more', sub: 'Tell me about the process' },
  { value: 3, icon: 'bi-person-gear', label: 'Flexible', sub: 'Depends on the property' },
]

const flowOptions = [
  { value: 'swipe', icon: 'bi-hand-index-thumb', label: 'Swipe cards', sub: 'Quick, gamified browsing' },
  { value: 'classic', icon: 'bi-list-ul', label: 'Classic list', sub: 'Plain, detailed listings' },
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
  background: radial-gradient(circle, rgba(15,118,110,0.1), transparent 70%);
  top: -80px; right: -80px;
  pointer-events: none;
}
.glow2 {
  position: absolute;
  width: 200px; height: 200px;
  border-radius: 50%;
  background: radial-gradient(circle, rgba(15,118,110,0.06), transparent 70%);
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
  background: var(--surface-2);
  transition: background .4s;
}
.pill.active { background: var(--primary); }
.pill.done { background: var(--primary); }
.title {
  font-size: 32px;
  font-weight: 700;
  color: var(--text);
  letter-spacing: -.03em;
  line-height: 1.1;
  margin-bottom: 8px;
}
.title em { font-style: normal; color: var(--primary-text); }
.sub {
  font-size: 14px;
  color: var(--subtle);
  margin-bottom: 24px;
}
.q-label {
  font-size: 15px;
  font-weight: 500;
  color: var(--muted);
  margin-bottom: 12px;
}
.tiles {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 10px;
  margin-bottom: 16px;
}
.tile {
  background: var(--surface);
  border: 1px solid var(--border);
  border-radius: 12px;
  padding: 16px 14px;
  cursor: pointer;
  transition: border-color .2s, background .2s;
}
.tile:hover { border-color: var(--border); }
.tile.selected {
  border-color: var(--primary);
  background: rgba(15,118,110,0.06);
}
.tile-icon { font-size: 22px; margin-bottom: 6px; }
.tile-name {
  font-size: 14px;
  font-weight: 700;
  color: var(--text);
  margin-bottom: 2px;
}
.tile.selected .tile-name { color: var(--primary-text); }
.tile-sub { font-size: 13px; color: var(--subtle); }
.btn {
  width: 100%;
  background: var(--primary);
  color: #fff;
  border: none;
  border-radius: 10px;
  padding: 14px;
  font-size: 15px;
  font-weight: 700;
  cursor: pointer;
  transition: opacity .2s;
}
.btn:disabled { opacity: .4; cursor: not-allowed; }
.btn-row {
  display: flex;
  gap: 10px;
}
.btn-back {
  background: var(--surface);
  border: 1px solid var(--border);
  color: var(--subtle);
  border-radius: 10px;
  padding: 14px 20px;
  font-size: 15px;
  font-weight: 700;
  cursor: pointer;
}
.err {
  font-size: 13px;
  color: var(--danger);
  margin-bottom: 8px;
}
</style>
