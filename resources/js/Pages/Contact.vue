<template>
  <AppLayout>
    <Head title="Contact Us" />
    <div class="contact">
      <div class="contact-head">
        <span class="eyebrow"><i class="bi bi-chat-dots"></i> Contact us</span>
        <h1>Let's talk about your <em>growth story</em></h1>
        <p>Questions about co-owning, selling or leasing a property? Send us a message and our team will call you back.</p>
      </div>

      <div class="contact-grid">
        <!-- Info panel -->
        <aside class="info">
          <div class="info-block">
            <div class="info-title">Reach us directly</div>
            <a class="info-row" href="mailto:ContactUs@WeGrowTogetherr.com">
              <span class="info-icon"><i class="bi bi-envelope"></i></span>
              <span><small>Email</small>ContactUs@WeGrowTogetherr.com</span>
            </a>
            <div class="info-row">
              <span class="info-icon"><i class="bi bi-clock"></i></span>
              <span><small>Response time</small>Within 1 working day</span>
            </div>
          </div>

          <div class="info-block">
            <div class="info-title">What happens next</div>
            <ol class="steps">
              <li><span>1</span>We read your message</li>
              <li><span>2</span>A team member calls you back</li>
              <li><span>3</span>We help you take the next step</li>
            </ol>
          </div>

          <div class="info-block">
            <div class="info-title">Follow us</div>
            <div class="socials">
              <a v-for="s in socials" :key="s.key" :href="s.href" target="_blank" rel="noopener" :class="['social', s.key]" :aria-label="s.label" :title="s.label">
                <i :class="['bi', s.icon]"></i>
              </a>
            </div>
          </div>
        </aside>

        <!-- Form / success -->
        <section class="card">
          <Transition name="swap" mode="out-in">
            <div v-if="sent" key="sent" class="success">
              <div class="check"><i class="bi bi-check-lg"></i></div>
              <h2>Thank you, {{ sentName }}!</h2>
              <p>Your enquiry has reached our team. We'll call you on <b>+91 {{ sentPhone }}</b> soon.</p>
              <button class="btn-primary" type="button" @click="reset"><i class="bi bi-arrow-counterclockwise"></i> Send another enquiry</button>
            </div>

            <form v-else key="form" novalidate @submit.prevent="submit">
              <h2 class="form-title">Send us a message</h2>
              <p class="form-sub">All fields are required.</p>

              <!-- Name -->
              <div :class="['field', state('name')]">
                <i class="bi bi-person field-icon"></i>
                <input id="c-name" v-model="form.name" type="text" placeholder=" " maxlength="100" autocomplete="name" required @blur="touch('name')" />
                <label for="c-name">Full name</label>
                <i v-if="state('name') === 'ok'" class="bi bi-check-circle-fill tick"></i>
              </div>
              <div class="err" v-if="showError('name')">{{ errorFor('name') }}</div>

              <!-- Phone -->
              <div :class="['field', 'phone', state('phone')]">
                <i class="bi bi-phone field-icon"></i>
                <span class="prefix">+91</span>
                <input id="c-phone" v-model="form.phone" type="tel" inputmode="numeric" placeholder=" " maxlength="10" autocomplete="tel-national" required @input="form.phone = form.phone.replace(/\D/g, '')" @blur="touch('phone')" />
                <label for="c-phone">Mobile number</label>
                <i v-if="state('phone') === 'ok'" class="bi bi-check-circle-fill tick"></i>
              </div>
              <div class="err" v-if="showError('phone')">{{ errorFor('phone') }}</div>

              <!-- Location -->
              <div :class="['field', state('location')]">
                <i class="bi bi-geo-alt field-icon"></i>
                <input id="c-location" v-model="form.location" type="text" placeholder=" " maxlength="100" list="c-cities" autocomplete="address-level2" required @blur="touch('location')" />
                <label for="c-location">City / location</label>
                <i v-if="state('location') === 'ok'" class="bi bi-check-circle-fill tick"></i>
                <datalist id="c-cities">
                  <option v-for="c in cities" :key="c" :value="c" />
                </datalist>
              </div>
              <div class="err" v-if="showError('location')">{{ errorFor('location') }}</div>

              <!-- Message -->
              <div :class="['field', 'textarea', state('message')]">
                <i class="bi bi-chat-left-text field-icon"></i>
                <textarea id="c-message" v-model="form.message" placeholder=" " rows="5" maxlength="2000" required @blur="touch('message')"></textarea>
                <label for="c-message">How can we help?</label>
                <span :class="['counter', { warn: form.message.length > 1800 }]">{{ form.message.length }}/2000</span>
              </div>
              <div class="err" v-if="showError('message')">{{ errorFor('message') }}</div>

              <!-- Honeypot: hidden from people, catches bots -->
              <input v-model="form.website" type="text" name="website" class="hp" tabindex="-1" autocomplete="off" aria-hidden="true" />

              <div v-if="serverError" class="err server">{{ serverError }}</div>

              <button class="btn-primary submit" type="submit" :disabled="form.processing">
                <span v-if="form.processing" class="spinner"></span>
                <span>{{ form.processing ? 'Sending…' : 'Send enquiry' }}</span>
                <i v-if="!form.processing" class="bi bi-send"></i>
              </button>
            </form>
          </Transition>
        </section>
      </div>
    </div>
  </AppLayout>
