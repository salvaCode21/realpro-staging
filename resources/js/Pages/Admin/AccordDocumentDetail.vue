<template>
  <AppLayout>
    <div class="screen">
      <div class="admin-hdr">
        <div class="back" @click="router.visit('/admin/accord-documents')">← Accord Documents</div>
        <div class="admin-title">{{ groupName }}</div>
      </div>

      <div v-if="$page.props.flash?.status" class="flash">{{ $page.props.flash.status }}</div>

      <div class="card">
        <div class="card-title">PROPERTY</div>
        <div class="kv"><span>Reference</span><span>{{ property?.reference_code || '-' }}</span></div>
        <div class="kv"><span>Type</span><span>{{ property?.property_type || '-' }}</span></div>
        <div class="kv"><span>Location</span><span>{{ property?.city || '-' }}</span></div>
      </div>

      <div class="card">
        <div class="card-title">MEMBERS ({{ totalStakePct }}%)</div>
        <div v-for="m in members" :key="m.id" class="kv"><span>{{ m.anonymous_label }} — {{ m.user_name }}</span><span>{{ m.stake_pct }}%</span></div>
      </div>

      <div class="card">
        <div class="card-title">DEAL-BREAKER TERMS</div>
        <div v-for="t in terms" :key="t.code" class="kv"><span>{{ t.label }}</span><span>{{ t.value }}</span></div>
        <div v-if="!terms.length" class="empty-small">None resolved yet.</div>
      </div>

      <div v-if="allResolvedTerms.length" class="card">
        <div class="card-title">OTHER RESOLVED QUESTIONS</div>
        <div v-for="(t, i) in allResolvedTerms" :key="i" class="kv"><span>{{ t.label }}</span><span>{{ t.option_label }} ({{ t.achieved_pct }}%)</span></div>
      </div>

      <div class="card">
        <div class="card-title">ADMIN COMMENT</div>
        <textarea v-model="comment" placeholder="Optional comment to include in the generated document" class="textarea-input"></textarea>
        <button class="btn-main" :disabled="generating" @click="generate">
          {{ generating ? 'Generating...' : (pdfUrl ? 'Re-generate Document' : 'Generate Document') }}
        </button>
      </div>

      <a v-if="pdfUrl" :href="pdfUrl" target="_blank" class="btn-outline">Download Consensus Record PDF</a>

      <div class="card">
        <div class="card-title">SIGNATURES ({{ signatures.length }})</div>
        <div v-for="s in signatures" :key="s.id" class="kv"><span>{{ s.signed_name }}</span></div>
        <div v-if="!signatures.length" class="empty-small">No one has signed yet.</div>
      </div>
    </div>
  </AppLayout>
</template>

<script setup>
import { ref } from 'vue'
import { router } from '@inertiajs/vue3'
import AppLayout from '@/Layouts/AppLayout.vue'

const props = defineProps({
  groupId: String, groupName: String, property: Object, members: Array,
  totalStakePct: Number, terms: Array, allResolvedTerms: { type: Array, default: () => [] },
  adminComment: String, pdfGeneratedAt: String, pdfUrl: String, signatures: { type: Array, default: () => [] },
})

const comment = ref(props.adminComment || '')
const generating = ref(false)

function generate() {
  generating.value = true
  router.post(`/admin/accord-documents/${props.groupId}/generate`, { admin_comment: comment.value }, {
    onFinish: () => { generating.value = false },
  })
}
</script>

<style scoped>
.screen { min-height: calc(100vh - 60px); padding: 16px 20px 80px; }
.admin-hdr { display: flex; align-items: center; gap: 10px; margin-bottom: 16px; }
.back { font-size: 12px; color: #aaa; cursor: pointer; }
.back:hover { color: #00f5d4; }
.admin-title { font-size: 18px; font-weight: 900; color: #fff; }
.flash { background: rgba(0,245,212,.1); border: 1px solid rgba(0,245,212,.3); border-radius: 8px; padding: 10px 14px; font-size: 12px; color: #00f5d4; margin-bottom: 16px; }
.card { background: #111; border: 1px solid #1e1e1e; border-radius: 12px; padding: 14px; margin-bottom: 14px; }
.card-title { font-size: 9px; font-weight: 700; color: #555; letter-spacing: .1em; margin-bottom: 10px; }
.kv { display: flex; justify-content: space-between; font-size: 12px; color: #ccc; padding: 5px 0; border-bottom: 1px solid #0f0f0f; }
.kv:last-child { border-bottom: none; }
.empty-small { font-size: 11px; color: #555; }
.textarea-input { width: 100%; background: #0a0a0a; border: 1px solid #1e1e1e; border-radius: 8px; color: #fff; padding: 10px; font-size: 13px; min-height: 70px; resize: vertical; font-family: inherit; box-sizing: border-box; margin-bottom: 10px; }
.btn-main { width: 100%; background: #00f5d4; color: #0a0a0a; border: none; border-radius: 10px; padding: 14px; font-size: 14px; font-weight: 900; cursor: pointer; }
.btn-main:disabled { opacity: .4; cursor: not-allowed; }
.btn-outline { display: block; background: transparent; border: 1px solid #00f5d4; color: #00f5d4; border-radius: 10px; padding: 14px; font-size: 13px; font-weight: 700; cursor: pointer; text-align: center; text-decoration: none; margin-bottom: 14px; }
</style>
