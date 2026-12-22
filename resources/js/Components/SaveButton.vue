<template>
  <component :is="tag" :class="['save-btn', 'v-' + variant, { on: isSaved, busy }]" :title="isSaved ? 'Saved — click to remove' : 'Save this property'"
    :aria-pressed="isSaved" @click.stop.prevent="toggle">
    <i :class="['bi', isSaved ? 'bi-heart-fill' : 'bi-heart']"></i>
    <span v-if="variant === 'label'">{{ isSaved ? 'Saved' : 'Save' }}</span>
  </component>
</template>

<script setup>
// 22 Dec 2026 -- the property hearts were visual only. Saves/unsaves for the signed-in user
// (POST /properties/{id}/save); guests are sent to sign in.
import { computed, ref, watch } from 'vue'
import { router, usePage } from '@inertiajs/vue3'

const props = defineProps({
  propertyId: { type: String, required: true },
  saved: { type: Boolean, default: false },
  variant: { type: String, default: 'icon' }, // icon | label | ghost
  tag: { type: String, default: 'button' },
})
const page = usePage()
const isSaved = ref(props.saved)
watch(() => props.saved, (v) => { isSaved.value = v })
const busy = ref(false)

function toggle() {
  if (!page.props.auth?.user) { router.visit('/login'); return }
  if (busy.value) return
  busy.value = true
  isSaved.value = !isSaved.value
  router.post(`/properties/${props.propertyId}/save`, {}, {
    preserveScroll: true,
    preserveState: true,
    onError: () => { isSaved.value = !isSaved.value },
    onFinish: () => { busy.value = false },
  })
}
</script>

<style scoped>
.save-btn { display: inline-flex; align-items: center; justify-content: center; gap: 6px; border: 0; cursor: pointer; font: inherit; transition: transform .15s, color .15s, background .15s; }
.save-btn:active { transform: scale(.9); }
.save-btn.busy { opacity: .7; }
.save-btn .bi { transition: transform .2s; }
.save-btn.on .bi { color: #e11d48; animation: pop .3s ease; }
@keyframes pop { 50% { transform: scale(1.35); } }

/* round icon on a photo */
.v-icon { width: 30px; height: 30px; border-radius: 50%; background: rgba(15,23,42,.6); color: #fff; font-size: 14px; }
.v-icon:hover { background: rgba(15,23,42,.8); }
/* text + icon link */
.v-label { background: none; padding: 0; color: inherit; font-size: inherit; }
.v-label:hover { color: #e11d48; }
/* outlined square button */
.v-ghost { min-width: 40px; height: 40px; padding: 0 10px; border-radius: 8px; background: transparent; border: 1px solid var(--border); color: var(--text-2); font-size: 16px; }
.v-ghost:hover { border-color: #e11d48; color: #e11d48; }
</style>
