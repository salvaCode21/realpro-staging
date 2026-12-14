<template>
  <AppLayout>
    <div class="screen">
      <div class="title">Verify Your Mobile</div>
      <div class="sub">We've sent a 6-digit code to confirm it's really you listing this property.</div>

      <div v-if="$page.props.flash?.status" class="flash">{{ $page.props.flash.status }}</div>
      <div v-if="$page.props.errors?.otp" class="flash error">{{ $page.props.errors.otp }}</div>

      <form @submit.prevent="submit">
        <input v-model="otp" class="input otp" maxlength="6" placeholder="••••••" />
        <button class="btn-main" type="submit">Verify & Continue →</button>
      </form>
    </div>
  </AppLayout>
</template>

<script setup>
import { ref } from 'vue'
import { router } from '@inertiajs/vue3'
import AppLayout from '@/Layouts/AppLayout.vue'

const props = defineProps({ propertyId: String })
const otp = ref('')

function submit() {
  router.post(`/sell/${props.propertyId}/verify-otp`, { otp: otp.value })
}
</script>

<style scoped>
.screen { min-height:calc(100vh - 60px); padding:40px 20px; max-width:400px; margin:0 auto; }
.title { font-size:20px; font-weight: 700; color:var(--text); margin-bottom:8px; text-align:center; }
.sub { font-size:14px; color:var(--muted); margin-bottom:24px; text-align:center; }
.flash { background:rgba(15,118,110,0.1); color:var(--primary-text); padding:10px 14px; border-radius:8px; margin-bottom:16px; font-size:14px; }
.flash.error { background:rgba(185,28,28,0.1); color:var(--danger); }
.input { width:100%; background:var(--surface); border:1px solid var(--border); color:var(--text); border-radius:8px; padding:14px; font-size:20px; letter-spacing:.3em; text-align:center; margin-bottom:16px; outline:none; box-sizing:border-box; }
.input:focus { border-color:var(--primary); }
.btn-main { width:100%; background:var(--primary); color:#fff; border:none; border-radius:10px; padding:14px; font-size:15px; font-weight: 700; cursor:pointer; }
</style>
