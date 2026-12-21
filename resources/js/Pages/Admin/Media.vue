<template>
  <AppLayout>
    <div class="ml">
      <div class="ui-page-header">
        <div>
          <div class="ui-page-title">Media Library</div>
          <div class="ui-page-subtitle">{{ n(total) }} file{{ total === 1 ? '' : 's' }} stored · {{ size(storedBytes) }} in the database</div>
        </div>
        <button class="ui-btn ui-btn-outline" :disabled="scanning" @click="scan">
          <i :class="['bi', scanning ? 'bi-arrow-repeat spin' : 'bi-search']"></i> {{ scanning ? 'Scanning…' : 'Scan existing images' }}
        </button>
      </div>

      <div v-if="$page.props.flash?.status" class="ui-alert ui-alert-success mb">{{ $page.props.flash.status }}</div>

      <!-- ============ Upload ============ -->
      <div :class="['drop', { over: dragging }]"
           @dragenter.prevent="dragging = true" @dragover.prevent="dragging = true"
           @dragleave.prevent="onDragLeave" @drop.prevent="onDrop">
        <div class="drop-icon"><i class="bi bi-cloud-arrow-up"></i></div>
        <p class="drop-title">Drop images here or <a class="link" @click="picker.click()">browse files</a></p>
        <p class="drop-hint">PNG, JPG, GIF or WebP · max {{ maxKb / 1024 }} MB each · multiple files supported</p>
        <input ref="picker" type="file" accept="image/png,image/jpeg,image/gif,image/webp" multiple hidden @change="onPick" />

        <div v-if="queue.length" class="queue">
          <div v-for="q in queue" :key="q.key" :class="['qi', q.state]">
            <img v-if="q.preview" :src="q.preview" alt="" />
            <div class="qi-body">
              <div class="qi-name">{{ q.file.name }}</div>
              <div class="qi-meta">
                <span v-if="q.state === 'ready'">{{ size(q.file.size) }} · ready</span>
                <span v-else-if="q.state === 'uploading'">Uploading…</span>
                <span v-else-if="q.state === 'done'"><i class="bi bi-check-circle-fill"></i> {{ q.note || 'Uploaded' }}</span>
                <span v-else class="err">{{ q.error }}</span>
              </div>
              <div v-if="q.state === 'uploading'" class="bar"><span></span></div>
            </div>
            <button v-if="q.state === 'done' && q.url" class="ui-btn ui-btn-ghost ui-btn-sm" @click="copy(q.url, q.key)">
              <i :class="['bi', copied === q.key ? 'bi-check2' : 'bi-link-45deg']"></i> {{ copied === q.key ? 'Copied' : 'Copy link' }}
            </button>
            <button v-else-if="q.state !== 'uploading'" class="x" title="Remove" @click="removeQ(q)"><i class="bi bi-x-lg"></i></button>
          </div>
        </div>

        <div class="drop-actions">
          <label class="to"><i class="bi bi-folder2"></i> Upload to:</label>
          <select v-model="target" class="ui-form-control sel">
            <option v-for="f in folderNames" :key="f" :value="f">{{ f }}</option>
            <option value="__new">+ New folder…</option>
          </select>
          <input v-if="target === '__new'" v-model.trim="newFolder" class="ui-form-control nf" placeholder="e.g. events or blog/2027" maxlength="60" />
          <button class="ui-btn ui-btn-primary" :disabled="!readyCount || busy" @click="uploadAll">
            <i class="bi bi-upload"></i> {{ busy ? 'Uploading…' : readyCount ? `Upload ${readyCount}` : 'Upload' }}
          </button>
          <button v-if="queue.length && !busy" class="ui-btn ui-btn-ghost ui-btn-sm" @click="clearQueue">Clear</button>
        </div>
        <p v-if="folderError" class="err small">{{ folderError }}</p>
      </div>

      <!-- ============ Filters ============ -->
      <div class="filters">
        <div class="search">
          <i class="bi bi-search"></i>
          <input v-model="q" placeholder="Search by filename…" @input="onSearch" />
          <button v-if="q" class="x" @click="q = ''; apply()"><i class="bi bi-x"></i></button>
        </div>
        <div class="chips">
          <button :class="['chip', { on: !filters.folder }]" @click="setFolder('')">All</button>
          <button v-for="f in folders.filter(f => f.count)" :key="f.name" :class="['chip', { on: filters.folder === f.name }]" @click="setFolder(f.name)">
            {{ f.name }} <span class="cnt">{{ f.count }}</span>
          </button>
        </div>
        <span class="muted small showing">{{ files.length }} / {{ matching }} files</span>
      </div>

      <!-- ============ Grid ============ -->
      <div v-if="files.length" class="grid">
        <figure v-for="f in files" :key="f.id" class="card" @click="open(f)">
          <div class="thumb"><img :src="f.thumb" :alt="f.filename" loading="lazy" /></div>
          <figcaption>
            <div class="fname" :title="f.filename">{{ f.filename }}</div>
            <div class="fmeta">
              <span class="tag">{{ f.folder }}</span>
              <span>{{ size(f.size) }}</span>
              <span v-if="f.width">{{ f.width }}×{{ f.height }}</span>
            </div>
          </figcaption>
          <button class="copy" :title="'Copy link: ' + abs(f.url)" @click.stop="copy(f.url, f.id)">
            <i :class="['bi', copied === f.id ? 'bi-check2' : 'bi-link-45deg']"></i>
          </button>
        </figure>
      </div>
      <div v-else class="ui-card empty">
        <i class="bi bi-images"></i>
        <p v-if="filters.q || filters.folder">No images match this search.</p>
        <p v-else>No images yet. Upload some above, or use <b>Scan existing images</b> to add the ones already on the site.</p>
      </div>
      <div v-if="files.length < matching" class="more">
        <button class="ui-btn ui-btn-outline" @click="loadMore">Load more</button>
      </div>
    </div>

    <!-- ============ Detail ============ -->
    <div v-if="sel" class="modal" @click.self="sel = null">
      <div class="sheet">
        <button class="close" @click="sel = null"><i class="bi bi-x-lg"></i></button>
        <div class="preview"><img :src="sel.url" :alt="sel.filename" /></div>
        <div class="info">
          <div class="ui-form-label">Link to use on the site</div>
          <div class="linkrow">
            <input class="ui-form-control mono" :value="abs(sel.url)" readonly @focus="$event.target.select()" />
            <button class="ui-btn ui-btn-primary" @click="copy(sel.url, 'sel')"><i :class="['bi', copied === 'sel' ? 'bi-check2' : 'bi-clipboard']"></i> {{ copied === 'sel' ? 'Copied' : 'Copy' }}</button>
          </div>
          <div class="snips">
            <button class="ui-btn ui-btn-ghost ui-btn-sm" @click="copy(sel.url, 'rel')"><i class="bi bi-slash-lg"></i> {{ copied === 'rel' ? 'Copied' : 'Copy short path' }}</button>
            <button class="ui-btn ui-btn-ghost ui-btn-sm" @click="copyHtml"><i class="bi bi-code-slash"></i> {{ copied === 'html' ? 'Copied' : 'Copy HTML' }}</button>
            <a class="ui-btn ui-btn-ghost ui-btn-sm" :href="sel.url" target="_blank" rel="noopener"><i class="bi bi-box-arrow-up-right"></i> Open</a>
          </div>

          <dl class="facts">
            <div><dt>Size</dt><dd>{{ size(sel.size) }}</dd></div>
            <div v-if="sel.width"><dt>Dimensions</dt><dd>{{ sel.width }} × {{ sel.height }}</dd></div>
            <div><dt>Type</dt><dd>{{ sel.mime }}</dd></div>
            <div><dt>Stored</dt><dd>{{ sel.source === 'upload' ? 'In the database' : 'File on the server' }}</dd></div>
            <div v-if="sel.original_name && sel.original_name !== sel.filename"><dt>Uploaded as</dt><dd>{{ sel.original_name }}</dd></div>
            <div><dt>Added</dt><dd>{{ date(sel.created_at) }}</dd></div>
          </dl>

          <form class="edit" @submit.prevent="save">
            <div v-if="sel.source === 'upload'">
              <label class="ui-form-label">Name in link</label>
              <input v-model="edit.filename" class="ui-form-control" maxlength="120" />
            </div>
            <div>
              <label class="ui-form-label">Folder</label>
              <input v-model.trim="edit.folder" class="ui-form-control" list="ml-folders" maxlength="60" />
              <datalist id="ml-folders"><option v-for="f in folderNames" :key="f" :value="f" /></datalist>
            </div>
            <p v-if="edit.errors" class="err small">{{ edit.errors }}</p>
            <p v-if="sel.source === 'upload'" class="muted small">Renaming changes the end of the link; links already in use keep working.</p>
            <div class="edit-actions">
              <button class="ui-btn ui-btn-primary ui-btn-sm" :disabled="edit.processing">Save</button>
              <button type="button" class="ui-btn ui-btn-ghost ui-btn-sm danger" @click="remove">
                <i class="bi bi-trash"></i> {{ sel.source === 'upload' ? 'Delete' : 'Remove from library' }}
              </button>
            </div>
          </form>
        </div>
      </div>
    </div>
  </AppLayout>