</template>

<script setup>
import { ref, reactive } from 'vue'
import { Head, useForm } from '@inertiajs/vue3'
import AppLayout from '@/Layouts/AppLayout.vue'

const form = useForm({ name: '', phone: '', location: '', message: '', website: '' })
const touched = reactive({ name: false, phone: false, location: false, message: false })
const sent = ref(false)
const sentName = ref('')
const sentPhone = ref('')
const serverError = ref('')

const cities = ['Mumbai', 'Delhi', 'Bengaluru', 'Hyderabad', 'Ahmedabad', 'Chennai', 'Kolkata', 'Pune', 'Jaipur', 'Lucknow', 'Surat', 'Noida', 'Gurugram', 'Chandigarh', 'Indore', 'Nagpur', 'Kochi', 'Goa']

const socials = [
  { key: 'facebook', label: 'Facebook', icon: 'bi-facebook', href: 'https://www.facebook.com/WeGrowTogetherr' },
  { key: 'instagram', label: 'Instagram', icon: 'bi-instagram', href: 'https://www.instagram.com/wegrowtogetherr/?hl=en' },
  { key: 'youtube', label: 'YouTube', icon: 'bi-youtube', href: 'https://www.youtube.com/@prasingh6318' },
  { key: 'x', label: 'X', icon: 'bi-twitter-x', href: 'https://x.com/WeGrowTogetherr' },
]

// Same rules as ContactController::store(), checked as the visitor types.
function clientError(field) {
  const v = (form[field] || '').trim()
  if (field === 'name') {
    if (!v) return 'Please enter your name.'
    if (v.length < 2) return 'Name looks too short.'
  }
  if (field === 'phone') {
    if (!v) return 'Please enter your mobile number.'
    if (!/^[6-9][0-9]{9}$/.test(v)) return 'Enter a valid 10-digit Indian mobile number.'
  }
  if (field === 'location') {
    if (!v) return 'Please enter your city or location.'
    if (v.length < 2) return 'Location looks too short.'
  }
  if (field === 'message') {
    if (!v) return 'Please write your message.'
    if (v.length < 10) return 'Please tell us a little more (at least 10 characters).'
  }
  return ''
}

const errorFor = field => form.errors[field] || clientError(field)
const showError = field => (touched[field] && !!clientError(field)) || !!form.errors[field]
function state(field) {
  if (showError(field)) return 'bad'
  if (!clientError(field)) return 'ok'
  return ''
}
function touch(field) {
  touched[field] = true
  form.clearErrors(field)
}

function submit() {
  Object.keys(touched).forEach(k => { touched[k] = true })
  serverError.value = ''
  if (Object.keys(touched).some(clientError)) {
    document.querySelector('.field.bad input, .field.bad textarea')?.focus()
    return
  }
  form.post('/contact', {
    preserveScroll: true,
    onSuccess: () => {
      sentName.value = form.name.trim().split(' ')[0]
      sentPhone.value = form.phone
      sent.value = true
    },
    onError: errors => {
      if (!Object.keys(errors).some(k => k in touched)) {
        serverError.value = 'Something went wrong. Please try again in a minute.'
      }
    },
  })
}

