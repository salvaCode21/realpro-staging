<template>
  <AppLayout>
    <div class="pg">
      <div class="pg-head">
        <h1>My testimonial</h1>
        <p>Tell other investors about your experience. Our team reviews every testimonial, and it appears on the website once approved.</p>
      </div>

      <div v-if="$page.props.flash?.status" class="flash">{{ $page.props.flash.status }}</div>

      <div v-if="!showForm" class="waiting">
        <i class="bi bi-hourglass-split"></i>
        <div>Your testimonial is waiting for approval. You can edit it below while you wait. You can send another one once this one has been reviewed.</div>
      </div>

      <div v-else class="layout">
        <!-- Form -->
        <form v-if="showForm" class="panel" @submit.prevent="submit">
          <div class="panel-title">{{ editingId ? 'Edit your testimonial' : 'Write a testimonial' }}</div>
          <p v-if="editingWasLive" class="warn"><i class="bi bi-info-circle"></i> This testimonial is live. Saving changes hides it from the website until our team approves the new version.</p>

          <label class="lbl">Your photo <span class="opt">(optional)</span></label>
          <div class="photo-row">
            <div class="avatar" :style="photoPreview ? { backgroundImage: `url(${photoPreview})` } : null">
              <span v-if="!photoPreview">{{ initial }}</span>
            </div>
            <div class="photo-acts">
              <label class="ui-btn ui-btn-sm file-btn">
                <i class="bi bi-upload"></i> {{ photoPreview ? 'Change photo' : 'Upload photo' }}
                <input type="file" accept="image/jpeg,image/png,image/webp" @change="pickPhoto" hidden />
              </label>
              <button v-if="photoPreview" type="button" class="link-btn" @click="clearPhoto">Remove</button>
              <div class="hint">JPG, PNG or WebP, up to 2 MB.</div>
            </div>
          </div>
          <div v-if="form.errors.photo" class="err">{{ form.errors.photo }}</div>

          <label class="lbl">Your rating</label>
          <div class="stars" @mouseleave="hover = 0">
            <button v-for="n in 5" :key="n" type="button" class="star" :class="{ on: n <= (hover || form.rating) }"
              :aria-label="`${n} star${n > 1 ? 's' : ''}`" @mouseenter="hover = n" @click="form.rating = n">★</button>
            <span class="star-lbl">{{ ratingLabel }}</span>
          </div>
          <div v-if="form.errors.rating" class="err">{{ form.errors.rating }}</div>

          <label class="lbl">Heading</label>
          <input v-model="form.heading" class="input" maxlength="150" placeholder="e.g. My first property, made simple" />
          <div v-if="form.errors.heading" class="err">{{ form.errors.heading }}</div>

          <label class="lbl">Your review</label>
          <textarea v-model="form.body_text" class="input area" rows="6" maxlength="2000"
            placeholder="What was your experience of co-owning a property with WeGrowTogetherr?"></textarea>
          <div class="count" :class="{ low: form.body_text.length < 20 }">{{ form.body_text.length }} / 2000 <span v-if="form.body_text.length < 20">· at least 20 characters</span></div>
          <div v-if="form.errors.body_text" class="err">{{ form.errors.body_text }}</div>

          <label class="lbl">City <span class="opt">(shown under your name)</span></label>
          <input v-model="form.location" class="input" maxlength="100" placeholder="e.g. Pune" />

          <div class="acts">
            <button type="submit" class="ui-btn ui-btn-primary" :disabled="form.processing || !form.rating || form.body_text.length < 20 || !form.heading">
              {{ form.processing ? 'Sending…' : editingId ? 'Save and send for approval' : 'Send for approval' }}
            </button>
            <button v-if="editingId" type="button" class="ui-btn" @click="cancelEdit">Cancel</button>
          </div>
        </form>

        <!-- Live preview -->
        <div v-if="showForm" class="preview-wrap">
          <div class="section-label">PREVIEW ON THE WEBSITE</div>
          <figure class="tcard">
            <div class="t-stars"><span v-for="n in 5" :key="n" :class="{ dim: n > form.rating }">★</span></div>
            <p class="t-head">{{ form.heading || 'Your heading' }}</p>
            <blockquote class="t-body">“{{ form.body_text || 'Your review will appear here.' }}”</blockquote>
            <figcaption class="t-cap">
              <span class="t-av" :style="photoPreview ? { backgroundImage: `url(${photoPreview})` } : null"><span v-if="!photoPreview">{{ initial }}</span></span>
              <span><b>{{ defaults.name }}</b><small v-if="form.location">{{ form.location }}</small></span>
            </figcaption>
          </figure>
        </div>
      </div>

      <!-- My submissions -->
      <div v-if="testimonials.length" class="mine">
        <div class="section-label">MY TESTIMONIALS</div>
        <div v-for="t in testimonials" :key="t.id" class="item" :class="{ editing: editingId === t.id }">
          <div class="item-av" :style="t.photo_url ? { backgroundImage: `url(${t.photo_url})` } : null"><span v-if="!t.photo_url">{{ initial }}</span></div>
          <div class="item-body">
            <div class="item-top">
              <span class="t-stars sm"><span v-for="n in 5" :key="n" :class="{ dim: n > t.rating }">★</span></span>
              <span :class="['badge', badge(t).cls]"><i :class="['bi', badge(t).icon]"></i> {{ badge(t).text }}</span>
            </div>
            <div class="item-head">{{ t.heading }}</div>
            <div class="item-text">{{ t.body_text }}</div>
            <div v-if="t.status === 'rejected' && t.admin_note" class="note"><b>Note from our team:</b> {{ t.admin_note }}</div>
            <div class="item-foot">
              <span>Sent {{ fmtDate(t.created_at) }}</span>
              <span class="item-acts">
                <button class="link-btn" @click="startEdit(t)"><i class="bi bi-pencil"></i> Edit</button>
                <button class="link-btn danger" @click="remove(t)"><i class="bi bi-trash"></i> Delete</button>
              </span>
            </div>
          </div>
        </div>
      </div>
    </div>
  </AppLayout>
