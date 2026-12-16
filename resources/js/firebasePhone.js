// Firebase Phone Auth helper. Loaded with a dynamic import from Register.vue only, so the
// Firebase SDK is never downloaded on other pages.
import { initializeApp, getApps } from 'firebase/app'
import { getAuth, RecaptchaVerifier, signInWithPhoneNumber, signOut } from 'firebase/auth'

let auth = null
let verifier = null

function getFirebaseAuth(config) {
  if (!auth) {
    const app = getApps()[0] || initializeApp(config)
    auth = getAuth(app)
    auth.useDeviceLanguage()
  }
  return auth
}

function resetVerifier() {
  if (verifier) {
    try { verifier.clear() } catch (_) { /* already cleared */ }
    verifier = null
  }
}

/** Sends the OTP. Returns Firebase's ConfirmationResult (call .confirm(code) on it). */
export async function sendOtp(config, containerId, e164Phone) {
  const a = getFirebaseAuth(config)
  resetVerifier()
  // Render into a brand-new child element each time: reusing the same element after a failed
  // attempt throws "reCAPTCHA has already been rendered in this element".
  const host = document.getElementById(containerId)
  if (!host) throw new Error('reCAPTCHA container #' + containerId + ' is missing')
  host.innerHTML = ''
  const slot = document.createElement('div')
  host.appendChild(slot)
  verifier = new RecaptchaVerifier(a, slot, { size: 'invisible' })
  try {
    return await signInWithPhoneNumber(a, e164Phone, verifier)
  } catch (err) {
    resetVerifier()
    throw err
  }
}

/** Confirms the code and returns a fresh Firebase ID token for the server to verify. */
export async function confirmOtp(confirmation, code) {
  const cred = await confirmation.confirm(code)
  const token = await cred.user.getIdToken(true)
  // The Laravel session is what keeps the user logged in; no need to keep a Firebase session.
  signOut(auth).catch(() => {})
  return token
}

export function friendlyError(err) {
  const code = err?.code || ''
  const map = {
    'auth/invalid-phone-number': 'That mobile number doesn’t look right.',
    'auth/too-many-requests': 'Too many attempts. Please wait a few minutes and try again.',
    'auth/quota-exceeded': 'OTP limit reached for now. Please try again later.',
    'auth/invalid-verification-code': 'That OTP is incorrect. Please check and try again.',
    'auth/code-expired': 'That OTP has expired. Tap “Resend OTP” for a new one.',
    'auth/missing-verification-code': 'Please enter the 6-digit OTP.',
    'auth/captcha-check-failed': 'Security check failed. Please refresh the page and try again.',
    'auth/network-request-failed': 'Network problem. Check your connection and try again.',
  }
  if (map[code]) return map[code]
  // Setup problems (domain not authorised, phone sign-in disabled, billing) -- show a generic
  // message to visitors; the exact code is in the browser console for the developer.
  console.error('Firebase phone auth error:', code, err)
  return 'We couldn’t send the OTP right now. Please try again shortly.'
}