function reset() {
  form.reset()
  form.clearErrors()
  Object.keys(touched).forEach(k => { touched[k] = false })
  sent.value = false
}
</script>

<style scoped>
.contact { max-width: 1120px; margin: 0 auto; padding: 48px 20px 24px; }

.contact-head { text-align: center; max-width: 640px; margin: 0 auto 36px; }
.eyebrow {
  display: inline-flex; align-items: center; gap: 6px; padding: 6px 12px; border-radius: 999px;
  background: var(--primary-soft); color: var(--primary-text); font-size: 13px; font-weight: 700;
}
.contact-head h1 { font-size: clamp(28px, 4vw, 40px); font-weight: 700; line-height: 1.2; letter-spacing: -.02em; margin: 14px 0 10px; color: var(--text); }
.contact-head h1 em { font-style: normal; color: var(--primary-text); }
.contact-head p { font-size: 16px; line-height: 1.6; color: var(--text-2); }

.contact-grid { display: grid; grid-template-columns: 360px minmax(0, 1fr); gap: 24px; align-items: start; }

/* Info panel */
.info { background: var(--brand-navy); color: #cbd5e1; border-radius: 20px; padding: 28px; display: flex; flex-direction: column; gap: 26px; }
.info-title { font-size: 12px; font-weight: 700; letter-spacing: .08em; text-transform: uppercase; color: #5eead4; margin-bottom: 12px; }
.info-row {
  display: flex; align-items: center; gap: 12px; padding: 10px; margin: 0 -10px; border-radius: 12px;
  color: #fff; text-decoration: none !important; font-size: 15px; font-weight: 600; transition: background .2s;
}
a.info-row:hover { background: rgba(255,255,255,.06); }
.info-row small { display: block; font-size: 12px; font-weight: 500; color: #94a3b8; }
.info-icon { width: 40px; height: 40px; border-radius: 12px; display: inline-flex; align-items: center; justify-content: center; background: rgba(94,234,212,.12); color: #5eead4; font-size: 18px; flex-shrink: 0; }
.steps { list-style: none; padding: 0; margin: 0; display: flex; flex-direction: column; gap: 12px; }
.steps li { display: flex; align-items: center; gap: 12px; font-size: 14px; color: #e2e8f0; }
.steps span { width: 26px; height: 26px; border-radius: 50%; background: #0f766e; color: #fff; font-size: 12px; font-weight: 700; display: inline-flex; align-items: center; justify-content: center; flex-shrink: 0; }
.socials { display: flex; gap: 10px; }
.social { --brand: #475569; width: 40px; height: 40px; border-radius: 50%; background: var(--brand); color: #fff; display: inline-flex; align-items: center; justify-content: center; font-size: 17px; text-decoration: none !important; transition: transform .2s; }
.social:hover { color: #fff; transform: translateY(-3px) scale(1.08); }
.social.facebook { --brand: #1877f2; }
.social.instagram { background: radial-gradient(circle at 30% 107%, #fdf497 0%, #fdf497 5%, #fd5949 45%, #d6249f 60%, #285aeb 90%); }
.social.youtube { --brand: #ff0000; }
.social.x { --brand: #000; box-shadow: inset 0 0 0 1px rgba(255,255,255,.25); }

/* Form card */
.card { background: var(--surface); border: 1px solid var(--border); border-radius: 20px; padding: 32px; box-shadow: var(--shadow); }
.form-title { font-size: 22px; font-weight: 700; color: var(--text); margin-bottom: 4px; }
.form-sub { font-size: 14px; color: var(--muted); margin-bottom: 22px; }

.field { position: relative; margin-top: 14px; }
.field input, .field textarea {
  width: 100%; height: 56px; padding: 22px 42px 8px 44px;
  background: var(--surface); color: var(--text); font-family: var(--font); font-size: 15px;
  border: 1px solid var(--border-strong); border-radius: 12px; transition: border-color .2s, box-shadow .2s;
}
.field textarea { height: auto; min-height: 140px; padding-top: 28px; resize: vertical; line-height: 1.55; }
.field.phone input { padding-left: 84px; }
.field label {
  position: absolute; left: 44px; top: 18px; font-size: 15px; color: var(--muted); pointer-events: none;
  transition: top .18s ease, font-size .18s ease, color .18s ease;
}
.field.phone label { left: 84px; }
.field input:focus + label, .field input:not(:placeholder-shown) + label,
.field textarea:focus + label, .field textarea:not(:placeholder-shown) + label { top: 8px; font-size: 11px; font-weight: 600; color: var(--primary-text); }
.field-icon { position: absolute; left: 16px; top: 18px; font-size: 17px; color: var(--muted); transition: color .2s; }
.field:focus-within .field-icon { color: var(--primary); }
.prefix { position: absolute; left: 44px; top: 23px; font-size: 15px; font-weight: 600; color: var(--text-2); padding-right: 8px; border-right: 1px solid var(--border); line-height: 1; }
.tick { position: absolute; right: 16px; top: 18px; font-size: 17px; color: var(--success, #16a34a); animation: pop .25s ease; }
.counter { position: absolute; right: 14px; bottom: 10px; font-size: 11px; color: var(--muted); }
.counter.warn { color: var(--warning, #d97706); }

.field.ok input, .field.ok textarea { border-color: rgba(22,163,74,.45); }
.field.bad input, .field.bad textarea { border-color: var(--danger) !important; background: rgba(185,28,28,.03); }
.field.bad .field-icon, .field.bad label { color: var(--danger) !important; }
.field.bad { animation: shake .3s ease; }
.err { font-size: 13px; color: var(--danger); margin: 6px 4px 0; display: flex; align-items: center; gap: 6px; }
.err::before { content: '\F33A'; font-family: 'bootstrap-icons'; font-size: 13px; }
.err.server { margin-top: 16px; justify-content: center; }

.hp { position: absolute; left: -9999px; width: 1px; height: 1px; opacity: 0; }

.btn-primary {
  display: inline-flex; align-items: center; justify-content: center; gap: 8px;
  background: var(--primary); color: #fff; border: none; border-radius: 12px; padding: 15px 26px;
  font-family: var(--font); font-size: 15px; font-weight: 700; cursor: pointer; transition: transform .2s, box-shadow .2s, opacity .2s;
}
.btn-primary:hover:not(:disabled) { transform: translateY(-2px); box-shadow: 0 8px 20px rgba(15,118,110,.3); }
.btn-primary:disabled { opacity: .7; cursor: wait; }
.btn-primary:hover .bi-send { transform: translateX(3px) rotate(-10deg); }
.btn-primary .bi-send { transition: transform .2s; }
.submit { width: 100%; margin-top: 22px; }
.spinner { width: 16px; height: 16px; border: 2px solid rgba(255,255,255,.4); border-top-color: #fff; border-radius: 50%; animation: spin .7s linear infinite; }

/* Success */
.success { text-align: center; padding: 30px 10px; }
.check { width: 76px; height: 76px; margin: 0 auto 18px; border-radius: 50%; background: var(--primary); color: #fff; font-size: 40px; display: flex; align-items: center; justify-content: center; animation: pop .45s cubic-bezier(.2,1.6,.4,1); box-shadow: 0 0 0 10px var(--primary-soft); }
.success h2 { font-size: 24px; font-weight: 700; color: var(--text); margin-bottom: 8px; }
.success p { font-size: 15px; color: var(--text-2); line-height: 1.6; max-width: 400px; margin: 0 auto 24px; }

.swap-enter-active, .swap-leave-active { transition: opacity .25s ease, transform .25s ease; }
.swap-enter-from { opacity: 0; transform: translateY(10px); }
.swap-leave-to { opacity: 0; transform: translateY(-10px); }

@keyframes spin { to { transform: rotate(360deg); } }
@keyframes pop { from { transform: scale(.4); opacity: 0; } to { transform: scale(1); opacity: 1; } }
@keyframes shake { 0%, 100% { transform: none; } 25% { transform: translateX(-4px); } 75% { transform: translateX(4px); } }

@media (max-width: 880px) {
  .contact-grid { grid-template-columns: 1fr; }
  .info { order: 2; }
}
@media (max-width: 480px) {
  .contact { padding-top: 32px; }
  .card { padding: 22px 16px; }
  .info { padding: 22px 18px; }
}
@media (prefers-reduced-motion: reduce) {
  .field.bad, .check, .tick { animation: none; }
}
</style>