</template>

<script setup>
// 22 Dec 2026 -- member testimonial: photo, star rating, review. Sent for admin approval;
// shown on the front page's "Member stories" section only after approval.
import { computed, ref } from 'vue'
import { router, useForm } from '@inertiajs/vue3'
import AppLayout from '@/Layouts/AppLayout.vue'

const props = defineProps({
  testimonials: { type: Array, default: () => [] },
  defaults: { type: Object, default: () => ({}) },
})

const blank = () => ({ rating: 0, heading: '', body_text: '', location: props.defaults.location || '', photo: null, remove_photo: false })
const form = useForm(blank())
const editingId = ref(null)
const editingWasLive = ref(false)
const existingPhoto = ref(null)
const localPreview = ref(null)
const hover = ref(0)

const hasPending = computed(() => props.testimonials.some((t) => t.status === 'pending'))
const showForm = computed(() => !!editingId.value || !hasPending.value)
const initial = computed(() => (props.defaults.name || '?').trim()[0]?.toUpperCase() || '?')
const photoPreview = computed(() => localPreview.value || (form.remove_photo ? null : existingPhoto.value))
const ratingLabel = computed(() => ['Tap a star', 'Poor', 'Fair', 'Good', 'Very good', 'Excellent'][hover.value || form.rating])

function pickPhoto(e) {
  const f = e.target.files?.[0]
  e.target.value = ''
  if (!f) return
  if (f.size > 2 * 1024 * 1024) { form.setError('photo', 'The photo must be 2 MB or smaller.'); return }
  form.clearErrors('photo')
  form.photo = f
  form.remove_photo = false
  if (localPreview.value) URL.revokeObjectURL(localPreview.value)
  localPreview.value = URL.createObjectURL(f)
}
function clearPhoto() {
  form.photo = null
  if (localPreview.value) URL.revokeObjectURL(localPreview.value)
  localPreview.value = null
  form.remove_photo = !!existingPhoto.value
}

