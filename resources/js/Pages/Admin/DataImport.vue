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

      <!-- Step 1 Upload -->
      <div class="form-block">
        <div class="section-label">STEP 1 — UPLOAD DATA FILE TO SERVER</div>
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
            <div class="file-icon"><i class="bi bi-file-earmark-spreadsheet"></i></div>
            <div class="file-info">
              <div class="file-name">{{ f.name }}</div>
              <div class="file-meta">{{ formatSize(f.size) }} · {{ f.modified }}</div>
            </div>
            <div class="file-ok">✓</div>
          </div>
        </div>
        <div v-else class="empty-files">No files uploaded yet.</div>
      </div>

      <!-- Step 2 Import — one button per file on server -->
      <div class="form-block">
        <div class="section-label">STEP 2 — IMPORT FROM FILE INTO POSTGRESQL 16</div>
        <div class="import-note">Each file on server gets its own import button. PHP reads xlsx cells directly and inserts into PostgreSQL 16. Safe to re-run.</div>

        <div v-for="f in files" :key="f.name" class="import-row">
          <button class="btn-import" @click="runImport(f.name)" :disabled="importing === f.name">
            {{ importing === f.name ? 'Importing...' : 'Import from ' + f.name }}
          </button>
          <div class="import-desc">{{ fileDescription(f.name) }}</div>
        </div>

        <div v-if="!files.length" class="empty-files">Upload files above to see import buttons.</div>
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

function runImport(filename) {
  importing.value = filename
  router.post('/admin/data-import/import-file', { filename }, {
    preserveScroll: true,
    onFinish: () => { importing.value = null },
  })
}

function fileDescription(name) {
  const map = {
    'Full_KR2_GOAL_Engine_Complete.xlsx': 'DB Questions · Options · Deviance Scores · Anchor Flags · GOAL Texts · KR Templates · Option Values',
    'MAQ_Majority_Acceptance_Question.xlsx': 'MAQ question text · MAQ thresholds · Reserve List rules',
    'guidance_matrix_complete.xlsx': '8-domain guidance content · Legal · CA/Tax · Financial · Market · Buyer · Consensus · Platform',
    'WeGrowTogetherr_Property_Data_Template_Filled.xlsx': 'All 96 property fields Stage I/II/III → PostgreSQL 16 properties table',
    'WeGrowTogetherr_Property_Data_Template.xlsx': 'Property template → PostgreSQL 16 properties table',
  }
  return map[name] || 'Reads xlsx cells → inserts into PostgreSQL 16'
}

function formatSize(bytes) {
  if (bytes > 1048576) return (bytes/1048576).toFixed(1) + ' MB'
  return (bytes/1024).toFixed(0) + ' KB'
}
</script>

<style scoped>
.screen { min-height:calc(100vh - 60px); padding:16px 20px 80px; }
.admin-hdr { display:flex; align-items:center; gap:12px; margin-bottom:16px; }
.back { font-size:13px; color:var(--text-2); cursor:pointer; }
.back:hover { color:var(--primary-text); }
.admin-title { font-size:20px; font-weight: 700; color:var(--text); flex:1; }
.admin-title em { font-style:normal; color:var(--primary-text); }
.flash { background:rgba(15,118,110,0.1); border:1px solid rgba(15,118,110,0.35); border-radius:8px; padding:10px 14px; font-size:13px; color:var(--primary-text); margin-bottom:16px; }
.error { background:rgba(185,28,28,0.1); border:1px solid var(--danger); border-radius:8px; padding:10px 14px; font-size:13px; color:var(--danger); margin-bottom:16px; }
.stats-grid { display:grid; grid-template-columns:repeat(4,1fr); gap:8px; margin-bottom:16px; }
.stat-card { background:var(--surface); border:1px solid var(--border); border-radius:10px; padding:12px 8px; text-align:center; }
.stat-val { font-size:22px; font-weight: 700; color:var(--primary-text); }
.stat-lbl { font-size:12px; color:var(--text-2); margin-top:2px; }
.form-block { background:var(--surface); border:1px solid var(--border); border-radius:12px; padding:14px; margin-bottom:14px; }
.section-label { font-size:12px; font-weight:700; color:var(--muted); letter-spacing:.1em; margin-bottom:10px; }
.file-input { width:100%; background:var(--bg); border:1px solid var(--border); color:var(--text-2); border-radius:8px; padding:10px; font-size:13px; margin-bottom:8px; box-sizing:border-box; }
.btn-upload { width:100%; background:transparent; border:1px solid var(--primary); color:var(--primary-text); border-radius:8px; padding:11px; font-size:14px; font-weight:700; cursor:pointer; }
.btn-upload:disabled { opacity:.4; cursor:not-allowed; }
.files-list { display:flex; flex-direction:column; gap:8px; }
.file-row { display:flex; align-items:center; gap:10px; background:var(--bg); border-radius:8px; padding:10px 12px; }
.file-icon { font-size:20px; flex-shrink:0; }
.file-info { flex:1; }
.file-name { font-size:13px; font-weight:700; color:var(--text); }
.file-meta { font-size:12px; color:var(--subtle); margin-top:2px; }
.file-ok { font-size:15px; color:var(--primary-text); }
.empty-files { font-size:13px; color:var(--subtle); text-align:center; padding:20px; }
.import-note { font-size:13px; color:var(--subtle); margin-bottom:12px; line-height:1.6; }
.import-row { margin-bottom:12px; }
.btn-import { width:100%; background:var(--primary); color:#fff; border:none; border-radius:8px; padding:12px; font-size:14px; font-weight: 700; cursor:pointer; }
.btn-import:disabled { opacity:.4; cursor:not-allowed; }
.import-desc { font-size:12px; color:var(--subtle); margin-top:5px; line-height:1.5; }
</style>
