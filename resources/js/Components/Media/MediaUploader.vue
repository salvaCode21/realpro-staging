<template>
  <div class="mu">
    <!-- Drop zone -->
    <div :class="['drop', { over: dragOver, off: disabled }]" @dragover.prevent="dragOver = !disabled" @dragleave.prevent="dragOver = false" @drop.prevent="onDrop"
      role="button" tabindex="0" :aria-disabled="disabled" @click="pick" @keydown.enter.prevent="pick" @keydown.space.prevent="pick">
      <i class="bi bi-cloud-arrow-up"></i>
      <div class="dt">Drag photos and videos here, or <span class="lnk">browse</span></div>
      <div class="ds">Photos JPG, PNG or WEBP up to {{ mb(maxImageKb) }} · Videos MP4, MOV or WEBM up to {{ mb(maxVideoKb) }} · add as many as you like</div>
      <input ref="fileIn" type="file" multiple accept="image/jpeg,image/png,image/webp,video/mp4,video/quicktime,video/webm,.mov,.avi" hidden @change="onPick" />
    </div>

    <!-- Video / 3D tour link -->
    <div class="linkrow">
      <i class="bi bi-link-45deg"></i>
      <input v-model="link" class="lin" :disabled="disabled" placeholder="Or paste a YouTube, Vimeo or 3D tour link" @keydown.enter.prevent="addLink" />
      <button type="button" class="lbtn" :disabled="disabled || !link.trim()" @click="addLink">Add link</button>
    </div>
    <div v-if="linkErr" class="err">{{ linkErr }}</div>

    <!-- Tiles -->
    <div v-if="items.length" class="bar">
      <span><b>{{ doneCount }}</b> item{{ doneCount === 1 ? '' : 's' }}<template v-if="busyCount"> · uploading {{ busyCount }}</template><template v-if="errCount"> · <span class="errt">{{ errCount }} failed</span></template></span>
      <span class="hint"><i class="bi bi-arrows-move"></i> Drag to reorder. The first photo is the cover.</span>
    </div>
    <div v-if="items.length" class="grid">
      <div v-for="(it, i) in items" :key="it.uid" :class="['tile', { dragging: dragIdx === i, target: dropIdx === i && dragIdx !== i, err: it.error }]"
        :draggable="!disabled && !it.uploading" @dragstart="ds(i, $event)" @dragenter.prevent="dropIdx = i" @dragover.prevent @drop.prevent.stop="dd(i)" @dragend="dragIdx = dropIdx = null">
        <div class="tmedia" @click="!it.uploading && !it.error && preview(i)">
          <img v-if="tileThumb(it)" :src="tileThumb(it)" alt="" />
          <video v-else-if="kindOf(it) === 'video'" :src="(it.local || it.url) + '#t=0.5'" muted preload="metadata"></video>
          <div v-else class="tph"><i class="bi bi-badge-3d"></i></div>
          <span v-if="kindOf(it) !== 'image' && !it.uploading" class="tplay"><i class="bi bi-play-fill"></i></span>
          <span v-if="i === coverIdx" class="cover"><i class="bi bi-star-fill"></i> Cover</span>
          <div v-if="it.uploading" class="prog"><div class="pbar"><div :style="{ width: it.progress + '%' }"></div></div><span>{{ it.progress }}%</span></div>
          <div v-if="it.error" class="terr"><i class="bi bi-exclamation-triangle"></i> {{ it.error }}</div>
        </div>
        <div class="tfoot">
          <select v-if="kindOf(it) === 'image'" v-model="it.media_type" class="tsel" :disabled="disabled" aria-label="Media type" @change="emitList">
            <option v-for="t in imageTypes" :key="t.value" :value="t.value">{{ t.label }}</option>
          </select>
          <span v-else class="tkind">{{ typeLabel(it.media_type) }}</span>
          <div class="tact">
            <button v-if="kindOf(it) === 'image' && i !== coverIdx && !it.error && !it.uploading" type="button" title="Make cover photo" aria-label="Make cover photo" :disabled="disabled" @click="makeCover(i)"><i class="bi bi-star"></i></button>
            <button type="button" title="Move left" aria-label="Move left" :disabled="disabled || i === 0" @click="move(i, i - 1)"><i class="bi bi-arrow-left"></i></button>
            <button type="button" title="Move right" aria-label="Move right" :disabled="disabled || i === items.length - 1" @click="move(i, i + 1)"><i class="bi bi-arrow-right"></i></button>
            <button v-if="it.error && it.file" type="button" title="Retry" aria-label="Retry upload" @click="upload(it)"><i class="bi bi-arrow-clockwise"></i></button>
            <button type="button" class="del" title="Remove" aria-label="Remove" :disabled="disabled" @click="remove(i)"><i class="bi bi-trash3"></i></button>
          </div>
        </div>
      </div>
    </div>

    <MediaLightbox :items="viewable" :start="lbStart" :open="lbOpen" @close="lbOpen = false" />
  </div>