function resetForm() {
  editingId.value = null
  editingWasLive.value = false
  existingPhoto.value = null
  if (localPreview.value) URL.revokeObjectURL(localPreview.value)
  localPreview.value = null
  form.defaults(blank())
  form.reset()
  form.clearErrors()
}

function submit() {
  const url = editingId.value ? `/dashboard/testimonial/${editingId.value}` : '/dashboard/testimonial'
  form.post(url, { preserveScroll: true, forceFormData: true, onSuccess: resetForm })
}

function startEdit(t) {
  resetForm()
  editingId.value = t.id
  editingWasLive.value = t.live
  existingPhoto.value = t.photo_url
  Object.assign(form, { rating: t.rating, heading: t.heading, body_text: t.body_text, location: t.location || '', photo: null, remove_photo: false })
  window.scrollTo({ top: 0, behavior: 'smooth' })
}
function cancelEdit() { resetForm() }

function remove(t) {
  if (!confirm(t.live ? 'Delete this testimonial? It will be removed from the website.' : 'Delete this testimonial?')) return
  router.delete(`/dashboard/testimonial/${t.id}`, { preserveScroll: true, onSuccess: () => { if (editingId.value === t.id) resetForm() } })
}

function badge(t) {
  if (t.live) return { cls: 'live', icon: 'bi-globe', text: 'Live on website' }
  if (t.status === 'pending') return { cls: 'pending', icon: 'bi-hourglass-split', text: 'Waiting for approval' }
  if (t.status === 'rejected') return { cls: 'rejected', icon: 'bi-x-circle', text: 'Not approved' }
  return { cls: 'pending', icon: 'bi-eye-slash', text: 'Hidden' }
}
function fmtDate(d) { return d ? new Date(d).toLocaleDateString('en-IN', { day: 'numeric', month: 'short', year: 'numeric' }) : '' }
</script>

