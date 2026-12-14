<template>
  <AppLayout>
    <div class="screen">
      <div class="hdr">
        <div class="back" @click="router.visit(`/groups/${groupId}/deal-record`)">← Deal Record</div>
        <div class="title">Registration <em>Record</em></div>
      </div>

      <div v-if="$page.props.flash?.status" class="flash">{{ $page.props.flash.status }}</div>

      <div class="sub-note">Stage 3 of 3 — a member or admin uploads the real government registration proof once the property is formally registered.</div>

      <div v-if="!dealSucceeded" class="warn-box">
        The deal must be marked "succeeded" on the Deal Record (Stage 2) before registration can be recorded.
      </div>

      <div v-else-if="!registration" class="form-card">
        <div class="form-title">UPLOAD REGISTRATION PROOF</div>
        <input v-model="form.registration_number" type="text" placeholder="Registration number (optional)" class="text-input" />
        <input type="file" @change="e => form.registration_proof = e.target.files[0]" class="file-input" />
        <button class="btn-main" :disabled="submitting || !form.registration_proof" @click="submit">
          {{ submitting ? 'Uploading...' : 'Upload & Generate Record' }}
        </button>
      </div>

      <template v-else>
        <div class="form-card">
          <div class="form-title">REGISTRATION DETAILS (LOCKED)</div>
          <div class="kv-row" v-if="registration.registration_number"><span>Reg. Number</span><span>{{ registration.registration_number }}</span></div>
          <div class="kv-row"><span>Registered On</span><span>{{ formatDate(registration.registered_at) }}</span></div>
          <div class="kv-row"><span>Proof</span><a :href="registration.registration_proof_url" target="_blank">View File</a></div>
        </div>

        <div class="sign-card">
          <div class="form-title">YOUR SIGN-OFF</div>
          <div v-if="mySigned" class="already-signed">✓ You have signed this document.</div>
          <template v-else-if="pdfUrl">
            <input v-model="signedName" type="text" placeholder="Type your full legal name" class="text-input" />
            <label class="agree-row"><input type="checkbox" v-model="agreed" /> I agree to the terms recorded in this document.</label>
            <button class="btn-main" :disabled="signing || !agreed || !signedName" @click="sign">{{ signing ? 'Signing...' : 'Sign the Registration Record' }}</button>
          </template>
          <div v-if="signatures.length" class="sig-list">
            <div class="sig-list-title">SIGNED SO FAR ({{ signatures.length }})</div>
            <div v-for="s in signatures" :key="s.id" class="sig-list-row">{{ s.signed_name }}</div>
          </div>
        </div>

        <a v-if="pdfUrl" :href="pdfUrl" target="_blank" class="btn-outline">Download Registration Record PDF</a>
      </template>

    </div>
  </AppLayout>
</template>

<script setup>
import { ref, reactive } from 'vue'
import { router } from '@inertiajs/vue3'
import AppLayout from '@/Layouts/AppLayout.vue'

const props = defineProps({
  groupId: String,
  groupName: String,
  myRole: String,
  dealSucceeded: Boolean,
  registration: Object,
  pdfUrl: String,
  signatures: { type: Array, default: () => [] },
  mySigned: Boolean,
})

const submitting = ref(false)
const signing = ref(false)
const signedName = ref('')
const agreed = ref(false)

const form = reactive({ registration_number: '', registration_proof: null })

function formatDate(dt) {
  if (!dt) return ''
  return new Date(dt).toLocaleDateString('en-IN', { day: 'numeric', month: 'short', year: 'numeric' })
}

function submit() {
  submitting.value = true
  const data = new FormData()
  data.append('registration_number', form.registration_number || '')
  data.append('registration_proof', form.registration_proof)
  router.post(`/groups/${props.groupId}/registration-record`, data, {
    onFinish: () => { submitting.value = false },
  })
}

function sign() {
  signing.value = true
  router.post(`/groups/${props.groupId}/documents/registration_record/sign`, {
    signed_name: signedName.value, agreed: agreed.value,
  }, { onFinish: () => { signing.value = false } })
}
</script>

<style scoped>
.screen { min-height: calc(100vh - 60px); padding: 16px 20px 80px; }
.hdr { display: flex; align-items: center; gap: 10px; margin-bottom: 16px; }
.back { font-size: 13px; color: var(--text-2); cursor: pointer; }
.back:hover { color: var(--primary-text); }
.title { font-size: 18px; font-weight: 700; color: var(--text); flex: 1; }
.title em { font-style: normal; color: var(--primary-text); }
.flash { background: rgba(15,118,110,0.1); border: 1px solid rgba(15,118,110,0.35); border-radius: 8px; padding: 10px 14px; font-size: 13px; color: var(--primary-text); margin-bottom: 16px; }
.sub-note { font-size: 13px; color: var(--muted); line-height: 1.5; margin-bottom: 14px; }
.warn-box { background: rgba(185,28,28,0.08); border: 1px solid rgba(185,28,28,0.35); border-radius: 10px; padding: 10px 14px; font-size: 13px; color: var(--danger); margin-bottom: 14px; }
.form-card, .sign-card { background: var(--surface); border: 1px solid var(--border); border-radius: 12px; padding: 14px; margin-bottom: 14px; }
.form-title { font-size: 12px; font-weight: 700; color: var(--subtle); letter-spacing: .1em; margin-bottom: 10px; }
.text-input, .file-input { width: 100%; background: var(--bg); border: 1px solid var(--border); border-radius: 8px; color: var(--text); padding: 10px; font-size: 14px; box-sizing: border-box; margin-bottom: 10px; }
.btn-main { width: 100%; background: var(--primary); color: #fff; border: none; border-radius: 10px; padding: 14px; font-size: 15px; font-weight: 700; cursor: pointer; }
.btn-main:disabled { opacity: .4; cursor: not-allowed; }
.kv-row { display: flex; justify-content: space-between; font-size: 13px; color: var(--text-2); padding: 6px 0; border-bottom: 1px solid var(--border); }
.kv-row:last-child { border-bottom: none; }
.kv-row a { color: var(--primary-text); }
.already-signed { font-size: 13px; color: var(--primary-text); padding: 10px 0; }
.agree-row { display: flex; align-items: center; gap: 8px; font-size: 13px; color: var(--text-2); margin: 10px 0; }
.sig-list { margin-top: 12px; border-top: 1px solid var(--border); padding-top: 10px; }
.sig-list-title { font-size: 12px; font-weight: 700; color: var(--subtle); letter-spacing: .1em; margin-bottom: 6px; }
.sig-list-row { font-size: 13px; color: var(--text-2); padding: 3px 0; }
.btn-outline { display: block; background: transparent; border: 1px solid var(--primary); color: var(--primary-text); border-radius: 10px; padding: 14px; font-size: 14px; font-weight: 700; cursor: pointer; text-align: center; text-decoration: none; }
</style>
