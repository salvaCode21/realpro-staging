<template>
  <AppLayout>
    <div class="screen">
      <div class="hdr">
        <div class="back" @click="router.visit(`/admin/groups/${groupId}`)">← Group</div>
        <div class="title">{{ groupName }} — <em>Question Proposals</em></div>
      </div>

      <div v-if="$page.props.flash?.status" class="flash">✓ {{ $page.props.flash.status }}</div>

      <div v-if="proposals.length === 0" class="empty">No proposals floated yet for this group.</div>

      <div v-for="p in proposals" :key="p.id" class="p-card">
        <div class="p-top">
          <div class="p-title">{{ p.title }}</div>
          <div :class="['p-status', p.status]">{{ p.status }}</div>
        </div>
        <div class="p-text">{{ p.question_text }}</div>
        <div class="p-meta">Floated by {{ p.proposed_by_name }} · {{ p.yes_pct }}% yes (needs {{ threshold }}%)</div>

        <button v-if="p.status === 'approved'" class="btn-populate" @click="openPopulate(p)">
          Populate into consensus engine →
        </button>
        <div v-else-if="p.status === 'populated'" class="done-note">Already populated.</div>
      </div>

      <div v-if="populating" class="modal-backdrop" @click.self="populating = null">
        <div class="modal">
          <div class="modal-title">Populate "{{ populating.title }}"</div>

          <div class="field-label">Consensus Threshold % (default 90)</div>
          <input v-model="form.consensus_threshold" type="number" class="input" placeholder="90" />

          <div class="field-label">Options</div>
          <div v-for="(opt, i) in form.options" :key="i" class="opt-row">
            <input v-model="opt.code" class="input small" placeholder="code (a,b,c)" maxlength="5" />
            <input v-model="opt.display_name" class="input" placeholder="Display name" />
            <label class="anchor-check">
              <input type="radio" :name="'anchor'" :value="opt.code" v-model="form.anchor_option_code" />
              anchor
            </label>
            <span class="remove-opt" @click="form.options.splice(i, 1)">✕</span>
          </div>
          <button class="btn-outline" @click="form.options.push({ code: '', display_name: '' })">+ Add option</button>

          <div class="modal-actions">
            <button class="btn-cancel" @click="populating = null">Cancel</button>
            <button class="btn-submit" :disabled="submitting" @click="submitPopulate">
              {{ submitting ? 'Saving...' : 'Populate →' }}
            </button>
          </div>
        </div>
      </div>
    </div>
  </AppLayout>
</template>

<script setup>
import { ref } from 'vue'
import { router } from '@inertiajs/vue3'
import AppLayout from '@/Layouts/AppLayout.vue'

const props = defineProps({
  groupId: String,
  groupName: String,
  threshold: Number,
  proposals: Array,
})

const populating = ref(null)
const submitting = ref(false)
const form = ref({ consensus_threshold: 90, anchor_option_code: '', options: [{ code: 'a', display_name: '' }, { code: 'b', display_name: '' }] })

function openPopulate(p) {
  populating.value = p
  form.value = { consensus_threshold: 90, anchor_option_code: '', options: [{ code: 'a', display_name: '' }, { code: 'b', display_name: '' }] }
}

function submitPopulate() {
  submitting.value = true
  router.post(`/admin/proposals/${populating.value.id}/populate`, form.value, {
    onFinish: () => { submitting.value = false; populating.value = null },
  })
}
</script>

<style scoped>
.screen { min-height: calc(100vh - 60px); padding: 16px 20px 80px; }
.hdr { display: flex; align-items: center; gap: 10px; margin-bottom: 16px; }
.back { font-size: 12px; color: #aaa; cursor: pointer; }
.back:hover { color: #00f5d4; }
.title { font-size: 18px; font-weight: 900; color: #fff; }
.title em { font-style: normal; color: #00f5d4; }
.flash { background: rgba(0,245,212,.1); border: 1px solid rgba(0,245,212,.3); border-radius: 8px; padding: 10px 14px; font-size: 12px; color: #00f5d4; margin-bottom: 16px; }
.empty { color: #555; font-size: 12px; text-align: center; padding: 24px 0; }
.p-card { background: #111; border: 1px solid #1e1e1e; border-radius: 14px; padding: 16px; margin-bottom: 14px; }
.p-top { display: flex; justify-content: space-between; align-items: baseline; margin-bottom: 8px; }
.p-title { font-size: 14px; font-weight: 700; color: #fff; }
.p-status { font-size: 9px; font-weight: 700; letter-spacing: .08em; text-transform: uppercase; padding: 2px 8px; border-radius: 6px; color: #888; background: rgba(136,136,136,.1); }
.p-status.approved { color: #00f5d4; background: rgba(0,245,212,.1); }
.p-status.populated { color: #888; }
.p-text { font-size: 12px; color: #aaa; line-height: 1.5; margin-bottom: 6px; }
.p-meta { font-size: 10px; color: #555; margin-bottom: 10px; }
.btn-populate { background: #00f5d4; color: #0a0a0a; border: none; border-radius: 8px; padding: 10px 14px; font-size: 12px; font-weight: 900; cursor: pointer; }
.done-note { font-size: 11px; color: #555; }
.modal-backdrop { position: fixed; inset: 0; background: rgba(0,0,0,.7); display: flex; align-items: center; justify-content: center; z-index: 50; padding: 20px; }
.modal { background: #111; border: 1px solid #1e1e1e; border-radius: 14px; padding: 20px; width: 100%; max-width: 420px; max-height: 90vh; overflow-y: auto; }
.modal-title { font-size: 15px; font-weight: 700; color: #fff; margin-bottom: 14px; }
.field-label { font-size: 9px; font-weight: 700; color: #555; letter-spacing: .08em; margin-bottom: 6px; margin-top: 10px; }
.input { width: 100%; background: #0a0a0a; border: 1px solid #1e1e1e; color: #fff; border-radius: 8px; padding: 9px 11px; font-size: 12px; margin-bottom: 8px; outline: none; box-sizing: border-box; font-family: inherit; }
.input:focus { border-color: #00f5d4; }
.input.small { width: 70px; flex-shrink: 0; }
.opt-row { display: flex; gap: 6px; align-items: center; margin-bottom: 6px; }
.anchor-check { font-size: 10px; color: #888; display: flex; align-items: center; gap: 4px; white-space: nowrap; }
.remove-opt { color: #ef4444; cursor: pointer; font-size: 12px; padding: 0 4px; }
.btn-outline { background: transparent; border: 1px dashed #333; color: #888; border-radius: 8px; padding: 8px; font-size: 11px; cursor: pointer; width: 100%; margin-bottom: 10px; }
.modal-actions { display: flex; gap: 8px; margin-top: 10px; }
.btn-cancel { flex: 1; background: #0a0a0a; border: 1px solid #1e1e1e; color: #888; border-radius: 8px; padding: 10px; font-size: 12px; cursor: pointer; }
.btn-submit { flex: 1; background: #00f5d4; color: #0a0a0a; border: none; border-radius: 8px; padding: 10px; font-size: 12px; font-weight: 900; cursor: pointer; }
.btn-submit:disabled { opacity: .4; cursor: not-allowed; }
</style>
