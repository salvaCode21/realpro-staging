<template>
  <AppLayout>
    <div class="acc">
      <div class="ui-page-header">
        <div>
          <div class="ui-page-title">My account</div>
          <div class="ui-page-subtitle">Your admin role, what you can access, and your password</div>
        </div>
      </div>

      <div v-if="$page.props.flash?.status" class="ui-alert ui-alert-success mb">{{ $page.props.flash.status }}</div>

      <div class="grid">
        <div class="ui-card box">
          <div class="row"><span class="k">Name</span><span class="v">{{ me.name }}</span></div>
          <div class="row"><span class="k">Admin ID</span><span class="v mono">{{ me.username || '—' }}</span></div>
          <div class="row"><span class="k">Email</span><span class="v">{{ me.email || '—' }}</span></div>
          <div class="row"><span class="k">Role</span><span class="v"><span class="ui-badge ui-badge-primary">{{ me.role || 'No role' }}</span></span></div>
          <div class="h">What you can access</div>
          <div v-for="p in permissions" :key="p.name" class="perm">
            <i class="bi bi-check2"></i>
            <div><b>{{ p.name }}</b><small>{{ p.description }}</small></div>
          </div>
          <div v-if="!permissions.length" class="dim">No permissions yet.</div>
        </div>

        <form class="ui-card box" @submit.prevent="save" autocomplete="off">
          <div class="h first">Change password</div>
          <label class="ui-form-label">Current password</label>
          <input v-model="form.current_password" type="password" class="ui-form-control" autocomplete="current-password" />
          <div v-if="form.errors.current_password" class="ferr">{{ form.errors.current_password }}</div>

          <label class="ui-form-label mt">New password</label>
          <input v-model="form.password" type="password" class="ui-form-control" autocomplete="new-password" placeholder="At least 10 characters, letters and numbers" />
          <input v-model="form.password_confirmation" type="password" class="ui-form-control mt-s" autocomplete="new-password" placeholder="Confirm new password" />
          <div v-if="form.errors.password" class="ferr">{{ form.errors.password }}</div>

          <button type="submit" class="ui-btn ui-btn-primary mt" :disabled="form.processing">Change password</button>
        </form>
      </div>
    </div>
  </AppLayout>
</template>

<script setup>
import { useForm } from '@inertiajs/vue3'
import AppLayout from '@/Layouts/AppLayout.vue'

defineProps({ me: Object, permissions: Array })
const form = useForm({ current_password: '', password: '', password_confirmation: '' })
const save = () => form.post('/admin/account/password', { preserveScroll: true, onFinish: () => form.reset() })
</script>

<style scoped>
.acc { padding: 4px 0 60px; }
.mb { margin-bottom: 14px; }
.mt { margin-top: 14px; }
.mt-s { margin-top: 8px; }
.grid { display: grid; grid-template-columns: minmax(0, 1fr) minmax(0, 1fr); gap: 16px; align-items: start; }
.box { padding: 18px; }
.row { display: flex; justify-content: space-between; gap: 12px; padding: 8px 0; border-bottom: 1px solid var(--border); font-size: 14px; }
.k { color: var(--muted); }
.v { color: var(--text); font-weight: 600; text-align: right; }
.mono { font-family: ui-monospace, Menlo, Consolas, monospace; }
.h { font-weight: 700; color: var(--text); margin: 18px 0 8px; }
.h.first { margin-top: 0; }
.perm { display: flex; gap: 8px; padding: 5px 0; }
.perm i { color: var(--success); }
.perm b { display: block; font-size: 13px; color: var(--text); font-weight: 600; }
.perm small { display: block; font-size: 12px; color: var(--muted); }
.dim { color: var(--muted); font-size: 13px; }
.ferr { color: var(--danger); font-size: 12px; margin-top: 4px; }
@media (max-width: 860px) { .grid { grid-template-columns: 1fr; } }
</style>