</template>

<script setup>
/**
 * 26 Dec 2026 -- drag-and-drop media uploader. v-model is the same array shape Stage 3 has
 * always posted ([{ media_type, url }] in order), so the save logic on the server is unchanged:
 * each file still goes up on its own the moment it is picked (POST uploadUrl, field `file`,
 * `kind` image|video, `subdir` media) and only finished uploads are emitted.
 */
import { ref, computed } from 'vue'
import MediaLightbox from './MediaLightbox.vue'
import { MEDIA_TYPES, typeLabel, kindOf, thumbOf, isSafeLink } from './media.js'

const props = defineProps({
  modelValue: { type: Array, default: () => [] },
  uploadUrl: { type: String, required: true },
  maxImageKb: { type: Number, default: 2048 },
  maxVideoKb: { type: Number, default: 51200 },
  disabled: Boolean,
})
const emit = defineEmits(['update:modelValue', 'busy'])

const imageTypes = MEDIA_TYPES.filter(t => t.kind === 'image')
const IMG_EXT = ['jpg', 'jpeg', 'png', 'webp'], VID_EXT = ['mp4', 'mov', 'avi', 'webm']
let seq = 0
const items = ref((props.modelValue || []).filter(m => m && m.url && m.media_type).map(m => ({ uid: ++seq, media_type: m.media_type, url: m.url, uploading: false, progress: 100, error: '' })))

const doneList = computed(() => items.value.filter(i => i.url && !i.uploading && !i.error))
const doneCount = computed(() => doneList.value.length)
const busyCount = computed(() => items.value.filter(i => i.uploading).length)
const errCount = computed(() => items.value.filter(i => i.error).length)
const coverIdx = computed(() => {
  const p = items.value.findIndex(i => kindOf(i) === 'image' && i.media_type === 'photo' && i.url && !i.error && !i.uploading)
  return p >= 0 ? p : items.value.findIndex(i => kindOf(i) === 'image' && i.url && !i.error && !i.uploading)
})
const mb = kb => kb >= 1024 ? `${Math.round(kb / 102.4) / 10} MB` : `${kb} KB`
const tileThumb = it => kindOf(it) === 'image' ? (it.local || it.url) : thumbOf(it)

function emitList() {
  emit('update:modelValue', doneList.value.map(i => ({ media_type: i.media_type, url: i.url })))
  emit('busy', busyCount.value > 0)
}

// ---------------------------------------------------------------- picking files
const fileIn = ref(null)
const dragOver = ref(false)
function pick() { if (!props.disabled) fileIn.value?.click() }
function onPick(e) { addFiles([...e.target.files]); e.target.value = '' }
function onDrop(e) { dragOver.value = false; if (!props.disabled && dragIdx.value === null) addFiles([...(e.dataTransfer?.files || [])]) }

function addFiles(files) {
  for (const f of files) {
    const ext = (f.name.split('.').pop() || '').toLowerCase()
    const isVid = f.type.startsWith('video/') || VID_EXT.includes(ext)
    const it = { uid: ++seq, media_type: isVid ? 'video' : 'photo', url: '', file: f, local: URL.createObjectURL(f), uploading: false, progress: 0, error: '' }
    if (!isVid && !IMG_EXT.includes(ext)) it.error = `.${ext || '?'} is not a supported photo or video`
    else if (f.size > (isVid ? props.maxVideoKb : props.maxImageKb) * 1024) it.error = `Too large (${mb(Math.round(f.size / 1024))}). Max ${mb(isVid ? props.maxVideoKb : props.maxImageKb)}`
    items.value.push(it)
    if (!it.error) upload(it)
  }
  emitList()
}

