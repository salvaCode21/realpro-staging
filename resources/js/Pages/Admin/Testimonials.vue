<template>
  <AppLayout>
    <div class="screen">
      <div class="admin-hdr">
        <div class="back" @click="router.visit('/admin')">← Admin</div>
        <div class="admin-title">Member <em>Testimonials</em></div>
      </div>
      <p class="intro">Testimonials members send from their dashboard. Approving one puts it in the <b>Member stories</b> section of
        the home page. To change the order or wording of approved ones, use
        <Link href="/admin/landing-content">Front Page</Link>.</p>

      <div v-if="$page.props.flash?.status" class="flash">{{ $page.props.flash.status }}</div>

      <div class="tabs">
        <Link v-for="t in tabs" :key="t.key" :href="`/admin/testimonials?status=${t.key}`" :class="['tab', { on: filter === t.key }]" preserve-scroll>
          {{ t.label }} <span v-if="t.key !== 'all'" class="n">{{ counts[t.key] }}</span>
        </Link>
      </div>

      <div v-if="!testimonials.length" class="empty">
        {{ filter === 'pending' ? 'Nothing waiting for approval.' : 'No testimonials here.' }}
      </div>

      <div v-for="t in testimonials" :key="t.id" class="card">
        <div class="av" :style="t.photo_url ? { backgroundImage: `url(${t.photo_url})` } : null">
          <span v-if="!t.photo_url">{{ (t.name || '?')[0] }}</span>
        </div>
        <div class="body">
          <div class="top">
            <div>
              <b class="name">{{ t.name }}</b>
              <span v-if="t.location" class="muted"> · {{ t.location }}</span>
              <div class="muted small">{{ t.contact }} · sent {{ fmt(t.submitted_at) }}</div>
            </div>
            <span :class="['badge', t.status]">{{ statusText(t) }}</span>
          </div>
          <div class="stars"><span v-for="n in 5" :key="n" :class="{ dim: n > t.rating }">★</span> <span class="muted small">{{ t.rating }}/5</span></div>
          <div class="head">{{ t.heading }}</div>
          <div class="text">{{ t.body_text }}</div>
          <a v-if="t.photo_url" :href="t.photo_url" target="_blank" rel="noopener" class="small">Open photo</a>
          <div v-if="t.reviewed_at" class="muted small">{{ t.status === 'approved' ? 'Approved' : 'Reviewed' }} by {{ t.reviewed_by || 'admin' }} on {{ fmt(t.reviewed_at) }}</div>
          <div v-if="t.status === 'rejected' && t.admin_note" class="note">Note to member: {{ t.admin_note }}</div>

          <div v-if="rejecting === t.id" class="reject-box">
            <input v-model="note" class="input" maxlength="300" placeholder="Optional note to the member, e.g. please remove the phone number" />
            <button class="btn danger" @click="reject(t)">Reject</button>
            <button class="btn ghost" @click="rejecting = null">Cancel</button>
          </div>
          <div v-else class="acts">
            <button v-if="t.status !== 'approved'" class="btn" @click="approve(t)"><i class="bi bi-check-lg"></i> Approve</button>
            <button v-if="t.status !== 'rejected'" class="btn ghost" @click="startReject(t)"><i class="bi bi-x-lg"></i> {{ t.status === 'approved' ? 'Take down' : 'Reject' }}</button>
            <button class="btn ghost del" @click="remove(t)" title="Delete"><i class="bi bi-trash"></i></button>
          </div>
        </div>
      </div>
    </div>
  </AppLayout>
</template>

<script setup>
// 22 Dec 2026 -- approval queue for member-submitted testimonials.
import { ref } from 'vue'
import { Link, router } from '@inertiajs/vue3'
import AppLayout from '@/Layouts/AppLayout.vue'

defineProps({
  testimonials: { type: Array, default: () => [] },
  filter: { type: String, default: 'pending' },
  counts: { type: Object, default: () => ({}) },
})

const tabs = [
  { key: 'pending', label: 'Waiting' },
  { key: 'approved', label: 'Approved' },
  { key: 'rejected', label: 'Rejected' },
  { key: 'all', label: 'All' },
]
const rejecting = ref(null)
const note = ref('')