</template>

<script setup>
import { computed, reactive, ref, watch } from 'vue'
import { router } from '@inertiajs/vue3'
import AppLayout from '@/Layouts/AppLayout.vue'

const props = defineProps({
  files: Array, folders: Array, filters: Object, matching: Number, total: Number,
  storedBytes: Number, maxKb: Number, siteUrl: String,
})

const n = (v) => Number(v || 0).toLocaleString('en-IN')
const size = (b) => b >= 1048576 ? (b / 1048576).toFixed(1) + ' MB' : Math.max(1, Math.round(b / 1024)) + ' KB'
const date = (s) => s ? new Date(s.replace(' ', 'T')).toLocaleString('en-IN', { day: 'numeric', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit' }) : ''
const abs = (u) => /^https?:/.test(u) ? u : window.location.origin + u

// ---------- list filters ----------
const q = ref(props.filters.q || '')
let t
const onSearch = () => { clearTimeout(t); t = setTimeout(apply, 300) }
const apply = (extra = {}) => router.get('/admin/media', {
  ...(q.value ? { q: q.value } : {}), ...(props.filters.folder ? { folder: props.filters.folder } : {}), ...extra,
}, { preserveState: true, preserveScroll: true, replace: true, only: ['files', 'filters', 'matching'] })
const setFolder = (f) => router.get('/admin/media', { ...(q.value ? { q: q.value } : {}), ...(f ? { folder: f } : {}) },
  { preserveState: true, preserveScroll: true, replace: true, only: ['files', 'filters', 'matching'] })
const loadMore = () => apply({ limit: props.filters.limit + 60 })
const refresh = () => router.reload({ only: ['files', 'folders', 'matching', 'total', 'storedBytes'], preserveScroll: true })

// ---------- copy ----------
const copied = ref(null)
async function copyText(text, key) {
  try { await navigator.clipboard.writeText(text) } catch {
    const ta = Object.assign(document.createElement('textarea'), { value: text }); document.body.append(ta); ta.select(); document.execCommand('copy'); ta.remove()
  }
  copied.value = key; setTimeout(() => { if (copied.value === key) copied.value = null }, 1600)
}
const copy = (url, key) => copyText(key === 'rel' ? url : abs(url), key)
const copyHtml = () => copyText(`<img src="${abs(sel.value.url)}" alt="">`, 'html')

// ---------- upload ----------
const folderNames = computed(() => props.folders.map(f => f.name))
const target = ref(props.filters.folder || 'content')
const newFolder = ref('')
const folderError = ref('')
const picker = ref(null)
const dragging = ref(false)
const queue = ref([])
const busy = ref(false)
const readyCount = computed(() => queue.value.filter(q => q.state === 'ready').length)
let seq = 0

function add(files) {
  for (const file of files) {
    const item = { key: 'q' + (++seq), file, state: 'ready', preview: null, error: '', url: '', note: '' }
    if (!/^image\/(png|jpeg|gif|webp)$/.test(file.type)) { item.state = 'error'; item.error = 'Not a PNG, JPG, GIF or WebP image' }
    else if (file.size > props.maxKb * 1024) { item.state = 'error'; item.error = `Too large (${size(file.size)}). Max ${props.maxKb / 1024} MB` }
    else item.preview = URL.createObjectURL(file)
    queue.value.push(item)
  }
}
const onPick = (e) => { add(e.target.files); e.target.value = '' }
const onDrop = (e) => { dragging.value = false; add(e.dataTransfer.files) }
const onDragLeave = (e) => { if (!e.currentTarget.contains(e.relatedTarget)) dragging.value = false }
const removeQ = (item) => { if (item.preview) URL.revokeObjectURL(item.preview); queue.value = queue.value.filter(x => x !== item) }
const clearQueue = () => { queue.value.forEach(x => x.preview && URL.revokeObjectURL(x.preview)); queue.value = [] }

const xsrf = () => decodeURIComponent((document.cookie.match(/(?:^|; )XSRF-TOKEN=([^;]+)/) || [])[1] || '')
const FOLDER_RE = /^[a-z0-9][a-z0-9-]*(\/[a-z0-9][a-z0-9-]*)?$/

async function uploadAll() {
  const folder = target.value === '__new' ? newFolder.value.toLowerCase() : target.value
  folderError.value = ''
  if (!FOLDER_RE.test(folder || '')) { folderError.value = 'Folder names can use lowercase letters, numbers and dashes (one "/" allowed).'; return }
  busy.value = true
  for (const item of queue.value.filter(x => x.state === 'ready')) {
    item.state = 'uploading'
    const body = new FormData(); body.append('file', item.file); body.append('folder', folder)
    try {
      const res = await fetch('/admin/media', { method: 'POST', body, credentials: 'same-origin', headers: { Accept: 'application/json', 'X-XSRF-TOKEN': xsrf(), 'X-Requested-With': 'XMLHttpRequest' } })
      const json = await res.json().catch(() => ({}))
      if (res.ok && json.file) {
        item.state = 'done'; item.url = json.file.url; item.note = json.duplicate ? 'Already in this folder — same link' : 'Uploaded'
      } else {
        item.state = 'error'
        if (item.preview) { URL.revokeObjectURL(item.preview); item.preview = null }
        item.error = res.status === 413 ? 'Too large for the server' : res.status === 419 ? 'Session expired — reload the page' : (json.errors ? Object.values(json.errors)[0][0] : json.message) || `Upload failed (${res.status})`
      }
    } catch { item.state = 'error'; item.error = 'Network error' }
  }
  busy.value = false
  if (target.value === '__new') { target.value = folder; newFolder.value = '' }
  refresh()
}

// ---------- detail ----------
const sel = ref(null)
const edit = reactive({ filename: '', folder: '', errors: '', processing: false })
function open(f) { sel.value = f; edit.filename = f.filename; edit.folder = f.folder; edit.errors = '' }
watch(() => props.files, (list) => { if (sel.value) sel.value = list.find(f => f.id === sel.value.id) || null })
function save() {
  edit.processing = true; edit.errors = ''
  router.post(`/admin/media/${sel.value.id}`, { filename: edit.filename, folder: edit.folder.toLowerCase() }, {
    preserveScroll: true, preserveState: true,
    onError: (e) => { edit.errors = Object.values(e)[0] },
    onFinish: () => { edit.processing = false },
  })
}
function remove() {
  const f = sel.value
  const msg = f.source === 'upload'
    ? `Delete "${f.filename}"? Any page using its link will show a broken image.`
    : `Remove "${f.filename}" from the library? The file itself stays on the server.`
  if (!confirm(msg)) return
  router.delete(`/admin/media/${f.id}`, { preserveScroll: true, onSuccess: () => { sel.value = null } })
}

// ---------- scan ----------
const scanning = ref(false)
const scan = () => router.post('/admin/media/scan', {}, { preserveScroll: true, onStart: () => scanning.value = true, onFinish: () => scanning.value = false })
</script>

<style scoped>
.ml { padding: 4px 0 60px; }
.mb { margin-bottom: 14px; }
.muted { color: var(--muted); } .small { font-size: 12px; }
.mono { font-family: ui-monospace, Menlo, Consolas, monospace; font-size: 13px; }
.err { color: var(--danger, #dc2626); }
.spin { display: inline-block; animation: spin 1s linear infinite; }
@keyframes spin { to { transform: rotate(360deg); } }

/* drop zone */
.drop { border: 2px dashed var(--border); border-radius: 18px; background: var(--surface-2); padding: 30px 24px 24px; text-align: center; transition: border-color .2s, background .2s; margin-bottom: 22px; }
.drop.over { border-color: var(--primary); background: color-mix(in srgb, var(--primary) 6%, var(--surface)); }
.drop-icon { width: 60px; height: 60px; margin: 0 auto 12px; border-radius: 16px; background: var(--surface); box-shadow: 0 6px 18px -8px rgba(15,23,42,.25); display: flex; align-items: center; justify-content: center; font-size: 26px; color: var(--primary); transition: transform .25s; }
.drop.over .drop-icon { transform: translateY(-4px) scale(1.06); }
.drop-title { font-weight: 600; color: var(--text); margin: 0; }
.link { color: var(--primary-text); text-decoration: underline; cursor: pointer; }
.drop-hint { font-size: 13px; color: var(--muted); margin: 4px 0 0; }
.drop-actions { display: flex; gap: 10px; align-items: center; justify-content: center; flex-wrap: wrap; margin-top: 16px; }
.to { font-size: 14px; font-weight: 600; color: var(--text-2); display: inline-flex; gap: 6px; align-items: center; }
.sel { width: auto; min-width: 160px; }
.nf { width: 200px; }

.queue { display: grid; grid-template-columns: repeat(auto-fill, minmax(260px, 1fr)); gap: 8px; margin: 18px auto 0; max-width: 980px; text-align: left; }
.qi { display: flex; gap: 10px; align-items: center; background: var(--surface); border: 1px solid var(--border); border-radius: 12px; padding: 8px; }
.qi img { width: 44px; height: 44px; border-radius: 8px; object-fit: cover; flex-shrink: 0; }
.qi.error { border-color: color-mix(in srgb, var(--danger, #dc2626) 40%, transparent); }
.qi.done .qi-meta { color: var(--primary-text); }
.qi-body { flex: 1; min-width: 0; }
.qi-name { font-size: 13px; font-weight: 600; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.qi-meta { font-size: 12px; color: var(--muted); }
.bar { height: 3px; background: var(--border); border-radius: 3px; overflow: hidden; margin-top: 5px; }
.bar span { display: block; height: 100%; width: 40%; background: var(--primary); animation: indet 1s ease-in-out infinite; }
@keyframes indet { from { transform: translateX(-100%); } to { transform: translateX(260%); } }
.x { border: 0; background: none; color: var(--muted); cursor: pointer; padding: 4px 6px; border-radius: 6px; }
.x:hover { background: var(--surface-2); color: var(--text); }

/* filters */
.filters { display: flex; gap: 14px; align-items: center; flex-wrap: wrap; margin-bottom: 16px; }
.search { position: relative; flex: 0 1 380px; min-width: 220px; }
.search > .bi-search { position: absolute; left: 14px; top: 50%; transform: translateY(-50%); color: var(--muted); }
.search input { width: 100%; height: 44px; border: 1px solid var(--border); border-radius: 12px; padding: 0 36px 0 40px; background: var(--surface); font-size: 15px; }
.search input:focus { outline: none; border-color: var(--primary); box-shadow: 0 0 0 3px color-mix(in srgb, var(--primary) 15%, transparent); }
.search .x { position: absolute; right: 6px; top: 50%; transform: translateY(-50%); }
.chips { display: flex; gap: 6px; flex-wrap: wrap; flex: 1; }
.chip { border: 1px solid var(--border); background: var(--surface); border-radius: 10px; padding: 7px 12px; font-size: 13px; font-weight: 600; color: var(--text-2); cursor: pointer; transition: background .15s, color .15s; }
.chip:hover { background: var(--surface-2); }
.chip.on { background: var(--brand-navy, #0b1f33); border-color: var(--brand-navy, #0b1f33); color: #fff; }
.cnt { font-weight: 500; opacity: .6; margin-left: 2px; }
.showing { margin-left: auto; }

/* grid */
.grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(190px, 1fr)); gap: 14px; }
.card { position: relative; margin: 0; background: var(--surface); border: 1px solid var(--border); border-radius: 14px; overflow: hidden; cursor: pointer; transition: transform .2s, box-shadow .2s; }
.card:hover { transform: translateY(-2px); box-shadow: 0 14px 30px -16px rgba(15,23,42,.35); }
.thumb { aspect-ratio: 4 / 3; background: repeating-conic-gradient(#f1f5f9 0 25%, #fff 0 50%) 0 0 / 16px 16px; }
.thumb img { width: 100%; height: 100%; object-fit: cover; display: block; }
figcaption { padding: 9px 11px 11px; }
.fname { font-size: 13px; font-weight: 600; color: var(--text); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.fmeta { display: flex; gap: 8px; align-items: center; font-size: 11.5px; color: var(--muted); margin-top: 3px; flex-wrap: wrap; }
.tag { background: var(--surface-2); border-radius: 6px; padding: 1px 6px; color: var(--text-2); max-width: 100%; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
.copy { position: absolute; top: 8px; right: 8px; width: 34px; height: 34px; border-radius: 10px; border: 0; background: rgba(255,255,255,.92); color: var(--text); box-shadow: 0 4px 12px -4px rgba(15,23,42,.35); cursor: pointer; opacity: 0; transform: translateY(-4px); transition: opacity .2s, transform .2s, background .2s; font-size: 17px; }
.card:hover .copy, .copy:focus-visible { opacity: 1; transform: none; }
.copy:hover { background: var(--primary); color: #fff; }
@media (hover: none) { .copy { opacity: 1; transform: none; } }
.empty { text-align: center; padding: 40px 20px; color: var(--muted); }
.empty .bi { font-size: 34px; display: block; margin-bottom: 8px; }
.more { text-align: center; margin-top: 20px; }

/* detail */
.modal { position: fixed; inset: 0; z-index: 80; background: rgba(15,23,42,.55); display: flex; align-items: center; justify-content: center; padding: 20px; }
.sheet { position: relative; background: var(--surface); border-radius: 18px; width: min(1040px, 100%); max-height: calc(100vh - 40px); overflow: auto; display: grid; grid-template-columns: 1.3fr 1fr; box-shadow: 0 30px 80px -20px rgba(0,0,0,.5); }
.close { position: absolute; top: 10px; right: 10px; z-index: 2; width: 36px; height: 36px; border-radius: 50%; border: 0; background: rgba(255,255,255,.9); cursor: pointer; }
.preview { background: repeating-conic-gradient(#f1f5f9 0 25%, #fff 0 50%) 0 0 / 18px 18px; display: flex; align-items: center; justify-content: center; min-height: 320px; padding: 18px; }
.preview img { max-width: 100%; max-height: 70vh; object-fit: contain; border-radius: 8px; }
.info { padding: 26px 24px 22px; }
.linkrow { display: flex; gap: 8px; }
.linkrow input { flex: 1; min-width: 0; }
.snips { display: flex; gap: 4px; flex-wrap: wrap; margin: 8px 0 14px; }
.facts { display: grid; grid-template-columns: 1fr 1fr; gap: 10px 14px; margin: 0 0 16px; padding: 14px 0; border-top: 1px solid var(--border); border-bottom: 1px solid var(--border); }
.facts dt { font-size: 12px; color: var(--muted); }
.facts dd { margin: 0; font-size: 14px; color: var(--text); word-break: break-word; }
.edit { display: grid; gap: 10px; }
.edit-actions { display: flex; justify-content: space-between; gap: 8px; margin-top: 4px; }
.danger { color: var(--danger, #dc2626); }
@media (max-width: 760px) {
  .sheet { grid-template-columns: 1fr; }
  .showing { margin-left: 0; }
}
</style>
