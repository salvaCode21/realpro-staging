<template>
  <AppLayout>
    <div class="screen">
      <div class="admin-hdr">
        <div class="back" @click="router.visit('/admin')">← Admin</div>
        <div class="admin-title">Monthly <em>Statements</em></div>
      </div>
      <p class="intro">Enter each property's monthly income and costs for the <b>whole property</b>. Every member's
        Month-wise statement shows their share of these figures automatically.</p>

      <div v-if="$page.props.flash?.status" class="flash">{{ $page.props.flash.status }}</div>

      <div v-if="!groups.length" class="empty">No property groups yet.</div>

      <template v-else>
        <label class="lbl">Property group</label>
        <select class="input wide" :value="groupId" @change="router.visit(`/admin/ledger?group=${$event.target.value}`)">
          <option v-for="g in groups" :key="g.id" :value="g.id">{{ g.label }}</option>
        </select>

        <form class="add" @submit.prevent="submit">
          <div class="f">
            <label class="lbl">Month</label>
            <input v-model="form.month" type="month" class="input" required />
          </div>
          <div class="f">
            <label class="lbl">Type</label>
            <select v-model="form.kind" class="input" required>
              <optgroup label="Income">
                <option v-for="k in kinds.filter((x) => x.income)" :key="k.key" :value="k.key">{{ k.label }}</option>
              </optgroup>
              <optgroup label="Deductions">
                <option v-for="k in kinds.filter((x) => !x.income)" :key="k.key" :value="k.key">{{ k.label }}</option>
              </optgroup>
            </select>
          </div>
          <div class="f">
            <label class="lbl">Amount (₹, whole property)</label>
            <input v-model="form.amount_inr" type="number" min="0.01" step="0.01" class="input" required />
          </div>
          <div class="f grow">
            <label class="lbl">Note (optional)</label>
            <input v-model="form.note" type="text" maxlength="300" class="input" placeholder="e.g. Tenant rent, October" />
          </div>
          <button type="submit" class="btn" :disabled="form.processing">Add entry</button>
          <div v-if="Object.keys(form.errors).length" class="err">{{ Object.values(form.errors)[0] }}</div>
        </form>

        <div class="section-label">ENTRIES</div>
        <div v-if="!entries.length" class="empty">No entries for this group yet.</div>
        <table v-else class="tbl">
          <thead><tr><th>Month</th><th>Type</th><th>Note</th><th class="r">Amount</th><th></th></tr></thead>
          <tbody>
            <tr v-for="e in entries" :key="e.id">
              <td>{{ monthLabel(e.month) }}</td>
              <td><span :class="['kind', e.income ? 'in' : 'out']">{{ kindLabel(e.kind) }}</span></td>
              <td class="muted">{{ e.note || '—' }}</td>
              <td :class="['r', e.income ? 'pos' : 'neg']">{{ e.income ? '+' : '−' }}₹{{ Math.round(e.amount_inr).toLocaleString('en-IN') }}</td>
              <td class="r"><button class="del" @click="remove(e)" title="Delete entry"><i class="bi bi-trash"></i></button></td>
            </tr>
          </tbody>
        </table>
      </template>
    </div>
  </AppLayout>
</template>

<script setup>
// 22 Dec 2026 -- admin entry screen for the member Month-wise statement (property_ledger_entries).
import { router, useForm } from '@inertiajs/vue3'
import AppLayout from '@/Layouts/AppLayout.vue'

const props = defineProps({
  groups: { type: Array, default: () => [] },
  groupId: String,
  entries: { type: Array, default: () => [] },
  kinds: { type: Array, default: () => [] },
})

const d = new Date()
const form = useForm({
  group_id: props.groupId,
  month: `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}`,
  kind: 'rent',
  amount_inr: '',
  note: '',
})

function submit() {
  form.group_id = props.groupId
  form.post('/admin/ledger', { preserveScroll: true, onSuccess: () => form.reset('amount_inr', 'note') })
}
function remove(e) {
  if (!confirm(`Delete this ${kindLabel(e.kind)} entry for ${monthLabel(e.month)}?`)) return
  router.delete(`/admin/ledger/${e.id}`, { preserveScroll: true })
}
const MONTHS = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec']
function monthLabel(k) { const [y, m] = k.split('-'); return `${MONTHS[+m - 1]} ${y}` }
function kindLabel(k) { return props.kinds.find((x) => x.key === k)?.label || k }
</script>

<style scoped>
.screen { min-height: calc(100vh - 60px); padding: 16px 20px 80px; max-width: 980px; }
.admin-hdr { display: flex; align-items: center; gap: 12px; margin-bottom: 8px; }
.back { font-size: 13px; color: var(--text-2); cursor: pointer; }
.back:hover { color: var(--primary-text); }
.admin-title { font-size: 18px; font-weight: 700; color: var(--text); flex: 1; }
.intro { font-size: 13px; color: var(--text-2); margin: 0 0 14px; }
.flash { background: rgba(15,118,110,0.1); border: 1px solid var(--primary); color: var(--primary-text); border-radius: 8px; padding: 8px 12px; font-size: 13px; margin-bottom: 12px; }
.empty { background: var(--surface); border: 1px dashed var(--border); border-radius: 10px; padding: 18px; text-align: center; color: var(--text-2); font-size: 13px; }
.lbl { display: block; font-size: 12px; font-weight: 600; color: var(--text-2); margin-bottom: 4px; }
.input { background: var(--surface); border: 1px solid var(--border); color: var(--text); border-radius: 8px; padding: 0 10px; height: 38px; box-sizing: border-box; font: inherit; font-size: 13px; }
.input.wide { min-width: 360px; max-width: 100%; margin-bottom: 14px; }
.add { display: flex; gap: 10px; align-items: flex-end; flex-wrap: wrap; background: var(--surface); border: 1px solid var(--border); border-radius: 10px; padding: 12px; margin-bottom: 18px; }
.f.grow { flex: 1; min-width: 180px; }
.f.grow .input { width: 100%; }
.btn { background: var(--primary); color: #fff; border: 0; border-radius: 8px; padding: 9px 16px; font: inherit; font-size: 13px; font-weight: 700; cursor: pointer; }
.btn:disabled { opacity: .6; }
.err { width: 100%; color: #b91c1c; font-size: 12px; }
.section-label { font-size: 12px; font-weight: 700; color: var(--muted); letter-spacing: .08em; margin-bottom: 10px; }
.tbl { width: 100%; border-collapse: collapse; background: var(--surface); border: 1px solid var(--border); border-radius: 10px; overflow: hidden; font-size: 13px; }
.tbl th { text-align: left; font-size: 11px; color: var(--muted); padding: 8px 10px; border-bottom: 1px solid var(--border); }
.tbl td { padding: 8px 10px; border-bottom: 1px solid var(--border); color: var(--text); }
.r { text-align: right !important; }
.muted { color: var(--muted); }
.pos { color: #166534; font-weight: 600; }
.neg { color: #b91c1c; font-weight: 600; }
.kind { font-size: 11px; font-weight: 700; padding: 2px 8px; border-radius: 999px; }
.kind.in { background: #dcfce7; color: #166534; }
.kind.out { background: #fee2e2; color: #991b1b; }
.del { border: 0; background: none; color: var(--muted); cursor: pointer; }
.del:hover { color: #b91c1c; }
</style>
