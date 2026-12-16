// Shared OTP step for sign-up and forgot password. Works with either provider:
//  - server:   POST startUrl sends the SMS; POST verifyUrl checks the code.
//  - firebase: POST startUrl only records the pending number; Firebase sends + checks the
//              code in the browser, then Firebase's ID token goes to /auth/firebase.
import { computed, onBeforeUnmount, ref } from 'vue'
import { router, usePage } from '@inertiajs/vue3'

/** Inertia POST as a promise: resolves on success, rejects with the validation errors object. */
export function postAsync(url, data) {
  return new Promise((resolve, reject) => {
    router.post(url, data, {
      preserveState: true,
      preserveScroll: true,
      onSuccess: () => resolve(),
      onError: (errors) => reject(errors),
    })
  })
}

/** 9876543298 -> 9*******98 (same rule as PhoneVerification::mask) */
export function maskPhone(tenDigits) {
  const d = String(tenDigits || '').replace(/\D/g, '').slice(-10)
  return d.length === 10 ? d[0] + '*'.repeat(7) + d.slice(-2) : '**********'
}

export function usePhoneOtp({ purpose, startUrl, verifyUrl }) {
  const page = usePage()
  const firebaseConfig = computed(() => page.props.firebase)
  const cooldown = ref(0)
  let confirmation = null
  let timer = null

  function startCooldown(seconds = 60) {
    cooldown.value = seconds
    clearInterval(timer)
    timer = setInterval(() => {
      cooldown.value--
      if (cooldown.value <= 0) clearInterval(timer)
    }, 1000)
  }
  onBeforeUnmount(() => clearInterval(timer))

  /** Ask the server to start verification for this number, then (firebase) send the SMS. */
  async function send(payload) {
    await postAsync(startUrl, payload)
    if (firebaseConfig.value) {
      const { sendOtp } = await import('@/firebasePhone.js')
      confirmation = await sendOtp(firebaseConfig.value, 'recaptcha-container', '+91' + payload.phone)
    }
    startCooldown()
  }

  async function verify(code) {
    if (firebaseConfig.value) {
      if (!confirmation) throw { otp: 'Please request a new OTP.' }
      const { confirmOtp } = await import('@/firebasePhone.js')
      const idToken = await confirmOtp(confirmation, code)
      await postAsync('/auth/firebase', { id_token: idToken, purpose })
    } else {
      await postAsync(verifyUrl, { otp: code })
    }
  }

  /** Turns Inertia validation errors or Firebase errors into { field: message }. */
  async function toErrors(err, fallbackField = 'otp') {
    if (err && typeof err === 'object' && !err.code && !(err instanceof Error)) return err
    const { friendlyError } = await import('@/firebasePhone.js')
    return { [fallbackField]: friendlyError(err) }
  }

  return { send, verify, toErrors, cooldown, firebaseConfig }
}
