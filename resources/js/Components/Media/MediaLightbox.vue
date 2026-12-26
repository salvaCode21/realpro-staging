<template>
  <Teleport to="body">
    <div v-if="open" class="lb" role="dialog" aria-modal="true" :aria-label="`Media viewer, ${index + 1} of ${list.length}`" @keydown="onKey" tabindex="-1" ref="root">
      <div class="lb-top">
        <div class="lb-count">{{ index + 1 }} / {{ list.length }}<span v-if="cur" class="lb-type">{{ typeLabel(cur.media_type) }}</span></div>
        <div v-if="groupsPresent.length > 1" class="lb-groups" role="tablist">
          <button v-for="g in groupsPresent" :key="g.key" role="tab" :aria-selected="curGroup === g.key" :class="{ on: curGroup === g.key }" @click="jumpGroup(g.key)">
            <i :class="['bi', g.icon]"></i> {{ g.label }} <span>{{ g.n }}</span>
          </button>
        </div>
        <div class="lb-actions">
          <button v-if="cur && kindOf(cur) === 'image'" class="lb-ic" :title="zoom ? 'Zoom out' : 'Zoom in'" :aria-label="zoom ? 'Zoom out' : 'Zoom in'" @click="zoom = !zoom"><i :class="['bi', zoom ? 'bi-zoom-out' : 'bi-zoom-in']"></i></button>
          <a v-if="cur && isSafeLink(cur.url)" class="lb-ic" :href="cur.url" target="_blank" rel="noopener" title="Open original" aria-label="Open original"><i class="bi bi-box-arrow-up-right"></i></a>
          <button class="lb-ic" title="Close (Esc)" aria-label="Close" @click="close"><i class="bi bi-x-lg"></i></button>
        </div>
      </div>

      <div class="lb-stage" @touchstart.passive="ts" @touchend.passive="te" @click.self="close">
        <button v-if="list.length > 1" class="lb-nav prev" aria-label="Previous" @click="go(-1)"><i class="bi bi-chevron-left"></i></button>

        <template v-if="cur">
          <div v-if="kindOf(cur) === 'image'" :class="['lb-imgwrap', { zoom }]" @click="zoom = !zoom" @mousemove="pan">
            <img :src="cur.url" :alt="typeLabel(cur.media_type)" :style="zoom ? { transformOrigin: origin } : null" draggable="false" />
          </div>
          <video v-else-if="kindOf(cur) === 'video'" :key="cur.url" class="lb-video" :src="cur.url" controls autoplay playsinline></video>
          <iframe v-else-if="embedUrl(cur.url)" :key="cur.url" class="lb-frame" :src="embedUrl(cur.url)" title="Property video tour" allow="autoplay; fullscreen; picture-in-picture" allowfullscreen></iframe>
          <div v-else class="lb-ext">
            <i class="bi bi-badge-3d"></i>
            <div>This tour opens on the provider's site.</div>
            <a v-if="isSafeLink(cur.url)" :href="cur.url" target="_blank" rel="noopener" class="lb-open">Open tour <i class="bi bi-box-arrow-up-right"></i></a>
          </div>
        </template>

        <button v-if="list.length > 1" class="lb-nav next" aria-label="Next" @click="go(1)"><i class="bi bi-chevron-right"></i></button>
      </div>

      <div v-if="list.length > 1" class="lb-strip" ref="strip">
        <button v-for="(m, i) in list" :key="i" :class="['lb-th', { on: i === index }]" :aria-label="`Show ${typeLabel(m.media_type)} ${i + 1}`" @click="index = i">
          <img v-if="thumbOf(m)" :src="thumbOf(m)" alt="" loading="lazy" />
          <video v-else-if="kindOf(m) === 'video'" :src="m.url + '#t=0.5'" muted preload="metadata"></video>
          <i v-else class="bi bi-badge-3d"></i>
          <span v-if="kindOf(m) !== 'image'" class="lb-play"><i class="bi bi-play-fill"></i></span>
        </button>
      </div>
    </div>
  </Teleport>
</template>

<script setup>
import { ref, computed, watch, nextTick } from 'vue'
import { typeLabel, kindOf, groupOf, GROUPS, embedUrl, thumbOf, isSafeLink } from './media.js'

const props = defineProps({ items: { type: Array, default: () => [] }, start: { type: Number, default: 0 }, open: Boolean })
const emit = defineEmits(['close'])

const list = computed(() => props.items || [])
const index = ref(0)
const zoom = ref(false)
const origin = ref('50% 50%')
const root = ref(null)
const strip = ref(null)
const cur = computed(() => list.value[index.value])
const curGroup = computed(() => cur.value ? groupOf(cur.value) : null)
const groupsPresent = computed(() => GROUPS.map(g => ({ ...g, n: list.value.filter(m => groupOf(m) === g.key).length })).filter(g => g.n))

let lastFocus = null
watch(() => props.open, async o => {
  if (o) {
    lastFocus = document.activeElement
    index.value = Math.min(Math.max(props.start, 0), Math.max(list.value.length - 1, 0)); zoom.value = false
    document.body.style.overflow = 'hidden'
    await nextTick(); root.value?.focus()
  } else {
    document.body.style.overflow = ''
    lastFocus?.focus?.()
  }
})
watch(index, async () => {
  zoom.value = false
  await nextTick()
  strip.value?.querySelector('.lb-th.on')?.scrollIntoView({ block: 'nearest', inline: 'center', behavior: 'smooth' })
})

