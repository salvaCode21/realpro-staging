<template>
  <AppLayout>
    <div class="screen">
      <div class="hdr">
        <div class="back" @click="router.visit(`/resources/${type}/${provider.id}`)">← {{ provider.company_name || 'Back' }}</div>
      </div>

      <div class="form-card">
        <div class="form-hdr">Book Consultation</div>
        <div class="form-sub">{{ provider.company_name }}{{ provider.field_of_service ? ' — ' + provider.field_of_service : '' }}</div>

        <div v-if="$page.props.flash?.status" class="flash">{{ $page.props.flash.status }}</div>

        <input v-model="form.full_name" class="input" placeholder="Your Full Name" />
        <input v-model="form.email" type="email" class="input" placeholder="Your Email" />
        <input v-model="form.mobile" class="input" placeholder="Your Mob" />
        <select v-model="form.service" class="input">
          <option value="" disabled>Select any service</option>
          <option v-for="s in serviceList" :key="s" :value="s">{{ s }}</option>
        </select>
        <textarea v-model="form.query_text" class="input" rows="5" placeholder="Write Your Query here..."></textarea>
        <button class="btn-submit" :disabled="submitting" @click="submit">Submit</button>
      </div>
    </div>
  </AppLayout>
</template>

<script setup>
import { computed, reactive, ref } from 'vue'
import { router } from '@inertiajs/vue3'
import AppLayout from '@/Layouts/AppLayout.vue'

const props = defineProps({ type: String, provider: Object })

function parseJson(v) {
  if (Array.isArray(v)) return v
  try { return JSON.parse(v ?? '') ?? [] } catch { return [] }
}
const serviceList = computed(() => parseJson(props.provider.services))

const submitting = ref(false)
const form = reactive({ full_name: '', email: '', mobile: '', service: '', query_text: '' })

function submit() {
  submitting.value = true
  router.post(`/resources/${props.type}/${props.provider.id}/query`, { ...form }, {
    preserveScroll: true,
    onFinish: () => { submitting.value = false },
    onSuccess: () => {
      form.full_name = ''; form.email = ''; form.mobile = ''; form.service = ''; form.query_text = ''
    },
  })
}
</script>

<style scoped>
.screen { min-height:calc(100vh - 60px); padding:16px 20px 80px; }
.hdr { margin-bottom:16px; }
.back { font-size:12px; color:#444; cursor:pointer; }
.back:hover { color:#00f5d4; }
.form-card { background:#111; border:1px solid #1e1e1e; border-radius:16px; padding:24px; max-width:460px; margin:0 auto; }
.form-hdr { font-size:18px; font-weight:900; color:#fff; }
.form-sub { font-size:12px; color:#00f5d4; margin-top:4px; margin-bottom:18px; }
.flash { background:rgba(0,245,212,.1); color:#00f5d4; padding:10px 14px; border-radius:8px; margin-bottom:14px; font-size:13px; }
.input { width:100%; background:#0a0a0a; border:1px solid #1e1e1e; color:#fff; border-radius:8px; padding:10px 12px; font-size:13px; margin-bottom:10px; outline:none; box-sizing:border-box; font-family:inherit; }
.input:focus { border-color:#00f5d4; }
.btn-submit { width:100%; background:#00f5d4; color:#0a0a0a; border:none; border-radius:10px; padding:13px; font-size:14px; font-weight:900; cursor:pointer; margin-top:6px; }
.btn-submit:disabled { opacity:.6; cursor:default; }
</style>
