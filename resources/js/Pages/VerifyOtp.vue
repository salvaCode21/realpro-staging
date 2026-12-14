<template>
  <AppLayout :publicPage="true">
    <div class="screen">
      <div class="glow1"></div>
      <div class="glow2"></div>

      <div class="inner">
        <div class="title">Verify your<br><em>number</em></div>
        <div class="sub">OTP sent to <em>+91 {{ phone }}</em> via SMS</div>

        <form @submit.prevent="submit">
          <div class="otp-wrap">
            <input
              v-for="(digit, i) in digits"
              :key="i"
              :ref="el => inputs[i] = el"
              v-model="digits[i]"
              type="tel"
              maxlength="1"
              :class="['otp-box', { active: focused === i, filled: digits[i] }]"
              @focus="focused = i"
              @blur="focused = -1"
              @input="onInput(i)"
              @keydown="onKeydown($event, i)"
            />
          </div>

          <div v-if="error" class="err">{{ error }}</div>

          <button type="submit" class="btn" :disabled="!isComplete || loading">
            <span v-if="!loading">VERIFY →</span>
            <span v-else>Verifying...</span>
          </button>
        </form>

        <div class="resend">
          <span v-if="countdown > 0">Resend OTP in <em>{{ countdown }}s</em></span>
          <a v-else href="#" @click.prevent="resend">Resend OTP →</a>
        </div>

        <div class="change">
          <a href="/register">← Change number</a>
        </div>
      </div>
    </div>
  </AppLayout>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue'
import { router } from '@inertiajs/vue3'
import AppLayout from '@/Layouts/AppLayout.vue'

const props = defineProps({ phone: String })

const digits = ref(['', '', '', '', '', ''])
const inputs = ref([])
const focused = ref(-1)
const loading = ref(false)
const error = ref('')
const countdown = ref(45)

const isComplete = computed(() => digits.value.every(d => d !== ''))
const otp = computed(() => digits.value.join(''))

onMounted(() => {
  inputs.value[0]?.focus()
  startCountdown()
})

function startCountdown() {
  countdown.value = 45
  const t = setInterval(() => {
    countdown.value--
    if (countdown.value <= 0) clearInterval(t)
  }, 1000)
}

function onInput(i) {
  digits.value[i] = digits.value[i].replace(/\D/, '')
  if (digits.value[i] && i < 5) {
    inputs.value[i + 1]?.focus()
  }
}

function onKeydown(e, i) {
  if (e.key === 'Backspace' && !digits.value[i] && i > 0) {
    inputs.value[i - 1]?.focus()
  }
}

function submit() {
  if (!isComplete.value) return
  loading.value = true
  error.value = ''
  router.post('/verify-otp', { phone: props.phone, otp: otp.value }, {
    onError: (errors) => {
      error.value = errors.otp || 'Invalid OTP. Please try again.'
      digits.value = ['', '', '', '', '', '']
      inputs.value[0]?.focus()
      loading.value = false
    },
    onFinish: () => { loading.value = false }
  })
}

function resend() {
  router.post('/resend-otp', { phone: props.phone }, {
    onSuccess: () => startCountdown(),
    onError: (errors) => { error.value = errors.otp || 'Could not resend the OTP. Please try again.' }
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
  max-width: 380px;
  position: relative;
}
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
  margin-bottom: 28px;
}
.sub em { font-style: normal; color: var(--primary-text); }
.otp-wrap {
  display: flex;
  justify-content: space-between;
  gap: 8px;
  margin-bottom: 16px;
}
.otp-box {
  /* min-width/width 0 lets the six boxes share the row; without it each
     <input> keeps its ~150px intrinsic width and the row overflows. */
  flex: 1 1 0;
  min-width: 0;
  width: 0;
  max-width: 52px;
  height: 56px;
  background: var(--surface);
  border: 1px solid var(--border);
  border-radius: 10px;
  padding: 0;
  font-family: inherit;
  font-size: 22px;
  font-weight: 700;
  color: var(--muted);
  text-align: center;
  outline: none;
  transition: border-color .2s, color .2s;
}
.otp-box.active {
  border-color: var(--primary);
  color: var(--text);
}
.otp-box.filled {
  border-color: var(--primary);
  color: var(--primary-text);
}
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
.err {
  font-size: 13px;
  color: var(--danger);
  margin-bottom: 10px;
  text-align: center;
}
.resend {
  font-size: 13px;
  color: var(--subtle);
  text-align: center;
  margin-top: 16px;
}
.resend em { font-style: normal; color: var(--primary-text); }
.resend a { color: var(--primary-text); text-decoration: none; }
.change {
  font-size: 13px;
  text-align: center;
  margin-top: 12px;
}
.change a { color: var(--text); text-decoration: none; }
.change a:hover { color: var(--subtle); }
</style>