const xsrf = () => decodeURIComponent((document.cookie.match(/(?:^|; )XSRF-TOKEN=([^;]+)/) || [])[1] || '')
function upload(it) {
  const live = items.value.find(x => x.uid === it.uid); if (!live) return
  live.error = ''; live.uploading = true; live.progress = 0; emitList()
  const body = new FormData()
  body.append('file', live.file); body.append('kind', kindOf(live) === 'video' ? 'video' : 'image'); body.append('subdir', 'media')
  const xhr = new XMLHttpRequest()
  xhr.open('POST', props.uploadUrl)
  xhr.setRequestHeader('Accept', 'application/json')
  xhr.setRequestHeader('X-Requested-With', 'XMLHttpRequest')
  xhr.setRequestHeader('X-XSRF-TOKEN', xsrf())
  xhr.upload.onprogress = e => { if (e.lengthComputable) live.progress = Math.min(99, Math.round(e.loaded / e.total * 100)) }
  xhr.onload = () => {
    let json = {}; try { json = JSON.parse(xhr.responseText) } catch {}
    live.uploading = false
    if (xhr.status >= 200 && xhr.status < 300 && json.url) { live.url = json.url; live.progress = 100 }
    else live.error = xhr.status === 413 ? 'Too large for the server' : xhr.status === 419 ? 'Session expired. Reload the page' : (json.errors ? Object.values(json.errors)[0][0] : json.message) || `Upload failed (${xhr.status})`
    emitList()
  }
  xhr.onerror = () => { live.uploading = false; live.error = 'Network error. Try again'; emitList() }
  xhr.send(body)
}

// ---------------------------------------------------------------- links
const link = ref('')
const linkErr = ref('')
function addLink() {
  const u = link.value.trim(); linkErr.value = ''
  if (!isSafeLink(u)) { linkErr.value = 'Paste a full link starting with https://'; return }
  if (u.length > 255) { linkErr.value = 'That link is too long (max 255 characters)'; return }
  items.value.push({ uid: ++seq, media_type: 'virtual_tour', url: u, uploading: false, progress: 100, error: '' })
  link.value = ''; emitList()
}

// ---------------------------------------------------------------- order / remove
function move(from, to) {
  if (to < 0 || to >= items.value.length) return
  const [x] = items.value.splice(from, 1); items.value.splice(to, 0, x); emitList()
}
function makeCover(i) { if (items.value[i].media_type !== 'photo') items.value[i].media_type = 'photo'; move(i, 0) }
function remove(i) {
  const it = items.value[i]
  if (it.url && !confirm('Remove this item?')) return
  if (it.local) URL.revokeObjectURL(it.local)
  items.value.splice(i, 1); emitList()
}
const dragIdx = ref(null), dropIdx = ref(null)
function ds(i, e) { dragIdx.value = i; e.dataTransfer.effectAllowed = 'move'; e.dataTransfer.setData('text/plain', String(i)) }
function dd(i) { if (dragIdx.value !== null && dragIdx.value !== i) move(dragIdx.value, i); dragIdx.value = dropIdx.value = null }

// ---------------------------------------------------------------- preview
const viewable = computed(() => doneList.value.map(i => ({ media_type: i.media_type, url: i.url })))
const lbOpen = ref(false), lbStart = ref(0)
function preview(i) { const it = items.value[i]; lbStart.value = Math.max(0, doneList.value.indexOf(it)); lbOpen.value = true }
</script>

