<template>
  <AuthShell :wide="step === 'role'">
    <div class="title">Create your<br><em>account</em></div>
    <div class="sub">
      <template v-if="step === 'details'">Join India's co-ownership platform</template>
      <template v-else-if="step === 'otp'">Verify your mobile number</template>
      <template v-else-if="step === 'role'">How will you use WeGrowTogetherr?</template>
      <template v-else>Create a password to log in next time</template>
    </div>

    <div class="steps" aria-hidden="true">
      <span class="on"></span>
      <span :class="{ on: step !== 'details' }"></span>
      <span :class="{ on: step === 'role' || step === 'password' }"></span>
      <span :class="{ on: step === 'password' }"></span>
    </div>

    <div v-if="errors.form" class="err err-block">{{ errors.form }}</div>

    <!-- Step 1: details -->
    <form v-if="step === 'details'" @submit.prevent="sendOtp">
      <div class="field-wrap">
        <label class="label" for="reg-name">Full name</label>
        <input id="reg-name" v-model="form.name" type="text" class="field" placeholder="Your full name" autocomplete="name" />
        <div v-if="errors.name" class="err">{{ errors.name }}</div>
      </div>

      <div class="field-wrap">
        <label class="label" for="reg-phone">Mobile number</label>
        <div class="field phone-field">
          <span class="prefix">+91</span>
          <input id="reg-phone" v-model="form.phone" type="tel" inputmode="numeric" maxlength="10" placeholder="10-digit mobile" autocomplete="tel-national"
                 @input="form.phone = form.phone.replace(/\D/g, '')" />
        </div>
        <div v-if="errors.phone" class="err">
          {{ errors.phone }}
          <a v-if="errors.phone.includes('log in')" href="/login" class="link-btn">Log in →</a>
        </div>
      </div>

      <div class="field-wrap">
        <label class="label" for="reg-city">City</label>
        <input id="reg-city" v-model="form.city" type="text" class="field" placeholder="Your city" autocomplete="address-level2" />
        <div v-if="errors.city" class="err">{{ errors.city }}</div>
      </div>

      <button type="submit" class="btn" :disabled="busy">{{ busy ? 'Sending OTP...' : 'GET OTP →' }}</button>
    </form>

    <!-- Step 2: OTP -->
    <form v-else-if="step === 'otp'" @submit.prevent="verifyOtp">
      <div class="info">
        We sent a 6-digit OTP to <strong>+91 {{ maskPhone(form.phone) }}</strong>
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

    <!-- Step 3: role -->
    <form v-else-if="step === 'role'" @submit.prevent="chooseRole">
      <div class="info">Mobile <strong>+91 {{ maskPhone(form.phone) }}</strong> verified ✓</div>
      <div class="field-wrap">
        <span class="label">I am joining as</span>
        <RolePicker v-model="form.role" :groups="roleGroups" />
        <div v-if="errors.role" class="err">{{ errors.role }}</div>
      </div>
      <button type="submit" class="btn">CONTINUE →</button>
    </form>

    <!-- Step 4: password -->
    <form v-else @submit.prevent="complete">
      <div class="info">
        Joining as <strong>{{ roleLabel }}</strong>
        <button type="button" class="link-btn" @click="step = 'role'">Change</button>
      </div>
      <PasswordFields v-model:password="password" v-model:confirmation="passwordConfirmation" :error="errors.password" />
      <button type="submit" class="btn" :disabled="busy">{{ busy ? 'Creating account...' : 'CREATE ACCOUNT →' }}</button>
    </form>

    <div id="recaptcha-container"></div>

    <div class="footer-link">
      Already have an account?<br />
      <a href="/login" class="pill-link">Log in →</a>
    </div>
  </AuthShell>
</template>

<script setup>
import { computed, reactive, ref } from 'vue'
import AuthShell from '@/Components/Auth/AuthShell.vue'
import RolePicker from '@/Components/Auth/RolePicker.vue'
import PasswordFields from '@/Components/Auth/PasswordFields.vue'
import { maskPhone, postAsync, usePhoneOtp } from '@/composables/usePhoneOtp.js'

const props = defineProps({
  roleGroups: { type: Array, default: () => [] },
})

const step = ref('details') // details | otp | role | password
const busy = ref(false)
const errors = ref({})
const form = reactive({ name: '', phone: '', city: '', role: '' })
const otp = ref('')
const password = ref('')
const passwordConfirmation = ref('')

const otpFlow = usePhoneOtp({ purpose: 'register', startUrl: '/register/otp', verifyUrl: '/register/verify' })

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
      await otpFlow.send({ ...form })
    } catch (err) {
      // On resend, show any problem (e.g. "wait a minute") under the OTP box.
      if (resending && err && typeof err === 'object' && !err.code) throw { otp: Object.values(err)[0] }
      throw err
    }
    otp.value = ''
    step.value = 'otp'
  }, resending ? 'otp' : 'phone')
}

const verifyOtp = () => run(async () => {
  await otpFlow.verify(otp.value)
  step.value = 'role'
}, 'otp')

const roleLabel = computed(() => {
  for (const g of props.roleGroups) {
    if (g.roles && g.roles[form.role]) return g.roles[form.role].label || form.role
  }
  return form.role
})

function chooseRole() {
  errors.value = {}
  if (!form.role) {
    errors.value = { role: 'Please choose how you will use WeGrowTogetherr.' }
    return
  }
  step.value = 'password'
}

const complete = () => run(async () => {
  try {
    await postAsync('/register/complete', { role: form.role, password: password.value, password_confirmation: passwordConfirmation.value })
  } catch (err) {
    if (err && err.role) step.value = 'role'
    throw err
  }
}, 'password')

function restart() {
  step.value = 'details'
  otp.value = ''
  errors.value = {}
}
</script>
