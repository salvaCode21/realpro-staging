<template>
  <AuthShell>
    <div class="title">Reset your<br><em>password</em></div>
    <div class="sub">
      <template v-if="step === 'phone'">We'll send an OTP to your registered mobile</template>
      <template v-else-if="step === 'otp'">Enter the OTP we sent you</template>
      <template v-else>Choose a new password</template>
    </div>

    <div class="steps" aria-hidden="true">
      <span class="on"></span>
      <span :class="{ on: step !== 'phone' }"></span>
      <span :class="{ on: step === 'password' }"></span>
    </div>

    <div v-if="errors.form" class="err err-block">{{ errors.form }}</div>

    <!-- Step 1: registered mobile -->
    <form v-if="step === 'phone'" @submit.prevent="sendOtp">
      <div class="field-wrap">
        <label class="label" for="fp-phone">Registered mobile number</label>
        <div class="field phone-field">
          <span class="prefix">+91</span>
          <input id="fp-phone" v-model="phone" type="tel" inputmode="numeric" maxlength="10" placeholder="10-digit mobile"
                 autocomplete="tel-national" @input="phone = phone.replace(/\D/g, '')" />
        </div>
        <div v-if="errors.phone" class="err">{{ errors.phone }}</div>
      </div>
      <button type="submit" class="btn" :disabled="busy || phone.length !== 10">{{ busy ? 'Sending OTP...' : 'SEND OTP →' }}</button>
    </form>

    <!-- Step 2: OTP to the masked number -->
    <form v-else-if="step === 'otp'" @submit.prevent="verifyOtp">
      <div class="info">
        OTP sent to your registered mobile <strong>+91 {{ maskPhone(phone) }}</strong>
        <button type="button" class="link-btn" @click="restart">Change</button>
      </div>
      <div class="field-wrap">
        <input v-model="otp" type="text" inputmode="numeric" autocomplete="one-time-code" maxlength="6"
               placeholder="6-digit OTP" class="field otp-field" @input="otp = otp.replace(/\D/g, '')" />
        <div v-if="errors.otp" class="err">{{ errors.otp }}</div>
      </div>
      <button type="submit" class="btn" :disabled="busy || otp.length !== 6">{{ busy ? 'Verifying...' : 'VERIFY →' }}</button>
      <div class="resend">
        <button v-if="otpFlow.cooldown.value === 0" type="button" class="link-btn" :disabled="busy" @click="sendOtp">Resend OTP</button>
        <span v-else>Resend OTP in {{ otpFlow.cooldown.value }}s</span>
      </div>
    </form>

    <!-- Step 3: new password -->
    <form v-else @submit.prevent="complete">
      <div class="info">Mobile <strong>+91 {{ maskPhone(phone) }}</strong> verified ✓</div>
      <PasswordFields v-model:password="password" v-model:confirmation="passwordConfirmation" :error="errors.password" label="New password" id="reset" />
      <button type="submit" class="btn" :disabled="busy">{{ busy ? 'Saving...' : 'SAVE & LOG IN →' }}</button>
    </form>

    <div id="recaptcha-container"></div>

    <div class="footer-link">
      Remembered it? <a href="/login" class="link-btn">Log in</a>
    </div>
  </AuthShell>
</template>

<script setup>
import { ref } from 'vue'
import AuthShell from '@/Components/Auth/AuthShell.vue'
import PasswordFields from '@/Components/Auth/PasswordFields.vue'
import { maskPhone, postAsync, usePhoneOtp } from '@/composables/usePhoneOtp.js'

const props = defineProps({
  prefillPhone: { type: String, default: '' },
})

const step = ref('phone') // phone | otp | password
const busy = ref(false)
const errors = ref({})
const phone = ref(props.prefillPhone)
const otp = ref('')
const password = ref('')
const passwordConfirmation = ref('')

const otpFlow = usePhoneOtp({ purpose: 'reset', startUrl: '/forgot-password/otp', verifyUrl: '/forgot-password/verify' })

async function run(fn, fallbackField) {
  busy.value = true
  errors.value = {}
  try {
    await fn()
  } catch (err) {
    errors.value = await otpFlow.toErrors(err, fallbackField)
  } finally {
    busy.value = false
  }
}

function sendOtp() {
  const resending = step.value === 'otp'
  return run(async () => {
    try {
      await otpFlow.send({ phone: phone.value })
    } catch (err) {
      if (resending && err && typeof err === 'object' && !err.code) throw { otp: Object.values(err)[0] }
      throw err
    }
    otp.value = ''
    step.value = 'otp'
  }, resending ? 'otp' : 'phone')
}

const verifyOtp = () => run(async () => {
  await otpFlow.verify(otp.value)
  step.value = 'password'
}, 'otp')

const complete = () => run(async () => {
  await postAsync('/forgot-password/complete', { password: password.value, password_confirmation: passwordConfirmation.value })
}, 'password')

function restart() {
  step.value = 'phone'
  otp.value = ''
  errors.value = {}
}
</script>