<style scoped>
.mu { display: flex; flex-direction: column; gap: 10px; }
.drop { border: 2px dashed var(--border-strong, #cbd5e1); border-radius: 12px; padding: 22px 16px; text-align: center; cursor: pointer; background: var(--surface); transition: border-color .15s, background .15s; }
.drop:hover, .drop:focus-visible, .drop.over { border-color: var(--primary); background: rgba(15,118,110,.05); outline: none; }
.drop.off { opacity: .6; cursor: not-allowed; }
.drop > .bi { font-size: 30px; color: var(--primary); }
.dt { font-weight: 600; font-size: 14px; color: var(--text); margin-top: 4px; }
.lnk { color: var(--primary-text); text-decoration: underline; }
.ds { font-size: 12px; color: var(--text-2); margin-top: 4px; }
.linkrow { display: flex; align-items: center; gap: 8px; border: 1px solid var(--border); border-radius: 10px; padding: 4px 4px 4px 10px; background: var(--surface); }
.linkrow > .bi { color: var(--text-2); font-size: 18px; }
.lin { flex: 1; border: 0; outline: none; background: transparent; font-size: 13px; color: var(--text); padding: 6px 0; min-width: 0; }
.lbtn { border: 0; background: var(--primary); color: #fff; font-weight: 600; font-size: 13px; padding: 7px 14px; border-radius: 8px; cursor: pointer; }
.lbtn:disabled { opacity: .5; cursor: default; }
.err, .errt { color: #b42323; font-size: 12px; }
.bar { display: flex; justify-content: space-between; gap: 10px; flex-wrap: wrap; font-size: 12px; color: var(--text-2); }
.hint { display: inline-flex; gap: 5px; align-items: center; }
.grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(200px, 1fr)); gap: 10px; }
.tile { border: 1px solid var(--border); border-radius: 10px; overflow: hidden; background: var(--surface); transition: box-shadow .15s, border-color .15s, opacity .15s; }
.tile[draggable="true"] { cursor: grab; }
.tile.dragging { opacity: .4; }
.tile.target { border-color: var(--primary); box-shadow: 0 0 0 2px rgba(15,118,110,.25); }
.tile.err { border-color: #f0b4b4; }
.tmedia { position: relative; aspect-ratio: 4 / 3; background: var(--surface-2, #f1f5f9); cursor: zoom-in; }
.tmedia img, .tmedia video { width: 100%; height: 100%; object-fit: cover; display: block; pointer-events: none; }
.tph { width: 100%; height: 100%; display: grid; place-items: center; font-size: 30px; color: var(--subtle); }
.tplay { position: absolute; inset: 0; display: grid; place-items: center; color: #fff; font-size: 30px; text-shadow: 0 1px 6px rgba(0,0,0,.55); pointer-events: none; }
.cover { position: absolute; left: 6px; top: 6px; background: #0f172a; color: #fde68a; font-size: 11px; font-weight: 700; padding: 2px 8px; border-radius: 10px; display: inline-flex; gap: 4px; align-items: center; }
.prog { position: absolute; inset: auto 0 0 0; padding: 8px; background: linear-gradient(transparent, rgba(15,23,42,.75)); color: #fff; font-size: 11px; font-weight: 600; display: flex; gap: 6px; align-items: center; }
.pbar { flex: 1; height: 5px; background: rgba(255,255,255,.3); border-radius: 3px; overflow: hidden; }
.pbar > div { height: 100%; background: #4ade80; transition: width .2s; }
.terr { position: absolute; inset: 0; background: rgba(127,29,29,.85); color: #fff; font-size: 12px; padding: 10px; display: flex; gap: 6px; align-items: center; justify-content: center; text-align: center; line-height: 1.35; }
.tfoot { display: flex; gap: 6px; align-items: center; padding: 6px; border-top: 1px solid var(--border); }
.tsel { flex: 1; min-width: 0; font-size: 12px; border: 1px solid var(--border); border-radius: 6px; padding: 3px 4px; background: var(--surface); color: var(--text); }
.tkind { flex: 1; font-size: 12px; font-weight: 600; color: var(--text-2); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.tact { display: flex; gap: 2px; }
.tact button { width: 26px; height: 26px; border: 0; border-radius: 6px; background: none; color: var(--text-2); cursor: pointer; display: grid; place-items: center; font-size: 13px; }
.tact button:hover:not(:disabled) { background: var(--surface-2, #f1f5f9); color: var(--text); }
.tact button:disabled { opacity: .35; cursor: default; }
.tact .del:hover:not(:disabled) { color: #b42323; background: #fdecec; }
</style>
