<template>
  <AppLayout>
    <div class="screen">
      <div class="admin-hdr">
        <div class="back" @click="router.visit('/admin')">← Admin</div>
        <div class="admin-title">Data <em>Import</em></div>
      </div>

      <div v-if="$page.props.flash?.status" class="flash">✓ {{ $page.props.flash.status }}</div>
      <div v-if="$page.props.errors?.file" class="error">{{ $page.props.errors.file }}</div>

      <!-- Stats -->
      <div class="stats-grid">
        <div class="stat-card"><div class="stat-val">{{ stats.questions }}</div><div class="stat-lbl">DB Questions</div></div>
        <div class="stat-card"><div class="stat-val">{{ stats.options }}</div><div class="stat-lbl">Options</div></div>
        <div class="stat-card"><div class="stat-val">{{ stats.kr_texts }}</div><div class="stat-lbl">KR Texts</div></div>
        <div class="stat-card"><div class="stat-val">{{ stats.values }}</div><div class="stat-lbl">Values</div></div>
      </div>

      <!-- Upload -->
      <div class="form-block">
        <div class="section-label">STEP 1 — UPLOAD DATA FILES</div>
        <div class="file-list-info">Required files: Full_KR2_GOAL_Engine_Complete.xlsx · Consensus_Engine_Closeout_Complete.xlsx · MAQ_Majority_Acceptance_Question.xlsx</div>
        <input type="file" ref="fileInput" accept=".xlsx" class="file-input" @change="fileSelected" />
        <button class="btn-upload" @click="uploadFile" :disabled="!selectedFile || uploading">
          {{ uploading ? 'Uploading...' : '↑ Upload File to Server' }}
        </button>
      </div>

      <!-- Files on server -->
      <div class="form-block">
        <div class="section-label">FILES ON SERVER</div>
        <div v-if="files.length" class="files-list">
          <div v-for="f in files" :key="f.name" class="file-row">
            <div class="file-icon">📊</div>
            <div class="file-info">
              <div class="file-name">{{ f.name }}</div>
              <div class="file-meta">{{ formatSize(f.size) }} · {{ f.modified }}</div>
            </div>
            <div class="file-ok">✓</div>
          </div>
        </div>
        <div v-else class="empty-files">No files uploaded yet. Upload the xlsx files above.</div>
      </div>

      <!-- Import actions -->
      <div class="form-block">
        <div class="section-label">STEP 2 — IMPORT DATA FROM FILES</div>
        <div class="import-note">Each import reads the xlsx file cells directly and populates the database. Safe to re-run — clears existing data first.</div>

        <button class="btn-import" @click="runImport('import-kr-data')" :disabled="importing">
          {{ importing === 'import-kr-data' ? 'Importing...' : '▶ Import from Full_KR2_GOAL_Engine_Complete.xlsx' }}
        </button>
        <div class="import-desc">Reads: DB Questions · All Options · Deviance Scores · Anchor Flags · GOAL Texts · KR Templates · Option Values</div>

        <button class="btn-import" @click="runImport('import-maq-data')" :disabled="importing" style="margin-top:10px">
          {{ importing === 'import-maq-data' ? 'Importing...' : '▶ Import from MAQ_Majority_Acceptance_Question.xlsx' }}
        </button>
        <div class="import-desc">Reads: MAQ question text · MAQ thresholds · Reserve List rules</div>

        <button class="btn-import" @click="runImport('import-guidance-data')" :disabled="importing" style="margin-top:10px">
          {{ importing === 'import-guidance-data' ? 'Importing...' : '▶ Import from guidance_matrix_complete.xlsx' }}
        </button>
        <div class="import-desc">Reads: 8-domain guidance content · Legal · CA/Tax · Financial · Market · Buyer · Property · Consensus · Platform</div>
      </div>
    </div>
  </AppLayout>
</template>

<script setup>
import { ref } from 'vue'
import { router } from '@inertiajs/vue3'
import AppLayout from '@/Layouts/AppLayout.vue'

defineProps({ files: Array, stats: Object })

const fileInput = ref(null)
const selectedFile = ref(null)
const uploading = ref(false)
const importing = ref(null)

function fileSelected(e) { selectedFile.value = e.target.files[0] }

function uploadFile() {
  if (!selectedFile.value) return
  uploading.value = true
  const form = new FormData()
  form.append('file', selectedFile.value)
  router.post('/admin/data-import/upload', form, {
    forceFormData: true,
    onFinish: () => { uploading.value = false; selectedFile.value = null },
  })
}