function approve(t) { router.post(`/admin/testimonials/${t.id}/approve`, {}, { preserveScroll: true }) }
function startReject(t) { rejecting.value = t.id; note.value = '' }
function reject(t) {
  router.post(`/admin/testimonials/${t.id}/reject`, { admin_note: note.value }, { preserveScroll: true, onSuccess: () => { rejecting.value = null } })
}
function remove(t) {
  if (confirm(`Delete ${t.name}'s testimonial permanently?`)) router.delete(`/admin/testimonials/${t.id}`, { preserveScroll: true })
}
function statusText(t) { return t.status === 'approved' ? (t.live ? 'Live' : 'Approved, hidden') : t.status === 'pending' ? 'Waiting' : 'Rejected' }
function fmt(d) { return d ? new Date(d).toLocaleString('en-IN', { day: 'numeric', month: 'short', year: 'numeric', hour: 'numeric', minute: '2-digit' }) : '' }
</script>

<style scoped>
.screen { min-height: calc(100vh - 60px); padding: 16px 20px 80px; max-width: 900px; }
.admin-hdr { display: flex; align-items: center; gap: 12px; margin-bottom: 8px; }
.back { font-size: 13px; color: var(--text-2); cursor: pointer; }
.back:hover { color: var(--primary-text); }
.admin-title { font-size: 18px; font-weight: 700; color: var(--text); flex: 1; }
.intro { font-size: 13px; color: var(--text-2); margin: 0 0 14px; }
.intro a { color: var(--primary-text); }
.flash { background: rgba(15,118,110,0.1); border: 1px solid var(--primary); color: var(--primary-text); border-radius: 8px; padding: 8px 12px; font-size: 13px; margin-bottom: 12px; }
.tabs { display: flex; gap: 6px; margin-bottom: 14px; flex-wrap: wrap; }
.tab { padding: 6px 12px; border-radius: 999px; border: 1px solid var(--border); background: var(--surface); color: var(--text-2); font-size: 13px; text-decoration: none; display: inline-flex; gap: 6px; align-items: center; }
.tab.on { background: var(--primary); border-color: var(--primary); color: #fff; }
.n { font-size: 11px; font-weight: 700; background: rgba(0,0,0,.08); border-radius: 999px; padding: 0 7px; }
.tab.on .n { background: rgba(255,255,255,.25); }
.empty { background: var(--surface); border: 1px dashed var(--border); border-radius: 10px; padding: 18px; text-align: center; color: var(--text-2); font-size: 13px; }
.card { display: flex; gap: 14px; background: var(--surface); border: 1px solid var(--border); border-radius: 12px; padding: 14px; margin-bottom: 10px; }
.av { width: 52px; height: 52px; border-radius: 50%; background: #0b1f33 center/cover no-repeat; color: #fff; display: flex; align-items: center; justify-content: center; font-weight: 700; font-size: 18px; flex-shrink: 0; }
.body { flex: 1; min-width: 0; display: flex; flex-direction: column; gap: 4px; }
.top { display: flex; justify-content: space-between; gap: 8px; align-items: flex-start; }
.name { color: var(--text); }
.muted { color: var(--muted); }
.small { font-size: 12px; }
.stars { color: #f59e0b; }
.stars .dim { color: #cbd5e1; }
.head { font-weight: 700; color: var(--text); }
.text { font-size: 13px; color: var(--text-2); white-space: pre-line; word-break: break-word; line-height: 1.55; }
.note { font-size: 12px; background: #fee2e2; color: #991b1b; border-radius: 8px; padding: 6px 10px; }
.badge { font-size: 11px; font-weight: 700; padding: 3px 9px; border-radius: 999px; white-space: nowrap; }
.badge.pending { background: #fef3c7; color: #92400e; }
.badge.approved { background: #dcfce7; color: #166534; }
.badge.rejected { background: #fee2e2; color: #991b1b; }
.acts, .reject-box { display: flex; gap: 8px; margin-top: 8px; flex-wrap: wrap; align-items: center; }
.reject-box .input { flex: 1; min-width: 220px; }
.input { background: var(--surface); border: 1px solid var(--border); color: var(--text); border-radius: 8px; padding: 0 10px; height: 36px; box-sizing: border-box; font: inherit; font-size: 13px; }
.btn { background: var(--primary); color: #fff; border: 0; border-radius: 8px; padding: 8px 14px; font: inherit; font-size: 13px; font-weight: 700; cursor: pointer; display: inline-flex; gap: 6px; align-items: center; }
.btn.ghost { background: var(--surface); color: var(--text-2); border: 1px solid var(--border); }
.btn.danger { background: #b91c1c; }
.btn.del:hover { color: #b91c1c; border-color: #fca5a5; }
</style>