function go(d) { const n = list.value.length; if (n) index.value = (index.value + d + n) % n }
function jumpGroup(k) { const i = list.value.findIndex(m => groupOf(m) === k); if (i >= 0) index.value = i }
function close() { emit('close') }
function onKey(e) {
  if (e.key === 'Escape') { e.stopPropagation(); close() }
  else if (e.key === 'ArrowRight') go(1)
  else if (e.key === 'ArrowLeft') go(-1)
}
function pan(e) {
  if (!zoom.value) return
  const r = e.currentTarget.getBoundingClientRect()
  origin.value = `${((e.clientX - r.left) / r.width) * 100}% ${((e.clientY - r.top) / r.height) * 100}%`
}
let sx = 0, sy = 0
const ts = e => { sx = e.touches[0].clientX; sy = e.touches[0].clientY }
const te = e => {
  if (zoom.value) return
  const dx = e.changedTouches[0].clientX - sx, dy = e.changedTouches[0].clientY - sy
  if (Math.abs(dx) > 50 && Math.abs(dx) > Math.abs(dy)) go(dx < 0 ? 1 : -1)
}
</script>

<style scoped>
.lb { position: fixed; inset: 0; z-index: 2000; background: rgb(8, 12, 20); display: flex; flex-direction: column; outline: none; color: #e2e8f0; }
.lb-top { display: flex; align-items: center; gap: 12px; padding: 12px 16px; flex-wrap: wrap; }
.lb-count { font-size: 14px; font-weight: 600; font-variant-numeric: tabular-nums; display: flex; gap: 10px; align-items: center; }
.lb-type { font-size: 12px; font-weight: 600; background: rgba(255,255,255,.1); padding: 2px 9px; border-radius: 10px; }
.lb-groups { display: flex; gap: 6px; flex: 1; justify-content: center; flex-wrap: wrap; }
.lb-groups button { background: rgba(255,255,255,.08); border: 1px solid rgba(255,255,255,.12); color: #cbd5e1; border-radius: 16px; padding: 4px 12px; font-size: 13px; cursor: pointer; display: inline-flex; gap: 6px; align-items: center; }
.lb-groups button span { font-size: 11px; opacity: .7; }
.lb-groups button.on { background: #fff; color: #0f172a; border-color: #fff; }
.lb-actions { display: flex; gap: 4px; margin-left: auto; }
.lb-ic { width: 38px; height: 38px; border-radius: 50%; border: 0; background: rgba(255,255,255,.08); color: #fff; display: grid; place-items: center; cursor: pointer; font-size: 16px; text-decoration: none; }
.lb-ic:hover { background: rgba(255,255,255,.18); }
.lb-stage { flex: 1; min-height: 0; position: relative; display: flex; align-items: center; justify-content: center; padding: 0 64px; }
.lb-imgwrap { max-width: 100%; max-height: 100%; overflow: hidden; cursor: zoom-in; display: flex; }
.lb-imgwrap.zoom { cursor: zoom-out; }
.lb-imgwrap img { max-width: 100%; max-height: calc(100vh - 190px); object-fit: contain; transition: transform .2s ease; user-select: none; display: block; }
.lb-imgwrap.zoom img { transform: scale(2.2); }
.lb-video, .lb-frame { width: min(1100px, 100%); aspect-ratio: 16 / 9; max-height: calc(100vh - 190px); background: #000; border: 0; border-radius: 6px; }
.lb-ext { text-align: center; display: flex; flex-direction: column; gap: 12px; align-items: center; font-size: 15px; }
.lb-ext .bi { font-size: 48px; opacity: .7; }
.lb-open { background: #fff; color: #0f172a; padding: 9px 18px; border-radius: 8px; font-weight: 600; text-decoration: none; }
.lb-nav { position: absolute; top: 50%; transform: translateY(-50%); width: 46px; height: 46px; border-radius: 50%; border: 0; background: rgba(255,255,255,.1); color: #fff; font-size: 20px; cursor: pointer; display: grid; place-items: center; z-index: 2; }
.lb-nav:hover { background: rgba(255,255,255,.22); }
.lb-nav.prev { left: 12px; } .lb-nav.next { right: 12px; }
.lb-strip { display: flex; gap: 8px; padding: 12px 16px 16px; overflow-x: auto; justify-content: safe center; scrollbar-width: thin; }
.lb-th { position: relative; flex: 0 0 auto; width: 84px; height: 60px; border-radius: 6px; overflow: hidden; border: 2px solid transparent; padding: 0; background: #1e293b; cursor: pointer; opacity: .6; display: grid; place-items: center; color: #94a3b8; font-size: 20px; }
.lb-th.on { border-color: #fff; opacity: 1; }
.lb-th:hover { opacity: 1; }
.lb-th img, .lb-th video { width: 100%; height: 100%; object-fit: cover; pointer-events: none; }
.lb-play { position: absolute; inset: 0; display: grid; place-items: center; color: #fff; font-size: 22px; text-shadow: 0 1px 6px rgba(0,0,0,.6); }
@media (max-width: 640px) { .lb-stage { padding: 0 8px; } .lb-nav { width: 38px; height: 38px; } .lb-groups { order: 3; justify-content: flex-start; flex-basis: 100%; } }
</style>