function fileDescription(name) {
  const map = {
    'Full_KR2_GOAL_Engine_Complete.xlsx': 'Reads: DB Questions · All Options · Deviance Scores · Anchor Flags · GOAL Texts · KR Templates · Option Values',
    'MAQ_Majority_Acceptance_Question.xlsx': 'Reads: MAQ question text · MAQ thresholds · Reserve List rules',
    'guidance_matrix_complete.xlsx': 'Reads: 8-domain guidance content · Legal · CA/Tax · Financial · Market · Buyer · Property · Consensus · Platform',
    'WeGrowTogetherr_Property_Data_Template_Filled.xlsx': 'Reads: All 96 property fields Stage I/II/III — inserts into PostgreSQL 16 properties table',
  }
  return map[name] || 'Reads file cells and populates database'
}

function runImport(action, filename) {
  importing.value = action
  router.post(`/admin/data-import/${action}`, { filename: filename || null }, {
    preserveScroll: true,
    onFinish: () => { importing.value = null },
  })
}

function formatSize(bytes) {
  if (bytes > 1048576) return (bytes/1048576).toFixed(1) + ' MB'
  return (bytes/1024).toFixed(0) + ' KB'
}
</script>

<style scoped>
.screen { min-height:calc(100vh - 60px); padding:16px 20px 80px; }
.admin-hdr { display:flex; align-items:center; gap:12px; margin-bottom:16px; }
.back { font-size:12px; color:#aaa; cursor:pointer; }
.back:hover { color:#00f5d4; }
.admin-title { font-size:20px; font-weight:900; color:#fff; flex:1; }
.admin-title em { font-style:normal; color:#00f5d4; }
.flash { background:rgba(0,245,212,.1); border:1px solid rgba(0,245,212,.3); border-radius:8px; padding:10px 14px; font-size:12px; color:#00f5d4; margin-bottom:16px; }
.error { background:rgba(239,68,68,.1); border:1px solid #ef4444; border-radius:8px; padding:10px 14px; font-size:12px; color:#ef4444; margin-bottom:16px; }
.stats-grid { display:grid; grid-template-columns:repeat(4,1fr); gap:8px; margin-bottom:16px; }
.stat-card { background:#111; border:1px solid #1e1e1e; border-radius:10px; padding:12px 8px; text-align:center; }
.stat-val { font-size:22px; font-weight:900; color:#00f5d4; }
.stat-lbl { font-size:9px; color:#aaa; margin-top:2px; }
.form-block { background:#111; border:1px solid #1e1e1e; border-radius:12px; padding:14px; margin-bottom:14px; }
.section-label { font-size:9px; font-weight:700; color:#888; letter-spacing:.1em; margin-bottom:10px; }
.file-list-info { font-size:11px; color:#555; margin-bottom:10px; line-height:1.6; }
.file-input { width:100%; background:#0a0a0a; border:1px solid #1e1e1e; color:#aaa; border-radius:8px; padding:10px; font-size:12px; margin-bottom:8px; box-sizing:border-box; }
.btn-upload { width:100%; background:transparent; border:1px solid #00f5d4; color:#00f5d4; border-radius:8px; padding:11px; font-size:13px; font-weight:700; cursor:pointer; }
.btn-upload:disabled { opacity:.4; cursor:not-allowed; }
.files-list { display:flex; flex-direction:column; gap:8px; }
.file-row { display:flex; align-items:center; gap:10px; background:#0a0a0a; border-radius:8px; padding:10px 12px; }
.file-icon { font-size:20px; flex-shrink:0; }
.file-info { flex:1; }
.file-name { font-size:12px; font-weight:700; color:#fff; }
.file-meta { font-size:10px; color:#555; margin-top:2px; }
.file-ok { font-size:14px; color:#00f5d4; }
.empty-files { font-size:12px; color:#555; text-align:center; padding:20px; }
.import-note { font-size:11px; color:#555; margin-bottom:12px; line-height:1.6; }
.btn-import { width:100%; background:#00f5d4; color:#0a0a0a; border:none; border-radius:8px; padding:12px; font-size:13px; font-weight:900; cursor:pointer; }
.btn-import:disabled { opacity:.4; cursor:not-allowed; }
.import-desc { font-size:10px; color:#555; margin-top:6px; line-height:1.5; }
</style>
