<template>
  <AppLayout>
    <div class="screen">
      <div class="hdr">
        <div class="back" @click="router.visit(`/resources/${type}/${provider.id}`)">← {{ provider.company_name || 'Back' }}</div>
      </div>

      <div class="form-card">
        <div class="form-hdr">Appointment Form</div>
        <div class="form-sub">{{ provider.company_name }}{{ provider.field_of_service ? ' — ' + provider.field_of_service : '' }}</div>

        <div v-if="$page.props.flash?.status" class="flash">{{ $page.props.flash.status }}</div>

        <div class="row2">
          <input v-model="form.full_name" class="input" placeholder="Your Full Name" />
          <input v-model="form.email" type="email" class="input" placeholder="Your Email" />
        </div>
        <div class="row2">
          <input v-model="form.requested_date" type="date" class="input" :min="today" />
          <input v-model="form.requested_time" type="time" class="input" />
        </div>

        <div class="section-label">Meeting Place</div>
        <div class="place-row">
          <button type="button" :class="['place-btn', { active: form.meeting_place_type === 'property_project' }]" @click="form.meeting_place_type = 'property_project'">Property Project No</button>
          <button type="button" :class="['place-btn', { active: form.meeting_place_type === 'other_place' }]" @click="form.meeting_place_type = 'other_place'">Any other place</button>
          <button type="button" :class="['place-btn', { active: form.meeting_place_type === 'agent_office' }]" @click="form.meeting_place_type = 'agent_office'">Agent Office</button>
        </div>
        <input v-if="form.meeting_place_type === 'property_project'" v-model="form.meeting_place_detail" class="input" placeholder="Property project number" />
        <input v-if="form.meeting_place_type === 'other_place'" v-model="form.meeting_place_detail" class="input" placeholder="Describe the place" />

        <div class="section-label">Insert Google Location</div>
        <input v-model="form.google_location_url" class="input" placeholder="Paste URL here..." />

        <textarea v-model="form.query_text" class="input" rows="4" placeholder="Write Your Query here..."></textarea>

        <button class="btn-submit" :disabled="submitting || !form.meeting_place_type" @click="submit">Submit</button>
      </div>
    </div>
  </AppLayout>
</template>

<script setup>
import { reactive, ref } from 'vue'
import { router } from '@inertiajs/vue3'
import AppLayout from '@/Layouts/AppLayout.vue'

const props = defineProps({ type: String, provider: Object })

const submitting = ref(false)
const today = new Date().toISOString().slice(0, 10)
const form = reactive({
  full_name: '', email: '', requested_date: '', requested_time: '',
  meeting_place_type: '', meeting_place_detail: '', google_location_url: '', query_text: '',
})

function submit() {
  submitting.value = true
  router.post(`/resources/${props.type}/${props.provider.id}/appointment`, { ...form }, {
    preserveScroll: true,
    onFinish: () => { submitting.value = false },
    onSuccess: () => {
      Object.assign(form, { full_name: '', email: '', requested_date: '', requested_time: '', meeting_place_type: '', meeting_place_detail: '', google_location_url: '', query_text: '' })
    },
  })
}
</script>

<style scoped>
.screen { min-height:calc(100vh - 60px); padding:16px 20px 80px; }
.hdr { margin-bottom:16px; }
.back { font-size:13px; color:var(--subtle); cursor:pointer; }
.back:hover { color:var(--primary-text); }
.form-card { background:var(--surface); border:1px solid var(--border); border-radius:16px; padding:24px; max-width:500px; margin:0 auto; }
.form-hdr { font-size:18px; font-weight: 700; color:var(--text); }
.form-sub { font-size:13px; color:var(--primary-text); margin-top:4px; margin-bottom:18px; }
.flash { background:rgba(15,118,110,0.1); color:var(--primary-text); padding:10px 14px; border-radius:8px; margin-bottom:14px; font-size:14px; }
.input { width:100%; background:var(--bg); border:1px solid var(--border); color:var(--text); border-radius:8px; padding:10px 12px; font-size:14px; margin-bottom:10px; outline:none; box-sizing:border-box; font-family: var(--font); }
.input:focus { border-color:var(--primary); }
.row2 { display:grid; grid-template-columns:1fr 1fr; gap:8px; }
.section-label { font-size:12px; font-weight:700; color:var(--subtle); letter-spacing:.08em; margin:4px 0 8px; }
.place-row { display:flex; gap:6px; flex-wrap:wrap; margin-bottom:10px; }
.place-btn { flex:1; min-width:100px; background:var(--bg); border:1px solid var(--border); color:var(--text-2); border-radius:8px; padding:9px 6px; font-size:13px; font-weight:700; cursor:pointer; }
.place-btn.active { background:rgba(15,118,110,0.1); border-color:var(--primary); color:var(--primary-text); }
.btn-submit { width:100%; background:var(--primary); color:#fff; border:none; border-radius:10px; padding:13px; font-size:15px; font-weight: 700; cursor:pointer; margin-top:6px; }
.btn-submit:disabled { opacity:.6; cursor:default; }
</style>
