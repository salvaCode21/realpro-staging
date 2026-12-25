<template>
  <!-- 24 Dec 2026: account restriction + warnings sent by the WeGrowTogetherr team. -->
  <div v-if="notice" class="mn">
    <div v-if="notice.restricted" class="mn-box final" role="alert">
      <i class="bi bi-slash-circle-fill"></i>
      <div class="mn-txt">
        <b>Your account is restricted.</b> You can view pages, but you cannot make changes right now.
        <span v-if="notice.reason"> Reason: {{ notice.reason }}</span>
        <span class="mn-sub">If you think this is a mistake, please contact the WeGrowTogetherr team.</span>
      </div>
    </div>
    <div v-for="w in notice.warnings" :key="w.id" :class="['mn-box', w.level]" role="alert">
      <i :class="['bi', w.level === 'notice' ? 'bi-info-circle-fill' : 'bi-exclamation-triangle-fill']"></i>
      <div class="mn-txt">
        <b>{{ title[w.level] || 'Message' }} from the WeGrowTogetherr team</b> <span class="mn-date">· {{ when(w.at) }}</span>
        <div class="mn-msg">{{ w.message }}</div>
      </div>
      <button class="mn-ack" :disabled="busy === w.id" @click="ack(w.id)">I understand</button>
    </div>
  </div>
</template>

<script setup>
import { computed, ref } from 'vue'
import { router, usePage } from '@inertiajs/vue3'

const page = usePage()
const notice = computed(() => page.props.memberNotice)
const busy = ref(null)
const title = { notice: 'Notice', warning: 'Warning', final: 'Final warning' }
function ack(id) {
  router.post(`/notices/${id}/read`, {}, { preserveScroll: true, onStart: () => { busy.value = id }, onFinish: () => { busy.value = null } })
}
const when = d => new Date(d).toLocaleDateString('en-IN', { day: 'numeric', month: 'short', year: 'numeric' })
</script>

<style scoped>
.mn { display: flex; flex-direction: column; gap: 8px; margin: 0 0 14px; }
.mn-box { display: flex; gap: 12px; align-items: flex-start; padding: 12px 14px; border-radius: 10px; border: 1px solid #f6d48a; background: #fffaeb; color: #6b4600; font-size: 14px; }
.mn-box.notice { border-color: #b9d4f5; background: #eef4fd; color: #17467f; }
.mn-box.final { border-color: #f3b4b4; background: #fdeeee; color: #8b1c1c; }
.mn-box > .bi { font-size: 18px; margin-top: 1px; }
.mn-txt { flex: 1; line-height: 1.45; }
.mn-sub { display: block; font-size: 13px; opacity: .85; margin-top: 2px; }
.mn-date { font-size: 12px; opacity: .8; }
.mn-msg { margin-top: 3px; white-space: pre-wrap; }
.mn-ack { flex-shrink: 0; border: 1px solid currentColor; background: #fff; color: inherit; font-weight: 600; font-size: 13px; padding: 6px 12px; border-radius: 8px; cursor: pointer; }
.mn-ack:disabled { opacity: .6; cursor: default; }
</style>
