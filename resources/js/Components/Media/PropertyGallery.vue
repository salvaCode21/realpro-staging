<template>
  <div class="pg">
    <div class="hero" :class="{ empty: !items.length }">
      <button v-if="items.length" class="hero-hit" :aria-label="`Open media viewer (${items.length} items)`" @click="openAt(cur)"></button>
      <template v-if="items[cur]">
        <img v-if="thumbOf(items[cur])" :src="thumbOf(items[cur])" :alt="typeLabel(items[cur].media_type)" class="hero-media" />
        <video v-else-if="kindOf(items[cur]) === 'video'" :src="items[cur].url + '#t=0.5'" class="hero-media" muted preload="metadata" playsinline></video>
        <div v-else class="hero-ph"><i class="bi bi-badge-3d"></i></div>
        <span v-if="kindOf(items[cur]) !== 'image'" class="hero-play"><i class="bi bi-play-circle-fill"></i></span>
      </template>
      <div v-else class="hero-ph"><i class="bi bi-image"></i><span>Photos coming soon</span><slot name="empty"></slot></div>

      <slot name="overlay"></slot>

      <template v-if="items.length > 1">
        <button class="hnav prev" aria-label="Previous photo" @click.stop="step(-1)"><i class="bi bi-chevron-left"></i></button>
        <button class="hnav next" aria-label="Next photo" @click.stop="step(1)"><i class="bi bi-chevron-right"></i></button>
      </template>
      <span v-if="items.length" class="hcount"><i class="bi bi-images"></i> {{ cur + 1 }} / {{ items.length }}</span>
    </div>

    <div v-if="items.length > 1" class="thumbs">
      <button v-for="(m, i) in thumbList" :key="i" :class="['th', { on: m.i === cur }]" :aria-label="`Show ${typeLabel(m.m.media_type)}`" @click="cur = m.i" @dblclick="openAt(m.i)">
        <img v-if="thumbOf(m.m)" :src="thumbOf(m.m)" alt="" loading="lazy" />
        <video v-else-if="kindOf(m.m) === 'video'" :src="m.m.url + '#t=0.5'" muted preload="metadata"></video>
        <i v-else class="bi bi-badge-3d"></i>
        <span v-if="kindOf(m.m) !== 'image'" class="tplay"><i class="bi bi-play-fill"></i></span>
      </button>
      <button v-if="items.length > MAX_THUMBS" class="th more" @click="openAt(MAX_THUMBS)">+{{ items.length - MAX_THUMBS }}<span>more</span></button>
    </div>

    <div class="chips">
      <button v-for="g in groups" :key="g.key" class="chip" :disabled="!g.n" :title="g.n ? `View ${g.label.toLowerCase()}` : `No ${g.label.toLowerCase()} yet`" @click="openGroup(g.key)">
        <i :class="['bi', g.icon]"></i> {{ g.short }} <span v-if="g.n" class="cn">{{ g.n }}</span>
      </button>
      <slot name="actions"></slot>
    </div>

    <MediaLightbox :items="items" :start="lbStart" :open="lbOpen" @close="lbOpen = false" />
  </div>
</template>

<script setup>
import { ref, computed, watch } from 'vue'
import MediaLightbox from './MediaLightbox.vue'
import { typeLabel, kindOf, groupOf, GROUPS, thumbOf, coverOf } from './media.js'

const props = defineProps({ media: { type: Array, default: () => [] } })
const MAX_THUMBS = 4

const items = computed(() => (props.media || []).filter(m => m && m.url))
const cur = ref(0)
watch(items, list => { const c = coverOf(list); cur.value = c ? list.indexOf(c) : 0 }, { immediate: true })

// Thumbnails: the next items after the current one, so the strip always shows something new.
const thumbList = computed(() => items.value.slice(0, MAX_THUMBS).map((m, i) => ({ m, i })))
const groups = computed(() => GROUPS.map(g => ({ ...g, n: items.value.filter(m => groupOf(m) === g.key).length })))