<style scoped>
.pg { max-width: 1040px; margin: 0 auto; padding: 28px 24px 48px; }
.pg-head h1 { font-size: 24px; font-weight: 700; color: var(--text); margin: 0; letter-spacing: -.02em; }
.pg-head p { margin: 4px 0 20px; color: var(--text-2); font-size: 14px; }
.flash { background: rgba(15,118,110,.08); border: 1px solid rgba(15,118,110,.25); color: var(--primary-text); padding: 10px 14px; border-radius: 10px; font-size: 13px; margin-bottom: 14px; }
.waiting { display: flex; gap: 10px; align-items: center; background: #fffbeb; border: 1px solid #fde68a; color: #92400e; border-radius: 12px; padding: 12px 14px; font-size: 13px; }
.waiting .bi { font-size: 18px; }
.layout { display: grid; grid-template-columns: minmax(0, 1.2fr) minmax(0, 1fr); gap: 20px; align-items: start; }
@media (max-width: 820px) { .layout { grid-template-columns: 1fr; } }
.panel { background: var(--surface); border: 1px solid var(--border); border-radius: 14px; padding: 18px; display: flex; flex-direction: column; }
.panel-title { font-weight: 700; font-size: 16px; color: var(--text); margin-bottom: 6px; }
.warn { background: #fef3c7; color: #92400e; border-radius: 8px; padding: 8px 10px; font-size: 12px; margin: 4px 0 6px; }
.lbl { font-size: 12px; font-weight: 600; color: var(--text-2); margin: 14px 0 6px; }
.opt { font-weight: 400; color: var(--muted); }
.input { background: var(--surface); border: 1px solid var(--border); color: var(--text); border-radius: 8px; padding: 0 10px; height: 38px; box-sizing: border-box; font: inherit; font-size: 14px; width: 100%; }
.input:focus { outline: none; border-color: var(--primary); }
.area { height: auto; padding: 10px; resize: vertical; line-height: 1.5; }
.count { font-size: 11px; color: var(--muted); text-align: right; margin-top: 4px; }
.count.low { color: #b45309; }
.err { color: #b91c1c; font-size: 12px; margin-top: 4px; }
.photo-row { display: flex; gap: 14px; align-items: center; }
.avatar { width: 64px; height: 64px; border-radius: 50%; background: #0b1f33 center/cover no-repeat; color: #fff; display: flex; align-items: center; justify-content: center; font-weight: 700; font-size: 22px; flex-shrink: 0; }
.photo-acts { display: flex; flex-wrap: wrap; gap: 6px 10px; align-items: center; }
.file-btn { cursor: pointer; }
.hint { width: 100%; font-size: 11px; color: var(--muted); }
.link-btn { background: none; border: 0; color: var(--primary-text); font: inherit; font-size: 13px; cursor: pointer; padding: 0; }
.link-btn.danger { color: #b91c1c; }
.stars { display: flex; align-items: center; gap: 2px; }
.star { background: none; border: 0; font-size: 30px; line-height: 1; color: #cbd5e1; cursor: pointer; padding: 0 2px; transition: transform .1s, color .1s; }
.star.on { color: #f59e0b; }
.star:hover { transform: scale(1.15); }
.star-lbl { margin-left: 10px; font-size: 13px; color: var(--text-2); }
.acts { display: flex; gap: 8px; margin-top: 18px; flex-wrap: wrap; }
.section-label { font-size: 12px; font-weight: 700; color: var(--muted); letter-spacing: .08em; margin-bottom: 10px; }
.tcard { margin: 0; background: #f3f7f6; border-radius: 22px; padding: 24px; display: flex; flex-direction: column; }
.t-stars { color: #f59e0b; letter-spacing: 1px; }
.t-stars .dim { color: #cbd5e1; }
.t-stars.sm { font-size: 13px; }
.t-head { margin: 12px 0 0; font-weight: 600; color: #0b1f33; }
.t-body { margin: 8px 0 0; font-size: 14px; line-height: 1.6; color: #475569; white-space: pre-line; word-break: break-word; }
.t-cap { margin-top: 18px; padding-top: 14px; border-top: 1px solid rgba(148,163,184,.4); display: flex; gap: 10px; align-items: center; }
.t-cap b { display: block; font-size: 13px; color: #0b1f33; }
.t-cap small { display: block; font-size: 12px; color: #64748b; }
.t-av { width: 40px; height: 40px; border-radius: 50%; background: #0b1f33 center/cover no-repeat; color: #fff; display: flex; align-items: center; justify-content: center; font-weight: 600; flex-shrink: 0; }
.mine { margin-top: 28px; }
.item { display: flex; gap: 14px; background: var(--surface); border: 1px solid var(--border); border-radius: 14px; padding: 14px 16px; margin-bottom: 10px; }
.item.editing { border-color: var(--primary); }
.item-av { width: 44px; height: 44px; border-radius: 50%; background: #0b1f33 center/cover no-repeat; color: #fff; display: flex; align-items: center; justify-content: center; font-weight: 600; flex-shrink: 0; }
.item-body { flex: 1; min-width: 0; }
.item-top { display: flex; justify-content: space-between; align-items: center; gap: 8px; flex-wrap: wrap; }
.item-head { font-weight: 700; color: var(--text); margin-top: 4px; }
.item-text { font-size: 13px; color: var(--text-2); margin-top: 2px; white-space: pre-line; word-break: break-word; display: -webkit-box; -webkit-line-clamp: 3; -webkit-box-orient: vertical; overflow: hidden; }
.note { margin-top: 8px; font-size: 12px; background: #fee2e2; color: #991b1b; border-radius: 8px; padding: 6px 10px; }
.item-foot { display: flex; justify-content: space-between; align-items: center; margin-top: 8px; font-size: 12px; color: var(--muted); }
.item-acts { display: flex; gap: 14px; }
.badge { font-size: 11px; font-weight: 700; padding: 3px 9px; border-radius: 999px; display: inline-flex; gap: 4px; align-items: center; }
.badge.live { background: #dcfce7; color: #166534; }
.badge.pending { background: #fef3c7; color: #92400e; }
.badge.rejected { background: #fee2e2; color: #991b1b; }
</style>