const lbOpen = ref(false)
const lbStart = ref(0)
function openAt(i) { lbStart.value = i; lbOpen.value = true }
function openGroup(k) { const i = items.value.findIndex(m => groupOf(m) === k); if (i >= 0) openAt(i) }
function step(d) { const n = items.value.length; cur.value = (cur.value + d + n) % n }
</script>

<style scoped>
.pg { display: flex; flex-direction: column; gap: 6px; }
.hero { position: relative; height: 260px; max-height: 62vw; border-radius: 12px; overflow: hidden; background: linear-gradient(135deg, var(--surface-2), var(--bg)); }
.hero-hit { position: absolute; inset: 0; z-index: 1; background: none; border: 0; cursor: zoom-in; }
.hero-media { width: 100%; height: 100%; object-fit: cover; display: block; transition: transform .4s ease; }
.hero:hover .hero-media { transform: scale(1.02); }
.hero-ph { width: 100%; height: 100%; display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 6px; color: var(--subtle); font-size: 13px; }
.hero-ph .bi { font-size: 34px; }
.hero-play { position: absolute; inset: 0; display: grid; place-items: center; font-size: 52px; color: #fff; text-shadow: 0 2px 12px rgba(0,0,0,.5); pointer-events: none; }
.hnav { position: absolute; top: 50%; transform: translateY(-50%); z-index: 3; width: 34px; height: 34px; border-radius: 50%; border: 0; background: rgba(255,255,255,.88); color: #0f172a; display: grid; place-items: center; cursor: pointer; opacity: 0; transition: opacity .15s; box-shadow: 0 2px 8px rgba(0,0,0,.2); }
.hnav.prev { left: 8px; } .hnav.next { right: 8px; }
.hero:hover .hnav, .hnav:focus-visible { opacity: 1; }
@media (hover: none) { .hnav { opacity: 1; } }
.hcount { position: absolute; right: 8px; bottom: 8px; z-index: 3; background: rgba(15,23,42,.72); color: #fff; font-size: 12px; font-weight: 600; padding: 3px 9px; border-radius: 12px; display: inline-flex; gap: 5px; align-items: center; pointer-events: none; }
.thumbs { display: grid; grid-template-columns: repeat(5, 1fr); gap: 6px; }
.th { position: relative; aspect-ratio: 4 / 3; border-radius: 8px; overflow: hidden; border: 2px solid transparent; padding: 0; background: var(--surface-2); cursor: pointer; display: grid; place-items: center; color: var(--subtle); font-size: 18px; }
.th.on { border-color: var(--primary); }
.th img, .th video { width: 100%; height: 100%; object-fit: cover; pointer-events: none; }
.tplay { position: absolute; inset: 0; display: grid; place-items: center; color: #fff; font-size: 18px; text-shadow: 0 1px 5px rgba(0,0,0,.6); }
.th.more { background: #0f172a; color: #fff; font-weight: 700; font-size: 15px; display: flex; flex-direction: column; align-items: center; justify-content: center; line-height: 1.1; }
.th.more span { font-size: 11px; font-weight: 500; opacity: .8; }
.chips { display: flex; flex-wrap: wrap; gap: 6px; }
.chips > .chip { flex: 1 1 auto; justify-content: center; white-space: nowrap; }
.chip { display: inline-flex; align-items: center; gap: 5px; font-size: 12px; font-weight: 600; padding: 5px 10px; border-radius: 8px; border: 1px solid var(--border); background: var(--surface); color: var(--text); cursor: pointer; }
.chip:hover:not(:disabled) { border-color: var(--primary); color: var(--primary-text); }
.chip:disabled { color: var(--subtle); cursor: default; background: var(--surface-2); }
.cn { font-size: 11px; background: rgba(15,118,110,.1); color: var(--primary-text); border-radius: 8px; padding: 0 6px; }
</style>
